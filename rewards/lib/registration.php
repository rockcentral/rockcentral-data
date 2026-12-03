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
function register_member(string $firstName,string $lastName,string $email,bool $consent,DateTimeImmutable $now,?string $eventId=null): ?array {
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
            if ($row['email']===$email) return null;
        }
        if (!feof($fh)) throw new RuntimeException('Cannot read store');
        $row=['member_id'=>bin2hex(random_bytes(16)),'first_name'=>$firstName,'last_name'=>$lastName,'email'=>$email,
            'registered_at'=>$now->format(DATE_ATOM),'founding_member'=>true,'gift_status'=>'pending',
            'marketing_opt_in'=>$consent,'consent_version'=>'2026-12-03-v1',
            'marketing_consent_at'=>$consent?$now->format(DATE_ATOM):null,
            'event_candidate'=>$eventId ?? event_candidate($now),'attendance_verified'=>false,'email_verified'=>false];
        $line=json_encode($row,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE)."\n";
        fseek($fh,0,SEEK_END); $offset=ftell($fh);
        if ($offset===false) throw new RuntimeException('Cannot locate store end');
        if (fwrite($fh,$line)!==strlen($line)||!fflush($fh)) {
            ftruncate($fh,$offset); fflush($fh); throw new RuntimeException('Cannot save');
        }
        return $row;
    } finally {flock($fh,LOCK_UN); fclose($fh);}
}



/** A first-time member signing up during an open gig collects the first stamp in the same flow.
 * An already-registered email does not create a second stamp or change membership details.
 */
function rewards_register_and_stamp(string $firstName,string $lastName,string $email,bool $consent,
    ?string $eventId,int $paidAdmissions,DateTimeImmutable $now): array {
    if ($eventId !== null) {
        if ($paidAdmissions < 1 || $paidAdmissions > 100) throw new InvalidArgumentException('Invalid paid admissions');
        loyalty_event_for_checkin($eventId,$now);
    }
    $created=register_member($firstName,$lastName,$email,$consent,$now,$eventId);
    if ($created===null) return ['created'=>false,'stamped'=>false];
    if ($eventId!==null) loyalty_checkin($created['member_id'],$eventId,$paidAdmissions,$now);
    return ['created'=>true,'stamped'=>$eventId!==null];
}

/** Member card identity. Bare email addresses never authorise an attendance check-in. */
function rewards_member_by_email(string $email): ?array {
    $path = rewards_store();
    if (!is_file($path)) return null;
    $fh = fopen($path,'rb');
    if (!$fh) throw new RuntimeException('Member records unavailable');
    try {
        if (!flock($fh,LOCK_SH)) throw new RuntimeException('Member records unavailable');
        while (($line=fgets($fh))!==false) {
            $row=json_decode($line,true,512,JSON_THROW_ON_ERROR);
            if (!is_array($row) || !isset($row['email'])) throw new RuntimeException('Invalid member record');
            if (hash_equals((string)$row['email'],$email)) return $row;
        }
        if (!feof($fh)) throw new RuntimeException('Cannot read members');
    } finally {flock($fh,LOCK_UN);fclose($fh);}
    return null;
}
function rewards_member_by_id(string $memberId): ?array {
    if (!preg_match('/^[a-f0-9]{32}$/D',$memberId)) return null;
    $path=rewards_store();
    if (!is_file($path)) return null;
    $fh=fopen($path,'rb');
    if (!$fh) throw new RuntimeException('Member records unavailable');
    try {
        if (!flock($fh,LOCK_SH)) throw new RuntimeException('Member records unavailable');
        while (($line=fgets($fh))!==false) {
            $row=json_decode($line,true,512,JSON_THROW_ON_ERROR);
            if (!is_array($row)||!isset($row['member_id'])) throw new RuntimeException('Invalid member record');
            if (hash_equals((string)$row['member_id'],$memberId)) return $row;
        }
        if (!feof($fh)) throw new RuntimeException('Cannot read members');
    } finally {flock($fh,LOCK_UN);fclose($fh);}
    return null;
}
function rewards_private_file(string $name): string {
    if (!in_array($name,['auth_links.jsonl','cookie-key.bin'],true)) throw new InvalidArgumentException('Unexpected file');
    return dirname(rewards_store()).'/'.$name;
}
function rewards_append_locked($fh,array $row): void {
    fseek($fh,0,SEEK_END);
    $offset=ftell($fh);
    if ($offset===false) throw new RuntimeException('Cannot find ledger end');
    $line=json_encode($row,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE)."\n";
    if (fwrite($fh,$line)!==strlen($line)||!fflush($fh)) {
        ftruncate($fh,$offset);fflush($fh);throw new RuntimeException('Unable to save');
    }
}
function rewards_auth_log(callable $callback) {
    $path=rewards_private_file('auth_links.jsonl');
    if (is_link($path)) throw new RuntimeException('Unsafe sign-in store');
    $mask=umask(0077);
    try {$fh=fopen($path,'c+b');} finally {umask($mask);}
    if (!$fh) throw new RuntimeException('Sign-in unavailable');
    try {
        if (!chmod($path,0600)||!flock($fh,LOCK_EX)) throw new RuntimeException('Sign-in unavailable');
        rewind($fh);
        $rows=[];
        while (($line=fgets($fh))!==false) {
            $row=json_decode($line,true,512,JSON_THROW_ON_ERROR);
            if (!is_array($row)||!isset($row['kind'])) throw new RuntimeException('Invalid sign-in record');
            $rows[]=$row;
        }
        if (!feof($fh)) throw new RuntimeException('Cannot read sign-in records');
        return $callback($fh,$rows);
    } finally {flock($fh,LOCK_UN);fclose($fh);}
}
function rewards_request_signin(string $email,DateTimeImmutable $now,bool $fromScan=false): bool {
    $email=strtolower(trim($email));
    if (!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($email)>254) throw new InvalidArgumentException('Invalid email');
    $member=rewards_member_by_email($email);
    // Same message for unknown and registered emails to prevent account enumeration.
    if ($member===null) return true;
    $when=$now->getTimestamp();
    $token=bin2hex(random_bytes(32));
    $hash=hash('sha256',$token);
    $issue=rewards_auth_log(static function($fh,$rows) use ($member,$hash,$when): bool {
        $recent=0;
        foreach ($rows as $row) {
            if ($row['kind']==='issued' && ($row['member_id']??'')===$member['member_id']
                 && ($row['issued_at']??0)>$when-3600) $recent++;
        }
        if ($recent>=6) return false;
        rewards_append_locked($fh,[
            'kind'=>'issued','member_id'=>$member['member_id'],'hash'=>$hash,
            'issued_at'=>$when,'expires_at'=>$when+1200
        ]);
        return true;
    });
    if (!$issue) return true;
    $link='https://rockcentralpromotions.com/rewards/?verify='.$token.($fromScan?'&checkin=1':'');
    $subject='Your RockCentral Rewards sign-in link';
    $message="Hello,\n\nUse this secure link to open your RockCentral Rewards loyalty card:\n\n".
        $link."\n\nIt expires in 20 minutes and can only be used once.\n\n".
        "If you did not request it, you can ignore this email.\n\nRockCentral Promotions";
    $headers=['From: RockCentral Rewards <bookings@rockcentralpromotions.com>',
        'Reply-To: bookings@rockcentralpromotions.com','Content-Type: text/plain; charset=UTF-8'];
    if (!mail($email,$subject,$message,implode("\r\n",$headers))) {
        error_log('RockCentral Rewards sign-in mail transport failed');
        return false;
    }
    return true;
}
/** Inspect an emailed sign-in link without consuming it (email scanners perform GET requests). */
function rewards_signin_link_valid(string $token,DateTimeImmutable $now): bool {
    if (!preg_match('/^[a-f0-9]{64}$/D',$token)) return false;
    $hash=hash('sha256',$token);
    $at=$now->getTimestamp();
    return rewards_auth_log(static function($fh,$rows) use ($hash,$at): bool {
        $issued=null;
        $used=false;
        foreach ($rows as $row) {
            if (($row['hash']??'')!==$hash) continue;
            if ($row['kind']==='issued') $issued=$row;
            if ($row['kind']==='consumed') $used=true;
        }
        return $issued!==null && !$used && (int)($issued['expires_at']??0)>=$at;
    });
}
function rewards_consume_signin(string $token,DateTimeImmutable $now): ?string {
    if (!preg_match('/^[a-f0-9]{64}$/D',$token)) return null;
    $hash=hash('sha256',$token);
    $nowSeconds=$now->getTimestamp();
    return rewards_auth_log(static function($fh,$rows) use ($hash,$nowSeconds): ?string {
        $found=null;$used=false;
        foreach ($rows as $row) {
            if (($row['hash']??'')!==$hash) continue;
            if ($row['kind']==='issued') $found=$row;
            if ($row['kind']==='consumed') $used=true;
        }
        if ($found===null||$used||($found['expires_at']??0)<$nowSeconds) return null;
        rewards_append_locked($fh,['kind'=>'consumed','hash'=>$hash,'used_at'=>$nowSeconds]);
        return (string)$found['member_id'];
    });
}
function rewards_cookie_key(): string {
    $path=rewards_private_file('cookie-key.bin');
    if (is_link($path)) throw new RuntimeException('Unsafe sign-in key');
    if (!file_exists($path)) {
        $mask=umask(0077);
        try {$fh=@fopen($path,'xb');} finally {umask($mask);}
        if ($fh) {
            $secret=random_bytes(32);
            try {
                if (fwrite($fh,$secret)!==32||!fflush($fh)) throw new RuntimeException('Could not create sign-in key');
            } finally {fclose($fh);}
        }
    }
    if (is_link($path)||!is_file($path)||!chmod($path,0600)) throw new RuntimeException('Sign-in key unavailable');
    $secret=file_get_contents($path);
    if (!is_string($secret)||strlen($secret)!==32) throw new RuntimeException('Invalid sign-in key');
    return $secret;
}
function rewards_set_member_cookie(string $memberId,DateTimeImmutable $now): void {
    $expiry=$now->getTimestamp()+60*60*24*30;
    $body=$memberId.'.'.$expiry;
    $signed=$body.'.'.hash_hmac('sha256',$body,rewards_cookie_key());
    setcookie('rc_rewards_member',$signed,[
        'expires'=>$expiry,'path'=>'/rewards/','secure'=>true,
        'httponly'=>true,'samesite'=>'Lax'
    ]);
}
function rewards_current_member(DateTimeImmutable $now): ?array {
    $cookie=$_COOKIE['rc_rewards_member']??'';
    if (!is_string($cookie)||strlen($cookie)>200) return null;
    $parts=explode('.',$cookie);
    if (count($parts)!==3||!preg_match('/^[a-f0-9]{32}$/D',$parts[0])
        ||!ctype_digit($parts[1])||strlen($parts[1])>12||!preg_match('/^[a-f0-9]{64}$/D',$parts[2])) return null;
    if ((int)$parts[1]<$now->getTimestamp()) return null;
    $body=$parts[0].'.'.$parts[1];
    if (!hash_equals(hash_hmac('sha256',$body,rewards_cookie_key()),$parts[2])) return null;
    return rewards_member_by_id($parts[0]);
}

/**
 * Lucky Seven domain and private JSONL ledger.
 *
 * No HTTP endpoint is included. Call these functions only after a member's
 * email has been verified. The existing public sign-up form remains unchanged.
 */


const LOYALTY_VISITS_PER_CARD = 6;

function loyalty_path(string $filename): string {
    if (!in_array($filename, ['events.json', 'ledger.jsonl'], true)) {
        throw new InvalidArgumentException('Unsupported private file');
    }
    return dirname(rewards_store()).'/'.$filename;
}

function loyalty_member_exists(string $memberId): bool {
    if (!preg_match('/^[a-f0-9]{32}$/D', $memberId)) return false;
    $handle = fopen(rewards_store(), 'rb');
    if ($handle === false) throw new RuntimeException('Member store unavailable');
    try {
        if (!flock($handle, LOCK_SH)) throw new RuntimeException('Member store unavailable');
        while (($line = fgets($handle)) !== false) {
            $row = json_decode($line, true, 512, JSON_THROW_ON_ERROR);
            if (!is_array($row)) throw new RuntimeException('Invalid member record');
            if (isset($row['member_id']) && hash_equals((string)$row['member_id'], $memberId)) return true;
        }
        if (!feof($handle)) throw new RuntimeException('Cannot read member store');
        return false;
    } finally {
        flock($handle, LOCK_UN);
        fclose($handle);
    }
}


/** Pilot show register: override with private events.json when schedule sync is ready. */
function rewards_schedule(): array {
    $path = loyalty_path('events.json');
    if (!file_exists($path)) {
        return [[
            'id'=>'belper-2026-12-03',
            'name'=>'Belper Comedy Club',
            'loyalty_eligible'=>true,
            'checkin_opens_at'=>'2026-12-03T18:00:00+00:00',
            'checkin_closes_at'=>'2026-12-04T00:00:00+00:00',
        ]];
    }
    if (is_link($path)) throw new RuntimeException('Unsafe gig register');
    $fh = fopen($path, 'rb');
    if ($fh === false) throw new RuntimeException('Gig register unavailable');
    try {
        if (!flock($fh, LOCK_SH)) throw new RuntimeException('Gig register unavailable');
        $raw = stream_get_contents($fh, 2000001);
        if ($raw === false || strlen($raw) > 2000000) throw new RuntimeException('Invalid gig register');
    } finally { flock($fh, LOCK_UN); fclose($fh); }
    $events = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
    if (!is_array($events) || array_values($events)!==$events) throw new RuntimeException('Invalid gig register');
    return $events;
}
function loyalty_event_for_checkin(string $eventId, DateTimeImmutable $at): array {
    if (!preg_match('/^[a-z0-9][a-z0-9_-]{2,79}$/D', $eventId)) throw new InvalidArgumentException('Invalid gig identifier');
    foreach (rewards_schedule() as $event) {
        if (!is_array($event) || ($event['id'] ?? '') !== $eventId) continue;
        if (($event['loyalty_eligible'] ?? false) !== true) throw new DomainException('Gig is not eligible');
        if (!isset($event['checkin_opens_at'],$event['checkin_closes_at'])) throw new RuntimeException('Missing check-in window');
        $opens = new DateTimeImmutable((string)$event['checkin_opens_at']);
        $closes = new DateTimeImmutable((string)$event['checkin_closes_at']);
        if ($closes <= $opens) throw new RuntimeException('Invalid check-in window');
        if ($at < $opens || $at >= $closes) throw new DomainException('Check-in is closed');
        return $event;
    }
    throw new DomainException('Unknown gig');
}
function rewards_open_gigs(DateTimeImmutable $at): array {
    $open = [];
    foreach (rewards_schedule() as $event) {
        if (!is_array($event) || ($event['loyalty_eligible'] ?? false) !== true) continue;
        if (!isset($event['id'],$event['name'],$event['checkin_opens_at'],$event['checkin_closes_at'])) continue;
        $opens = new DateTimeImmutable((string)$event['checkin_opens_at']);
        $closes = new DateTimeImmutable((string)$event['checkin_closes_at']);
        if ($closes > $opens && $at >= $opens && $at < $closes) $open[]=$event;
    }
    return $open;
}

/** The permanent QR uses /rewards/. During an eligible gig it must offer check-in directly. */
function rewards_should_show_checkin(bool $fromScan,array $openGigs): bool {
    return $fromScan || $openGigs!==[];
}

/** Half-up rounding means 9 admissions over 6 visits earns 2 free tickets. */
function loyalty_ticket_quantity(int $paidAdmissions): int {
    if ($paidAdmissions < LOYALTY_VISITS_PER_CARD) {
        throw new InvalidArgumentException('Each visit needs at least one paid admission');
    }
    return intdiv($paidAdmissions + intdiv(LOYALTY_VISITS_PER_CARD, 2), LOYALTY_VISITS_PER_CARD);
}

function loyalty_ledger_rows($handle): array {
    rewind($handle);
    $rows = [];
    while (($line = fgets($handle)) !== false) {
        $row = json_decode($line, true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($row) || !isset($row['kind'], $row['member_id'])) {
            throw new RuntimeException('Invalid loyalty record');
        }
        $rows[] = $row;
    }
    if (!feof($handle)) throw new RuntimeException('Cannot read loyalty ledger');
    return $rows;
}

/**
 * The group leader makes one self-reported, paid-admissions check-in per gig.
 * A whole six-gig cycle is awarded in the SAME locked append as visit six.
 * Guest counts are reviewed, not blocked, when unusually high.
 */
function loyalty_checkin(string $memberId, string $eventId, int $paidAdmissions, DateTimeImmutable $at): array {
    if ($paidAdmissions < 1 || $paidAdmissions > 100) {
        throw new InvalidArgumentException('Invalid paid admissions');
    }
    if (!loyalty_member_exists($memberId)) throw new DomainException('Unknown member');
    loyalty_event_for_checkin($eventId, $at);
    $path = loyalty_path('ledger.jsonl');
    if (is_link($path)) throw new RuntimeException('Unsafe ledger');
    $old = umask(0077);
    try { $handle = fopen($path, 'c+b'); } finally { umask($old); }
    if ($handle === false) throw new RuntimeException('Ledger unavailable');
    try {
        if (!chmod($path, 0600) || !flock($handle, LOCK_EX)) throw new RuntimeException('Ledger unavailable');
        $rows = loyalty_ledger_rows($handle);
        $visits = [];
        $issued = [];
        $redeemed = [];
        foreach ($rows as $row) {
            if ($row['member_id'] !== $memberId) continue;
            if ($row['kind'] === 'checkin') {
                if (($row['event_id'] ?? null) === $eventId) throw new DomainException('Already checked in to this gig');
                $visits[] = $row;
            }
            if ($row['kind'] === 'reward_issued') $issued[$row['id']] = true;
            if ($row['kind'] === 'reward_redeemed') $redeemed[$row['reward_id']] = true;
        }
        if (array_diff_key($issued,$redeemed)) {
            throw new DomainException('Please redeem your earned tickets before collecting your next stamp');
        }
        $number = count($visits);
        $cycle = intdiv($number, LOYALTY_VISITS_PER_CARD) + 1;
        $position = $number % LOYALTY_VISITS_PER_CARD + 1;
        $prior = array_slice($visits, -5);
        $priorCounts = array_map(static fn(array $visit): int => (int)$visit['paid_admissions'], $prior);
        sort($priorCounts, SORT_NUMERIC);
        $median = count($priorCounts) ? $priorCounts[intdiv(count($priorCounts), 2)] : 0;
        $review = $paidAdmissions >= 10 ||
            ($median > 0 && $paidAdmissions >= 2 * $median && $paidAdmissions - $median >= 4);
        $entry = [
            'kind' => 'checkin',
            'id' => bin2hex(random_bytes(16)),
            'member_id' => $memberId,
            'event_id' => $eventId,
            'paid_admissions' => $paidAdmissions,
            'cycle' => $cycle,
            'cycle_visit' => $position,
            'review_flag' => $review,
            'recorded_at' => $at->format(DATE_ATOM),
        ];
        $newRows = [$entry];
        $reward = null;
        if ($position === LOYALTY_VISITS_PER_CARD) {
            $cycleRows = array_slice($visits, -5);
            $sum = $paidAdmissions;
            foreach ($cycleRows as $row) $sum += (int)$row['paid_admissions'];
            $reward = [
                'kind' => 'reward_issued',
                'id' => bin2hex(random_bytes(16)),
                'member_id' => $memberId,
                'type' => 'lucky_seven',
                'quantity' => loyalty_ticket_quantity($sum),
                'paid_admissions_in_cycle' => $sum,
                'cycle' => $cycle,
                'issued_at' => $at->format(DATE_ATOM),
                'expires_at' => null,
                'eligible_event_id' => null,
            ];
            $newRows[] = $reward;
        }
        $payload = '';
        foreach ($newRows as $row) $payload .= json_encode($row, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)."\n";
        fseek($handle, 0, SEEK_END);
        $offset = ftell($handle);
        if ($offset === false) throw new RuntimeException('Cannot append loyalty record');
        $written = fwrite($handle, $payload);
        if ($written !== strlen($payload) || !fflush($handle)) {
            ftruncate($handle, $offset);
            fflush($handle);
            throw new RuntimeException('Unable to save check-in');
        }
        return ['checkin' => $entry, 'reward' => $reward, 'visits_on_card' => $position];
    } finally {
        flock($handle, LOCK_UN);
        fclose($handle);
    }
}

/**
 * Redemption is a separate, explicit one-time staff-witnessed gesture.
 * It does not itself check the member into a show, nor block a later free-ticket visit.
 * Its record is appended atomically under the same lock as check-ins and rewards.
 */
function loyalty_redeem_reward(string $memberId,string $rewardId,DateTimeImmutable $at): array {
    if (!loyalty_member_exists($memberId)) throw new DomainException('Unknown member');
    if (!preg_match('/^[a-f0-9]{32}$/D',$rewardId)) throw new DomainException('Invalid reward');
    $path = loyalty_path('ledger.jsonl');
    if (is_link($path)) throw new RuntimeException('Unsafe ledger');
    $old = umask(0077);
    try { $handle = fopen($path,'c+b'); } finally { umask($old); }
    if ($handle === false) throw new RuntimeException('Ledger unavailable');
    try {
        if (!chmod($path,0600) || !flock($handle,LOCK_EX)) throw new RuntimeException('Ledger unavailable');
        $rows = loyalty_ledger_rows($handle);
        $issued = null;
        foreach ($rows as $row) {
            if ($row['member_id'] !== $memberId) continue;
            if ($row['kind'] === 'reward_issued' && ($row['id'] ?? '') === $rewardId) $issued = $row;
            if ($row['kind'] === 'reward_redeemed' && ($row['reward_id'] ?? '') === $rewardId) {
                throw new DomainException('These tickets have already been redeemed');
            }
        }
        if (!$issued) throw new DomainException('Reward unavailable');
        $entry = [
            'kind' => 'reward_redeemed',
            'id' => bin2hex(random_bytes(16)),
            'reward_id' => $rewardId,
            'member_id' => $memberId,
            'quantity' => (int)$issued['quantity'],
            'redeemed_at' => $at->format(DATE_ATOM),
        ];
        $payload = json_encode($entry,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE)."\n";
        fseek($handle,0,SEEK_END);
        $offset = ftell($handle);
        if ($offset === false) throw new RuntimeException('Cannot append redemption');
        if (fwrite($handle,$payload)!==strlen($payload) || !fflush($handle)) {
            ftruncate($handle,$offset); fflush($handle);
            throw new RuntimeException('Unable to record redemption');
        }
        return $entry;
    } finally {
        flock($handle,LOCK_UN);
        fclose($handle);
    }
}

/** Read model for the future passwordless member card and admin audit screen. */
function loyalty_card(string $memberId): array {
    if (!loyalty_member_exists($memberId)) throw new DomainException('Unknown member');
    $path = loyalty_path('ledger.jsonl');
    if (!file_exists($path)) $rows = [];
    else {
        if (is_link($path)) throw new RuntimeException('Unsafe ledger');
        $handle = fopen($path, 'rb');
        if ($handle === false) throw new RuntimeException('Ledger unavailable');
        try {
            if (!flock($handle, LOCK_SH)) throw new RuntimeException('Ledger unavailable');
            $rows = loyalty_ledger_rows($handle);
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }
    $visits = [];
    $issued = [];
    $redemptions = [];
    foreach ($rows as $row) {
        if ($row['member_id'] !== $memberId) continue;
        if ($row['kind'] === 'checkin') $visits[] = $row;
        if ($row['kind'] === 'reward_issued') $issued[] = $row;
        if ($row['kind'] === 'reward_redeemed') $redemptions[$row['reward_id']] = $row;
    }
    $pending = array_values(array_filter($issued,static fn(array $reward): bool => !isset($redemptions[$reward['id']])));
    // Six stamps remain until the earned reward is explicitly redeemed.
    // Redemption clears the display; the next check-in starts with one new stamp.
    $totalVisits = count($visits);
    $shownVisits = $totalVisits === 0 ? 0 : (($totalVisits - 1) % LOYALTY_VISITS_PER_CARD) + 1;
    $cycleComplete = $totalVisits > 0 && $totalVisits % LOYALTY_VISITS_PER_CARD === 0;
    if ($cycleComplete && $issued) {
        $latestReward = $issued[array_key_last($issued)];
        if (isset($redemptions[$latestReward['id']])) $shownVisits = 0;
    }
    $remaining = $shownVisits ? array_slice($visits,-$shownVisits) : [];
    return [
        'total_visits' => $totalVisits,
        'current_card_visits' => count($remaining),
        'current_card_paid_admissions' => array_sum(array_column($remaining,'paid_admissions')),
        'current_card' => $remaining,
        'rewards_issued' => $issued,
        'rewards_pending' => $pending,
        'rewards_redeemed' => array_values($redemptions),
        'last_redemption' => $redemptions ? end($redemptions) : null,
        'review_flags' => count(array_filter($visits,static fn(array $row): bool => ($row['review_flag'] ?? false) === true)),
    ];
}
