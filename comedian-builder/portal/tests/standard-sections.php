<?php
declare(strict_types=1);
$tmp=sys_get_temp_dir().'/cp-standard-test-'.bin2hex(random_bytes(8));mkdir($tmp,0700,true);putenv('COMEDIAN_PRIVATE_ROOT='.$tmp);
require dirname(__DIR__).'/standard-sections.php';cpSeedSites();
$r=cpSite('richard-morton');$other=cpSite('kevin-daniel');
function testStandard(bool $yes,string $name):void{if(!$yes)throw new RuntimeException($name);echo "PASS ".$name."\n";}
$about=['title'=>'A bit about me','body'=>'<p>Work <strong>properly</strong><script>alert(1)</script><a href="javascript:alert(1)" onclick="alert(1)">link</a></p>'];
cpStandardSectionSave($r,'about',$about,'draft');
testStandard(cpStandardSectionPublic($r,'about')===null,'legacy public content remains until first publish');
$draft=cpStandardSection($r,'about')['draft']['body'];
testStandard(!str_contains($draft,'script')&&!str_contains($draft,'onclick')&&!str_contains($draft,'javascript:'),'unsafe about HTML stripped');
cpStandardSectionSave($r,'about',$about,'publish');
testStandard(str_contains(cpStandardSectionPublic($r,'about')['body'],'<strong>properly</strong>'),'approved rich text renders');
testStandard(cpStandardSectionPublic($other,'about')===null,'standard content tenant isolated');
testStandard(cpVideoId('https://www.youtube.com/watch?v=68TRpArZ27I')==='68TRpArZ27I','YouTube watch URL parsed');
testStandard(cpVideoId('https://www.youtube-nocookie.com/embed/68TRpArZ27I')==='68TRpArZ27I','YouTube embed URL parsed');
try{cpStandardSectionSave($r,'video',['title'=>'Watch me','video_url'=>'https://example.org/abc'],'publish');throw new RuntimeException('unsafe embed accepted');}
catch(RuntimeException $e){if($e->getMessage()==='unsafe embed accepted')throw $e;}
testStandard(cpStandardSectionPublic($r,'video')===null,'unsupported embed blocked');
cpStandardSectionSave($r,'video',['title'=>'Watch me','video_url'=>'https://www.youtube.com/watch?v=68TRpArZ27I','channel_url'=>'https://www.youtube.com/@example','channel_label'=>'My channel'],'publish');
testStandard(cpStandardSectionPublic($r,'video')['video_id']==='68TRpArZ27I','published video id available to renderer');
$q=['title'=>'What people say','quotes'=>[['quote'=>'First quote','source'=>'Paper A','published'=>1],['quote'=>'Second quote','source'=>'Paper B','published'=>0]]];
cpStandardSectionSave($r,'testimonials',$q,'publish');
testStandard(count(cpStandardSectionPublic($r,'testimonials')['quotes'])===1,'unpublished testimonial omitted');
testStandard(cpQuoteDisplayLimit($r)===3,'initial quote limit 3');
cpSaveQuoteDisplayLimit($r,5);testStandard(cpQuoteDisplayLimit($r)===5,'designer visible quotes saved');
try{cpSaveQuoteDisplayLimit($r,11);throw new RuntimeException('invalid limit accepted');}catch(RuntimeException $e){if($e->getMessage()==='invalid limit accepted')throw $e;}
echo "ALL STANDARD SECTION TESTS PASSED\n";
