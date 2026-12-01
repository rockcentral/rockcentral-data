<?php
declare(strict_types=1);
$root=dirname(__DIR__);
$base=sys_get_temp_dir().'/comedian-richard-test-'.bin2hex(random_bytes(6));
mkdir($base,0700,true);mkdir($base.'/cms',0700,true);
$core=getenv('TEST_RICHARD_CORE');$epk=getenv('TEST_RICHARD_EPK_CORE');
if(!$core||!$epk||!is_file($core)||!is_file($epk))throw new RuntimeException('Use tested copies of the original private Richard core and EPK module');
copy($core,$base.'/cms/core.php');copy($epk,$base.'/cms/epk-core.php');
putenv('COMEDIAN_PRIVATE_ROOT='.$base.'/portal');
putenv('COMEDIAN_RICHARD_CORE='.$base.'/cms/core.php');
putenv('COMEDIAN_RICHARD_EPK_CORE='.$base.'/cms/epk-core.php');
require $root.'/richard.php';
function check(bool $v,string $msg):void{if(!$v)throw new RuntimeException('FAILED '.$msg);echo "PASS $msg\n";}
$db=cpRichardDb();
check($db instanceof PDO,'existing Richard CMS opens');
check(cpRichardList('articles')===[],'source CMS starts empty');
cpRichardSave('articles',['title'=>'A test story','body'=>'<p>Hello <strong>Richard</strong></p><script>alert(1)</script>','status'=>'draft']);
$rows=cpRichardList('articles');check(count($rows)===1 && $rows[0]['status']==='draft','news draft saved without changing original');
$article=cpRichardGet('articles',(int)$rows[0]['id']);check(!str_contains($article['body'],'script'),'article HTML sanitised');
cpRichardSave('articles',['id'=>$article['id'],'title'=>'A test story','body'=>'<p>Ready</p>','status'=>'published']);
check(cpRichardGet('articles',(int)$article['id'])['status']==='published','existing news publishes');
cpRichardSave('gigs',['date'=>'2027-03-05','venue'=>'Test Theatre','town'=>'Derby','status'=>'draft']);
check(count(cpRichardList('gigs'))===1,'gig saved via adapter');
cpRichardSave('timeline',['year'=>'1992','title'=>'A career milestone','caption'=>'Test only','status'=>'draft']);
check(count(cpRichardList('timeline'))===1,'timeline draft saved');
try{cpRichardSave('timeline',['id'=>1,'year'=>'1992','title'=>'A milestone','status'=>'published']);throw new RuntimeException('Missing-image timeline publish permitted');}catch(RuntimeException $e){check(str_contains($e->getMessage(),'requires existing image'),'timeline publish requires image');}
$epkdb=cpRichardEpkDb();$profile=epkProfile($epkdb);
check($profile['status']==='draft','press kit starts private');
epkSaveProfile($epkdb,['short_bio'=>'Testing Richard biography','status'=>'published']);
check(epkProfile($epkdb)['status']==='published','press kit saved to existing private CMS database');
echo "ALL RICHARD INTEGRATION TESTS PASSED\n";
