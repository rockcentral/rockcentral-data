<?php
declare(strict_types=1);
require_once __DIR__.'/registry.php';
function cpDesignInit(): void {
 cpDb()->exec("CREATE TABLE IF NOT EXISTS site_design (
    site_id TEXT PRIMARY KEY REFERENCES sites(id), draft_json TEXT NOT NULL DEFAULT '{}',
    published_json TEXT NOT NULL DEFAULT '{}', updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
 )");
}
function cpDesign(string $siteId): array {
 cpDesignInit();$q=cpDb()->prepare('SELECT draft_json,published_json FROM site_design WHERE site_id=?');$q->execute([$siteId]);$row=$q->fetch();
 return $row?['draft'=>json_decode($row['draft_json'],true)?:[],'published'=>json_decode($row['published_json'],true)?:[]]:['draft'=>[],'published'=>[]];
}
function cpSaveDesign(string $siteId,array $input): void {
 cpDesignInit();if(!cpSite($siteId))throw new RuntimeException('Unknown site');
 $accent=strtolower(trim((string)($input['accent']??'#ff922b')));if(!preg_match('/^#[0-9a-f]{6}$/D',$accent))throw new RuntimeException('Use a valid hex colour');
 $font=(string)($input['font']??'system-ui');if(!in_array($font,['system-ui','Arial','Montserrat','Barlow','Manrope'],true))throw new RuntimeException('Font not supported');
 $layout=(string)($input['layout']??'split');if(!in_array($layout,['split','full-bleed','portrait'],true))throw new RuntimeException('Layout not supported');
 $x=(int)($input['focal_x']??50);$y=(int)($input['focal_y']??50);if($x<0||$x>100||$y<0||$y>100)throw new RuntimeException('Focal point outside image');
 $photo=max(0,(int)($input['hero_photo_id']??0));
 if($photo>0){
   $site=cpSite($siteId);
   if($site['adapter']!=='richard' || !function_exists('cpRichardEpkDb'))throw new RuntimeException('Hero photo selection is not yet available for this site');
   $q=cpRichardEpkDb()->prepare('SELECT id FROM epk_photos WHERE id=? AND approved=1');$q->execute([$photo]);
   if(!$q->fetch())throw new RuntimeException('Choose an approved photo belonging to this site');
 }
 $config=['accent'=>$accent,'font'=>$font,'layout'=>$layout,'focal_x'=>$x,'focal_y'=>$y,'hero_photo_id'=>$photo];
 cpDb()->prepare('INSERT INTO site_design(site_id,draft_json) VALUES(?,?) ON CONFLICT(site_id) DO UPDATE SET draft_json=excluded.draft_json,updated_at=CURRENT_TIMESTAMP')->execute([$siteId,json_encode($config,JSON_THROW_ON_ERROR)]);
}
