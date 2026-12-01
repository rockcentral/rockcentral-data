<?php
declare(strict_types=1);
/** Adapter to Richard's existing private SQLite/content model, without copying the data. */
require_once __DIR__.'/bootstrap.php';
function cpRichardAvailable(): bool {
    $path=cpConfig('RICHARD_CORE');
    return $path!=='' && is_file($path);
}
function cpRichardDb(): PDO {
    if(!cpRichardAvailable())throw new RuntimeException('Richard CMS path has not been configured');
    require_once cpConfig('RICHARD_CORE');
    return siteDB('richard');
}
function cpRichardList(string $kind): array {
    $db=cpRichardDb();
    $sql=match($kind){
        'articles'=>'SELECT id,title,status,updated_at FROM articles ORDER BY updated_at DESC LIMIT 100',
        'gigs'=>'SELECT id,date,venue,town,status FROM gigs ORDER BY date DESC LIMIT 100',
        'timeline'=>'SELECT id,year,title,image,image_alt,sort_order,status FROM timeline ORDER BY year DESC,sort_order,id DESC LIMIT 100',
        default=>throw new RuntimeException('Unsupported content type')
    };
    return $db->query($sql)->fetchAll();
}
function cpRichardGet(string $kind,int $id): ?array {
    $table=match($kind){'articles'=>'articles','gigs'=>'gigs','timeline'=>'timeline',default=>throw new RuntimeException('Unsupported content type')};
    $q=cpRichardDb()->prepare('SELECT * FROM '.$table.' WHERE id=?');$q->execute([$id]);return $q->fetch()?:null;
}
function cpRichardSave(string $kind,array $data,array $files=[]): void {
    $db=cpRichardDb();$id=max(0,(int)($data['id']??0));
    $old=$id?cpRichardGet($kind,$id):null;
    if($id && !$old)throw new RuntimeException('Record not found');
    $status=($data['status']??'draft')==='published'?'published':'draft';
    if($kind==='articles'){
        $title=trim((string)($data['title']??''));
        if($title===''||mb_strlen($title)>160)throw new RuntimeException('Article title is required');
        $slug=$old['slug']??slugify($title);
        if($slug==='')throw new RuntimeException('Invalid title');
        $body=cleanRichText((string)($data['body']??''));
        if($status==='published' && trim(strip_tags($body))==='')throw new RuntimeException('Published article needs text');
        $img=$old['featured_image']??'';
        $published=$status==='published'?($old['published_at']??gmdate('Y-m-d H:i:s')):null;
        if($id)$db->prepare('UPDATE articles SET title=?,body=?,status=?,published_at=?,updated_at=CURRENT_TIMESTAMP WHERE id=?')->execute([$title,$body,$status,$published,$id]);
        else $db->prepare('INSERT INTO articles(title,slug,body,featured_image,status,published_at) VALUES(?,?,?,?,?,?)')->execute([$title,$slug,$body,$img,$status,$published]);
        return;
    }
    if($kind==='gigs'){
        $date=trim((string)($data['date']??''));$time=trim((string)($data['time']??''));$venue=trim((string)($data['venue']??''));$town=trim((string)($data['town']??''));$url=trim((string)($data['ticket_url']??''));
        if(!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$date)||!checkdate((int)substr($date,5,2),(int)substr($date,8,2),(int)substr($date,0,4)))throw new RuntimeException('Invalid date');
        if($time!==''&&!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D',$time))throw new RuntimeException('Invalid time');
        if($venue===''||mb_strlen($venue)>180||mb_strlen($town)>140)throw new RuntimeException('Venue or town invalid');
        if($url!==''&&safeUrl($url)==='')throw new RuntimeException('Invalid ticket URL');
        if($id)$db->prepare('UPDATE gigs SET date=?,time=?,venue=?,town=?,ticket_url=?,status=?,updated_at=CURRENT_TIMESTAMP WHERE id=?')->execute([$date,$time,$venue,$town,$url,$status,$id]);
        else $db->prepare('INSERT INTO gigs(date,time,venue,town,ticket_url,status) VALUES(?,?,?,?,?,?)')->execute([$date,$time,$venue,$town,$url,$status]);
        return;
    }
    if($kind==='timeline'){
        $year=(int)($data['year']??0);$title=trim((string)($data['title']??''));$caption=trim((string)($data['caption']??''));$label=trim((string)($data['date_label']??''));$alt=trim((string)($data['image_alt']??''));
        if($year<1950||$year>2100||$title===''||mb_strlen($title)>140||mb_strlen($caption)>900||mb_strlen($label)>80||mb_strlen($alt)>180)throw new RuntimeException('Timeline details invalid');
        $image=(string)($old['image']??'');
        // Preserve Richard's existing media library and upload validator.
        // Uploads are intentionally scoped to the timeline form and to Richard's adapter.
        $newPhoto=$files['timeline_image']??null;
        if(is_array($newPhoto) && ($newPhoto['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE){
            $image=uploadSiteImage($newPhoto);
        }
        if(!empty($data['remove_image']))$image='';
        $sort=max(-1000,min(1000,(int)($data['sort_order']??($old['sort_order']??0))));
        if($status==='published' && (!preg_match('#^/performers/richard-morton/media/[a-f0-9]{32}\\.(jpg|png|webp)$#D',$image)||$alt===''))
            throw new RuntimeException('Publishing requires a timeline photo and meaningful description');
        if($id)$db->prepare('UPDATE timeline SET year=?,date_label=?,title=?,caption=?,image=?,image_alt=?,sort_order=?,status=?,updated_at=CURRENT_TIMESTAMP WHERE id=?')->execute([$year,$label,$title,$caption,$image,$alt,$sort,$status,$id]);
        else $db->prepare('INSERT INTO timeline(year,date_label,title,caption,image,image_alt,sort_order,status) VALUES(?,?,?,?,?,?,?,?)')->execute([$year,$label,$title,$caption,$image,$alt,$sort,$status]);
        return;
    }
    throw new RuntimeException('Unsupported content type');
}
function cpRichardEpkDb(): PDO {
    $db=cpRichardDb();
    $path=cpConfig('RICHARD_EPK_CORE');
    if($path===''||!is_file($path))throw new RuntimeException('The existing EPK module has not yet been connected');
    require_once $path;
    epkSchema($db);
    return $db;
}
