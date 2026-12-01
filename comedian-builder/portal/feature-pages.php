<?php
declare(strict_types=1);
require_once __DIR__.'/site-features.php';
function cpSectionRows(array $site,array $settings): string {
 $allowed=$settings['allowed'];$draft=$settings['draft'];$body='<div class="section-sort" id="section-sort" aria-label="Homepage section order">';
 foreach($draft as $key=>$visible){
  if(!isset(CP_SECTIONS[$key]))continue;
  $isAllowed=in_array($key,$allowed,true);
  $body.='<div class="section-sort-row'.(!$isAllowed?' unavailable':'').'" draggable="true" data-key="'.cpEscape($key).'">';
  $body.='<span class="drag-handle" title="Drag to reorder">☷</span><input type="hidden" name="order[]" value="'.cpEscape($key).'">';
  $body.='<label class="check-inline"><input type="checkbox" name="enabled['.cpEscape($key).']" value="1" '.($visible&&$isAllowed?'checked':'').' '.(!$isAllowed?'disabled':'').'>'.cpEscape(CP_SECTIONS[$key]).'</label>';
  // Bespoke companions are visible as a clear movement rule, not a hidden surprise.
  if(($site['adapter']??'')==='richard'){
   $companions=['about'=>'Includes bespoke interview section','testimonials'=>'Includes bespoke Music & Radio and archive preview'];
   if(isset($companions[$key]))$body.='<span class="bespoke-companion-note" title="These bespoke sections move with this section and cannot be edited here">'.cpEscape($companions[$key]).'</span>';
  }
  if($isAllowed && isset(CP_EDITABLE_SECTIONS[$key]))
    $body.='<a class="section-content-edit-link" href="/backstage/section-content/?site='.rawurlencode($site['id']).'&section='.rawurlencode($key).'">Edit content</a>';
  $body.='<span class="section-actions"><button type="button" class="plain move-up" aria-label="Move '.cpEscape(CP_SECTIONS[$key]).' up">↑</button><button type="button" class="plain move-down" aria-label="Move '.cpEscape(CP_SECTIONS[$key]).' down">↓</button></span></div>';
 }
 $body.='</div><p class="hint">Drag sections into position, or use the arrow buttons. Bespoke content moves intact with its assigned parent; styling remains under designer control.</p>';
 return $body;
}
function cpAreaPrefsForm(string $name,array $prefs): string {
 $labels=['home'=>'Homepage','page'=>'Full gigs page'];
 $body='<fieldset class="panel"><legend>'.cpEscape($labels[$name]).'</legend>';
 $body.='<label class="check-inline"><input type="checkbox" name="'.cpEscape($name).'[hide_past]" value="1" '.(!empty($prefs['hide_past'])?'checked':'').'> Automatically hide past gigs</label>';
 $body.='<label class="field">Initially display<select name="'.cpEscape($name).'[limit]">';
 foreach(['5'=>'5 gigs','10'=>'10 gigs','20'=>'20 gigs','all'=>'All gigs'] as $n=>$label)$body.='<option value="'.$n.'" '.((string)$prefs['limit']===(string)$n?'selected':'').'>'.cpEscape($label).'</option>';
 $body.='</select></label><label class="check-inline"><input type="checkbox" name="'.cpEscape($name).'[show_more]" value="1" '.(!empty($prefs['show_more'])?'checked':'').'> '.($name==='home'?'Allow a Show more button':'Display Show more button').'</label></fieldset>';
 return $body;
}
function cpLayoutPreview(array $site,array $settings): string {
 $body='<p class="notice">Private structural preview only. Your public website keeps its current look until its renderer is integrated.</p><section class="panel"><div class="preview-structure">';
 foreach($settings['draft'] as $key=>$enabled){
  if(!$enabled || !in_array($key,$settings['allowed'],true) || !isset(CP_SECTIONS[$key]))continue;
  $body.='<section class="preview-section"><h2>'.cpEscape(CP_SECTIONS[$key]).'</h2>';
  if($key==='gigs'){
   $gigs=cpPublicManualGigs($site,'home');
   if(!$gigs['shown'])$body.='<p>No published manual gigs yet.</p>';
   else foreach($gigs['shown'] as $gig)$body.='<p>'.cpEscape($gig['gig_date']).' · '.cpEscape($gig['venue']).($gig['town']!==''?' · '.cpEscape($gig['town']):'').'</p>';
   if($gigs['has_more'])$body.='<p class="hint">More gigs available</p>';
  }else $body.='<p class="hint">Content for this section is provided by the site.</p>';
  $body.='</section>';
 }
 return $body.'</div></section>';
}
function cpFeatureRoute(string $path,string $method,array $user,bool $designer): void {
 $site=cpRequireSite($user,cpRequestedSite());
 $settings=cpFeatureSettings($site);
 $sid=rawurlencode($site['id']);$alert='';$notice='';
 if($path==='/backstage/preview/'){
  cpPage('backstage · layout preview','<p><a href="/backstage/layout/?site='.$sid.'">← Back to layout</a></p>'.cpLayoutPreview($site,$settings),$user);
 }
 if($path==='/backstage/layout/'){
  if($method==='POST')try{
   cpCheckCsrf();$act=(string)($_POST['action']??'save');
   cpSaveLayout($site,$_POST,$act);cpAudit($user['id'],$site['id'],'layout.'.$act);
   cpRedirect('/backstage/layout/?site='.$sid.'&saved='.$act);
  }catch(Throwable $e){$alert=$e->getMessage();}
  $settings=cpFeatureSettings($site);
  $body=cpAlert($alert).(isset($_GET['saved'])?cpAlert('Homepage section choices saved.','notice'):'');
  $body.='<p>Choose which sections appear and in what order. Design, colours and typography are managed in designer.</p>';
  $body.='<p class="notice">This controls the portfolio layout configuration. The existing public website does not change until its renderer is connected.</p>';
  $body.='<p><a class="button subtle" href="/backstage/preview/?site='.$sid.'">Preview section order</a></p>';
  $body.='<section class="panel"><form method="post">'.cpFormToken().'<input type="hidden" name="site" value="'.cpEscape($site['id']).'">'.cpSectionRows($site,$settings).'<div class="form-actions"><button type="submit" name="action" value="save">Save draft</button><button type="submit" name="action" value="publish" class="subtle">Approve layout configuration</button></div></form></section>';
  cpPage('backstage · homepage layout',$body,$user);
 }
 if($path==='/designer/features/'){
  if(!$designer){http_response_code(403);exit('Forbidden');}
  if($method==='POST')try{cpCheckCsrf();cpSaveAvailable($site,$_POST);cpAudit($user['id'],$site['id'],'features.available.updated');cpRedirect('/designer/features/?site='.$sid.'&saved=1');}catch(Throwable $e){$alert=$e->getMessage();}
  $settings=cpFeatureSettings($site);
  $body=cpAlert($alert).(isset($_GET['saved'])?cpAlert('Available features updated.','notice'):'').'<p>These are the sections the comedian may enable in backstage. You retain control of their visual design.</p><section class="panel"><form method="post">'.cpFormToken().'<input type="hidden" name="site" value="'.cpEscape($site['id']).'">';
  foreach(CP_SECTIONS as $key=>$label){
   if($key==='timeline'&&$site['adapter']!=='richard')continue;
   $body.='<label class="check-inline"><input type="checkbox" name="allowed['.cpEscape($key).']" value="1" '.(in_array($key,$settings['allowed'],true)?'checked':'').'>'.cpEscape($label).'</label>';
  }
  $body.='<button>Save available sections</button></form></section>';
  cpPage('designer · available sections',$body,$user);
 }
 if($path==='/designer/section-style/'){
  if(!$designer){http_response_code(403);exit('Forbidden');}
  $available=$settings['allowed'];
  $section=(string)($_POST['section_key']??$_GET['section']??($available[0]??'hero'));
  if(!in_array($section,$available,true)){http_response_code(404);exit('Section unavailable');}
  if($method==='POST')try{
   cpCheckCsrf();cpSaveSectionStyle($site,$_POST);cpAudit($user['id'],$site['id'],'section.appearance.saved',$section);
   cpRedirect('/designer/section-style/?site='.$sid.'&section='.rawurlencode($section).'&saved=1');
  }catch(Throwable $e){$alert=$e->getMessage();}
  $appearance=cpSectionStyle($site['id'],$section);
  $body=cpAlert($alert).(isset($_GET['saved'])?cpAlert('Private section appearance saved.','notice'):'');
  $body.='<p>Set the colours for an individual section. Leave a field blank to inherit the website design. Comedians cannot change these settings.</p>';
  $body.='<p class="notice">A design draft only. The current public website does not change until its renderer is connected.</p>';
  $body.='<section class="panel"><form method="get"><input type="hidden" name="site" value="'.cpEscape($site['id']).'"><label class="field">Choose section<select name="section">';
  foreach($available as $key)$body.='<option value="'.cpEscape($key).'" '.($key===$section?'selected':'').'>'.cpEscape(CP_SECTIONS[$key]).'</option>';
  $body.='</select></label><button class="subtle">Choose section</button></form>';
  $body.='<form method="post">'.cpFormToken().'<input type="hidden" name="site" value="'.cpEscape($site['id']).'"><input type="hidden" name="section_key" value="'.cpEscape($section).'">';
  $body.=cpField('Background colour (optional)','background',$appearance['background']).cpField('Text colour (optional)','text_colour',$appearance['text_colour']).cpField('Accent colour (optional)','accent',$appearance['accent']);
  $body.='<button>Save section appearance</button></form></section>';
  $style='background:'.cpEscape($appearance['background']?:'#222427').';color:'.cpEscape($appearance['text_colour']?:'#f5f1eb').';border-left:8px solid '.cpEscape($appearance['accent']?:'#ff922b').';';
  $body.='<section class="panel"><h2>Private appearance sample</h2><div style="'. $style .'padding:28px;border-radius:8px"><strong>'.cpEscape(CP_SECTIONS[$section]).'</strong><p>Section colour preview. Not a live rendering of the site.</p></div></section>';
  cpPage('designer · section appearance',$body,$user);
 }
 if($path==='/designer/gigs-preferences/'){
  if(!$designer){http_response_code(403);exit('Forbidden');}
  if($method==='POST')try{cpCheckCsrf();cpGigPrefsSave($site,$_POST);cpAudit($user['id'],$site['id'],'gigs.display.updated');cpRedirect('/designer/gigs-preferences/?site='.$sid.'&saved=1');}catch(Throwable $e){$alert=$e->getMessage();}
  $prefs=cpFeatureSettings($site)['gig_prefs'];
  $body=cpAlert($alert).(isset($_GET['saved'])?cpAlert('Gig display preferences saved.','notice'):'').'<p>These are display rules for the website renderer. Existing public gig pages are not changed by saving them yet.</p><form method="post">'.cpFormToken().'<input type="hidden" name="site" value="'.cpEscape($site['id']).'">'.cpAreaPrefsForm('home',$prefs['home']).cpAreaPrefsForm('page',$prefs['page']).'<button>Save display preferences</button></form>';
  cpPage('designer · gig display',$body,$user);
 }
 if($path==='/backstage/gigs/'){
  $db=cpFeatureDb();$id=(string)($_GET['id']??$_POST['id']??'');
  if($id!=='' && !preg_match('/^[a-f0-9-]{36}$/D',$id)){http_response_code(404);exit('Not found');}
  $record=$id!==''?cpGigGet($site['id'],$id):null;
  if($id!==''&&!$record){http_response_code(404);exit('Not found');}
  if($method==='POST')try{
   cpCheckCsrf();$act=(string)($_POST['action']??'publish');
   if($act==='save_draft'||$act==='publish'){
    $payload=$_POST;$payload['status']=$act==='publish'?'published':'draft';
    $duplicates=cpPossibleGigDuplicates($site['id'],trim((string)($payload['gig_date']??'')),trim((string)($payload['venue']??'')),$id);
    if($duplicates && empty($_POST['confirm_duplicate']))throw new RuntimeException('Possible duplicate: a gig at this venue on this date already exists. Review it, or tick the confirmation below and save again.');
    $savedId=cpSaveGig($site,$payload,$id);
    cpAudit($user['id'],$site['id'],'gigs.manual.saved',$savedId);
    cpRedirect('/backstage/gigs/?site='.$sid.'&saved=1');
   }
   throw new RuntimeException('Unknown action');
  }catch(Throwable $e){$alert=$e->getMessage();}
  if($method==='POST' && $alert!=='' && in_array((string)($_POST['action']??''),['publish','save_draft'],true)){
   // Keep values entered by the comedian, especially when a duplicate warning appears.
   $record=array_merge($record??[],array_intersect_key($_POST,array_flip(['gig_date','start_time','venue','town','ticket_url'])));
  }
  if(isset($_GET['duplicate']) && $record && $method!=='POST'){$record=cpGigDuplicate($record);$id='';}
  $today=(new DateTimeImmutable('today',new DateTimeZone('Europe/London')))->format('Y-m-d');
  $list=cpGigList($site['id']);
  $body=cpAlert($alert).(isset($_GET['saved'])?cpAlert('Gig saved to the site catalogue.','notice'):'');
  $body.='<p><a href="/backstage/site/?id='.$sid.'">← Your dashboard</a></p><p>Add a date in a few steps. The preview shows what visitors will see once the new gigs component is connected to your site.</p>';
  $body.='<section class="panel"><h2>Your gigs</h2><p><a class="button" href="/backstage/gigs/?site='.$sid.'#gig-editor">+ Add gig</a></p><table><thead><tr><th>Date</th><th>Venue</th><th>Town</th><th>Status</th><th></th></tr></thead><tbody>';
  foreach($list as $gig){
   $gId=rawurlencode($gig['id']);$base='/backstage/gigs/?site='.$sid.'&id='.$gId;
   $body.='<tr><td>'.cpEscape($gig['gig_date']).'</td><td>'.cpEscape($gig['venue']).'</td><td>'.cpEscape($gig['town']).'</td><td>'.cpEscape($gig['status']).'</td><td><a href="'.$base.'#gig-editor">Edit</a> · <a href="'.$base.'&duplicate=1#gig-editor">Duplicate</a></td></tr>';
  }
  $body.='</tbody></table></section><section class="panel" id="gig-editor"><h2>'.($id?'Edit gig':'Add gig').'</h2>';
  if($id)$body.='<p><a href="/backstage/gigs/?site='.$sid.'#gig-editor">+ Add a different gig</a></p>';
  $body.='<form method="post">'.cpFormToken().'<input type="hidden" name="site" value="'.cpEscape($site['id']).'"><input type="hidden" name="id" value="'.cpEscape($id).'">';
  $body.=cpField('Date','gig_date',(string)($record['gig_date']??''),'date',true);
  $body.='<label class="field">Venue or event<input name="venue" id="gig-venue-input" list="gig-venue-options" value="'.cpEscape($record['venue']??'').'" maxlength="180" autocomplete="off" required></label><datalist id="gig-venue-options">';
  foreach(cpGigVenueSuggestions($site['id']) as $suggestion){
   $body.='<option value="'.cpEscape($suggestion['venue']).'" data-town="'.cpEscape($suggestion['town']).'"></option>';
  }
  $body.='</datalist>'.cpField('Town or city','town',(string)($record['town']??'')).cpField('Ticket link (optional)','ticket_url',(string)($record['ticket_url']??''),'url');
  $body.='<details><summary>More options</summary>'.cpField('Start time (optional)','start_time',(string)($record['start_time']??''),'time').'</details>';
  $body.=cpGigPreviewMarkup($site);
  if($alert!=='' && str_contains($alert,'Possible duplicate'))$body.='<label class="check-inline"><input type="checkbox" name="confirm_duplicate" value="1"> I have checked and these are separate performances</label>';
  $body.='<div class="form-actions"><button name="action" value="publish">Save as published</button><button class="subtle" name="action" value="save_draft">Save as draft</button></div></form></section>';
  cpPage('backstage · gigs',$body,$user);
 }
 http_response_code(404);cpPage('Not found',cpAlert('This page does not exist.'),$user);
}
