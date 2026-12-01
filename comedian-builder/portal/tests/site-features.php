<?php
declare(strict_types=1);
$root=dirname(__DIR__);
$tmp=sys_get_temp_dir().'/comedian-features-test-'.bin2hex(random_bytes(8));
mkdir($tmp,0700,true);
putenv('COMEDIAN_PRIVATE_ROOT='.$tmp);
require_once $root.'/site-features.php';
function t(bool $passed,string $name):void{if(!$passed)throw new RuntimeException($name);echo "PASS $name\n";}
cpSeedSites();
$richard=cpSite('richard-morton');$kevin=cpSite('kevin-daniel');$dawn=cpSite('dawn-bailey');
t(count(cpFeatureSettings($richard)['allowed'])===8,'Richard bespoke timeline allowed');
t(!in_array('timeline',cpFeatureSettings($kevin)['allowed'],true),'other site does not receive bespoke timeline');
$order=array_keys(CP_SECTIONS);
$reordered=array_reverse($order);
$input=['order'=>$reordered,'enabled'=>['hero'=>1,'about'=>1,'timeline'=>1]];
cpSaveLayout($richard,$input,'save');
$s=cpFeatureSettings($richard);
t(array_keys($s['draft'])===$reordered,'section order saved in draft');
t($s['published']['gigs']===true,'draft does not mutate approved configuration');
cpSaveLayout($richard,$input,'publish');
t(array_keys(cpFeatureSettings($richard)['published'])===$reordered,'approved order saved');
t(cpFeatureSettings($richard)['published']['timeline']===true,'bespoke section enable stored');
try{cpSaveAvailable($dawn,['allowed'=>['timeline'=>1]]);throw new RuntimeException('enabled unsupported timeline');}catch(RuntimeException $e){t(str_contains($e->getMessage(),'unavailable'),'bespoke timeline restricted');}
try{cpSaveLayout($richard,['order'=>array_fill(0,8,'hero')],'save');throw new RuntimeException('accepted duplicate');}catch(RuntimeException $e){t(str_contains($e->getMessage(),'Invalid section order'),'duplicate section IDs rejected');}
try{cpValidateGig(['gig_date'=>'2027-02-30','venue'=>'Test']);throw new RuntimeException('bad date accepted');}catch(RuntimeException $e){t(str_contains($e->getMessage(),'valid date'),'invalid gig date rejected');}
$id=cpSaveGig($richard,['gig_date'=>'2027-03-05','venue'=>'Belper Rugby Club','town'=>'Belper','status'=>'published']);
t((cpGigGet($richard['id'],$id)['status']??'')==='published','manual gig added');
t(cpGigGet($kevin['id'],$id)===null,'cross-tenant gig cannot be fetched');
t(count(cpPossibleGigDuplicates($richard['id'],'2027-03-05','BELPER RUGBY CLUB'))===1,'duplicate gig candidate detected');
cpSaveGig($richard,['gig_date'=>'2027-03-05','venue'=>'Belper Rugby Club','status'=>'draft'],$id);
t(count(cpPublicManualGigs($richard)['shown'])===0,'draft gig hidden from published feed');
$second=cpSaveGig($richard,['gig_date'=>'2099-03-05','venue'=>'Future gig','status'=>'published']);
t(count(cpPublicManualGigs($richard)['shown'])===1,'published future gig available');
t(count(cpPublicManualGigs($kevin)['shown'])===0,'other tenant gigs isolated');
cpGigPrefsSave($richard,['home'=>['hide_past'=>1,'limit'=>'5'],'page'=>['hide_past'=>1,'limit'=>'all','show_more'=>1]]);
t(cpFeatureSettings($richard)['gig_prefs']['page']['show_more']===false,'show more disabled when all gigs visible');
t(cpFeatureSettings($richard)['gig_prefs']['home']['limit']===5,'homepage limit independent');
cpSaveSectionStyle($richard,['section_key'=>'gigs','background'=>'#ff0099','text_colour'=>'#00ff00','accent'=>'#2200ff']);
t(cpSectionStyle($richard['id'],'gigs')['background']==='#ff0099','designer per-section background stored');
t(cpSectionStyle($kevin['id'],'gigs')['background']==='','section appearance is isolated by tenant');
try{cpSaveSectionStyle($richard,['section_key'=>'gigs','background'=>'red;position:absolute']);throw new RuntimeException('unsafe CSS colour accepted');}catch(RuntimeException $e){t(str_contains($e->getMessage(),'six-digit hex'),'unsafe style values rejected');}
try{cpSaveSectionStyle($kevin,['section_key'=>'timeline','background'=>'#ffffff']);throw new RuntimeException('bespoke style accepted for unavailable feature');}catch(RuntimeException $e){t(str_contains($e->getMessage(),'not available'),'cannot style unavailable section');}
echo "ALL PORTFOLIO FEATURE TESTS PASSED\n";
