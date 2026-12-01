<?php
declare(strict_types=1);
$tmp=sys_get_temp_dir().'/cp-homepage-inline-'.bin2hex(random_bytes(8));mkdir($tmp,0700,true);putenv('COMEDIAN_PRIVATE_ROOT='.$tmp);
require __DIR__.'/../feature-pages.php';
function cpFormToken():string{return '<input type="hidden" name="csrf" value="test">';}
function cpField(string $label,string $name,string $value='',string $type='text',bool $required=false):string {
 return '<label>'.cpEscape($label).'<input type="'.cpEscape($type).'" name="'.cpEscape($name).'" value="'.cpEscape($value).'"></label>';
}
function cpArea(string $label,string $name,string $value='',int $rows=4):string{return '<textarea name="'.cpEscape($name).'">'.cpEscape($value).'</textarea>';}
cpSeedSites();$site=cpSite('richard-morton');$html=cpSectionRows($site,cpFeatureSettings($site));
function checkHome(bool $yes,string $message):void{if(!$yes)throw new RuntimeException($message);echo 'PASS '.$message."\n";}
checkHome(substr_count($html,'class="homepage-section-card')===8,'eight section cards rendered');
checkHome(str_contains($html,'form="homepage-layout-form"'),'layout controls associated with dedicated form');
checkHome(str_contains($html,'data-section-content="about"')&&str_contains($html,'data-section-content="video"')&&str_contains($html,'data-section-content="testimonials"'),'standard editors embedded');
checkHome(str_contains($html,'class="homepage-contact-form"'),'contact editor embedded');
checkHome(str_contains($html,'/backstage/gigs/?site='),'gig editor linked without duplication');
checkHome(str_contains($html,'/backstage/content/?site='),'specialist news editor linked without duplication');
checkHome(str_contains($html,'Also moves: Music &amp; Radio'),'bespoke section companion made explicit');
checkHome(substr_count($html,'<form ')===4,'exactly four independent content forms');
$dom=new DOMDocument();libxml_use_internal_errors(true);$dom->loadHTML('<html><body>'.$html.'</body></html>');libxml_clear_errors();
foreach($dom->getElementsByTagName('form') as $f)checkHome($f->getElementsByTagName('form')->length===0,'no nested section forms');
echo "ALL HOMEPAGE INLINE TESTS PASSED\n";
