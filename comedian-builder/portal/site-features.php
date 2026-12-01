<?php
declare(strict_types=1);
/** Shared site layout and manual gig data. Stored separately from older single-site CMS data. */
require_once __DIR__.'/auth.php';
const CP_SECTIONS = [
 'hero'=>'Introduction','about'=>'About / biography','gigs'=>'Upcoming gigs',
 'video'=>'Videos','news'=>'Latest news','testimonials'=>'Testimonials',
 'timeline'=>'Career timeline','contact'=>'Contact / bookings'
];
function cpFeatureDb(): PDO {
 $db=cpDb();
 $db->exec("CREATE TABLE IF NOT EXISTS site_feature_settings (
  site_id TEXT PRIMARY KEY REFERENCES sites(id), allowed_json TEXT NOT NULL,
  homepage_draft TEXT NOT NULL, homepage_published TEXT NOT NULL, 
  gig_prefs_json TEXT NOT NULL, updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
 )");
 $db->exec("CREATE TABLE IF NOT EXISTS manual_gigs (
  id TEXT PRIMARY KEY, site_id TEXT NOT NULL REFERENCES sites(id),
  gig_date TEXT NOT NULL, start_time TEXT NOT NULL DEFAULT '',
  venue TEXT NOT NULL, town TEXT NOT NULL DEFAULT '', ticket_url TEXT NOT NULL DEFAULT '',
  status TEXT NOT NULL CHECK(status IN ('draft','published')),
  source TEXT NOT NULL DEFAULT 'manual' CHECK(source='manual'),
  created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
 )");
 $db->exec('CREATE INDEX IF NOT EXISTS idx_manual_gigs_date ON manual_gigs(site_id,gig_date,start_time)');
 return $db;
}
function cpDefaultAllowed(array $site): array {
 $keys=['hero','about','gigs','video','news','testimonials','contact'];
 if($site['adapter']==='richard')$keys[]='timeline';
 return $keys;
}
function cpDefaultHomepage(): array {
 return ['hero'=>true,'about'=>true,'gigs'=>true,'video'=>false,'news'=>false,'testimonials'=>false,'timeline'=>false,'contact'=>true];
}
function cpDefaultGigPrefs(): array {
 return ['home'=>['hide_past'=>true,'limit'=>5,'show_more'=>false],
  'page'=>['hide_past'=>true,'limit'=>10,'show_more'=>true]];
}
function cpFeatureSettings(array $site): array {
 $db=cpFeatureDb();
 $id=$site['id'];
 $q=$db->prepare('SELECT * FROM site_feature_settings WHERE site_id=?');$q->execute([$id]);$row=$q->fetch();
 if(!$row){
  $allowed=cpDefaultAllowed($site);$home=cpDefaultHomepage();$prefs=cpDefaultGigPrefs();
  $db->prepare('INSERT OR IGNORE INTO site_feature_settings(site_id,allowed_json,homepage_draft,homepage_published,gig_prefs_json) VALUES(?,?,?,?,?)')->execute([$id,json_encode($allowed),json_encode($home),json_encode($home),json_encode($prefs)]);
  $q->execute([$id]);$row=$q->fetch();
 }
 return ['allowed'=>json_decode($row['allowed_json'],true)?:[],
  'draft'=>json_decode($row['homepage_draft'],true)?:[],
  'published'=>json_decode($row['homepage_published'],true)?:[],
  'gig_prefs'=>json_decode($row['gig_prefs_json'],true)?:cpDefaultGigPrefs()];
}
function cpValidateSectionOrder(array $site,array $input): array {
 $allowed=cpFeatureSettings($site)['allowed'];$out=[];
 // Order is the exact list of known sections: never permit duplicate or missing identifiers.
 $order=$input['order']??null;
 if(!is_array($order) || count($order)!==count(CP_SECTIONS) || count(array_unique($order))!==count(CP_SECTIONS)
 || array_diff($order,array_keys(CP_SECTIONS)) || array_diff(array_keys(CP_SECTIONS),$order))throw new RuntimeException('Invalid section order');
 foreach($order as $key){
  $out[$key]=in_array($key,$allowed,true) && !empty($input['enabled'][$key]);
 }
 return $out;
}
function cpSaveLayout(array $site,array $input,string $action): void {
 if(!in_array($action,['save','publish'],true))throw new RuntimeException('Invalid action');
 $home=cpValidateSectionOrder($site,$input);
 $db=cpFeatureDb();
 if($action==='save')$db->prepare('UPDATE site_feature_settings SET homepage_draft=?,updated_at=CURRENT_TIMESTAMP WHERE site_id=?')->execute([json_encode($home),$site['id']]);
 else $db->prepare('UPDATE site_feature_settings SET homepage_draft=?,homepage_published=?,updated_at=CURRENT_TIMESTAMP WHERE site_id=?')->execute([json_encode($home),json_encode($home),$site['id']]);
}
function cpSaveAvailable(array $site,array $input): void {
 $allowed=$input['allowed']??[];
 if(!is_array($allowed) || array_diff(array_keys($allowed),array_keys(CP_SECTIONS)))throw new RuntimeException('Unknown site feature');
 $clean=[];
 foreach(array_keys(CP_SECTIONS) as $key){
  if(!empty($allowed[$key])){
   if($key==='timeline' && $site['adapter']!=='richard')throw new RuntimeException('Timeline adapter unavailable for this site');
   $clean[]=$key;
  }
 }
 $db=cpFeatureDb();cpFeatureSettings($site);
 $db->prepare('UPDATE site_feature_settings SET allowed_json=?,updated_at=CURRENT_TIMESTAMP WHERE site_id=?')->execute([json_encode($clean),$site['id']]);
}
function cpGigPrefsSave(array $site,array $input): void {
 $settings=cpFeatureSettings($site);$out=[];
 foreach(['home','page'] as $area){
  $a=$input[$area]??[];
  if(!is_array($a))throw new RuntimeException('Invalid gig preferences');
  $limit=$a['limit']??'';
  if(!in_array((string)$limit,['5','10','20','all'],true))throw new RuntimeException('Use a supported gig display count');
  $out[$area]=['hide_past'=>!empty($a['hide_past']),'limit'=>$limit==='all'?'all':(int)$limit,'show_more'=>$limit==='all'?false:!empty($a['show_more'])];
 }
 cpFeatureDb()->prepare('UPDATE site_feature_settings SET gig_prefs_json=?,updated_at=CURRENT_TIMESTAMP WHERE site_id=?')->execute([json_encode($out),$site['id']]);
}
function cpValidateGig(array $data): array {
 $date=trim((string)($data['gig_date']??''));
 if(!preg_match('/^\\d{4}-\\d{2}-\\d{2}$/D',$date)||!checkdate((int)substr($date,5,2),(int)substr($date,8,2),(int)substr($date,0,4)))throw new RuntimeException('Choose a valid date');
 $venue=trim((string)($data['venue']??''));$town=trim((string)($data['town']??''));$time=trim((string)($data['start_time']??''));$url=trim((string)($data['ticket_url']??''));
 if($venue===''||mb_strlen($venue)>180||mb_strlen($town)>140)throw new RuntimeException('Enter a venue or event name (up to 180 characters)');
 if($time!==''&&!preg_match('/^(?:[01]\\d|2[0-3]):[0-5]\\d$/D',$time))throw new RuntimeException('Invalid start time');
 if($url!==''&&(!filter_var($url,FILTER_VALIDATE_URL)||!in_array(strtolower(parse_url($url,PHP_URL_SCHEME)??''),['https','http'],true)||mb_strlen($url)>1000))throw new RuntimeException('Enter a valid ticket URL');
 $status=(string)($data['status']??'published');if(!in_array($status,['published','draft'],true))throw new RuntimeException('Invalid status');
 return [$date,$time,$venue,$town,$url,$status];
}
function cpGigGet(string $siteId,string $id): ?array {
 $q=cpFeatureDb()->prepare('SELECT * FROM manual_gigs WHERE site_id=? AND id=? AND source=?');$q->execute([$siteId,$id,'manual']);return $q->fetch()?:null;
}
function cpGigList(string $siteId): array {
 $q=cpFeatureDb()->prepare('SELECT * FROM manual_gigs WHERE site_id=? ORDER BY (gig_date < ?) ASC,gig_date ASC,start_time ASC,created_at ASC');
 $today=(new DateTimeImmutable('today',new DateTimeZone('Europe/London')))->format('Y-m-d');
 $q->execute([$siteId,$today]);return $q->fetchAll();
}
function cpGigDuplicate(array $gig): array {
 $copy=$gig;$copy['id']='';$copy['gig_date']='';$copy['status']='draft';return $copy;
}
function cpSaveGig(array $site,array $data,string $id=''): string {
 [$date,$time,$venue,$town,$url,$status]=cpValidateGig($data);
 $db=cpFeatureDb();
 if($id!==''){
  if(!cpGigGet($site['id'],$id))throw new RuntimeException('Gig not found');
  $q=$db->prepare("UPDATE manual_gigs SET gig_date=?,start_time=?,venue=?,town=?,ticket_url=?,status=?,updated_at=CURRENT_TIMESTAMP WHERE site_id=? AND id=? AND source='manual'");
  $q->execute([$date,$time,$venue,$town,$url,$status,$site['id'],$id]);return $id;
 }
 $id=cpUuid();$db->prepare("INSERT INTO manual_gigs(id,site_id,gig_date,start_time,venue,town,ticket_url,status) VALUES(?,?,?,?,?,?,?,?)")->execute([$id,$site['id'],$date,$time,$venue,$town,$url,$status]);return $id;
}
function cpPossibleGigDuplicates(string $siteId,string $date,string $venue,string $exclude=''): array {
 $q=cpFeatureDb()->prepare('SELECT id,gig_date,venue,town,start_time FROM manual_gigs WHERE site_id=? AND gig_date=? AND lower(venue)=lower(?) AND id<>?');
 $q->execute([$siteId,$date,$venue,$exclude]);return $q->fetchAll();
}
/** Designer-only per-section overrides; blank values inherit site-wide design. */
function cpSectionStylesInit(): void {
 cpDb()->exec("CREATE TABLE IF NOT EXISTS site_section_styles (
  site_id TEXT NOT NULL REFERENCES sites(id), section_key TEXT NOT NULL,
  background TEXT NOT NULL DEFAULT '', text_colour TEXT NOT NULL DEFAULT '',
  accent TEXT NOT NULL DEFAULT '', updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY(site_id,section_key)
 )");
}
function cpSectionStyle(string $siteId,string $key): array {
 cpSectionStylesInit();
 if(!isset(CP_SECTIONS[$key]))throw new RuntimeException('Unknown section');
 $q=cpDb()->prepare('SELECT background,text_colour,accent FROM site_section_styles WHERE site_id=? AND section_key=?');
 $q->execute([$siteId,$key]);
 return $q->fetch()?:['background'=>'','text_colour'=>'','accent'=>''];
}
function cpSaveSectionStyle(array $site,array $data): void {
 cpSectionStylesInit();
 $key=(string)($data['section_key']??'');
 if(!isset(CP_SECTIONS[$key]) || !in_array($key,cpFeatureSettings($site)['allowed'],true))throw new RuntimeException('Section not available for this website');
 $out=[];
 foreach(['background','text_colour','accent'] as $f){
  $value=strtolower(trim((string)($data[$f]??'')));
  if($value!=='' && !preg_match('/^#[0-9a-f]{6}$/D',$value))throw new RuntimeException('Use a six-digit hex colour or leave blank to inherit');
  $out[$f]=$value;
 }
 $db=cpDb();
 $db->prepare('INSERT INTO site_section_styles(site_id,section_key,background,text_colour,accent) VALUES(?,?,?,?,?) ON CONFLICT(site_id,section_key) DO UPDATE SET background=excluded.background,text_colour=excluded.text_colour,accent=excluded.accent,updated_at=CURRENT_TIMESTAMP')
 ->execute([$site['id'],$key,$out['background'],$out['text_colour'],$out['accent']]);
}
function cpGigVenueSuggestions(string $siteId): array {
 $q=cpFeatureDb()->prepare('SELECT venue,town FROM manual_gigs WHERE site_id=? ORDER BY updated_at DESC LIMIT 250');
 $q->execute([$siteId]);$seen=[];$venues=[];
 foreach($q->fetchAll() as $row){
  $key=mb_strtolower(trim((string)$row['venue']));
  if($key===''||isset($seen[$key]))continue;
  $seen[$key]=true;$venues[]=['venue'=>(string)$row['venue'],'town'=>(string)$row['town']];
 }
 return $venues;
}
function cpPublicManualGigs(array $site,string $area='page',bool $includeAll=false): array {
 $prefs=cpFeatureSettings($site)['gig_prefs'][$area]??cpDefaultGigPrefs()[$area];
 $sql="SELECT gig_date,start_time,venue,town,ticket_url FROM manual_gigs WHERE site_id=? AND status='published'";
 $args=[$site['id']];
 if(!empty($prefs['hide_past'])){$sql.=' AND gig_date>=?';$args[]=(new DateTimeImmutable('today',new DateTimeZone('Europe/London')))->format('Y-m-d');}
 $sql.=' ORDER BY gig_date ASC,start_time ASC';
 $q=cpFeatureDb()->prepare($sql);$q->execute($args);$rows=$q->fetchAll();
 $limit=$prefs['limit']??10;
 return ['shown'=>$includeAll||$limit==='all'?$rows:array_slice($rows,0,(int)$limit),'total'=>count($rows),'has_more'=>$limit!=='all'&& !empty($prefs['show_more']) &&count($rows)>(int)$limit];
}
