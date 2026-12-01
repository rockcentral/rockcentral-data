<?php
declare(strict_types=1);
require_once __DIR__.'/auth.php';
require_once __DIR__.'/design.php';
require_once __DIR__.'/richard.php';
require_once __DIR__.'/feature-pages.php';
require_once __DIR__.'/client-dashboard.php';
require_once __DIR__.'/content-previews.php';
require_once __DIR__.'/archive-pages.php';
require_once __DIR__.'/contact-pages.php';
require_once __DIR__.'/standard-section-pages.php';
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store');
header('Content-Security-Policy: default-src \'self\'; style-src \'self\' \'unsafe-inline\'; img-src \'self\' data:; form-action \'self\'; base-uri \'none\'; object-src \'none\'; frame-src https://www.youtube-nocookie.com; frame-ancestors \'none\'');
cpStartSession();cpSeedSites();
$path=parse_url($_SERVER['REQUEST_URI']??'/',PHP_URL_PATH)?:'/';
$method=$_SERVER['REQUEST_METHOD']??'GET';
$error='';$notice='';$current=cpCurrentUser();
function cpFormToken(): string {return '<input type="hidden" name="csrf" value="'.cpEscape(cpCsrf()).'">';}
function cpPage(string $title,string $body,?array $user=null): never {
 $css='/comedian-assets/style.css?v=20261201-homepage-inline1';
 $top='<header><div class="wrap top"><a class="brand" href="/backstage/">RockCentral <span>websites</span></a><nav>';
 if($user){if(cpDesigner($user))$top.='<a href="/designer/">designer</a> ';$top.='<a href="/backstage/">backstage</a> <form method="post" action="/backstage/logout/">'.cpFormToken().'<button class="plain">Sign out</button></form>';}
 else $top.='<a href="/backstage/login/">Sign in</a>';
 $top.='</nav></div></header>';
 echo '<!doctype html><html lang="en-GB"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>'.cpEscape($title).' | RockCentral</title><link rel="stylesheet" href="'.$css.'"><script defer src="/comedian-assets/timeline-filter.js"></script><script defer src="/comedian-assets/section-order.js?v=20261201-inline1"></script><script defer src="/comedian-assets/gig-form.js"></script><script defer src="/comedian-assets/gigs-preferences.js"></script><script defer src="/comedian-assets/content-preview.js"></script><script defer src="/comedian-assets/contact-editor.js?v=20261201-inline1"></script><script defer src="/comedian-assets/standard-section-editor.js?v=20261201-inline1"></script></head><body>'.$top.'<main class="wrap"><h1>'.cpEscape($title).'</h1>'.$body.'</main><footer class="wrap">Private comedian website management · RockCentral Promotions</footer></body></html>';exit;
}
function cpAlert(string $message,string $class='error'): string {return $message!==''?'<p role="alert" class="'.cpEscape($class).'">'.cpEscape($message).'</p>':'';}
function cpField(string $label,string $name,string $value='',string $type='text',bool $required=false): string {
 return '<label class="field">'.cpEscape($label).'<input type="'.cpEscape($type).'" name="'.cpEscape($name).'" value="'.cpEscape($value).'" '.($required?'required ':'').'autocomplete="off"></label>';
}
function cpArea(string $label,string $name,string $value='',int $rows=4): string {
 return '<label class="field">'.cpEscape($label).'<textarea name="'.cpEscape($name).'" rows="'.$rows.'">'.cpEscape($value).'</textarea></label>';
}
function cpRequestedSite(): string {
 $query=(string)($_GET['site']??'');$posted=(string)($_POST['site']??'');
 if(($_SERVER['REQUEST_METHOD']??'GET')==='POST' && $query!=='' && $posted!=='' && !hash_equals($query,$posted)){
   http_response_code(404);exit('Site not found');
 }
 return $posted!==''?$posted:$query;
}
function cpSiteSelect(array $user): array {
 if(cpDesigner($user))return cpSites();
 $q=cpDb()->prepare('SELECT s.* FROM sites s JOIN memberships m ON m.site_id=s.id WHERE m.user_id=? ORDER BY s.name');$q->execute([$user['id']]);return $q->fetchAll();
}
function cpSiteCards(array $sites,string $area): string {
 if(!$sites)return '<p class="hint">No websites have been assigned to this account.</p>';
 $html='<div class="cards">';foreach($sites as $s){
 $html.='<a class="card" href="/'.cpEscape($area).'/site/?id='.rawurlencode($s['id']).'"><strong>'.cpEscape($s['name']).'</strong><span>'.cpEscape(($s['status']==='pending')?'Not connected yet':($s['hosted_path']?:'/performers/'.$s['slug'].'/')).'</span><small>'.cpEscape($s['status']).'</small></a>';
 }return $html.'</div>';
}
// Public account routes: do not show if already authenticated (except resets).
if($path==='/backstage/login/' || $path==='/'){
 if($current)cpRedirect(cpDesigner($current)?'/designer/':'/backstage/');
 if($method==='POST')try{cpCheckCsrf();if(cpLogin((string)($_POST['email']??''),(string)($_POST['password']??''),(string)($_SERVER['REMOTE_ADDR']??'')))cpRedirect(cpDesigner(cpCurrentUser())?'/designer/':'/backstage/');$error='Email or password not recognised.';}catch(Throwable $e){$error='Unable to sign in.';}
 $html=cpAlert($error).'<section class="panel compact"><h2>Sign in to backstage</h2><form method="post">'.cpFormToken().cpField('Email address','email','','email',true).'<label class="field">Password<input type="password" name="password" required autocomplete="current-password"></label><button>Sign in</button></form>';
 if(cpMailReady())$html.='<p><a href="/backstage/reset/">Forgotten your password?</a></p>';
 if(cpGoogleReady())$html.='<p><a class="button subtle" href="/backstage/google/">Continue with Google</a></p>';
 $html.='</section>';
 cpPage('backstage',$html);
}
if($path==='/backstage/logout/' && $method==='POST'){
 cpCheckCsrf();cpAudit($current['id']??null,null,'logout');cpLogout();cpRedirect('/backstage/login/');
}
if($path==='/backstage/reset/' && !isset($_GET['token'])){
 if(!cpMailReady()){http_response_code(503);cpPage('Password reset',cpAlert('Email password recovery is being configured. Please contact RockCentral.'));}
 if($method==='POST')try{cpCheckCsrf();cpRequestReset((string)($_POST['email']??''),(string)($_SERVER['REMOTE_ADDR']??''));$notice='If the email belongs to an account, we have sent a reset link.';}catch(Throwable $e){$error='The reset email could not be sent. Please contact RockCentral.';}
 cpPage('Reset your password',cpAlert($error).cpAlert($notice,'notice').'<section class="panel compact"><p>Enter the email address used for your account.</p><form method="post">'.cpFormToken().cpField('Email address','email','','email',true).'<button>Send reset link</button></form></section>',$current);
}
if($path==='/backstage/reset/' || $path==='/backstage/set-password/'){
 $kind=$path==='/backstage/reset/'?'reset':'invite';$token=(string)($_GET['token']??$_POST['token']??'');
 if($method==='POST')try{cpCheckCsrf();if((string)($_POST['password']??'')!== (string)($_POST['confirm']??''))throw new RuntimeException('Passwords do not match');if(!cpRedeemToken($token,$kind,(string)($_POST['password']??'')))throw new RuntimeException('The link has expired or the password is too short');$notice='Password set. You can now sign in.';}catch(Throwable $e){$error=$e->getMessage();}
 $body=cpAlert($error).cpAlert($notice,'notice');
 if(!$notice)$body.='<section class="panel compact"><form method="post">'.cpFormToken().'<input type="hidden" name="token" value="'.cpEscape($token).'"><label class="field">New password (14 characters minimum)<input type="password" name="password" minlength="14" required autocomplete="new-password"></label><label class="field">Repeat password<input type="password" name="confirm" minlength="14" required autocomplete="new-password"></label><button>Set password</button></form></section>';
 else $body.='<p><a href="/backstage/login/">Sign in to backstage</a></p>';
 cpPage($kind==='invite'?'Set up backstage':'Choose a new password',$body,$current);
}
if($path==='/backstage/google/')cpGoogleBegin();
if($path==='/backstage/google/callback/'){
 try{if(cpGoogleComplete((string)($_GET['code']??''),(string)($_GET['state']??'')))cpRedirect(cpDesigner(cpCurrentUser())?'/designer/':'/backstage/');}catch(Throwable $e){}
 cpPage('Google sign-in',cpAlert('Google sign-in could not be completed. Please use your password or contact RockCentral.'));
}
// All remaining routes are private and permission checked.
$user=cpRequireUser();$isDesigner=cpDesigner($user);
if($path==='/designer/'){
 if(!$isDesigner){http_response_code(403);cpPage('Not authorised',cpAlert('You do not have designer access.'),$user);}
 cpPage('designer','<p class="lead">Manage every website in the RockCentral comedian portfolio. Open a site to edit its content or prepare design changes.</p>'.cpSiteCards(cpSites(),'designer').'<section class="panel"><h2>Accounts</h2><p>Invite a comedian to their site. Their invitation gives them a private backstage account, not design access.</p>'.(cpMailReady()?'<a class="button" href="/designer/invite/">Invite a comedian</a>':'<p class="hint">Email invitations are being configured.</p>').'</section>',$user);
}
if($path==='/designer/invite/'){
 if(!$isDesigner){http_response_code(403);exit('Forbidden');}
 if(!cpMailReady()){http_response_code(503);cpPage('Invitations unavailable',cpAlert('Email invitations are being configured and are not available yet.'),$user);}
 if($method==='POST')try{cpCheckCsrf();$site=cpSite((string)($_POST['site']??''));if(!$site)throw new RuntimeException('Unknown site');cpSendInvite((string)$_POST['email'],(string)$_POST['name'],$site['id']);$notice='Invitation email sent.';}catch(Throwable $e){$error=$e->getMessage();}
 $options='';foreach(cpSites() as $site)$options.='<option value="'.cpEscape($site['id']).'">'.cpEscape($site['name']).'</option>';
 cpPage('Invite a comedian',cpAlert($error).cpAlert($notice,'notice').'<section class="panel compact"><form method="post">'.cpFormToken().cpField('Name','name','','text',true).cpField('Email','email','','email',true).'<label class="field">Website<select name="site">'.$options.'</select></label><button>Send invitation</button></form></section>',$user);
}
if($path==='/backstage/archive/')cpArchiveRoute($method,$user);
if($path==='/backstage/contact/')cpContactEditorRoute($method,$user);
if($path==='/backstage/section-content/')cpStandardEditorRoute($method,$user);
if($path==='/designer/section-display/')cpStandardDisplayRoute($method,$user);
if(in_array($path,['/backstage/layout/','/backstage/preview/','/backstage/gigs/','/designer/features/','/designer/gigs-preferences/','/designer/section-style/'],true))cpFeatureRoute($path,$method,$user,$isDesigner);
if($path==='/backstage/')cpPage('backstage','<p class="lead">Your private publishing area. Choose your website to update its content.</p>'.cpSiteCards(cpSiteSelect($user),'backstage'),$user);
if($path==='/designer/site/' || $path==='/backstage/site/'){
 if($path==='/designer/site/' && !$isDesigner){http_response_code(403);exit('Forbidden');}
 $site=cpRequireSite($user,(string)($_GET['id']??''));
 $area=$path==='/designer/site/'?'designer':'backstage';
 if($area==='backstage')cpPage('backstage · '.$site['name'],cpClientDashboard($site),$user);
 $body='<p class="lead">'.cpEscape($site['name']).' · '.cpEscape($site['slug']).'</p><div class="cards">';
 if($site['adapter']==='richard'){
  foreach(['articles'=>'News','timeline'=>'Career timeline'] as $kind=>$label){
   $body.='<a class="card" href="/backstage/content/?site='.rawurlencode($site['id']).'&kind='.$kind.'"><strong>'.cpEscape($label).'</strong><span>Edit content</span></a>';
  }
 }
 if($site['adapter']==='richard')$body.='<a class="card" href="/backstage/archive/?site='.rawurlencode($site['id']).'"><strong>Comedy archive</strong><span>Posters and memorabilia</span></a>';
 if($site['adapter']==='richard')$body.='<a class="card" href="/backstage/epk/?site='.rawurlencode($site['id']).'"><strong>Press kit</strong><span>Biographies and publicity</span></a>';
 $body.='<a class="card" href="/backstage/contact/?site='.rawurlencode($site['id']).'"><strong>Contact &amp; bookings</strong><span>How people can book this comedian</span></a>';
 $body.='<a class="card" href="/backstage/layout/?site='.rawurlencode($site['id']).'"><strong>Homepage sections</strong><span>Choose and arrange sections</span></a>';
 $body.='<a class="card" href="/backstage/gigs/?site='.rawurlencode($site['id']).'"><strong>Manual gigs</strong><span>Add, edit and publish gig records</span></a></div>';
 if($site['adapter']!=='richard')$body.='<p class="notice">This site is registered. Content migration is not enabled yet; the public website has not changed.</p>';
 if($isDesigner){$body.='<section class="panel"><h2>Designer tools</h2><p>Visual styling and feature availability remain under designer control.</p><div class="form-actions"><a class="button" href="/designer/design/?site='.rawurlencode($site['id']).'">Design draft</a><a class="button subtle" href="/designer/features/?site='.rawurlencode($site['id']).'">Available sections</a><a class="button subtle" href="/designer/section-style/?site='.rawurlencode($site['id']).'">Section appearance</a><a class="button subtle" href="/designer/gigs-preferences/?site='.rawurlencode($site['id']).'">Gig display preferences</a><a class="button subtle" href="/designer/section-display/?site='.rawurlencode($site['id']).'">Quote display</a></div></section>';}
 if($site['public_url'])$body.='<p><a href="'.cpEscape($site['public_url']).'" target="_blank" rel="noopener noreferrer">Open public website</a></p>';
 cpPage($area.' · '.$site['name'],$body,$user);
}
if($path==='/designer/design/'){
 if(!$isDesigner){http_response_code(403);exit('Forbidden');}
 $site=cpRequireSite($user,(string)($_GET['site']??''));
 if($method==='POST')try{cpCheckCsrf();cpSaveDesign($site['id'],$_POST);cpAudit($user['id'],$site['id'],'design.draft.saved');$notice='Design draft saved. The public website has not changed.';}catch(Throwable $e){$error=$e->getMessage();}
 $d=cpDesign($site['id']);$settings=$d['draft'];
 $fontOptions='';foreach(['system-ui','Arial','Montserrat','Barlow','Manrope'] as $f)$fontOptions.='<option value="'.cpEscape($f).'" '.(($settings['font']??'system-ui')===$f?'selected':'').'>'.cpEscape($f).'</option>';
 $layoutOptions='';foreach(['split','full-bleed','portrait'] as $l)$layoutOptions.='<option value="'.cpEscape($l).'" '.(($settings['layout']??'split')===$l?'selected':'').'>'.cpEscape($l).'</option>';
 $body=cpAlert($error).cpAlert($notice,'notice').'<p>These are private design settings for '.cpEscape($site['name']).'. The live site keeps its existing design until the site-specific renderer is connected and changes are explicitly released.</p><section class="panel"><form method="post">'.cpFormToken().cpField('Accent colour','accent',$settings['accent']??'#ff922b').'<label class="field">Typography<select name="font">'.$fontOptions.'</select></label><label class="field">Hero layout<select name="layout">'.$layoutOptions.'</select></label><div class="grid">'.cpField('Hero focal point X (0–100)','focal_x',(string)($settings['focal_x']??50),'number').cpField('Hero focal point Y (0–100)','focal_y',(string)($settings['focal_y']??50),'number').'</div>'.cpField('Approved hero photograph ID (0 for none)','hero_photo_id',(string)($settings['hero_photo_id']??0),'number').'<button>Save private design draft</button></form></section><section class="panel"><h2>Draft preview</h2><div class="design-preview" style="--accent:'.cpEscape($settings['accent']??'#ff922b').'"><strong>'.cpEscape($site['name']).'</strong><p>Visual treatment sample, not the published site.</p></div></section>';
 cpPage('designer · design draft',$body,$user);
}
if($path==='/backstage/epk/'){
 $site=cpRequireSite($user,cpRequestedSite());
 if($site['adapter']!=='richard'){http_response_code(409);cpPage('Not migrated',cpAlert('This website is not connected for press-kit editing yet.'),$user);}
 try{$db=cpRichardEpkDb();}catch(Throwable $e){http_response_code(503);cpPage('Integration unavailable',cpAlert('The private press-kit module is not connected to this installation.'),$user);}
 if($method==='POST')try{
    cpCheckCsrf();$action=(string)($_POST['action']??'profile');
    if($action==='profile')epkSaveProfile($db,$_POST);
    elseif($action==='photo')epkUpdatePhoto($db,$_POST);
    elseif($action==='upload')epkUploadPhoto($db,$_FILES['photo']??[]);
    else throw new RuntimeException('Unsupported EPK action');
    cpAudit($user['id'],$site['id'],'epk.'.$action.'.saved');
    cpRedirect('/backstage/epk/?site='.rawurlencode($site['id']).'&saved=1');
 }catch(Throwable $e){$error=$e->getMessage();}
 $p=epkProfile($db);$photos=epkPhotos($db);$sid=cpEscape($site['id']);
 $body=cpAlert($error).(isset($_GET['saved'])?cpAlert('Press kit saved.','notice'):'');
 $body.='<p>Press-kit copy and original publicity photographs for '.cpEscape($site['name']).'. Only approved photographs may be downloaded when the EPK is published.</p><section class="panel"><form method="post">'.cpFormToken().'<input type="hidden" name="site" value="'.$sid.'"><input type="hidden" name="action" value="profile">';
 foreach(['short_bio'=>'Short biography','medium_bio'=>'Medium biography','long_bio'=>'Full biography','credits'=>'Selected credits, one per line','press_quotes'=>'Press quotes, one per line','video_urls'=>'Video URLs, one per line'] as $key=>$label)$body.=cpArea($label,$key,$p[$key]??'',in_array($key,['long_bio','credits'],true)?7:4);
 foreach(['booking_name','booking_email','booking_url'] as $legacyContactField)$body.='<input type="hidden" name="'.cpEscape($legacyContactField).'" value="'.cpEscape($p[$legacyContactField]??'').'">';
 $body.='<p class="notice">Booking links and public contact details are managed in <a href="/backstage/contact/?site='.rawurlencode($site['id']).'">Contact &amp; bookings</a>. Changes there automatically update your website and press kit.</p>';
 $body.='<label class="field">Visibility<select name="status"><option value="draft" '.(($p['status']??'draft')==='draft'?'selected':'').'>Private draft</option><option value="published" '.(($p['status']??'draft')==='published'?'selected':'').'>Public</option></select></label><button>Save press kit</button></form></section>';
 $body.='<section class="panel"><h2>High-resolution photographs</h2><form method="post" enctype="multipart/form-data">'.cpFormToken().'<input type="hidden" name="site" value="'.$sid.'"><input type="hidden" name="action" value="upload"><label class="field">Upload original photo<input type="file" name="photo" accept="image/jpeg,image/png,image/webp" required></label><button>Upload photo</button></form>';
 foreach($photos as $photo){
   $body.='<form method="post" class="photo-editor">'.cpFormToken().'<input type="hidden" name="site" value="'.$sid.'"><input type="hidden" name="action" value="photo"><input type="hidden" name="photo_id" value="'.(int)$photo['id'].'"><h3>Photo #'.(int)$photo['id'].'</h3>'.cpField('Caption','caption',$photo['caption']).cpField('Photographer credit','credit',$photo['credit']).cpField('Description','alt',$photo['alt']).cpField('Display order','sort_order',(string)$photo['sort_order'],'number').'<label class="field"><input type="checkbox" name="approved" value="1" '.($photo['approved']?'checked':'').'> Approved for public press use</label><button>Save photograph</button></form>';
 }
 $body.='</section>';
 cpPage('backstage · press kit',$body,$user);
}
if($path==='/backstage/content/'){
 $site=cpRequireSite($user,cpRequestedSite());
 if($site['adapter']!=='richard'){http_response_code(409);cpPage('Not migrated',cpAlert('This website is not connected for content editing yet.'),$user);}
 if(!cpRichardAvailable()){http_response_code(503);cpPage('Integration unavailable',cpAlert('Richard’s existing private CMS has not been connected to this installation.'),$user);}
 $kind=(string)($_GET['kind']??$_POST['kind']??'articles');
 if(!in_array($kind,['articles','gigs','timeline'],true)){http_response_code(404);exit('Not found');}
 if($method==='POST')try{cpCheckCsrf();cpRichardSave($kind,$_POST,$_FILES);cpAudit($user['id'],$site['id'],'content.'.$kind.'.saved');cpRedirect('/backstage/content/?site='.rawurlencode($site['id']).'&kind='.$kind.'&saved=1');}catch(Throwable $e){$error=$e->getMessage();}
 $id=max(0,(int)($_GET['record']??0));$record=$id?cpRichardGet($kind,$id):[];
 if($id&&!$record){http_response_code(404);exit('Record not found');}
 $body=cpAlert($error).(isset($_GET['saved'])?cpAlert('Changes saved.','notice'):'');
 $body.='<p><a href="/backstage/site/?id='.rawurlencode($site['id']).'">← Your dashboard</a></p><section class="panel"><h2>'.cpEscape(ucfirst($kind)).'</h2>';
 if($kind==='articles')$body.='<p><a class="button" href="/backstage/content/?site='.rawurlencode($site['id']).'&kind=articles#article-editor">+ Add news</a></p>';
 if($kind==='timeline'){
   $newUrl='/backstage/content/?site='.rawurlencode($site['id']).'&kind=timeline#timeline-editor';
   $body.='<p class="timeline-add-action"><a class="button" href="'.cpEscape($newUrl).'">+ Add milestone</a></p>';
   $body.='<fieldset id="timeline-status-filters" class="timeline-status-filters"><legend>Show milestones</legend><label class="check-inline"><input type="checkbox" name="show_published" checked> Published</label><label class="check-inline"><input type="checkbox" name="show_draft" checked> Draft</label><span id="timeline-filter-count" role="status" aria-live="polite"></span></fieldset>';
 }
 $body.='<table id="'.($kind==='timeline'?'timeline-records':'content-records').'"><thead><tr><th>Item</th><th>Status</th><th></th></tr></thead><tbody>';
 foreach(cpRichardList($kind) as $item){$label=$item['title']??($item['date'].' · '.$item['venue']);$thumbnail='';
  if($kind==='timeline'){$photo=(string)($item['image']??'');$thumbnail=preg_match('#^/performers/richard-morton/media/[a-f0-9]{32}\\.(jpg|png|webp)$#D',$photo)?'<img src="'.cpEscape($photo).'" alt="" loading="lazy" width="88" height="62" style="width:88px;height:62px;object-fit:cover;margin-right:12px;vertical-align:middle">':'<span class="hint" style="margin-right:10px">No photo</span>';}
  $statusAttr=$kind==='timeline'?' data-status="'.cpEscape($item['status']).'"':'';
  $body.='<tr'.$statusAttr.'><td>'.$thumbnail.cpEscape($label).'</td><td>'.cpEscape($item['status']).'</td><td><a href="?site='.rawurlencode($site['id']).'&kind='.$kind.'&record='.$item['id'].'">Edit</a></td></tr>';
 }
 $body.='</tbody></table></section><section class="panel"'.($kind==='timeline'?' id="timeline-editor"':($kind==='articles'?' id="article-editor"':'')).'><h2>'.($kind==='timeline'?($id?'Edit milestone':'Add milestone'):($id?'Edit':'Add').' '.cpEscape(rtrim($kind,'s'))).'</h2>';
 if($kind==='timeline' && $id){$body.='<p><a class="button subtle" href="/backstage/content/?site='.rawurlencode($site['id']).'&kind=timeline#timeline-editor">+ Add a different milestone</a></p>';}
 $body.='<form method="post"'.($kind==='timeline'?' enctype="multipart/form-data"':'').'>'.cpFormToken().'<input type="hidden" name="site" value="'.cpEscape($site['id']).'"><input type="hidden" name="kind" value="'.cpEscape($kind).'"><input type="hidden" name="id" value="'.$id.'">';
 if($kind==='articles'){
   if($id)$body.='<p><a href="/backstage/content/?site='.rawurlencode($site['id']).'&kind=articles#article-editor">+ Write a different article</a></p>';
   $body.=cpField('Headline','title',$record['title']??'','text',true).cpArea('Article text (paragraphs, bold and links)','body',$record['body']??'',10);
   $body.=cpNewsPreviewMarkup($site);
 }
 elseif($kind==='gigs')$body.=cpField('Date','date',$record['date']??'','date',true).cpField('Time','time',$record['time']??'','time').cpField('Venue','venue',$record['venue']??'','text',true).cpField('Town','town',$record['town']??'').cpField('Ticket link','ticket_url',$record['ticket_url']??'','url');
 else {
   $body.=cpField('Year','year',(string)($record['year']??''),'number',true).cpField('Date label','date_label',$record['date_label']??'').cpField('Title','title',$record['title']??'','text',true).cpArea('Caption','caption',$record['caption']??'');
   $image=(string)($record['image']??'');
   $body.='<label class="field">Timeline photograph (JPEG, PNG or WebP, up to 4 MB)<input type="file" name="timeline_image" accept="image/jpeg,image/png,image/webp"></label>';
   if(preg_match('#^/performers/richard-morton/media/[a-f0-9]{32}\\.(jpg|png|webp)$#D',$image)){
     $body.='<div class="panel"><p>Current photograph</p><img src="'.cpEscape($image).'" alt="'.cpEscape($record['image_alt']??'Timeline photograph').'" style="max-width:100%;max-height:260px;object-fit:contain"><label class="check-inline"><input type="checkbox" name="remove_image" value="1"> Remove this photograph</label></div>';
   }else{$body.='<p class="hint">No photograph on this milestone yet.</p>';}
   $body.=cpField('Photo description for screen readers','image_alt',$record['image_alt']??'').cpField('Order within the same year','sort_order',(string)($record['sort_order']??0),'number');
 }
 $status=$record['status']??'draft';
 if($kind==='articles'){
  $body.='<div class="form-actions"><button type="submit" name="status" value="published">Save and publish</button><button type="submit" name="status" value="draft" class="subtle">Save as draft</button></div></form></section>';
 }else{
  $body.='<label class="field">Status<select name="status"><option value="draft" '.($status==='draft'?'selected':'').'>Private draft</option><option value="published" '.($status==='published'?'selected':'').'>Published</option></select></label><button>Save</button></form></section>';
 }
 cpPage('backstage · '.$site['name'].' · '.$kind,$body,$user);
}
http_response_code(404);cpPage('Not found',cpAlert('This page does not exist.'),$user);
