<?php
declare(strict_types=1);
/**
 * EPK extension for the single-editor Comedian Site Builder pilot.
 * Include after core.php. Private originals never sit in public_html.
 */
function epkSchema(PDO $db): void {
    $db->exec("CREATE TABLE IF NOT EXISTS epk_profiles (
        id INTEGER PRIMARY KEY CHECK(id=1),
        short_bio TEXT NOT NULL DEFAULT '',
        medium_bio TEXT NOT NULL DEFAULT '',
        long_bio TEXT NOT NULL DEFAULT '',
        credits TEXT NOT NULL DEFAULT '',
        press_quotes TEXT NOT NULL DEFAULT '',
        video_urls TEXT NOT NULL DEFAULT '',
        booking_name TEXT NOT NULL DEFAULT '',
        booking_email TEXT NOT NULL DEFAULT '',
        booking_url TEXT NOT NULL DEFAULT '',
        status TEXT NOT NULL DEFAULT 'draft' CHECK(status IN ('draft','published')),
        updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
    )");
    $db->exec("INSERT OR IGNORE INTO epk_profiles(id) VALUES(1)");
    $db->exec("CREATE TABLE IF NOT EXISTS epk_photos (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        filename TEXT NOT NULL,
        mime TEXT NOT NULL,
        caption TEXT NOT NULL DEFAULT '',
        credit TEXT NOT NULL DEFAULT '',
        alt TEXT NOT NULL DEFAULT '',
        approved INTEGER NOT NULL DEFAULT 0 CHECK(approved IN (0,1)),
        sort_order INTEGER NOT NULL DEFAULT 0,
        created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
    )");
}
function epkProfile(PDO $db): array {
    epkSchema($db);
    return $db->query('SELECT * FROM epk_profiles WHERE id=1')->fetch() ?: [];
}
function epkPhotos(PDO $db, bool $publicOnly=false): array {
    epkSchema($db);
    return $db->query('SELECT id,filename,mime,caption,credit,alt,approved,sort_order FROM epk_photos'
        .($publicOnly?' WHERE approved=1':'').' ORDER BY sort_order,id')->fetchAll();
}
function epkSaveProfile(PDO $db, array $data): void {
    epkSchema($db);
    $fields=['short_bio'=>700,'medium_bio'=>1800,'long_bio'=>6000,'credits'=>4000,
       'press_quotes'=>4000,'video_urls'=>2000,'booking_name'=>180,'booking_email'=>254,'booking_url'=>500];
    $out=[];
    foreach($fields as $key=>$max) {
        $value=trim((string)($data[$key]??''));
        if(mb_strlen($value)>$max) throw new RuntimeException("EPK field {$key} is too long");
        $out[$key]=$value;
    }
    if($out['booking_email']!=='' && !filter_var($out['booking_email'],FILTER_VALIDATE_EMAIL))
        throw new RuntimeException('Enter a valid booking email');
    if($out['booking_url']!=='' && safeUrl($out['booking_url'])==='')
        throw new RuntimeException('Enter a valid booking website URL');
    foreach(preg_split('/\R/u',$out['video_urls'])?:[] as $url)
        if(trim($url)!=='' && safeUrl(trim($url))==='') throw new RuntimeException('Video links must be HTTPS URLs');
    $status=($data['status']??'draft')==='published'?'published':'draft';
    if($status==='published' && $out['short_bio']==='')
        throw new RuntimeException('Add a short biography before publishing');
    $sql='UPDATE epk_profiles SET '.implode(',',array_map(static fn($key)=>$key.'=?',array_keys($fields))).',status=?,updated_at=CURRENT_TIMESTAMP WHERE id=1';
    $db->prepare($sql)->execute([...array_values($out),$status]);
}
function epkPhotoRoot(string $site='richard'): string {
    return __DIR__.'/epk-originals/'.siteKey($site);
}
function epkUploadPhoto(PDO $db, array $file, string $site='richard'): int {
    epkSchema($db);
    if(($file['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK)throw new RuntimeException('Photo upload failed');
    if(($file['size']??0)<1 || $file['size']>20*1024*1024 || !is_uploaded_file((string)$file['tmp_name']))
        throw new RuntimeException('The original must be a JPEG, PNG or WebP under 20 MB');
    $info=@getimagesize((string)$file['tmp_name']);
    $mime=$info['mime']??'';
    $extension=match($mime){'image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp',default=>''};
    if(!$extension || ($info[0]??0)<500 || ($info[1]??0)<500 || ($info[0]??0)>10000 || ($info[1]??0)>10000 || (($info[0]??0)*($info[1]??0))>36000000)
        throw new RuntimeException('Upload a valid image between 500 and 10,000 pixels in each dimension');
    $root=epkPhotoRoot($site);
    if(!is_dir($root) && !mkdir($root,0700,true))throw new RuntimeException('Cannot prepare private photo storage');
    $name=bin2hex(random_bytes(20)).'.'.$extension;
    if(!function_exists('imagecreatefromstring') || !function_exists('imagejpeg'))
        throw new RuntimeException('Image processing is unavailable on this server');
    $source=@imagecreatefromstring((string)file_get_contents($file['tmp_name']));
    if(!$source) throw new RuntimeException('Cannot decode this image');
    $width=imagesx($source);$height=imagesy($source);
    $scale=min(1,960/max($width,$height));
    $preview=imagecreatetruecolor(max(1,(int)round($width*$scale)),max(1,(int)round($height*$scale)));
    imagefill($preview,0,0,imagecolorallocate($preview,255,255,255));
    imagecopyresampled($preview,$source,0,0,0,0,imagesx($preview),imagesy($preview),$width,$height);
    $previewPath=$root.'/'.$name.'.preview.jpg';
    $previewOK=imagejpeg($preview,$previewPath,78);
    imagedestroy($preview);imagedestroy($source);
    if(!$previewOK) throw new RuntimeException('Cannot generate web-sized preview');
    chmod($previewPath,0600);
    if(!move_uploaded_file((string)$file['tmp_name'],$root.'/'.$name))
        throw new RuntimeException('Could not store original photograph');
    chmod($root.'/'.$name,0600);
    try {
        $db->prepare('INSERT INTO epk_photos(filename,mime) VALUES(?,?)')->execute([$name,$mime]);
        return (int)$db->lastInsertId();
    } catch(Throwable $e) { @unlink($root.'/'.$name);@unlink($previewPath);throw $e; }
}
function epkUpdatePhoto(PDO $db, array $data): void {
    epkSchema($db);
    $id=(int)($data['photo_id']??0);
    $q=$db->prepare('SELECT id FROM epk_photos WHERE id=?');$q->execute([$id]);
    if(!$q->fetch())throw new RuntimeException('Photo not found');
    $values=[];
    foreach(['caption'=>300,'credit'=>240,'alt'=>240] as $key=>$limit) {
        $value=trim((string)($data[$key]??''));
        if(mb_strlen($value)>$limit)throw new RuntimeException('Photo caption or credit is too long');
        $values[]=$value;
    }
    $approved=!empty($data['approved'])?1:0;
    // Photographer attribution is strongly encouraged; deliberate blank credits remain possible.
    $values[]=$approved;
    $values[]=max(-1000,min(1000,(int)($data['sort_order']??0)));
    $values[]=$id;
    $db->prepare('UPDATE epk_photos SET caption=?,credit=?,alt=?,approved=?,sort_order=? WHERE id=?')->execute($values);
}
/** Serve only approved originals and only while the EPK itself is published. */
function epkServePhoto(PDO $db, int $id, bool $download=false, string $site='richard'): void {
    $profile=epkProfile($db);
    if(($profile['status']??'draft')!=='published') {http_response_code(404);exit('Not found');}
    $q=$db->prepare('SELECT filename,mime FROM epk_photos WHERE id=? AND approved=1');$q->execute([$id]);
    $photo=$q->fetch();
    if(!$photo || !preg_match('/^[a-f0-9]{40}\.(jpg|png|webp)$/D',$photo['filename']))
        {http_response_code(404);exit('Not found');}
    $path=epkPhotoRoot($site).'/'.$photo['filename'].($download?'':'.preview.jpg');
    if(!is_file($path)){http_response_code(404);exit('Not found');}
    header('Content-Type: '.($download?$photo['mime']:'image/jpeg'));
    header('Content-Length: '.filesize($path));
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: public, max-age=3600');
    header('Content-Disposition: '.($download?'attachment':'inline').'; filename="richard-morton-publicity-'.$id.'.'.pathinfo($path,PATHINFO_EXTENSION).'"');
    readfile($path);exit;
}
