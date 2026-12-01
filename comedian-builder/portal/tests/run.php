<?php
declare(strict_types=1);
ob_start(); // CLI output must not be sent before session ID rotation.
$dir=sys_get_temp_dir().'/comedian-portfolio-test-'.bin2hex(random_bytes(6));mkdir($dir,0700,true);
putenv('COMEDIAN_PRIVATE_ROOT='.$dir);
putenv('COMEDIAN_ORIGIN=http://127.0.0.1:8088');
require dirname(__DIR__).'/auth.php';
require dirname(__DIR__).'/design.php';
cpStartSession();
function ok(bool $condition,string $message):void{if(!$condition)throw new RuntimeException('FAILED: '.$message);echo "PASS $message\n";}
cpSeedSites();$sites=cpSites();ok(count($sites)===4,'4 registered sites');
$r=cpSite('richard-morton');$k=cpSite('kevin-daniel');
ok($r['id']!==$k['id'],'unique immutable site IDs');
ok(cpAliasSite('Richard')['id']===$r['id'],'legacy mixed-case Richard alias');
ok(cpSite('RICHARD-MORTON')['id']===$r['id'],'case-insensitive canonical slug');
$u=cpUuid();$v=cpUuid();$db=cpDb();
$db->prepare('INSERT INTO users(id,email,name,verified_at) VALUES(?,?,?,CURRENT_TIMESTAMP)')->execute([$u,'richard@example.test','Richard']);
$db->prepare('INSERT INTO users(id,email,name,verified_at) VALUES(?,?,?,CURRENT_TIMESTAMP)')->execute([$v,'designer@example.test','Designer']);
$db->prepare('INSERT INTO memberships(user_id,site_id,role) VALUES(?,?,?)')->execute([$u,$r['id'],'editor']);
$db->prepare("INSERT INTO platform_roles(user_id,role) VALUES(?,'designer')")->execute([$v]);
$q=$db->query('SELECT * FROM users WHERE id='.$db->quote($u));$user=$q->fetch();
$q=$db->query('SELECT * FROM users WHERE id='.$db->quote($v));$designer=$q->fetch();
ok(cpRole($user,$r['id'])==='editor','editor access to own site');
ok(cpRole($user,$k['id'])===null,'editor denied another site');
ok(cpRole($designer,$k['id'])==='designer' && cpRole($designer,$r['id'])==='designer','designer access to every site');
$token=cpMakeToken($u,'invite',1800);
ok(cpRedeemToken($token,'invite','a-secure-unique-password-42'),'invite can be redeemed');
ok(!cpRedeemToken($token,'invite','a-secure-unique-password-42'),'invite cannot be reused');
ok(cpLogin('richard@example.test','a-secure-unique-password-42','test-ip'),'password login succeeds');
ok(cpCurrentUser()['id']===$u,'login establishes user session');
ok(!cpLogin('richard@example.test','wrong','test-ip2'),'wrong password rejected');
$reset=cpMakeToken($u,'reset',1800);
ok(cpRedeemToken($reset,'reset','another-secure-password-123'),'password reset succeeds');
ok(!cpLogin('richard@example.test','a-secure-unique-password-42','test-ip3'),'old password revoked after reset');
ok(cpLogin('richard@example.test','another-secure-password-123','test-ip4'),'new password works');
$expired=cpMakeToken($u,'reset',-1);
ok(!cpRedeemToken($expired,'reset','another-secure-password-123'),'expired token rejected');
cpSaveDesign($r['id'],['accent'=>'#ff922b','font'=>'Barlow','layout'=>'split','focal_x'=>'40','focal_y'=>'55']);
$d=cpDesign($r['id']);ok($d['draft']['font']==='Barlow' && !$d['published'],'design draft saved without publishing');
try{cpAssignHost($r['id'],'bad..host');throw new RuntimeException('Invalid host accepted');}catch(RuntimeException $e){ok($e->getMessage()==='Invalid host','bad host rejected');}
cpAssignHost($r['id'],'richard.example.test',true);
ok(cpVerifiedHostSite('RICHARD.EXAMPLE.TEST')['id']===$r['id'],'verified domain resolves correctly');
try{cpAssignHost($k['id'],'richard.example.test',true);throw new RuntimeException('Domain collision accepted');}catch(PDOException $e){ok(true,'domain cannot be assigned to a second performer');}
try{cpSaveDesign($r['id'],['accent'=>'#zzzzzz']);throw new RuntimeException('Bad colour accepted');}catch(RuntimeException $e){ok($e->getMessage()==='Use a valid hex colour','designer settings validated');}
echo "ALL PORTFOLIO FOUNDATION TESTS PASSED\n";

ob_end_flush();
