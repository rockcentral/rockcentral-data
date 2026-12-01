<?php
declare(strict_types=1);
require_once __DIR__.'/standard-section-pages.php';
require_once __DIR__.'/contact.php';
/** Expanded content panels within the homepage list. Forms are siblings of the layout
 * form, never nested: inputs for section order explicitly target homepage-layout-form. */
function cpHomepageEditorFields(array $site,string $key):string {
 $sid=cpEscape($site['id']);$escaped=cpEscape($key);$html='';
 if(isset(CP_EDITABLE_SECTIONS[$key])){
  $state=cpStandardSection($site,$key);$v=$state['draft'];
  $html.='<form class="homepage-content-form" data-section-content="'. $escaped .'" method="post" action="/backstage/layout/?site='.rawurlencode($site['id']).'">';
  $html.=cpFormToken().'<input type="hidden" name="site" value="'.$sid.'"><input type="hidden" name="content_key" value="'.$escaped.'">';
  if(!$state['active'])$html.='<p class="hint">Currently using the original website content. Publishing here will replace this section’s editable content.</p>';
  elseif($v!==$state['published'])$html.='<p class="hint">Unpublished changes are saved in this section.</p>';
  $html.=cpField('Section title','title',(string)($v['title']??''),'text',true);
  if($key==='about'){
   $html.='<label class="field">Biography</label><div class="basic-rich-toolbar" role="toolbar" aria-label="Biography formatting">';
   foreach(['bold'=>'Bold','italic'=>'Italic','insertUnorderedList'=>'Bulleted list','insertOrderedList'=>'Numbered list','createLink'=>'Link'] as $command=>$label)$html.='<button type="button" class="subtle" data-rich-command="'.cpEscape($command).'">'.cpEscape($label).'</button>';
   $html.='</div><div id="about-rich-editor" class="basic-rich-editor" role="textbox" aria-multiline="true" contenteditable="true">'.cpSectionCleanHtml((string)($v['body']??'')).'</div>';
   $html.='<textarea name="body" id="about-html-value" hidden>'.cpEscape((string)($v['body']??'')).'</textarea>';
   $html.='<p class="hint">Bold, italics, lists and links. Your website controls fonts and colours.</p>';
  }elseif($key==='video'){
   $html.=cpField('Featured YouTube video','video_url',(string)($v['video_url']??''),'url');
   $html.=cpField('Channel URL (optional)','channel_url',(string)($v['channel_url']??''),'url');
   $html.=cpField('Channel button text','channel_label',(string)($v['channel_label']??''));
  }else{
   $html.='<p class="hint">Keep as many quotes as you need. Choose which appear publicly.</p><div id="quote-editor-rows" class="quote-editor-rows">';
   foreach($v['quotes']??[] as $i=>$quote)$html.=cpQuoteEditorRow((int)$i,$quote);
   $html.='</div><button type="button" id="add-quote" class="subtle">+ Add quote</button>';
   $html.='<template id="quote-row-template">'.cpQuoteEditorRow(99999,['quote'=>'','source'=>'','published'=>true]).'</template>';
  }
  $html.='<div class="editor-preview-heading"><strong>Content preview</strong><span class="hint">Not the live site</span></div>';
  $html.='<div class="standard-live-preview" data-standard-preview="'.$escaped.'"><h3 class="standard-preview-title">'.cpEscape((string)($v['title']??'')).'</h3><div id="standard-preview-body"></div></div>';
  $html.='<div class="form-actions"><button type="submit" name="content_action" value="publish">Save and publish content</button><button type="submit" name="content_action" value="draft" class="subtle">Save content draft</button></div></form>';
  return $html;
 }
 if($key==='contact'){
  $state=cpContactSettings($site);$v=$state['draft'];
  $html.='<form class="homepage-contact-form" id="contact-editor-form" method="post" action="/backstage/layout/?site='.rawurlencode($site['id']).'">'.cpFormToken().'<input type="hidden" name="site" value="'.$sid.'"><input type="hidden" name="content_key" value="contact">';
  $html.=cpField('Section title','heading',(string)$v['heading'],'text',true).cpArea('Introduction','intro',(string)$v['intro'],3);
  $html.='<fieldset class="contact-method-fieldset"><legend>Contact method</legend>';
  foreach(['website'=>'Booking website','email'=>'Email','both'=>'Both'] as $method=>$label)$html.='<label class="check-inline"><input type="radio" name="method" value="'.$method.'" '.($method===$v['method']?'checked':'').'>'.cpEscape($label).'</label>';
  $html.='</fieldset><div data-contact-fields="website">'.cpField('Booking button text','button_text',(string)$v['button_text']).cpField('Booking HTTPS URL','booking_url',(string)$v['booking_url'],'url').'</div>';
  $html.='<div data-contact-fields="email">'.cpField('Public booking email','email',(string)$v['email'],'email').'</div>';
  $html.='<div id="contact-preview" class="contact-live-preview"><h3 data-contact-preview="heading">'.cpEscape((string)$v['heading']).'</h3><p data-contact-preview="intro">'.cpEscape((string)$v['intro']).'</p><div class="contact-preview-actions"><span class="contact-preview-button" data-contact-preview="website"></span><span class="contact-preview-button" data-contact-preview="email"></span></div></div>';
  $html.='<div class="form-actions"><button type="submit" name="content_action" value="publish">Save and publish content</button><button type="submit" name="content_action" value="draft" class="subtle">Save content draft</button></div></form>';
  return $html;
 }
 $special=['gigs'=>['Gigs','gigs/','Manage dates, venues and tickets'], 'news'=>['News','content/','Manage published articles'], 'timeline'=>['Career timeline','content/','Manage career highlights']];
 if(isset($special[$key])&&($key==='gigs'||($site['adapter']??'')==='richard')){
  [$label,$route,$description]=$special[$key];
  $query=$route==='content/'?'&kind='.($key==='news'?'articles':'timeline'):'';
  return '<p>'.cpEscape($description).' in the existing editor.</p><a class="button subtle" href="/backstage/'.$route.'?site='.rawurlencode($site['id']).$query.'">Manage '.cpEscape($label).'</a>';
 }
 if($key==='hero')return '<p class="hint">The introduction is currently a protected design section. Its headline and photograph are not editable from backstage.</p>';
 return '<p class="hint">This section has no content editor. You can show, hide or reposition it here without changing its contents.</p>';
}
