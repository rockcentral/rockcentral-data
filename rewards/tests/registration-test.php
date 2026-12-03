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

 // Lucky Seven backend: no staff confirmation, no account per guest.
 $events=[];
 $times=[];
 for ($i=0;$i<7;$i++) {
     $date=(new DateTimeImmutable('2027-01-07 20:00:00',new DateTimeZone('Europe/London')))->modify("+".$i." months");
     $id='test-'.$date->format('Y-m-d');
     $events[]=['id'=>$id,'name'=>'Test comedy night','loyalty_eligible'=>true,
        'checkin_opens_at'=>$date->setTime(18,0)->format(DATE_ATOM),
        'checkin_closes_at'=>$date->setTime(23,0)->format(DATE_ATOM)];
     $times[]=['id'=>$id,'at'=>$date];
 }
 $events[]=['id'=>'test-excluded','name'=>'Excluded special','loyalty_eligible'=>false,
    'checkin_opens_at'=>$times[0]['at']->setTime(18,0)->format(DATE_ATOM),
    'checkin_closes_at'=>$times[0]['at']->setTime(23,0)->format(DATE_ATOM)];
 file_put_contents(loyalty_path('events.json'),json_encode($events,JSON_THROW_ON_ERROR));
 chmod(loyalty_path('events.json'),0600);
 check(count(rewards_open_gigs($times[0]['at']))===1,'Eligible show selection failed');
 $counts=[4,2,3,4,3,2];
 foreach ($counts as $i=>$count) {
     $result=loyalty_checkin($rows[0]['member_id'],$times[$i]['id'],$count,$times[$i]['at']);
     check($result['visits_on_card']===$i+1,'Stamp count incorrect');
     check($i===5 || $result['reward']===null,'Premature free ticket issued');
 }
 check($result['reward']['quantity']===3,'Six gigs and 18 paid admissions should yield 3 free tickets');
 check(loyalty_card($rows[0]['member_id'])['current_card_visits']===0,'Completed card should roll over');
 $duplicateBlocked=false;
 try {loyalty_checkin($rows[0]['member_id'],$times[0]['id'],40,$times[0]['at']);}
 catch (DomainException $e) {$duplicateBlocked=true;}
 check($duplicateBlocked,'Duplicate gig check-in must fail');
 $outsideBlocked=false;
 try {loyalty_checkin($rows[1]['member_id'],$times[0]['id'],1,$times[0]['at']->modify('+1 day'));}
 catch (DomainException $e) {$outsideBlocked=true;}
 check($outsideBlocked,'Outside check-in window must fail');
 $excludedBlocked=false;
 try {loyalty_checkin($rows[1]['member_id'],'test-excluded',1,$times[0]['at']);}
 catch (DomainException $e) {$excludedBlocked=true;}
 check($excludedBlocked,'Excluded gig should fail');
 foreach (array_slice($times,0,6) as $event) {
     $solo=loyalty_checkin($rows[1]['member_id'],$event['id'],1,$event['at']);
 }
 check($solo['reward']['quantity']===1,'Six solo visits should earn one ticket');
 $unusual=loyalty_checkin($rows[1]['member_id'],$times[6]['id'],50,$times[6]['at']);
 check($unusual['checkin']['review_flag']===true,'Large claims must be flagged');
 check((fileperms(loyalty_path('ledger.jsonl'))&0777)===0600,'Ledger file permissions');
 check(rewards_consume_signin(str_repeat('b',64),$now)===null,'Invalid sign-in token accepted');
 echo "PASS: Lucky Seven check-ins, group sizes, distinct gigs, reward calculation, duplicate protection, eligibility and review flags\n";

 echo "PASS: deduplication, consent, event window, unverified attendance, file permissions\n";
} finally {foreach (glob($base.'/private/*')?:[] as $file) { if (is_file($file)) unlink($file); } if(is_dir($base.'/private'))rmdir($base.'/private');rmdir($base.'/public');rmdir($base);}
