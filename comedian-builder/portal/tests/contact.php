<?php
declare(strict_types=1);
$tmp=sys_get_temp_dir().'/cp-contact-test-'.bin2hex(random_bytes(8));mkdir($tmp,0700,true);
putenv('COMEDIAN_PRIVATE_ROOT='.$tmp);
require dirname(__DIR__).'/contact.php';
cpSeedSites();
$richard=cpSite('richard-morton');$kevin=cpSite('kevin-daniel');
function checkContact(bool $condition,string $label):void{if(!$condition)throw new RuntimeException($label);echo "PASS ".$label."\n";}
$before=cpContactPublic($richard);
checkContact($before['booking_url']==='https://thecomedyclub.co.uk/comedians/richard-morton','existing booking URL preserved on initialise');
checkContact($before['method']==='website','website default used');
$hiddenContact=$before;$hiddenContact['email']='private-archive@example.com';
cpContactSave($richard,$hiddenContact,'publish');
checkContact(cpContactPublic($richard)['email']==='','unused email never appears in public feed');
checkContact(cpContactSettings($richard)['published']['email']==='private-archive@example.com','previous contact details preserved privately');
$values=$before;
$values['heading']='New bookings';
$values['method']='email';$values['email']='bookings@example.com';
cpContactSave($richard,$values,'draft');
checkContact(cpContactSettings($richard)['draft']['heading']==='New bookings','draft recorded');
checkContact(cpContactPublic($richard)['heading']==='Get in touch','draft does not change published contact');
cpContactSave($richard,$values,'publish');
checkContact(cpContactPublic($richard)['heading']==='New bookings','publish updates public contact');
checkContact(cpContactPublic($kevin)['heading']==='Contact & bookings','other tenant data unaffected');
foreach([
 ['heading'=>'No website','intro'=>'','method'=>'website','button_text'=>'Book now','booking_url'=>'javascript:alert(1)','email'=>''],
 ['heading'=>'No email','intro'=>'','method'=>'email','button_text'=>'','booking_url'=>'','email'=>'bad'],
 ['heading'=>'Both missing email','intro'=>'','method'=>'both','button_text'=>'Book now','booking_url'=>'https://example.com','email'=>''],
 ] as $bad){
 try{cpContactSave($richard,$bad,'publish');throw new RuntimeException('unsafe contact was accepted');}
 catch(RuntimeException $e){if($e->getMessage()==='unsafe contact was accepted')throw $e;}
}
checkContact(cpContactPublic($richard)['heading']==='New bookings','invalid changes cannot damage published contact');
$partial=['heading'=>'Call me','intro'=>'Still collecting details','method'=>'email','email'=>'','button_text'=>'','booking_url'=>''];
cpContactSave($richard,$partial,'draft');
checkContact(cpContactSettings($richard)['draft']['heading']==='Call me','unfinished contact can be saved privately');
checkContact(cpContactPublic($richard)['heading']==='New bookings','unfinished draft never becomes public');
echo "ALL CONTACT TESTS PASSED\n";
