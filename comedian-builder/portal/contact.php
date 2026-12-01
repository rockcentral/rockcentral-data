<?php
declare(strict_types=1);
/** One site-owned contact record, shared by homepage and EPK. */
require_once __DIR__.'/site-features.php';

function cpDefaultContact(array $site): array {
    if(($site['slug']??'')==='richard-morton')return [
        'heading'=>'Get in touch',
        'intro'=>'Interested in booking Richard for your comedy club, festival, theatre or event?',
        'method'=>'website',
        'button_text'=>'Enquire about Richard',
        'booking_url'=>'https://thecomedyclub.co.uk/comedians/richard-morton',
        'email'=>'',
    ];
    return ['heading'=>'Contact & bookings','intro'=>'','method'=>'website',
        'button_text'=>'Booking enquiries','booking_url'=>'','email'=>''];
}
function cpContactNormalise(array $input,bool $requireWorking=true): array {
    $data=[];
    $limits=['heading'=>100,'intro'=>800,'button_text'=>90,'booking_url'=>1000,'email'=>254];
    foreach($limits as $field=>$limit){
        $text=trim((string)($input[$field]??''));
        if(mb_strlen($text)>$limit)throw new RuntimeException('The '.str_replace('_',' ',$field).' field is too long.');
        $data[$field]=$text;
    }
    $method=(string)($input['method']??'');
    if(!in_array($method,['website','email','both'],true))throw new RuntimeException('Choose how people should contact you.');
    $data['method']=$method;
    if($data['heading']==='')throw new RuntimeException('Enter a heading.');
    if(in_array($method,['website','both'],true) && ($requireWorking || $data['booking_url']!=='')){
        $url=$data['booking_url'];
        if(!filter_var($url,FILTER_VALIDATE_URL) || strtolower((string)parse_url($url,PHP_URL_SCHEME))!=='https'
           || !parse_url($url,PHP_URL_HOST) || preg_match('/[\r\n]/',$url))
            throw new RuntimeException('Enter a valid HTTPS booking website.');
        if($requireWorking && $data['button_text']==='')throw new RuntimeException('Enter the booking-button text.');
    }
    if(in_array($method,['email','both'],true) && ($requireWorking || $data['email']!=='') && !filter_var($data['email'],FILTER_VALIDATE_EMAIL))
        throw new RuntimeException('Enter a valid public booking email address.');
    return $data;
}
function cpContactDb(): PDO {
    $db=cpDb();
    $db->exec("CREATE TABLE IF NOT EXISTS site_contact_settings (
        site_id TEXT PRIMARY KEY REFERENCES sites(id),
        draft_json TEXT NOT NULL, published_json TEXT NOT NULL,
        updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
    )");
    return $db;
}
function cpContactSettings(array $site): array {
    $db=cpContactDb();
    $q=$db->prepare('SELECT draft_json,published_json FROM site_contact_settings WHERE site_id=?');
    $q->execute([$site['id']]);$row=$q->fetch();
    if(!$row){
        $initial=cpDefaultContact($site);
        $json=json_encode($initial,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
        $db->prepare('INSERT OR IGNORE INTO site_contact_settings(site_id,draft_json,published_json) VALUES(?,?,?)')
          ->execute([$site['id'],$json,$json]);
        $q->execute([$site['id']]);$row=$q->fetch();
    }
    return ['draft'=>json_decode($row['draft_json'],true,512,JSON_THROW_ON_ERROR),
            'published'=>json_decode($row['published_json'],true,512,JSON_THROW_ON_ERROR)];
}
function cpContactPublic(array $site): array {
    $value=cpContactSettings($site)['published'];
    // Public JSON must not expose dormant, unpublished alternative contact details.
    if(!in_array($value['method'],['email','both'],true))$value['email']='';
    if(!in_array($value['method'],['website','both'],true))$value['booking_url']='';
    return $value;
}
function cpContactSave(array $site,array $input,string $action): void {
    if(!in_array($action,['draft','publish'],true))throw new RuntimeException('Invalid contact action.');
    $values=cpContactNormalise($input,$action==='publish');cpContactSettings($site);
    $json=json_encode($values,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
    $db=cpContactDb();
    if($action==='draft'){
        $db->prepare('UPDATE site_contact_settings SET draft_json=?,updated_at=CURRENT_TIMESTAMP WHERE site_id=?')->execute([$json,$site['id']]);
    }else{
        $db->prepare('UPDATE site_contact_settings SET draft_json=?,published_json=?,updated_at=CURRENT_TIMESTAMP WHERE site_id=?')
          ->execute([$json,$json,$site['id']]);
    }
}
