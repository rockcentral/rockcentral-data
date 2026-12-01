<?php
declare(strict_types=1);
require dirname(__DIR__,4).'/.comedian-builder/core.php';
require dirname(__DIR__,4).'/.comedian-builder/epk-core.php';
header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');
startSiteSession();
if(!isEditor()){header('Location: /Richard/studio/');exit;}
$db=siteDB();$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
  checkCsrf();
  try{
    $action=(string)($_POST['action']??'');
    if($action==='profile')epkSaveProfile($db,$_POST);
    elseif($action==='upload')epkUploadPhoto($db,$_FILES['photo']??[]);
    elseif($action==='photo')epkUpdatePhoto($db,$_POST);
    else throw new RuntimeException('Unknown EPK action');
    header('Location: /Richard/studio/epk/?saved=1');exit;
  }catch(Throwable $e){$error=$e->getMessage();}
}
$p=epkProfile($db);$photos=epkPhotos($db);$token=csrfToken();
?><!doctype html><html lang="en-GB"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>EPK | Richard Morton Studio</title><style>
:root{color-scheme:dark}*{box-sizing:border-box}body{margin:0;background:#121416;color:#f9f6ef;font:16px/1.55 system-ui,Arial}main,header>div{max-width:1020px;margin:auto;padding:16px}header{border-bottom:1px solid #444}h1{margin-bottom:5px}h2{margin-top:0;font-size:23px}a{color:#ff922b}section{background:#202328;padding:22px;border:1px solid #41454b;border-radius:12px;margin:20px 0}label.field{display:block;margin:16px 0;font-weight:650}input:not([type=checkbox]),textarea,select{width:100%;display:block;margin-top:6px;padding:11px;background:#14171a;border:1px solid #757a80;border-radius:5px;color:#fff;font:inherit}button{background:#ff922b;border:0;border-radius:5px;font-weight:750;padding:12px 20px;cursor:pointer}.grid{display:grid;grid-template-columns:1fr 1fr;gap:16px}.muted{color:#c5c2bd}.notice{padding:12px;background:#294036}.error{padding:12px;background:#4b2525}.photo{border-top:1px solid #53575c;padding:16px 0}@media(max-width:700px){.grid{grid-template-columns:1fr}section{padding:15px}}
</style></head><body><header><div><a href="/Richard/studio/">← Website Studio</a> &nbsp; | &nbsp; <a href="/Richard/epk/" target="_blank" rel="noopener">Public EPK</a></div></header><main>
<h1>Electronic Press Kit</h1><p class="muted">One place for publicity copy, approved credits, press quotes and high-resolution original photographs. Drafts and unapproved photos stay private.</p>
<?php if($error):?><p class="error" role="alert"><?=esc($error)?></p><?php endif;?>
<?php if(isset($_GET['saved'])):?><p class="notice" role="status">EPK changes saved.</p><?php endif;?>
<section><h2>Content</h2><form method="post"><input type="hidden" name="csrf" value="<?=esc($token)?>"><input type="hidden" name="action" value="profile">
<label class="field">Short bio, for listings<textarea name="short_bio" maxlength="700" rows="3"><?=esc($p['short_bio'])?></textarea></label>
<label class="field">Medium bio, for promoters<textarea name="medium_bio" maxlength="1800" rows="5"><?=esc($p['medium_bio'])?></textarea></label>
<label class="field">Long bio, for press and interviews<textarea name="long_bio" maxlength="6000" rows="8"><?=esc($p['long_bio'])?></textarea></label>
<div class="grid"><label class="field">Career credits, one per line<textarea name="credits" maxlength="4000" rows="5"><?=esc($p['credits'])?></textarea></label>
<label class="field">Press quotes with attribution, one per line<textarea name="press_quotes" maxlength="4000" rows="5"><?=esc($p['press_quotes'])?></textarea></label></div>
<label class="field">Performance video links, one per line<textarea name="video_urls" maxlength="2000" rows="3"><?=esc($p['video_urls'])?></textarea></label>
<div class="grid"><label class="field">Booking contact<input type="text" name="booking_name" maxlength="180" value="<?=esc($p['booking_name'])?>"></label>
<label class="field">Booking email<input type="email" name="booking_email" maxlength="254" value="<?=esc($p['booking_email'])?>"></label></div>
<label class="field">Booking website<input type="url" name="booking_url" maxlength="500" value="<?=esc($p['booking_url'])?>"></label>
<label class="field">EPK visibility<select name="status"><option value="draft" <?=$p['status']==='draft'?'selected':''?>>Private draft</option><option value="published" <?=$p['status']==='published'?'selected':''?>>Public</option></select></label>
<p><button>Save EPK</button></p></form></section>
<section><h2>High-resolution publicity photos</h2><p class="muted">Upload JPEG, PNG or WebP originals up to 20 MB. Originals are stored outside the public site. Public availability requires both photo approval and a published EPK. Please add photographer credits.</p>
<form method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="<?=esc($token)?>"><input type="hidden" name="action" value="upload">
<label class="field">Upload a new original<input type="file" name="photo" accept="image/jpeg,image/png,image/webp" required></label><button>Upload photo</button></form>
<?php foreach($photos as $photo):?><div class="photo"><h3>Photograph #<?=(int)$photo['id']?> <?=!empty($photo['approved'])?'(approved)':'(private)'?></h3>
<form method="post"><input type="hidden" name="csrf" value="<?=esc($token)?>"><input type="hidden" name="action" value="photo"><input type="hidden" name="photo_id" value="<?=(int)$photo['id']?>">
<label class="field">Caption<input type="text" name="caption" maxlength="300" value="<?=esc($photo['caption'])?>"></label>
<div class="grid"><label class="field">Photographer / copyright credit<input type="text" name="credit" maxlength="240" value="<?=esc($photo['credit'])?>"></label><label class="field">Alternative text (optional)<input type="text" name="alt" maxlength="240" value="<?=esc($photo['alt'])?>"></label></div>
<div class="grid"><label class="field">Display order<input type="number" name="sort_order" min="-1000" max="1000" value="<?=(int)$photo['sort_order']?>"></label><label class="field"><input type="checkbox" name="approved" value="1" <?=!empty($photo['approved'])?'checked':''?>> Approved for public press download</label></div>
<p><button>Save photo details</button>
<?php if(!empty($photo['approved']) && $p['status']==='published'):?><a href="/Richard/epk/?download=<?=(int)$photo['id']?>">Download original</a><?php endif;?></p></form></div><?php endforeach;?>
</section><p class="muted">The public EPK includes a print-friendly layout. A generated PDF download is a separate release task, not yet available.</p></main></body></html>
