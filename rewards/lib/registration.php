<?php
declare(strict_types=1);
function event_candidate(DateTimeImmutable $now): ?string {
    $local=$now->setTimezone(new DateTimeZone('Europe/London'));
    // Pilot only. Replace with the authoritative RockCentral schedule before launch.
    $windows=[
        ['id'=>'belper-2026-12-03','start'=>'2026-12-03 18:00','end'=>'2026-12-04 00:00'],
    ];
    foreach ($windows as $event) {
        if ($local>=new DateTimeImmutable($event['start'],new DateTimeZone('Europe/London')) &&
            $local<new DateTimeImmutable($event['end'],new DateTimeZone('Europe/London'))) return $event['id'];
    }
    return null;
}
function rewards_store(): string {
    $root=realpath($_SERVER['DOCUMENT_ROOT']??'');
    if (!$root || $root===DIRECTORY_SEPARATOR) throw new RuntimeException('Missing document root');
    $dir=getenv('RC_REWARDS_DATA_DIR') ?: dirname($root).'/rockcentral-private/rewards';
    if (!is_dir($dir) && !mkdir($dir,0700,true) && !is_dir($dir)) throw new RuntimeException('Cannot create store');
    $real=realpath($dir);
    if (!$real || $real===$root || str_starts_with($real,$root.DIRECTORY_SEPARATOR)) throw new RuntimeException('Unsafe data directory');
    if (!chmod($real,0700)) throw new RuntimeException('Cannot protect store');
    $path=$real.'/registrations.jsonl';
    if (is_link($path)) throw new RuntimeException('Unsafe data file');
    return $path;
}
function register_member(string $name,string $email,bool $consent,DateTimeImmutable $now): void {
    $path=rewards_store();
    $old=umask(0077);
    try {$fh=fopen($path,'c+b');} finally {umask($old);}
    if (!$fh) throw new RuntimeException('Cannot open store');
    try {
        if (!chmod($path,0600) || !flock($fh,LOCK_EX)) throw new RuntimeException('Cannot lock store');
        rewind($fh);
        while (($line=fgets($fh))!==false) {
            $row=json_decode($line,true,512,JSON_THROW_ON_ERROR);
            if (!is_array($row)||!isset($row['email'])) throw new RuntimeException('Invalid record');
            // Do not expose membership or change existing permissions via an unauthenticated form.
            if ($row['email']===$email) return;
        }
        if (!feof($fh)) throw new RuntimeException('Cannot read store');
        $row=['member_id'=>bin2hex(random_bytes(16)),'first_name'=>$name,'email'=>$email,
            'registered_at'=>$now->format(DATE_ATOM),'founding_member'=>true,'gift_status'=>'pending',
            'marketing_opt_in'=>$consent,'consent_version'=>'2026-12-03-v1',
            'marketing_consent_at'=>$consent?$now->format(DATE_ATOM):null,
            'event_candidate'=>event_candidate($now),'attendance_verified'=>false,'email_verified'=>false];
        $line=json_encode($row,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE)."\n";
        fseek($fh,0,SEEK_END); $offset=ftell($fh);
        if ($offset===false) throw new RuntimeException('Cannot locate store end');
        if (fwrite($fh,$line)!==strlen($line)||!fflush($fh)) {
            ftruncate($fh,$offset); fflush($fh); throw new RuntimeException('Cannot save');
        }
    } finally {flock($fh,LOCK_UN); fclose($fh);}
}
