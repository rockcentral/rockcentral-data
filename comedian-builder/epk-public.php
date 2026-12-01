<?php
declare(strict_types=1);
require dirname(__DIR__,3).'/.comedian-builder/core.php';
require dirname(__DIR__,3).'/.comedian-builder/epk-core.php';
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
$db=siteDB();$p=epkProfile($db);
if(isset($_GET['photo'])||isset($_GET['download'])){
    $download=isset($_GET['download']);
    epkServePhoto($db,(int)($download?$_GET['download']:$_GET['photo']),$download);exit;
}
if($p['status']!=='published'){http_response_code(404);exit('Press kit not published');}
$photos=epkPhotos($db,true);
header('Content-Type: text/html; charset=utf-8');
function epkLines(string $value): array {return array_values(array_filter(array_map('trim',preg_split('/\R/u',$value)?:[]),static fn($s)=>$s!==''));}
?><!doctype html><html lang="en-GB"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow"><title>Richard Morton | Electronic Press Kit</title><style>
:root{color-scheme:dark}*{box-sizing:border-box}body{margin:0;background:#121416;color:#faf7f1;font:17px/1.65 system-ui,Arial}main{max-width:980px;margin:auto;padding:24px}h1{font-size:clamp(38px,7vw,74px);letter-spacing:-.06em;margin:35px 0 5px}h2{font-size:25px;color:#ff922b;margin-top:32px}h3{font-size:19px}a{color:#ffad59}.intro{color:#d2cbc2;font-size:20px}.panel{border-top:1px solid #53565c;padding-top:16px}.photo-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:20px}.photo-grid figure{margin:0}.photo-grid img{max-width:100%;width:100%;height:260px;object-fit:cover;border-radius:6px}.photo-grid figcaption{font-size:14px;color:#d6d0c8}button{background:#ff922b;color:#241407;border:0;border-radius:5px;padding:11px 15px;font:700 15px system-ui;cursor:pointer}.actions{display:flex;gap:12px;align-items:center;flex-wrap:wrap}.bio-heading{display:flex;align-items:center;gap:12px;flex-wrap:wrap}.bio-heading h3{margin-bottom:5px}.copy-bio{padding:6px 12px;font-size:14px}.bio-copy{white-space:pre-line}.bio{white-space:pre-line}ul{padding-left:24px}li{margin:8px 0}@media print{*{color-scheme:light!important}body{background:white;color:#171717;font-size:11pt}main{max-width:none;padding:0}h1{margin-top:0}h2{color:#222}.actions,.no-print{display:none!important}.photo-grid{grid-template-columns:repeat(3,1fr)}.photo-grid img{height:150px}.panel{break-inside:avoid}a{color:#171717}}
</style></head><body><main><nav class="actions no-print"><a href="/Richard/">Richard's website</a><button type="button" onclick="window.print()">Print / Save as PDF</button></nav>
<h1>Richard Morton</h1><p class="intro">Electronic Press Kit</p>
<section><h2>Biography</h2><div class="bio-heading"><h3>Short biography</h3><button class="copy-bio no-print" type="button" data-copy="bio-short">Copy short bio</button></div><div class="bio-copy" id="bio-short"><?=esc($p['short_bio'])?></div>
<?php if($p['medium_bio']):?><div class="bio-heading"><h3>Medium biography</h3><button class="copy-bio no-print" type="button" data-copy="bio-medium">Copy medium bio</button></div><div class="bio-copy" id="bio-medium"><?=esc($p['medium_bio'])?></div><?php endif;?>
<?php if($p['long_bio']):?><div class="bio-heading"><h3>Full biography</h3><button class="copy-bio no-print" type="button" data-copy="bio-full">Copy full bio</button></div><div class="bio-copy" id="bio-full"><?=esc($p['long_bio'])?></div><?php endif;?></section>
<?php foreach(['credits'=>'Selected credits','press_quotes'=>'Press quotes'] as $field=>$heading):?>
<?php if(trim($p[$field])!==''):?><section class="panel"><h2><?=esc($heading)?></h2><ul><?php foreach(epkLines($p[$field]) as $line):?><li><?=esc($line)?></li><?php endforeach;?></ul></section><?php endif;endforeach;?>
<?php if($photos):?><section class="panel"><h2>Publicity photographs</h2><p>Approved full-resolution originals can be downloaded individually. Please retain photographer credits when using the images.</p>
<div class="photo-grid"><?php foreach($photos as $photo):?><figure><a href="?download=<?=(int)$photo['id']?>"><img src="?photo=<?=(int)$photo['id']?>" alt="<?=esc($photo['alt']?:$photo['caption'])?>" loading="lazy"></a>
<figcaption><?=esc($photo['caption'])?><?=($photo['credit']??'')!==''?' · Photo: '.esc($photo['credit']):''?>
<div class="no-print"><a href="?download=<?=(int)$photo['id']?>">Download high-resolution original</a></div></figcaption></figure><?php endforeach;?></div></section><?php endif;?>
<?php if(trim($p['video_urls'])!==''):?><section class="panel"><h2>Performance videos</h2><ul><?php foreach(epkLines($p['video_urls']) as $url):?><li><a href="<?=esc($url)?>" target="_blank" rel="noopener noreferrer"><?=esc($url)?></a></li><?php endforeach;?></ul></section><?php endif;?>
<?php if($p['booking_name']||$p['booking_email']||$p['booking_url']):?><section class="panel"><h2>Bookings and enquiries</h2>
<?php if($p['booking_name']):?><p><?=esc($p['booking_name'])?></p><?php endif;?>
<?php if($p['booking_email']):?><p><a href="mailto:<?=esc($p['booking_email'])?>"><?=esc($p['booking_email'])?></a></p><?php endif;?>
<?php if($p['booking_url']):?><p><a href="<?=esc($p['booking_url'])?>"><?=esc($p['booking_url'])?></a></p><?php endif;?></section><?php endif;?>
</main><script>
document.querySelectorAll('button[data-copy]').forEach(function(button){
  button.addEventListener('click',async function(){
    const target=document.getElementById(button.dataset.copy);
    if(!target)return;
    const value=target.textContent.trim();
    if(!value)return;
    const original=button.textContent;
    function done(){button.textContent='Copied';setTimeout(function(){button.textContent=original},1800)}
    function fallback(){
      const area=document.createElement('textarea');
      area.value=value;area.setAttribute('readonly','');
      area.style.position='fixed';area.style.opacity='0';
      document.body.appendChild(area);area.select();
      let success=false;
      try{success=document.execCommand('copy')}catch(e){}
      document.body.removeChild(area);
      if(success)done();
      else {const range=document.createRange();range.selectNodeContents(target);
        const selection=window.getSelection();selection.removeAllRanges();selection.addRange(range);
        button.textContent='Select and copy text';}
    }
    if(navigator.clipboard&&navigator.clipboard.writeText)navigator.clipboard.writeText(value).then(done,fallback);
    else fallback();
  });
});
</script></body></html>
