<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') {http_response_code(404); exit;}
require dirname(__DIR__).'/lib/registration.php';
$base=sys_get_temp_dir().'/rc-rewards-test-'.bin2hex(random_bytes(8));
mkdir($base,0700); mkdir($base.'/public',0700);
$_SERVER['DOCUMENT_ROOT']=$base.'/public';
putenv('RC_REWARDS_DATA_DIR='.$base.'/private');
function check(bool $ok,string $message): void {if (!$ok) throw new RuntimeException($message);}
try {
 $now=new DateTimeImmutable('2026-12-03 20:00:00',new DateTimeZone('Europe/London'));
 register_member('Test','one@example.invalid',false,$now);
 register_member('Other','one@example.invalid',true,$now);
 register_member('Another','two@example.invalid',true,$now);
 $rows=array_map(fn($l)=>json_decode($l,true,512,JSON_THROW_ON_ERROR),file(rewards_store(),FILE_IGNORE_NEW_LINES));
 check(count($rows)===2,'Deduplication failed');
 check($rows[0]['marketing_opt_in']===false,'Duplicate consent overwritten');
 check($rows[1]['marketing_opt_in']===true,'Consent missing');
 check($rows[0]['event_candidate']==='belper-2026-12-03' && !$rows[0]['attendance_verified'],'Candidate attribution failed');
 check(event_candidate(new DateTimeImmutable('2026-12-04 00:00:00',new DateTimeZone('Europe/London')))===null,'Window boundary failed');
 check((fileperms(rewards_store())&0777)===0600,'File permissions incorrect');
 echo "PASS: deduplication, consent, event window, unverified attendance, file permissions\n";
} finally {if(is_file($base.'/private/registrations.jsonl'))unlink($base.'/private/registrations.jsonl'); if(is_dir($base.'/private'))rmdir($base.'/private');rmdir($base.'/public');rmdir($base);}
