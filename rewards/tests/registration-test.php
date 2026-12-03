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
 register_member('Dave','Smith','one@example.invalid',false,$now);
 register_member('Dave','Jones','one@example.invalid',true,$now);
 register_member('Dave','Jones','two@example.invalid',true,$now);
 $rows=array_map(fn($l)=>json_decode($l,true,512,JSON_THROW_ON_ERROR),file(rewards_store(),FILE_IGNORE_NEW_LINES));
 check(count($rows)===2,'Email deduplication failed');
 check($rows[0]['first_name']==='Dave' && $rows[0]['last_name']==='Smith'
     && $rows[1]['first_name']==='Dave' && $rows[1]['last_name']==='Jones',
     'Two members with the same first name must retain their distinct surnames');
 check($rows[0]['last_name']==='Smith','Duplicate signup must not overwrite surname');
 check($rows[0]['marketing_opt_in']===false,'Duplicate consent overwritten');
 check($rows[1]['marketing_opt_in']===true,'Consent missing');
 check($rows[0]['event_candidate']==='belper-2026-12-03' && !$rows[0]['attendance_verified'],'Candidate attribution failed');
 check(event_candidate(new DateTimeImmutable('2026-12-04 00:00:00',new DateTimeZone('Europe/London')))===null,'Window boundary failed');
 check((fileperms(rewards_store())&0777)===0600,'File permissions incorrect');

 // Records created before surname collection must continue to sign in and use their pass.
 $legacyRow=$rows[0];
 unset($legacyRow['last_name']);
 $allRows=[$legacyRow,$rows[1]];
 file_put_contents(rewards_store(),implode("\n",array_map(
     static fn(array $item): string => json_encode($item,JSON_THROW_ON_ERROR),
     $allRows
 ))."\n");
 chmod(rewards_store(),0600);
 $legacyMember=rewards_member_by_id($legacyRow['member_id']);
 check($legacyMember !== null && $legacyMember['first_name']==='Dave'
     && !isset($legacyMember['last_name']),
     'An existing member record without surname must remain usable');

 // Lucky Seven backend: no staff confirmation, no account per guest.
 $events=[];
 $times=[];
 for ($i=0;$i<13;$i++) {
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
 check(rewards_should_show_checkin(false,rewards_open_gigs($times[0]['at'])),
     'Permanent venue QR must offer check-in whenever an eligible gig is open');
 check(!rewards_should_show_checkin(false,[]),
     'Outside gigs the QR must not show a check-in form');
 check(rewards_should_show_checkin(true,[]),
     'Legacy check-in link must still retain its check-in context');

 $counts=[4,2,3,4,3,2];
 foreach ($counts as $i=>$count) {
     $result=loyalty_checkin($rows[0]['member_id'],$times[$i]['id'],$count,$times[$i]['at']);
     check($result['visits_on_card']===$i+1,'Stamp count incorrect');
     check($i===5 || $result['reward']===null,'Premature free ticket issued');
 }
 check($result['reward']['quantity']===3,'Six gigs and 18 paid admissions should yield 3 free tickets');
 $complete=loyalty_card($rows[0]['member_id']);
 check($complete['current_card_visits']===6,'Sixth check-in must keep all six stamps visible');
 check($complete['current_card_paid_admissions']===18,'Completed pass must retain its paid admission count');
 check(count($complete['current_card'])===6 && $complete['current_card'][0]['paid_admissions']===4
     && $complete['current_card'][5]['paid_admissions']===2,'Completed pass must show the six actual visits');
 check(count($complete['rewards_issued'])===1 && $complete['rewards_issued'][0]['quantity']===3,
     'Completion must issue three free tickets exactly once');
 check(count($complete['rewards_pending'])===1,'Completed reward must be available to redeem');

 // A completed card cannot reset just because the seventh gig has arrived.
 $blockedPending=false;
 try {loyalty_checkin($rows[0]['member_id'],$times[6]['id'],1,$times[6]['at']);}
 catch (DomainException $e) {$blockedPending=str_contains($e->getMessage(),'redeem');}
 check($blockedPending,'Must redeem the previous award before starting another stamp');

 $wrongOwnerBlocked=false;
 try {loyalty_redeem_reward($rows[1]['member_id'],$result['reward']['id'],$times[6]['at']);}
 catch (DomainException $e) {$wrongOwnerBlocked=true;}
 check($wrongOwnerBlocked,'A member must not redeem another member\'s reward');

 $redeemed=loyalty_redeem_reward($rows[0]['member_id'],$result['reward']['id'],$times[6]['at']);
 $cleared=loyalty_card($rows[0]['member_id']);
 check($redeemed['quantity']===3,'Redeeming must preserve the correct number of tickets');
 check($cleared['current_card_visits']===0 && $cleared['current_card_paid_admissions']===0
     && !$cleared['rewards_pending'] && count($cleared['rewards_redeemed'])===1,
     'A genuine redemption must reset the pass to zero and retain audit history');
 check($cleared['total_visits']===6,'Redeeming tickets must not secretly add a check-in');
 $doubleBlocked=false;
 try {loyalty_redeem_reward($rows[0]['member_id'],$result['reward']['id'],$times[6]['at']);}
 catch (DomainException $e) {$doubleBlocked=true;}
 check($doubleBlocked,'A redeemed reward must never be redeemed twice');

 $firstOfNext=loyalty_checkin($rows[0]['member_id'],$times[6]['id'],2,$times[6]['at']);
 $nextPass=loyalty_card($rows[0]['member_id']);
 check($firstOfNext['reward']===null && $firstOfNext['visits_on_card']===1,
     'Seventh check-in must begin the next pass, not issue more tickets');
 check($nextPass['current_card_visits']===1 && $nextPass['current_card_paid_admissions']===2
     && count($nextPass['current_card'])===1
     && $nextPass['current_card'][0]['id']===$firstOfNext['checkin']['id'],
     'Seventh check-in must display one new completed stamp');
 check(count($nextPass['rewards_issued'])===1,
     'Starting a second pass must preserve the previous free-ticket award');

 for ($i=7;$i<12;$i++) {
     $secondCycleResult=loyalty_checkin($rows[0]['member_id'],$times[$i]['id'],1,$times[$i]['at']);
 }
 $secondComplete=loyalty_card($rows[0]['member_id']);
 check($secondCycleResult['reward']['quantity']===1,'Second six-gig pass must issue one more free ticket');
 check($secondComplete['current_card_visits']===6 && $secondComplete['current_card_paid_admissions']===7,
     'Twelfth check-in must retain the completed second pass');
 check(count($secondComplete['rewards_issued'])===2 && count($secondComplete['rewards_pending'])===1,
     'Each completed pass must issue its own reward without losing the first');
 $secondRedeemed=loyalty_redeem_reward($rows[0]['member_id'],$secondCycleResult['reward']['id'],$times[12]['at']);
 check($secondRedeemed['quantity']===1,'Second reward redemption quantity wrong');
 check(loyalty_card($rows[0]['member_id'])['current_card_visits']===0,
     'Second redemption must reset the next pass to zero');

 $nextAgain=loyalty_checkin($rows[0]['member_id'],$times[12]['id'],3,$times[12]['at']);
 $thirdPass=loyalty_card($rows[0]['member_id']);
 check($nextAgain['reward']===null && $thirdPass['current_card_visits']===1
     && $thirdPass['current_card_paid_admissions']===3 && count($thirdPass['rewards_issued'])===2,
     'Thirteenth gig must start with one stamp and keep both prior rewards');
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
 loyalty_redeem_reward($rows[1]['member_id'],$solo['reward']['id'],$times[6]['at']);
 $unusual=loyalty_checkin($rows[1]['member_id'],$times[6]['id'],50,$times[6]['at']);
 check($unusual['checkin']['review_flag']===true,'Large claims must be flagged');
 check((fileperms(loyalty_path('ledger.jsonl'))&0777)===0600,'Ledger file permissions');
 // New registrations at an open gig get their first stamp immediately, once per member/event.
 $firstSignup=rewards_register_and_stamp('First','Visit','firstvisit@example.invalid',false,
     $times[0]['id'],3,$times[0]['at']);
 check($firstSignup['created']===true && $firstSignup['stamped']===true,
     'New gig-time signup must award the first stamp');
 $firstMember=rewards_member_by_email('firstvisit@example.invalid');
 check($firstMember!==null && $firstMember['event_candidate']===$times[0]['id'],
     'First stamp should preserve the real eligible event');
 $firstCard=loyalty_card($firstMember['member_id']);
 check($firstCard['current_card_visits']===1 && $firstCard['current_card_paid_admissions']===3,
     'Signup must stamp once with the declared paid ticket count');
 $duplicateSignup=rewards_register_and_stamp('First','Visit','firstvisit@example.invalid',true,
     $times[0]['id'],99,$times[0]['at']);
 check($duplicateSignup['created']===false && $duplicateSignup['stamped']===false
     && loyalty_card($firstMember['member_id'])['current_card_paid_admissions']===3,
     'Repeated registration must neither re-stamp nor inflate group count');
 $offNight=rewards_register_and_stamp('Away','Visitor','offnight@example.invalid',false,
     null,1,$times[0]['at']->modify('-1 day'));
 $offMember=rewards_member_by_email('offnight@example.invalid');
 check($offNight['created']===true && !$offNight['stamped']
     && loyalty_card($offMember['member_id'])['total_visits']===0,
     'Signups outside the gig window must not receive stamps');
 $rejected=false;
 try {rewards_register_and_stamp('No','Gig','nogig@example.invalid',false,
     'test-excluded',1,$times[0]['at']);} catch(DomainException $e) {$rejected=true;}
 check($rejected && rewards_member_by_email('nogig@example.invalid')===null,
     'Ineligible event cannot generate a registration stamp');
 // A security scanner may GET a sign-in link; this must not consume the token.
 $token=str_repeat('a',64);$hash=hash('sha256',$token);$issued=$now->getTimestamp();
 rewards_auth_log(static function($fh,$rows) use ($firstMember,$hash,$issued): void {
     rewards_append_locked($fh,['kind'=>'issued','member_id'=>$firstMember['member_id'],
         'hash'=>$hash,'issued_at'=>$issued,'expires_at'=>$issued+1200]);
 });
 check(rewards_signin_link_valid($token,$now),'New sign-in link must be valid');
 check(rewards_signin_link_valid($token,$now),'Repeated GET preview must not consume link');
 check(rewards_consume_signin($token,$now)===$firstMember['member_id'],'POST should consume once');
 check(!rewards_signin_link_valid($token,$now) && rewards_consume_signin($token,$now)===null,
     'Consumed sign-in link must not be reusable');

 check(rewards_consume_signin(str_repeat('b',64),$now)===null,'Invalid sign-in token accepted');
 echo "PASS: Reward Pass six-stamp hold, one-time witnessed redemption, zero reset, rollover, reward history, group visits, duplicate protection and eligibility\n";

 echo "PASS: deduplication, consent, event window, unverified attendance, file permissions\n";
} finally {foreach (glob($base.'/private/*')?:[] as $file) { if (is_file($file)) unlink($file); } if(is_dir($base.'/private'))rmdir($base.'/private');rmdir($base.'/public');rmdir($base);}
