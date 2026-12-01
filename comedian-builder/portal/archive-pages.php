<?php
declare(strict_types=1);
/** Richard's optional archive gallery editor. Site-scoped via existing backstage ACL. */
function cpArchiveEntries(PDO $db): array {
 return $db->query("SELECT id,title,caption,year,date_label,image,alt,provenance,sort_order,status FROM archive_items ORDER BY (year IS NULL),year,sort_order,id")->fetchAll();
}
function cpArchiveGet(PDO $db,int $id): ?array {
 $q=$db->prepare('SELECT * FROM archive_items WHERE id=?');$q->execute([$id]);return $q->fetch()?:null;
}
function cpArchiveSave(PDO $db,array $input,array $files): int {
 $id=max(0,(int)($input['id']??0));
 $old=$id?cpArchiveGet($db,$id):null;
 if($id && !$old)throw new RuntimeException('Archive item not found');
 $title=trim((string)($input['title']??''));$caption=trim((string)($input['caption']??''));
 $alt=trim((string)($input['alt']??''));$label=trim((string)($input['date_label']??''));
 $yearText=trim((string)($input['year']??''));$year=$yearText===''?null:(int)$yearText;
 $status=(string)($input['status']??'draft');$sort=(int)($input['sort_order']??($old['sort_order']??0));
 if($title===''||mb_strlen($title)>150||mb_strlen($caption)>600||mb_strlen($alt)>180||mb_strlen($label)>90)throw new RuntimeException('Check title, caption and description lengths.');
 if($alt==='')throw new RuntimeException('Add a description of the photograph for accessibility.');
 if($yearText!==''&&(!preg_match('/^(?:19|20)\d{2}$/D',$yearText)||$year<1950||$year>2100))throw new RuntimeException('Year must be between 1950 and 2100.');
 if(!in_array($status,['draft','published'],true)||$sort < -10000 || $sort > 10000)throw new RuntimeException('Invalid status or order');
 $image=(string)($old['image']??'');
 if(($files['image']['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE)$image=uploadSiteImage($files['image']);
 if(!preg_match('#^/performers/richard-morton/media/[a-f0-9]{32}\.(jpg|png|webp)$#D',$image))throw new RuntimeException('Upload a valid photograph or poster');
 if($id){
  $q=$db->prepare('UPDATE archive_items SET title=?,caption=?,year=?,date_label=?,image=?,alt=?,sort_order=?,status=?,updated_at=CURRENT_TIMESTAMP WHERE id=?');
  $q->execute([$title,$caption,$year,$label,$image,$alt,$sort,$status,$id]);
  return $id;
 }
 $q=$db->prepare("INSERT INTO archive_items(source_file,title,caption,year,date_label,image,alt,provenance,sort_order,status) VALUES(?,?,?,?,?,?,?,?,?,?)");
 $q->execute(['backstage-'.bin2hex(random_bytes(12)),$title,$caption,$year,$label,$image,$alt,'Uploaded through backstage',$sort,$status]);
 return (int)$db->lastInsertId();
}
function cpArchiveRoute(string $method,array $user): void {
 $site=cpRequireSite($user,cpRequestedSite());
 if($site['adapter']!=='richard'){http_response_code(404);exit('Not available');}
 $db=cpRichardDb();$sid=rawurlencode($site['id']);$error='';
 if($method==='POST')try {
  cpCheckCsrf();$id=cpArchiveSave($db,$_POST,$_FILES);
  cpAudit($user['id'],$site['id'],'archive.item.saved',(string)$id);
  cpRedirect('/backstage/archive/?site='.$sid.'&saved=1');
 }catch(Throwable $e){$error=$e->getMessage();}
 $id=max(0,(int)($_GET['item']??$_POST['id']??0));$record=$id?cpArchiveGet($db,$id):[];
 if($id && !$record){http_response_code(404);exit('Archive item not found');}
 if($method==='POST'&&$error!==''&&is_array($record))$record=array_merge($record,array_intersect_key($_POST,array_flip(['title','caption','year','date_label','alt','sort_order','status'])));
 $body=cpAlert($error).(isset($_GET['saved'])?cpAlert('Archive item saved.','notice'):'');
 $body.='<p><a href="/backstage/site/?id='.$sid.'">← Your dashboard</a></p><p>Manage archive posters, photographs and memorabilia. Changes are reflected in Richard’s new archive gallery.</p>';
 $body.='<section class="panel"><h2>Archive gallery · '.count(cpArchiveEntries($db)).' items</h2><p><a class="button" href="/backstage/archive/?site='.$sid.'#archive-editor">+ Add archive item</a></p><div class="archive-list">';
 foreach(cpArchiveEntries($db) as $entry){
  $body.='<a class="archive-list-item" href="/backstage/archive/?site='.$sid.'&item='.(int)$entry['id'].'#archive-editor">';
  $body.='<img src="'.cpEscape($entry['image']).'" loading="lazy" alt="" width="80" height="68">';
  $body.='<span><strong>'.cpEscape($entry['title']).'</strong><small>'.cpEscape((string)($entry['year']??'Year unknown')).' · '.cpEscape($entry['status']).'</small></span><span aria-hidden="true">Edit ›</span></a>';
 }
 $body.='</div></section><section class="panel" id="archive-editor"><h2>'.($id?'Edit archive item':'Add archive item').'</h2>';
 if($id)$body.='<p><a href="/backstage/archive/?site='.$sid.'#archive-editor">+ Add a different archive item</a></p>';
 $body.='<form method="post" enctype="multipart/form-data">'.cpFormToken().'<input type="hidden" name="site" value="'.cpEscape($site['id']).'"><input type="hidden" name="id" value="'.$id.'">';
 if($id && $record['image'])$body.='<div class="archive-editor-photo"><img src="'.cpEscape($record['image']).'" alt="'.cpEscape($record['alt']??'').'"></div>';
 $body.=cpField('Title','title',$record['title']??'','text',true);
 $body.='<div class="grid">'.cpField('Year (optional)','year',(string)($record['year']??''),'number').cpField('Date label (optional)','date_label',$record['date_label']??'').'</div>';
 $body.=cpArea('Caption','caption',$record['caption']??'').cpField('Image description for accessibility','alt',$record['alt']??'','text',true);
 $body.='<label class="field">Photograph or poster'.($id?' (optional replacement)':'').' <input type="file" accept="image/jpeg,image/png,image/webp" name="image" '.($id?'':'required').'></label>';
 $body.=cpField('Sort order','sort_order',(string)($record['sort_order']??0),'number');
 $status=$record['status']??'draft';
 $body.='<label class="field">Publication status<select name="status"><option value="draft" '.($status==='draft'?'selected':'').'>Draft</option><option value="published" '.($status==='published'?'selected':'').'>Published</option></select></label>';
 $body.='<button>Save archive item</button></form></section>';
 cpPage('backstage · Richard’s archive',$body,$user);
}
