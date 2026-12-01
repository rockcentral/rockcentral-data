<?php
declare(strict_types=1);
require_once __DIR__.'/registry.php';
function cpThrottle(string $key,int $limit=8,int $window=900): bool {
    $db=cpDb();$bucket=hash('sha256',$key);$now=time();
    $q=$db->prepare('SELECT count,window_start FROM auth_throttle WHERE bucket=?');$q->execute([$bucket]);$row=$q->fetch();
    $count=($row && $now-(int)$row['window_start']<$window)?(int)$row['count']+1:1;
    $first=($row && $now-(int)$row['window_start']<$window)?(int)$row['window_start']:$now;
    $db->prepare('INSERT INTO auth_throttle(bucket,count,window_start) VALUES(?,?,?) ON CONFLICT(bucket) DO UPDATE SET count=excluded.count,window_start=excluded.window_start')->execute([$bucket,$count,$first]);
    return $count<=$limit;
}
function cpCurrentUser(): ?array {
    cpStartSession();
    $id=(string)($_SESSION['cp_user']??'');
    if($id==='')return null;
    $q=cpDb()->prepare('SELECT id,email,name,verified_at FROM users WHERE id=? AND disabled_at IS NULL AND verified_at IS NOT NULL');$q->execute([$id]);
    return $q->fetch()?:null;
}
function cpLogin(string $email,string $password,string $ip='unknown'): bool {
    $email=mb_strtolower(trim($email));
    if(!cpThrottle('login:'.$ip,15) || !cpThrottle('login-email:'.$email,10))return false;
    $q=cpDb()->prepare('SELECT * FROM users WHERE email=? COLLATE NOCASE AND verified_at IS NOT NULL AND disabled_at IS NULL');$q->execute([$email]);$user=$q->fetch();
    if(!$user || !$user['password_hash'] || !password_verify($password,$user['password_hash']))return false;
    cpEstablishSession((string)$user['id']);
    cpAudit($user['id'],null,'login.password');
    return true;
}
function cpEstablishSession(string $userId): void {
    cpStartSession();session_regenerate_id(true);$_SESSION['cp_user']=$userId;
    unset($_SESSION['cp_oauth_state']);
    $_SESSION['cp_csrf']=bin2hex(random_bytes(32));
}
function cpLogout(): void {
    cpStartSession();$_SESSION=[];session_regenerate_id(true);session_destroy();
}
function cpDesigner(array $user): bool {
    $q=cpDb()->prepare('SELECT 1 FROM platform_roles WHERE user_id=? AND role=?');$q->execute([$user['id'],'designer']);return (bool)$q->fetchColumn();
}
function cpRole(array $user,string $siteId): ?string {
    if(cpDesigner($user))return 'designer';
    $q=cpDb()->prepare('SELECT role FROM memberships WHERE user_id=? AND site_id=?');$q->execute([$user['id'],$siteId]);return $q->fetchColumn()?:null;
}
function cpRequireUser(): array {
    $user=cpCurrentUser();if(!$user){header('Location: /backstage/login/');exit;}
    return $user;
}
function cpRequireSite(array $user,string $siteId): array {
    $site=cpSite($siteId);
    if(!$site || !cpRole($user,$site['id'])) {http_response_code(404);exit('Site not found');}
    return $site;
}
function cpMakeToken(string $userId,string $kind,int $expiresSeconds=3600): string {
    if(!in_array($kind,['invite','reset'],true))throw new RuntimeException('Invalid token kind');
    $token=bin2hex(random_bytes(32));
    cpDb()->prepare('INSERT INTO auth_tokens(token_hash,user_id,kind,expires_at,created_at) VALUES(?,?,?,?,?)')->execute([hash('sha256',$token),$userId,$kind,time()+$expiresSeconds,time()]);
    return $token;
}
function cpRedeemToken(string $token,string $kind,string $newPassword): bool {
    if(!preg_match('/^[a-f0-9]{64}$/D',$token) || !in_array($kind,['invite','reset'],true))return false;
    if(strlen($newPassword)<14 || strlen($newPassword)>128)return false;
    $db=cpDb();$db->beginTransaction();
    try {
        $q=$db->prepare('SELECT user_id FROM auth_tokens WHERE token_hash=? AND kind=? AND expires_at>? AND used_at IS NULL');
        $q->execute([hash('sha256',$token),$kind,time()]);$id=$q->fetchColumn();
        if(!$id){$db->rollBack();return false;}
        $update=$db->prepare('UPDATE users SET password_hash=?,verified_at=COALESCE(verified_at,CURRENT_TIMESTAMP) WHERE id=? AND disabled_at IS NULL');
        $update->execute([password_hash($newPassword,PASSWORD_DEFAULT),$id]);
        if($update->rowCount()!==1){$db->rollBack();return false;}
        $db->prepare('UPDATE auth_tokens SET used_at=? WHERE token_hash=?')->execute([time(),hash('sha256',$token)]);
        $db->prepare('DELETE FROM auth_tokens WHERE user_id=? AND used_at IS NULL')->execute([$id]);
        $db->commit();cpAudit((string)$id,null,'auth.'.$kind.'.redeemed');return true;
    }catch(Throwable $e){$db->rollBack();throw $e;}
}
function cpInvite(string $email,string $name,string $siteId): array {
    $email=mb_strtolower(trim($email));
    if(!filter_var($email,FILTER_VALIDATE_EMAIL))throw new RuntimeException('Invalid email');
    if(!cpSite($siteId))throw new RuntimeException('Unknown site');
    $db=cpDb();$q=$db->prepare('SELECT id FROM users WHERE email=?');$q->execute([$email]);$id=$q->fetchColumn()?:cpUuid();
    $db->prepare('INSERT OR IGNORE INTO users(id,email,name) VALUES(?,?,?)')->execute([$id,$email,trim($name)]);
    $db->prepare("INSERT INTO memberships(user_id,site_id,role) VALUES(?,?,'editor') ON CONFLICT(user_id,site_id) DO UPDATE SET role='editor'")->execute([$id,$siteId]);
    return ['user_id'=>$id,'token'=>cpMakeToken($id,'invite',48*3600)];
}
function cpMailReady(): bool {
    return (bool)filter_var(cpConfig('MAIL_FROM'),FILTER_VALIDATE_EMAIL)
        && cpConfig('SMTP_HOST')!=='' && cpConfig('SMTP_USERNAME')!==''
        && cpConfig('SMTP_PASSWORD')!==''
        && is_file(__DIR__.'/vendor/autoload.php');
}
function cpSendEmail(string $to,string $subject,string $body): bool {
    $sender=cpConfig('MAIL_FROM');
    if(!filter_var($sender,FILTER_VALIDATE_EMAIL))throw new RuntimeException('Email sender is not configured');
    if(!filter_var($to,FILTER_VALIDATE_EMAIL))throw new RuntimeException('Invalid recipient');
    if(str_contains($subject,"\r")||str_contains($subject,"\n"))throw new RuntimeException('Invalid subject');
    if(!is_file(__DIR__.'/vendor/autoload.php'))throw new RuntimeException('Mail library is not installed');
    $host=cpConfig('SMTP_HOST');$user=cpConfig('SMTP_USERNAME');$password=cpConfig('SMTP_PASSWORD');
    if($host===''||$user===''||$password==='')throw new RuntimeException('SMTP transport is not configured');
    $port=(int)cpConfig('SMTP_PORT','587');
    $encryption=strtolower(cpConfig('SMTP_ENCRYPTION','tls'));
    if($port<1||$port>65535 || !in_array($encryption,['tls','ssl'],true))throw new RuntimeException('Invalid SMTP settings');
    require_once __DIR__.'/vendor/autoload.php';
    $mail=new PHPMailer\PHPMailer\PHPMailer(true);
    $mail->isSMTP();
    $mail->Host=$host;
    $mail->Port=$port;
    $mail->SMTPAuth=true;
    $mail->Username=$user;
    $mail->Password=$password;
    $mail->SMTPSecure=$encryption==='ssl'
        ? PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS
        : PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
    $mail->CharSet='UTF-8';
    $mail->setFrom($sender,'RockCentral backstage');
    $mail->addAddress($to);
    $mail->Subject=$subject;
    $mail->Body=$body;
    $mail->isHTML(false);
    return $mail->send();
}
function cpSendInvite(string $email,string $name,string $siteId): void {
    if(!cpMailReady())throw new RuntimeException('Email invitations have not been configured.');
    $invite=cpInvite($email,$name,$siteId);
    $url=cpOrigin().'/backstage/set-password/?token='.$invite['token'];
    if(!cpSendEmail($email,'Your backstage invitation',"Hello ".$name."\n\nSet up your backstage account using this secure link (expires in 48 hours):\n".$url."\n\nIf this was unexpected, you can ignore this message."))throw new RuntimeException('Invitation email could not be sent');
    cpAudit(null,$siteId,'auth.invitation.sent',$email);
}
function cpRequestReset(string $email,string $ip): void {
    $email=mb_strtolower(trim($email));
    if(!cpThrottle('reset-ip:'.$ip,8,3600) || !cpThrottle('reset-email:'.$email,4,3600))return;
    $q=cpDb()->prepare('SELECT id FROM users WHERE email=? COLLATE NOCASE AND disabled_at IS NULL AND verified_at IS NOT NULL');$q->execute([$email]);$id=$q->fetchColumn();
    if(!$id)return; // Same response for recognised and unknown emails.
    $token=cpMakeToken($id,'reset',1800);
    $url=cpOrigin().'/backstage/reset/?token='.$token;
    try {
        if(cpSendEmail($email,'Reset your backstage password',"A password reset was requested. This link expires in 30 minutes:\n".$url."\n\nIf you didn't request this, ignore the message.")) {
            cpAudit((string)$id,null,'auth.reset.sent');
        } else cpAudit((string)$id,null,'auth.reset.delivery_failed');
    } catch(Throwable $e) {
        // Preserve indistinguishable public responses for known and unknown addresses.
        cpAudit((string)$id,null,'auth.reset.delivery_failed');
    }
}
function cpGoogleReady(): bool {
    return cpConfig('GOOGLE_CLIENT_ID')!=='' && cpConfig('GOOGLE_CLIENT_SECRET')!=='' && is_file(__DIR__.'/vendor/autoload.php');
}
function cpGoogleClient(): object {
    if(!cpGoogleReady())throw new RuntimeException('Google sign-in is not configured');
    require_once __DIR__.'/vendor/autoload.php';
    $client=new Google\Client();
    $client->setClientId(cpConfig('GOOGLE_CLIENT_ID'));
    $client->setClientSecret(cpConfig('GOOGLE_CLIENT_SECRET'));
    $client->setRedirectUri(cpOrigin().'/backstage/google/callback/');
    $client->setScopes(['openid','email','profile']);
    return $client;
}
function cpGoogleBegin(): never {
    $client=cpGoogleClient();cpStartSession();
    $state=bin2hex(random_bytes(20));
    $_SESSION['cp_oauth_state']=$state;
    $client->setState($state);
    header('Location: '.$client->createAuthUrl());exit;
}
function cpGoogleComplete(string $code,string $state): bool {
    cpStartSession();
    $expected=(string)($_SESSION['cp_oauth_state']??'');
    if($expected==='' || !hash_equals($expected,$state) || $code==='')return false;
    unset($_SESSION['cp_oauth_state']);
    $client=cpGoogleClient();$result=$client->fetchAccessTokenWithAuthCode($code);
    if(isset($result['error']))return false;
    $claims=$client->verifyIdToken($result['id_token']??null);
    if(!$claims || empty($claims['email_verified']) || empty($claims['sub']))return false;
    $email=mb_strtolower((string)($claims['email']??''));
    if(!filter_var($email,FILTER_VALIDATE_EMAIL))return false;
    $q=cpDb()->prepare('SELECT * FROM users WHERE email=? COLLATE NOCASE AND disabled_at IS NULL');$q->execute([$email]);$user=$q->fetch();
    if(!$user)return false; // Pre-created accounts only: no self-registration.
    if($user['google_subject'] && !hash_equals($user['google_subject'],(string)$claims['sub']))return false;
    // A verified Google email can verify a pre-provisioned account without email delivery.
    // Never change an already linked Google subject.
    if(!$user['google_subject'])cpDb()->prepare('UPDATE users SET google_subject=?,verified_at=COALESCE(verified_at,CURRENT_TIMESTAMP) WHERE id=?')->execute([(string)$claims['sub'],$user['id']]);
    else if(!$user['verified_at'])cpDb()->prepare('UPDATE users SET verified_at=CURRENT_TIMESTAMP WHERE id=?')->execute([$user['id']]);
    cpEstablishSession($user['id']);cpAudit($user['id'],null,'login.google');return true;
}
