<?php
declare(strict_types=1);
/** Performer-owned public EPK. Preserves the approved static presentation
 * until an editor explicitly publishes the structured press kit in backstage. */
require '/home/sites/33b/7/78a0ecb40e/.comedian-builder/performer-sites/richard-morton/core.php';
require '/home/sites/33b/7/78a0ecb40e/.comedian-builder/performer-sites/richard-morton/epk-core.php';
require_once '/home/sites/33b/7/78a0ecb40e/.comedian-builder/portfolio/contact.php';
header('Content-Type: text/html; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');
$template=file_get_contents(__DIR__.'/index-reference.html');
if($template===false){http_response_code(503);exit('EPK template unavailable');}
$db=siteDB('richard');$profile=epkProfile($db);
$doc=new DOMDocument('1.0','UTF-8');
$oldErrors=libxml_use_internal_errors(true);
$ok=$doc->loadHTML('<?xml encoding="UTF-8"?>'.$template,LIBXML_NONET|LIBXML_NOERROR|LIBXML_NOWARNING);
libxml_clear_errors();libxml_use_internal_errors($oldErrors);
if(!$ok){http_response_code(503);exit('EPK renderer unavailable');}
$xpath=new DOMXPath($doc);
// The public EPK and homepage share one approved contact record, independent of EPK copy status.
cpSeedSites();
$site=cpSite('richard-morton');
if(!$site){http_response_code(503);exit('Site unavailable');}
$contact=cpContactPublic($site);
$booking=$doc->getElementById('booking');
if($booking){
 $heading=$xpath->query('.//h2',$booking)->item(0);
 if($heading && $contact['heading']!=='')$heading->textContent=$contact['heading'];
 $intro=$xpath->query('.//p[1]',$booking)->item(0);
 if($intro)$intro->textContent=$contact['intro'];
 $link=$xpath->query('.//a[contains(@class,"ticket-stub") or contains(@href,"thecomedyclub.co.uk")]',$booking)->item(0);
 if(!$link)$link=$xpath->query('.//span[contains(@class,"ticket")]//a',$booking)->item(0);
 $method=$contact['method'];
 $hasWeb=in_array($method,['website','both'],true) && preg_match('#^https://#i',$contact['booking_url']);
 $hasMail=in_array($method,['email','both'],true) && filter_var($contact['email'],FILTER_VALIDATE_EMAIL);
 if($link){
  if($hasWeb){
   $link->setAttribute('href',$contact['booking_url']);
   $link->textContent=$contact['button_text'];
   $link->setAttribute('target','_blank');
   $link->setAttribute('rel','noopener noreferrer');
  }elseif($hasMail){
   $link->setAttribute('href','mailto:'.$contact['email']);
   $link->textContent='Email bookings';
   $link->removeAttribute('target');
   $link->removeAttribute('rel');
  }
  if($hasWeb&&$hasMail){
   $extra=$doc->createElement('p');
   $secondary=$doc->createElement('a','Or email bookings');
   $secondary->setAttribute('href','mailto:'.$contact['email']);
   $extra->appendChild($secondary);
   $link->parentNode->parentNode->appendChild($extra);
  }
 }
}
if(($profile['status']??'draft')!=='published'){
 $output=$doc->saveHTML();
 echo preg_replace('/^<\\?xml[^>]+>\\s*/','',$output)??$output;
 exit;
}

function epkPublicParagraphs(DOMDocument $doc,DOMNode $into,string $value):void {
 while($into->firstChild)$into->removeChild($into->firstChild);
 foreach(preg_split('/\R\s*\R/u',trim($value))?:[] as $part){
  if(trim($part)==='')continue;
  $paragraph=$doc->createElement('p');$paragraph->appendChild($doc->createTextNode(trim($part)));$into->appendChild($paragraph);
 }
}
foreach(['short'=>'short_bio','medium'=>'medium_bio','long'=>'long_bio'] as $type=>$field){
 $node=$doc->getElementById('bio-'.$type);
 if($node && trim((string)($profile[$field]??''))!=='')epkPublicParagraphs($doc,$node,(string)$profile[$field]);
}
if(trim((string)($profile['credits']??''))!==''){
 $container=$xpath->query('//*[@id="credits"]//*[contains(concat(" ", normalize-space(@class), " "), " credits-grid ")]')->item(0);
 if($container){
  while($container->firstChild)$container->removeChild($container->firstChild);
  $list=$doc->createElement('ul');$list->setAttribute('class','credit-list');
  foreach(preg_split('/\R/u',(string)$profile['credits'])?:[] as $line){
   if(trim($line)==='')continue;
   $li=$doc->createElement('li');$li->appendChild($doc->createTextNode(ltrim(trim($line)," -•")));
   $list->appendChild($li);
  }
  $container->appendChild($list);
 }
}
if(trim((string)($profile['press_quotes']??''))!==''){
 $section=$doc->getElementById('credits');
 if($section){
  $quoteTitle=$doc->createElement('h3','Press quotes');$section->appendChild($quoteTitle);
  foreach(preg_split('/\R/u',(string)$profile['press_quotes'])?:[] as $line){
   if(trim($line)==='')continue;
   $q=$doc->createElement('blockquote');$q->appendChild($doc->createTextNode(trim($line)));$section->appendChild($q);
  }
 }
}
$photos=epkPhotos($db,true);
if($photos){
 $placeholder=$xpath->query('//*[@id="photos"]//*[contains(concat(" ", normalize-space(@class), " "), " photo-placeholder ")]')->item(0);
 if($placeholder){
  $gallery=$doc->createElement('div');$gallery->setAttribute('class','photo-gallery');
  $gallery->setAttribute('style','display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:18px');
  foreach($photos as $photo){
   $id=(int)$photo['id'];$figure=$doc->createElement('figure');
   $figure->setAttribute('style','margin:0');
   $img=$doc->createElement('img');$img->setAttribute('src','photo.php?id='.$id);
   $img->setAttribute('alt',(string)$photo['alt']);$img->setAttribute('loading','lazy');
   $img->setAttribute('style','display:block;width:100%;height:220px;object-fit:contain;background:#141414');
   $figure->appendChild($img);
   $caption=$doc->createElement('figcaption');$caption->appendChild($doc->createTextNode(trim((string)$photo['caption'].' · '.(string)$photo['credit'])));
   $figure->appendChild($caption);
   $link=$doc->createElement('a','Download approved original');
   $link->setAttribute('href','photo.php?id='.$id.'&download=1');$figure->appendChild($link);
   $gallery->appendChild($figure);
  }
  $placeholder->parentNode->replaceChild($gallery,$placeholder);
 }
}
$videoUrl=trim((string)(preg_split('/\R/u',(string)($profile['video_urls']??''))[0]??''));
if($videoUrl!==''&&safeUrl($videoUrl)!==''){
 $host=strtolower((string)parse_url($videoUrl,PHP_URL_HOST));
 $id='';
 if(in_array($host,['youtube.com','www.youtube.com','m.youtube.com'],true)){
  parse_str((string)parse_url($videoUrl,PHP_URL_QUERY),$query);
  $id=(string)($query['v']??'');
 }elseif($host==='youtu.be')$id=ltrim((string)parse_url($videoUrl,PHP_URL_PATH),'/');
 if(preg_match('/^[A-Za-z0-9_-]{11}$/D',$id)){
  $frame=$xpath->query('//*[@id="performance"]//iframe')->item(0);
  if($frame)$frame->setAttribute('src','https://www.youtube-nocookie.com/embed/'.$id);
 }
}
$output=$doc->saveHTML();
$output=preg_replace('/^<\?xml[^>]+>\s*/','',$output)??$output;
$output=str_replace('richard-morton-bios.txt','bios.txt.php',$output);
$output=str_replace('These are provisional press biographies and should be approved by Richard before public launch.','These are Richard’s current published press biographies.',$output);
echo $output;
