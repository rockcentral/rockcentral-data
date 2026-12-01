<?php
declare(strict_types=1);
require '/home/sites/33b/7/78a0ecb40e/.comedian-builder/performer-sites/richard-morton/core.php';
require '/home/sites/33b/7/78a0ecb40e/.comedian-builder/performer-sites/richard-morton/epk-core.php';
header('Content-Type: text/plain; charset=utf-8');
header('Content-Disposition: attachment; filename="richard-morton-bios.txt"');
header('X-Content-Type-Options: nosniff');
$p=epkProfile(siteDB('richard'));
if(($p['status']??'draft')!=='published'){
 readfile(__DIR__.'/richard-morton-bios.txt');exit;
}
echo "RICHARD MORTON - PROMOTER BIOGRAPHIES\n\n";
foreach(['SHORT BIOGRAPHY'=>'short_bio','MEDIUM BIOGRAPHY'=>'medium_bio','LONG BIOGRAPHY'=>'long_bio'] as $label=>$field){
 echo $label."\n".str_repeat('-',40)."\n".trim((string)($p[$field]??''))."\n\n";
}
