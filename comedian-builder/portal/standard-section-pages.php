<?php
declare(strict_types=1);
require_once __DIR__.'/standard-sections.php';
function cpStandardEditorRoute(string $method,array $user):never {
 $site=cpRequireSite($user,cpRequestedSite());
 $key=(string)($_GET['section']??$_POST['section']??'');
 if(!isset(CP_EDITABLE_SECTIONS[$key]) || !in_array($key,cpFeatureSettings($site)['allowed'],true)){
  http_response_code(404);exit('Section not available');
 }
 $sid=rawurlencode($site['id']);$error='';
 if($method==='POST')try{
  cpCheckCsrf();
  $action=(string)($_POST['action']??'draft');
  cpStandardSectionSave($site,$key,$_POST,$action);
  cpAudit($user['id'],$site['id'],'standard-section.'.$key.'.'.$action);
  cpRedirect('/backstage/section-content/?site='.$sid.'&section='.rawurlencode($key).'&saved='.$action);
 }catch(Throwable $e){$error=$e->getMessage();}
 $state=cpStandardSection($site,$key);$values=$state['draft'];
 if($method==='POST'&&$error!==''){
  $values=array_merge($values,array_intersect_key($_POST,array_flip(['title','body','video_url','channel_url','channel_label','quotes'])));
 }
 $body='<p><a href="/backstage/layout/?site='.$sid.'">← Homepage layout</a></p>';
 $body.=cpAlert($error);
 if(isset($_GET['saved']))$body.=cpAlert($_GET['saved']==='publish'?'Section content published.':'Draft saved. Your public section has not changed.','notice');
 $body.='<p>Change the content here. Your website’s styling and layout are controlled separately in designer.</p>';
 if(!$state['active'])$body.='<p class="notice">This section is currently using its existing website content. Nothing will change publicly until you choose Save and publish.</p>';
 elseif($values!==$state['published'])$body.='<p class="notice">There are unpublished edits. Visitors still see the last published version.</p>';
 $body.='<section class="panel"><form id="standard-section-form" method="post" data-section="'.cpEscape($key).'">'.cpFormToken().'<input type="hidden" name="site" value="'.cpEscape($site['id']).'"><input type="hidden" name="section" value="'.cpEscape($key).'">';
 $body.=cpField('Section title','title',(string)($values['title']??''),'text',true);
 if($key==='about'){
  $body.='<label class="field">Biography</label><div class="basic-rich-toolbar" role="toolbar" aria-label="Biography formatting">';
  foreach(['bold'=>'Bold','italic'=>'Italic','insertUnorderedList'=>'Bulleted list','insertOrderedList'=>'Numbered list','createLink'=>'Link'] as $cmd=>$label){
   $body.='<button type="button" class="subtle" data-rich-command="'.cpEscape($cmd).'" aria-label="'.cpEscape($label).'">'.cpEscape($label).'</button>';
  }
  $body.='</div><div id="about-rich-editor" class="basic-rich-editor" contenteditable="true" role="textbox" aria-multiline="true" aria-label="Biography text">'.cpSectionCleanHtml((string)($values['body']??'')).'</div>';
  $body.='<textarea id="about-html-value" name="body" hidden>'.cpEscape((string)($values['body']??'')).'</textarea><p class="hint">Paragraphs, bold, italic, lists and HTTPS links only. Fonts, sizes and colours stay under designer control.</p>';
 }elseif($key==='video'){
  $body.=cpField('Featured YouTube video','video_url',(string)($values['video_url']??''),'url');
  $body.=cpField('Channel link (optional)','channel_url',(string)($values['channel_url']??''),'url');
  $body.=cpField('Channel button text','channel_label',(string)($values['channel_label']??''));
  $body.='<p class="hint">One featured YouTube video. The channel button can lead to more.</p>';
 }else{
  $quotes=$values['quotes']??[];
  $body.='<p class="hint">Store as many quotes as you need. Choose which are published; designer controls how many appear at once.</p>';
  $body.='<div id="quote-editor-rows" class="quote-editor-rows">';
  foreach($quotes as $i=>$q)$body.=cpQuoteEditorRow((int)$i,$q);
  $body.='</div><button type="button" id="add-quote" class="subtle">+ Add quote</button>';
  $body.='<template id="quote-row-template">'.cpQuoteEditorRow(99999,['quote'=>'','source'=>'','published'=>true]).'</template>';
 }
 $body.='<section class="editor-preview"><div class="editor-preview-heading"><strong>Live preview</strong><span class="preview-status">Not saved</span></div>';
 $body.='<div class="standard-live-preview" data-standard-preview="'.cpEscape($key).'"><h2 class="standard-preview-title">'.cpEscape($values['title']??'').'</h2><div id="standard-preview-body"></div></div>';
 $body.='<p class="preview-caveat">The public website uses the design chosen in designer. Existing bespoke sections remain intact.</p></section>';
 $body.='<div class="form-actions"><button type="submit" name="action" value="publish">Save and publish</button><button type="submit" name="action" value="draft" class="subtle">Save as draft</button></div></form></section>';
 cpPage('backstage · '.CP_EDITABLE_SECTIONS[$key],$body,$user);
}
function cpQuoteEditorRow(int $i,array $quote):string {
 return '<div class="quote-editor-row" data-quote-row><div class="row-heading"><strong>Quotation</strong><button type="button" class="subtle" data-remove-quote>Remove</button></div>'.
 '<label class="field">Quote<textarea name="quotes['.$i.'][quote]" rows="3" data-quote-text>'.cpEscape((string)($quote['quote']??'')).'</textarea></label>'.
 cpField('Source','quotes['.$i.'][source]',(string)($quote['source']??'')).
 '<label class="check-inline"><input type="checkbox" name="quotes['.$i.'][published]" value="1" '.(!empty($quote['published'])?'checked':'').'> Publish this quotation</label></div>';
}

function cpStandardDisplayRoute(string $method,array $user):never {
 if(!cpDesigner($user)){http_response_code(403);exit('Forbidden');}
 $site=cpRequireSite($user,cpRequestedSite());$sid=rawurlencode($site['id']);$error='';
 if($method==='POST')try{
  cpCheckCsrf();cpSaveQuoteDisplayLimit($site,(int)($_POST['quotes_visible']??0));
  cpAudit($user['id'],$site['id'],'quotes.display.updated');
  cpRedirect('/designer/section-display/?site='.$sid.'&saved=1');
 }catch(Throwable $e){$error=$e->getMessage();}
 $value=cpQuoteDisplayLimit($site);
 $body=cpAlert($error).(isset($_GET['saved'])?cpAlert('Quote display settings saved.','notice'):'');
 $body.='<p>Choose how many published quotations appear on the homepage. The comedian manages which quotes are published, but cannot change this design choice.</p>';
 $body.='<form method="post" class="panel">'.cpFormToken().'<input type="hidden" name="site" value="'.cpEscape($site['id']).'">';
 $body.='<label class="field">Number of quotes to show<select name="quotes_visible">';
 foreach([1,2,3,4,5,6,8,10] as $number)$body.='<option value="'.$number.'" '.($number===$value?'selected':'').'>'.$number.'</option>';
 $body.='</select></label><button>Save quote display</button></form>';
 cpPage('designer · Quotes & testimonials',$body,$user);
}
