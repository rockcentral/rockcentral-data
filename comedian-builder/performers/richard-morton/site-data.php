<?php
declare(strict_types=1);
/** Shared public content adapter for Richard's independent /performers site. */
require '/home/sites/33b/7/78a0ecb40e/.comedian-builder/performer-sites/richard-morton/core.php';
require_once '/home/sites/33b/7/78a0ecb40e/.comedian-builder/portfolio/site-features.php';
require_once '/home/sites/33b/7/78a0ecb40e/.comedian-builder/portfolio/contact.php';
require_once '/home/sites/33b/7/78a0ecb40e/.comedian-builder/portfolio/standard-sections.php';
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');
cpSeedSites();
$site=cpSite('richard-morton');
if(!$site){http_response_code(503);exit('{}');}
$settings=cpFeatureSettings($site);
$home=$settings['published'];
$legacy=siteSections('richard');
$legacy['hero']=(bool)($home['hero']??true);
$legacy['about']=(bool)($home['about']??true);
$legacy['contact']=(bool)($home['contact']??true);
$legacy['watch']=(bool)($home['video']??true);
$legacy['reviews']=(bool)($home['testimonials']??true);
$legacy['news']=(bool)($home['news']??false);
$legacy['gigs']=(bool)($home['gigs']??false);
$legacy['timeline']=(bool)($home['timeline']??false);
$legacy['music']=(bool)($home['music']??$legacy['music']??true);
$homeGigs=cpPublicManualGigs($site,'home',true);
$homePrefs=$settings['gig_prefs']['home']??['limit'=>5,'show_more'=>false];
$gigs=array_map(static fn($g)=>[
 'date'=>$g['gig_date'],'time'=>$g['start_time'],'venue'=>$g['venue'],
 'town'=>$g['town'],'ticket_url'=>$g['ticket_url']
],$homeGigs['shown']);
echo json_encode([
 'sections'=>$legacy,
 'layoutOrder'=>array_keys($home),
 'sectionStyles'=>array_reduce(array_keys(CP_SECTIONS),static function($all,$key)use($site){$all[$key]=cpSectionStyle($site['id'],$key);return $all;},[]),
 'contact'=>cpContactPublic($site),
 'standardContent'=>array_reduce(array_keys(CP_EDITABLE_SECTIONS),static function($all,$key)use($site){$all[$key]=cpStandardSectionPublic($site,$key);return $all;},[]),
 'quotesVisible'=>cpQuoteDisplayLimit($site),
 'articles'=>$legacy['news']?publicArticles('richard',3):[],
 'gigs'=>$legacy['gigs']?$gigs:[],
 'gigLimit'=>$homePrefs['limit'],
 'moreGigs'=>!empty($homePrefs['show_more']) && $homePrefs['limit']!=='all',
 'showAllGigsLink'=>true,
 'timeline'=>$legacy['timeline']?publicTimeline('richard',80):[]
],JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
