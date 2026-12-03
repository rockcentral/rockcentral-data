<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__).'/lib/loyalty.php';

function ensure(bool $condition, string $message): void {
    if (!$condition) throw new RuntimeException($message);
}
function must_fail(callable $action, string $message): void {
    try { $action(); } catch (DomainException|InvalidArgumentException $e) { return; }
    throw new RuntimeException($message);
}

$base = sys_get_temp_dir().'/rc-lucky-seven-'.bin2hex(random_bytes(8));
mkdir($base, 0700);
mkdir($base.'/public', 0700);
$_SERVER['DOCUMENT_ROOT'] = $base.'/public';
putenv('RC_REWARDS_DATA_DIR='.$base.'/private');
$tz = new DateTimeZone('Europe/London');

try {
    $now = new DateTimeImmutable('2026-12-03 20:00:00', $tz);
    register_member('Claire', 'claire@example.invalid', false, $now);
    register_member('Solo', 'solo@example.invalid', false, $now);
    register_member('Half', 'half@example.invalid', false, $now);
    $registered = array_map(static fn(string $s) => json_decode($s, true, 512, JSON_THROW_ON_ERROR),
        file(rewards_store(), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES));
    [$claire, $solo, $half] = array_column($registered, 'member_id');

    // Twelve independent gigs, one a month. No consecutive attendance requirement.
    $events = [];
    $at = [];
    for ($i = 0; $i < 12; $i++) {
        $day = (new DateTimeImmutable('2027-01-07 20:00:00', $tz))->modify("+".$i." months");
        $id = 'belper-'.$day->format('Y-m-d');
        $events[] = [
            'id' => $id,
            'name' => 'Belper Comedy Club',
            'loyalty_eligible' => true,
            'checkin_opens_at' => $day->setTime(18, 0)->format(DATE_ATOM),
            'checkin_closes_at' => $day->setTime(23, 0)->format(DATE_ATOM),
        ];
        $at[] = ['id' => $id, 'time' => $day];
    }
    $events[] = [
        'id' => 'special-excluded',
        'name' => 'Special show',
        'loyalty_eligible' => false,
        'checkin_opens_at' => $at[0]['time']->setTime(18,0)->format(DATE_ATOM),
        'checkin_closes_at' => $at[0]['time']->setTime(23,0)->format(DATE_ATOM),
    ];
    file_put_contents(loyalty_path('events.json'), json_encode($events, JSON_THROW_ON_ERROR));
    chmod(loyalty_path('events.json'), 0600);

    must_fail(fn() => loyalty_checkin(str_repeat('a', 32), $at[0]['id'], 1, $at[0]['time']),
        'Unknown member was accepted');
    must_fail(fn() => loyalty_checkin($claire, 'invented-event', 1, $at[0]['time']),
        'Unknown event was accepted');
    must_fail(fn() => loyalty_checkin($claire, 'special-excluded', 1, $at[0]['time']),
        'Ineligible event was accepted');
    must_fail(fn() => loyalty_checkin($claire, $at[0]['id'], 1, $at[0]['time']->modify('+1 day')),
        'Outside check-in window accepted');

    $mixed = [4, 2, 3, 4, 3, 2];
    foreach ($mixed as $i => $count) {
        $result = loyalty_checkin($claire, $at[$i]['id'], $count, $at[$i]['time']);
        ensure($result['visits_on_card'] === $i + 1, 'Incorrect stamp position');
        if ($i !== 5) ensure($result['reward'] === null, 'Reward awarded too soon');
    }
    ensure($result['reward']['quantity'] === 3, '18 admissions should earn 3 tickets');
    ensure($result['reward']['paid_admissions_in_cycle'] === 18, 'Wrong cycle sum');
    must_fail(fn() => loyalty_checkin($claire, $at[0]['id'], 50, $at[0]['time']),
        'Same gig accepted twice');
    $card = loyalty_card($claire);
    ensure($card['total_visits'] === 6 && $card['current_card_visits'] === 0, 'Card did not reset');
    ensure(count($card['rewards_issued']) === 1, 'Reward issue missing');

    for ($i = 6; $i < 12; $i++) {
        $second = loyalty_checkin($claire, $at[$i]['id'], 1, $at[$i]['time']);
    }
    ensure($second['reward']['quantity'] === 1, 'Second cycle should be separate');
    ensure(count(loyalty_card($claire)['rewards_issued']) === 2, 'Two rewards should be retained');

    for ($i = 0; $i < 6; $i++) {
        $one = loyalty_checkin($solo, $at[$i]['id'], 1, $at[$i]['time']);
        $two = loyalty_checkin($half, $at[$i]['id'], [1,1,1,2,2,2][$i], $at[$i]['time']);
    }
    ensure($one['reward']['quantity'] === 1, 'Single customer should earn one ticket');
    ensure($two['reward']['quantity'] === 2, '9/6 must round half up to two tickets');

    $review = loyalty_checkin($solo, $at[6]['id'], 50, $at[6]['time']);
    ensure($review['checkin']['review_flag'] === true, 'Unusual group size should flag');
    ensure(loyalty_card($solo)['review_flags'] === 1, 'Review flag missing');

    ensure((fileperms(loyalty_path('ledger.jsonl')) & 0777) === 0600, 'Private ledger permissions');
    ensure(count($registered) === 3, 'Member records changed during loyalty tests');
    echo "PASS: six distinct gigs, variable group sizes, half-up rounding, nonconsecutive visits, second cycle, duplicate prevention, eligibility, check-in window, audit flags, private storage\n";
} finally {
    foreach (['ledger.jsonl', 'events.json', 'registrations.jsonl'] as $name) {
        $file = $base.'/private/'.$name;
        if (is_file($file)) unlink($file);
    }
    if (is_dir($base.'/private')) rmdir($base.'/private');
    rmdir($base.'/public');
    rmdir($base);
    putenv('RC_REWARDS_DATA_DIR');
}
