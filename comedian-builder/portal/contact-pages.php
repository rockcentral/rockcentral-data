<?php
declare(strict_types=1);
require_once __DIR__.'/contact.php';
function cpContactEditorRoute(string $method,array $user): never {
    $site=cpRequireSite($user,cpRequestedSite());
    $sid=rawurlencode($site['id']);
    $error='';
    if($method==='POST')try {
        cpCheckCsrf();
        $action=(string)($_POST['action']??'draft');
        cpContactSave($site,$_POST,$action);
        cpAudit($user['id'],$site['id'],'contact.'.$action);
        cpRedirect('/backstage/contact/?site='.$sid.'&saved='.$action);
    }catch(Throwable $e){$error=$e->getMessage();}
    $settings=cpContactSettings($site);
    $values=$settings['draft'];
    if($method==='POST' && $error!=='')$values=array_merge($values,array_intersect_key($_POST,array_flip(['heading','intro','method','button_text','booking_url','email'])));
    $pub=$settings['published'];
    $diff=$values!==$pub;
    $body='<p><a href="/backstage/site/?id='.$sid.'">← Your dashboard</a></p>';
    $body.=cpAlert($error);
    if(isset($_GET['saved']))$body.=cpAlert($_GET['saved']==='publish'?'Contact details published to your website.':'Contact draft saved. Your public contact details have not changed.','notice');
    $body.='<p>Update how promoters, venues and press get in touch. Your public website and press kit use the same published contact details.</p>';
    if($diff)$body.='<p class="notice">You have an unpublished contact draft. Visitors still see the last published details.</p>';
    $body.='<section class="panel"><form id="contact-editor-form" method="post">'.cpFormToken().'<input type="hidden" name="site" value="'.cpEscape($site['id']).'">';
    $body.=cpField('Section heading','heading',$values['heading'],'text',true);
    $body.=cpArea('Introduction','intro',$values['intro'],3);
    $body.='<fieldset class="contact-method-fieldset"><legend>How should people contact you?</legend>';
    foreach(['website'=>'Booking website or agent','email'=>'Email address','both'=>'Both'] as $key=>$caption){
        $body.='<label class="check-inline"><input type="radio" name="method" value="'.$key.'" '.($values['method']===$key?'checked':'').'>'.cpEscape($caption).'</label>';
    }
    $body.='</fieldset>';
    $body.='<div data-contact-fields="website">'.cpField('Button text','button_text',$values['button_text']).cpField('Booking website (HTTPS)','booking_url',$values['booking_url'],'url').'</div>';
    $body.='<div data-contact-fields="email">'.cpField('Public booking email','email',$values['email'],'email').'</div>';
    $body.='<section class="editor-preview" aria-label="Contact preview"><div class="editor-preview-heading"><div><strong>Live preview</strong><p>Updates as you type. This is a preview, not a published change.</p></div><span class="preview-status">Unsaved</span></div>';
    $style=cpSectionStyle($site['id'],'contact');
    $background=$style['background']?:'#ed963e';$ink=$style['text_colour']?:'#21180f';$accent=$style['accent']?:'#24201e';
    $body.='<div id="contact-preview" class="contact-live-preview" style="--contact-bg:'.cpEscape($background).';--contact-ink:'.cpEscape($ink).';--contact-button:'.cpEscape($accent).'">';
    $body.='<h2 data-contact-preview="heading">'.cpEscape($values['heading']).'</h2><p data-contact-preview="intro">'.cpEscape($values['intro']).'</p><div class="contact-preview-actions"><span class="contact-preview-button" data-contact-preview="website">'.cpEscape($values['button_text']).'</span><span class="contact-preview-button" data-contact-preview="email">Email bookings</span></div></div>';
    $body.='<p class="preview-caveat">The preview uses the section colours configured in designer. The live homepage keeps Richard’s existing contact layout.</p></section>';
    $body.='<div class="form-actions"><button name="action" value="publish">Save and publish</button><button name="action" value="draft" class="subtle">Save as draft</button></div></form></section>';
    $pubLink=$pub['method']==='email'?$pub['email']:$pub['booking_url'];
    $body.='<section class="panel"><h2>Currently published</h2><p><strong>'.cpEscape($pub['heading']).'</strong></p><p>'.cpEscape($pub['intro']).'</p><p>'.cpEscape($pubLink).'</p></section>';
    cpPage('backstage · contact & bookings',$body,$user);
}
