<?php
declare(strict_types=1);

/**
 * Lucky Seven domain and private JSONL ledger.
 *
 * No HTTP endpoint is included. Call these functions only after a member's
 * email has been verified. The existing public sign-up form remains unchanged.
 */
require_once __DIR__.'/registration.php';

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

function loyalty_event_for_checkin(string $eventId, DateTimeImmutable $at): array {
    if (!preg_match('/^[a-z0-9][a-z0-9_-]{2,79}$/D', $eventId)) {
        throw new InvalidArgumentException('Invalid gig identifier');
    }
    $path = loyalty_path('events.json');
    if (!is_file($path) || is_link($path)) throw new RuntimeException('Gig register not configured');
    $handle = fopen($path, 'rb');
    if ($handle === false) throw new RuntimeException('Gig register unavailable');
    try {
        if (!flock($handle, LOCK_SH)) throw new RuntimeException('Gig register unavailable');
        $raw = stream_get_contents($handle, 2_000_001);
        if ($raw === false || strlen($raw) > 2_000_000) throw new RuntimeException('Invalid gig register');
    } finally {
        flock($handle, LOCK_UN);
        fclose($handle);
    }
    $events = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
    if (!is_array($events) || !array_is_list($events)) throw new RuntimeException('Invalid gig register');
    foreach ($events as $event) {
        if (!is_array($event) || ($event['id'] ?? null) !== $eventId) continue;
        if (($event['loyalty_eligible'] ?? false) !== true) throw new DomainException('Gig is not eligible');
        if (!isset($event['checkin_opens_at'], $event['checkin_closes_at'])) {
            throw new RuntimeException('Gig check-in times missing');
        }
        $opens = new DateTimeImmutable((string)$event['checkin_opens_at']);
        $closes = new DateTimeImmutable((string)$event['checkin_closes_at']);
        if ($closes <= $opens) throw new RuntimeException('Invalid gig check-in window');
        if ($at < $opens || $at >= $closes) throw new DomainException('Check-in is closed');
        return $event;
    }
    throw new DomainException('Unknown gig');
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
        foreach ($rows as $row) {
            if ($row['kind'] !== 'checkin' || $row['member_id'] !== $memberId) continue;
            if (($row['event_id'] ?? null) === $eventId) throw new DomainException('Already checked in to this gig');
            $visits[] = $row;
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
    foreach ($rows as $row) {
        if ($row['member_id'] !== $memberId) continue;
        if ($row['kind'] === 'checkin') $visits[] = $row;
        if ($row['kind'] === 'reward_issued') $issued[] = $row;
    }
    $remaining = array_slice($visits, intdiv(count($visits), LOYALTY_VISITS_PER_CARD) * LOYALTY_VISITS_PER_CARD);
    return [
        'total_visits' => count($visits),
        'current_card_visits' => count($remaining),
        'current_card_paid_admissions' => array_sum(array_column($remaining, 'paid_admissions')),
        'current_card' => $remaining,
        'rewards_issued' => $issued,
        'review_flags' => count(array_filter($visits, static fn(array $row): bool => ($row['review_flag'] ?? false) === true)),
    ];
}
