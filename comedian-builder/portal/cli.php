<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
require_once __DIR__.'/auth.php';
cpSeedSites();
$action=$argv[1]??'';
if($action==='seed'){echo "Registry created with ".count(cpSites())." site entries\n";exit;}
if($action==='bootstrap-designer'){
 $email=mb_strtolower(trim(cpConfig('OWNER_EMAIL')));
 if(!filter_var($email,FILTER_VALIDATE_EMAIL))throw new RuntimeException('Set COMEDIAN_OWNER_EMAIL');
 $name=cpConfig('OWNER_NAME','RockCentral Designer');$db=cpDb();
 $q=$db->prepare('SELECT id FROM users WHERE email=?');$q->execute([$email]);$id=$q->fetchColumn()?:cpUuid();
 $db->prepare('INSERT OR IGNORE INTO users(id,email,name) VALUES(?,?,?)')->execute([$id,$email,$name]);
 $db->prepare('INSERT OR IGNORE INTO platform_roles(user_id,role) VALUES(?,?)')->execute([$id,'designer']);
 $token=cpMakeToken($id,'invite',3600);
 if(cpConfig('MAIL_FROM')!==''){
   $sent=cpSendEmail($email,'Your designer invitation',"Create your designer password: ".cpOrigin().'/backstage/set-password/?token='.$token);
   echo $sent?"Invitation email submitted to configured sender\n":"Invitation email failed\n";
 } else {
   echo "Designer seeded. Configure mail delivery to issue the invitation, or use a secure one-time out-of-band setup process.\n";
 }
 exit;
}
fwrite(STDERR,"Usage: php cli.php seed|bootstrap-designer\n");exit(2);
