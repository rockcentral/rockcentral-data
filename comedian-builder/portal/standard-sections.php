<?php
declare(strict_types=1);
/** Reusable standard section content, independent of design and bespoke page sections. */
require_once __DIR__.'/site-features.php';
const CP_EDITABLE_SECTIONS=['about'=>'About me','video'=>'Videos','testimonials'=>'Quotes & testimonials'];
function cpSectionContentDb():PDO {
 $db=cpDb();
 $db->exec("CREATE TABLE IF NOT EXISTS site_standard_sections (
 site_id TEXT NOT NULL REFERENCES sites(id), section_key TEXT NOT NULL,
 draft_json TEXT NOT NULL, published_json TEXT NOT NULL, is_active INTEGER NOT NULL DEFAULT 0,
 updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY(site_id,section_key))");
 return $db;
}
function cpSectionCleanHtml(string $html):string {
 if(mb_strlen($html)>12000)throw new RuntimeException('Biography is too long.');
 $dom=new DOMDocument('1.0','UTF-8');$previous=libxml_use_internal_errors(true);
 $dom->loadHTML('<html><body><div id="content-root">'.$html.'</div></body></html>',LIBXML_NONET|LIBXML_NOERROR|LIBXML_NOWARNING);
 libxml_clear_errors();libxml_use_internal_errors($previous);
 $root=$dom->getElementById('content-root');if(!$root)return '';
 $allowed=['p','br','strong','b','em','i','ul','ol','li','a'];
 $safe=new DOMDocument('1.0','UTF-8');$holder=$safe->createElement('div');$safe->appendChild($holder);
 $copy=function(DOMNode $src,DOMNode $dst)use(&$copy,$safe,$allowed):void {
  if($src instanceof DOMText){$dst->appendChild($safe->createTextNode($src->nodeValue??''));return;}
  if(!($src instanceof DOMElement))return;
  $tag=strtolower($src->tagName);
  if(in_array($tag,['script','style','iframe','object','svg','form','img','input','video','audio'],true))return;
  if(!in_array($tag,$allowed,true)){foreach($src->childNodes as $child)$copy($child,$dst);return;}
  $element=$safe->createElement($tag);
  if($tag==='a'){
   $href=trim($src->getAttribute('href'));
   if(filter_var($href,FILTER_VALIDATE_URL) && strtolower((string)parse_url($href,PHP_URL_SCHEME))==='https'){
    $element->setAttribute('href',$href);$element->setAttribute('target','_blank');$element->setAttribute('rel','noopener noreferrer');
   }
  }
  foreach($src->childNodes as $child)$copy($child,$element);
  $dst->appendChild($element);
 };
 foreach($root->childNodes as $child)$copy($child,$holder);
 $out='';foreach($holder->childNodes as $child)$out.=$safe->saveHTML($child);
 return trim($out);
}
function cpVideoId(string $raw):string {
 $url=trim($raw);
 if(!filter_var($url,FILTER_VALIDATE_URL) || strtolower((string)parse_url($url,PHP_URL_SCHEME))!=='https')throw new RuntimeException('Use a valid HTTPS YouTube video URL.');
 $host=strtolower((string)parse_url($url,PHP_URL_HOST));$path=(string)parse_url($url,PHP_URL_PATH);
 if(in_array($host,['youtube.com','www.youtube.com','m.youtube.com','youtube-nocookie.com','www.youtube-nocookie.com'],true)){
  parse_str((string)parse_url($url,PHP_URL_QUERY),$query);
  $id=($query['v']??'');
  if(str_starts_with($path,'/embed/')||str_starts_with($path,'/shorts/'))$id=explode('/',$path)[2]??'';
 }elseif($host==='youtu.be')$id=trim($path,'/');
 else throw new RuntimeException('Featured videos currently support YouTube.');
 if(!preg_match('/^[A-Za-z0-9_-]{11}$/D',(string)$id))throw new RuntimeException('The YouTube video link is invalid.');
 return (string)$id;
}
function cpInitialSection(array $site,string $key):array {
 $defaults=['about'=>['title'=>'About me','body'=>''],
  'video'=>['title'=>'Watch me','video_url'=>'','channel_url'=>'','channel_label'=>'Watch more videos'],
  'testimonials'=>['title'=>'What people say','quotes'=>[]]];
 $initial=$defaults[$key];
 if(($site['slug']??'')!=='richard-morton')return $initial;
 $path='/home/sites/33b/7/78a0ecb40e/public_html/performers/richard-morton/index.html';
 if(!is_file($path))return $initial;
 $dom=new DOMDocument('1.0','UTF-8');$previous=libxml_use_internal_errors(true);
 $dom->loadHTML(file_get_contents($path),LIBXML_NONET|LIBXML_NOERROR|LIBXML_NOWARNING);
 libxml_clear_errors();libxml_use_internal_errors($previous);
 $xp=new DOMXPath($dom);
 $node=static fn(string $query)=>$xp->query($query)->item(0);
 if($key==='about'){
  $title=$node('//*[@id="about-title"]');
  if($title)$initial['title']=trim($title->textContent);
  $bodyNodes=$xp->query('//*[@id="about"]//*[contains(concat(" ",normalize-space(@class)," ")," about-text ")]//*[self::p or self::ul]');
  $html='';
  foreach($bodyNodes as $child){
   if($child->parentNode && $child->parentNode->nodeName==='p')continue;
   $html.=$dom->saveHTML($child);
  }
  if($html!=='')$initial['body']=cpSectionCleanHtml($html);
 }
 if($key==='video'){
  $title=$node('//*[@id="watch-title"]');if($title)$initial['title']=trim($title->textContent);
  $frame=$node('//*[@id="watch"]//iframe');
  if($frame){
   $src=$frame->getAttribute('src');
   try{$initial['video_url']='https://www.youtube.com/watch?v='.cpVideoId($src);}catch(Throwable $e){}
  }
  $link=$node('//*[@id="watch"]//a[contains(@href,"youtube.com/@")]');
  if($link){$initial['channel_url']=$link->getAttribute('href');$initial['channel_label']=trim($link->textContent);}
 }
 if($key==='testimonials'){
  $title=$node('//*[@id="reviews-title"]');if($title)$initial['title']=trim($title->textContent);
  $entries=$xp->query('//*[@id="reviews"]//blockquote');
  foreach($entries as $entry){
   $source=$xp->query('following-sibling::cite[1]',$entry)->item(0);
   if(!$source)$source=$xp->query('.//cite',$entry)->item(0);
   $quote=trim($entry->textContent);$quote=trim($quote," \t\n\r\0\x0B“”\"");
   if($quote!=='')$initial['quotes'][]=['quote'=>$quote,'source'=>$source?trim($source->textContent):'','published'=>true];
  }
 }
 return $initial;
}
function cpStandardSection(array $site,string $key):array {
 if(!isset(CP_EDITABLE_SECTIONS[$key]))throw new RuntimeException('Unknown standard section.');
 $db=cpSectionContentDb();
 $q=$db->prepare('SELECT * FROM site_standard_sections WHERE site_id=? AND section_key=?');
 $q->execute([$site['id'],$key]);$row=$q->fetch();
 if(!$row){
  $initial=cpInitialSection($site,$key);$json=json_encode($initial,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);
  $db->prepare('INSERT OR IGNORE INTO site_standard_sections(site_id,section_key,draft_json,published_json) VALUES(?,?,?,?)')
    ->execute([$site['id'],$key,$json,$json]);
  $q->execute([$site['id'],$key]);$row=$q->fetch();
 }
 return ['draft'=>json_decode($row['draft_json'],true,512,JSON_THROW_ON_ERROR),
 'published'=>json_decode($row['published_json'],true,512,JSON_THROW_ON_ERROR),'active'=>(bool)$row['is_active']];
}
function cpStandardSectionValidate(string $key,array $input):array {
 if(!isset(CP_EDITABLE_SECTIONS[$key]))throw new RuntimeException('Unknown section.');
 $title=trim((string)($input['title']??''));
 if($title===''||mb_strlen($title)>100)throw new RuntimeException('Enter a section title of up to 100 characters.');
 if($key==='about')return ['title'=>$title,'body'=>cpSectionCleanHtml((string)($input['body']??''))];
 if($key==='video'){
  $url=trim((string)($input['video_url']??''));$channel=trim((string)($input['channel_url']??''));
  if($url!=='')cpVideoId($url);
  if($channel!=='' && (!filter_var($channel,FILTER_VALIDATE_URL)||strtolower((string)parse_url($channel,PHP_URL_SCHEME))!=='https'))throw new RuntimeException('Enter a valid HTTPS channel link.');
  $label=trim((string)($input['channel_label']??''));
  if(mb_strlen($label)>100)throw new RuntimeException('Channel button text is too long.');
  return ['title'=>$title,'video_url'=>$url,'channel_url'=>$channel,'channel_label'=>$label];
 }
 $raw=$input['quotes']??[];
 if(!is_array($raw)||count($raw)>200)throw new RuntimeException('Too many quotations in a single save.');
 $quotes=[];
 foreach($raw as $item){
  if(!is_array($item))throw new RuntimeException('Invalid quotation.');
  $quote=trim((string)($item['quote']??''));$source=trim((string)($item['source']??''));
  if($quote===''&&$source==='')continue;
  if(mb_strlen($quote)>850||mb_strlen($source)>180)throw new RuntimeException('A quotation or source is too long.');
  if($quote===''||$source==='')throw new RuntimeException('Each quote needs the quote and its source.');
  $quotes[]=['quote'=>$quote,'source'=>$source,'published'=>!empty($item['published'])];
 }
 return ['title'=>$title,'quotes'=>$quotes];
}
function cpStandardSectionSave(array $site,string $key,array $input,string $action):void {
 if(!in_array($action,['draft','publish'],true))throw new RuntimeException('Invalid action.');
 if(!in_array($key,cpFeatureSettings($site)['allowed'],true))throw new RuntimeException('Section not available.');
 $value=cpStandardSectionValidate($key,$input);
 if($action==='publish'&&$key==='video'&&$value['video_url']==='')throw new RuntimeException('Add a featured video before publishing.');
 if($action==='publish'&&$key==='testimonials'&&!array_filter($value['quotes'],fn($q)=>$q['published']))throw new RuntimeException('Select at least one quote to publish.');
 if($action==='publish'&&$key==='about'&&trim(strip_tags($value['body']))==='')throw new RuntimeException('Write a biography before publishing.');
 cpStandardSection($site,$key);$db=cpSectionContentDb();
 $json=json_encode($value,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);
 if($action==='draft')$db->prepare('UPDATE site_standard_sections SET draft_json=?,updated_at=CURRENT_TIMESTAMP WHERE site_id=? AND section_key=?')
   ->execute([$json,$site['id'],$key]);
 else $db->prepare('UPDATE site_standard_sections SET draft_json=?,published_json=?,is_active=1,updated_at=CURRENT_TIMESTAMP WHERE site_id=? AND section_key=?')
   ->execute([$json,$json,$site['id'],$key]);
}
function cpStandardSectionPublic(array $site,string $key):?array {
 $state=cpStandardSection($site,$key);
 if(!$state['active'])return null; // no new content published: legacy bespoke content stays untouched
 $out=$state['published'];
 if($key==='testimonials')$out['quotes']=array_values(array_filter($out['quotes'],fn($q)=>!empty($q['published'])));
 if($key==='video')$out['video_id']=cpVideoId($out['video_url']);
 return $out;
}

function cpQuoteDisplayLimit(array $site):int {
 $db=cpSectionContentDb();
 $db->exec("CREATE TABLE IF NOT EXISTS site_section_display (site_id TEXT PRIMARY KEY REFERENCES sites(id), quotes_visible INTEGER NOT NULL DEFAULT 3)");
 $q=$db->prepare('SELECT quotes_visible FROM site_section_display WHERE site_id=?');$q->execute([$site['id']]);
 $n=(int)($q->fetchColumn()?:3);return max(1,min(10,$n));
}
function cpSaveQuoteDisplayLimit(array $site,int $n):void {
 if($n<1||$n>10)throw new RuntimeException('Choose between 1 and 10 visible quotes.');
 cpQuoteDisplayLimit($site);
 cpDb()->prepare('INSERT INTO site_section_display(site_id,quotes_visible) VALUES(?,?) ON CONFLICT(site_id) DO UPDATE SET quotes_visible=excluded.quotes_visible')
 ->execute([$site['id'],$n]);
}
