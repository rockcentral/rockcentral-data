<?php
declare(strict_types=1);
require '/home/sites/33b/7/78a0ecb40e/.comedian-builder/performer-sites/richard-morton/core.php';
require '/home/sites/33b/7/78a0ecb40e/.comedian-builder/performer-sites/richard-morton/epk-core.php';
header('X-Content-Type-Options: nosniff');
$id=max(0,(int)($_GET['id']??0));
if(!$id){http_response_code(404);exit('Not found');}
epkServePhoto(siteDB('richard'),$id,!empty($_GET['download']));
