<?php
declare(strict_types=1);
date_default_timezone_set('Europe/London');
ini_set('session.use_strict_mode','1');
session_name('rc_rewards');
$https=!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off';
session_set_cookie_params(['lifetime'=>0,'path'=>'/rewards/','secure'=>$https,'httponly'=>true,'samesite'=>'Lax']);
session_start();
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header('X-Frame-Options: DENY');
$styleNonce=base64_encode(random_bytes(18));
$cssContent=file_get_contents(__DIR__.'/assets/rewards.css');
if ($cssContent===false) {http_response_code(503);exit('Page temporarily unavailable.');}
header("Content-Security-Policy: default-src 'self'; style-src 'self' 'nonce-{$styleNonce}' https://fonts.googleapis.com; script-src 'self' 'nonce-{$styleNonce}'; font-src 'self' https://fonts.gstatic.com; img-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
$_SESSION['csrf']??=bin2hex(random_bytes(32));
require __DIR__.'/lib/registration.php';
function esc(string $s): string {return htmlspecialchars($s, ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function field(string $key): string {return is_string($_POST[$key]??null)?trim($_POST[$key]):'';}
function go_card(bool $fromScan=false): void {header('Location: '.($fromScan?'./?checkin=1':'./?view=card'),true,303);exit;}
$checkinRequested=(($_GET['checkin']??null)==='1');
$now=new DateTimeImmutable('now',new DateTimeZone('Europe/London'));
$error='';$notice='';$name='';$surname='';$email='';$consent=false;
$receipt=($_SESSION['receipt']??false)===true;
$receiptEmail=($_SESSION['receipt_email_sent']??false)===true;
$redeemReceipt=is_array($_SESSION['redeem_receipt']??null)?$_SESSION['redeem_receipt']:null;
$receiptAutoStamped=($_SESSION['receipt_auto_stamped']??false)===true;
unset($_SESSION['receipt'],$_SESSION['receipt_email_sent'],$_SESSION['receipt_auto_stamped'],$_SESSION['redeem_receipt']);
$verifyPending=false;
$pendingToken=(isset($_GET['verify']) && is_string($_GET['verify']))?$_GET['verify']:'';
if (isset($_GET['verify'])) {
    // Email security scanners can preview links. A GET must not consume the token.
    try {
        if (rewards_signin_link_valid($pendingToken,$now)) $verifyPending=true;
        else $error='That sign-in link has expired or was already used. Please request a fresh link.';
    } catch (Throwable $exception) {
        error_log('RockCentral Rewards link preview unavailable');
        $error='Sign-in is temporarily unavailable. Please try again.';
    }
}
try {
    $member=rewards_current_member($now);
    if (!$member && is_string($_SESSION['member_id']??null)) {
        $member=rewards_member_by_id($_SESSION['member_id']);
    }
} catch (Throwable $exception) {
    error_log('RockCentral Rewards identity store unavailable');
    $member=null;
    $error='Your membership is temporarily unavailable. Please try again.';
}
$signupGigs=[];
try {
    $signupGigs=rewards_open_gigs($now);
} catch (Throwable $exception) {
    error_log('RockCentral Rewards event schedule unavailable for registration');
    $error='Gig check-in is temporarily unavailable. Please try again shortly.';
}
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $action=field('action');
    if (!hash_equals($_SESSION['csrf'],field('csrf'))) {
        $error='Your session expired. Please reload this page and try again.';
    } elseif ($action==='verify') {
        try {
            $identified=rewards_consume_signin(field('verify_token'),$now);
            if (!$identified || !rewards_member_by_id($identified)) throw new DomainException('Link expired');
            session_regenerate_id(true);
            $_SESSION['member_id']=$identified;
            rewards_set_member_cookie($identified,$now);
            go_card($checkinRequested);
        } catch (Throwable $exception) {
            $error='That sign-in link has expired or was already used. Please request a fresh link.';
        }
    } elseif ($action==='logout') {
        unset($_SESSION['member_id']);
        setcookie('rc_rewards_member','',['expires'=>time()-3600,'path'=>'/rewards/','secure'=>true,'httponly'=>true,'samesite'=>'Lax']);
        session_regenerate_id(true);
        header('Location: ./',true,303);exit;
    } elseif ($action==='checkin' && $member && $checkinRequested) {
        $eventId=field('event_id');
        $amount=filter_var(field('paid_admissions'),FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>100]]);
        if ($amount===false) $error='Please enter how many eligible tickets are in your group.';
        else {
            try {
                $event=loyalty_event_for_checkin($eventId,$now);
                $record=loyalty_checkin($member['member_id'],$eventId,$amount,$now);
                $_SESSION['flash']='Checked in to '.$event['name'].'. Your Reward Pass has been updated.';
                if ($record['reward']) {
                    $_SESSION['flash']='Reward Pass complete! You have earned '.$record['reward']['quantity'].' free '.($record['reward']['quantity']===1?'ticket':'tickets').'.';
                }
                go_card();
            } catch (DomainException $e) {
                $error=match ($e->getMessage()) {
                    'Already checked in to this gig' => 'You are already checked in to this gig. Your stamp is saved.',
                    'Please redeem your earned tickets before collecting your next stamp' =>
                      'Please redeem your earned tickets with staff before collecting a new stamp.',
                    default => 'This gig is not available for check-in now.',
                };
            } catch (Throwable $e) {
                error_log('RockCentral Rewards check-in could not be saved');
                $error='We could not record your visit. Please try again.';
            }
        }
    } elseif ($action==='redeem' && $member) {
        try {
            $redemption=loyalty_redeem_reward($member['member_id'],field('reward_id'),$now);
            $_SESSION['redeem_receipt']=[
                'quantity'=>$redemption['quantity'],
                'redeemed_at'=>$redemption['redeemed_at'],
            ];
            $_SESSION['csrf']=bin2hex(random_bytes(32));
            go_card();
        } catch (DomainException $e) {
            $error=match ($e->getMessage()) {
                'These tickets have already been redeemed' => 'These tickets have already been redeemed and cannot be used again.',
                default => 'These tickets are no longer available for redemption.',
            };
        } catch (Throwable $e) {
            error_log('RockCentral Rewards redemption failed');
            $error='We could not redeem your tickets. Please try again with staff.';
        }
    } elseif ($action==='signin') {
        $email=strtolower(field('email'));
        if (!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($email)>254) {
            $error='Please enter a valid email address.';
        } elseif (time()-(int)($_SESSION['last_link']??0)<15) {
            $error='Please check your email, or try again shortly.';
        } else {
            $_SESSION['last_link']=time();
            try {
                $sent=rewards_request_signin($email,$now,$checkinRequested);
                $notice=$sent
                    ? 'If that email is registered, we have sent a secure sign-in link. Check your inbox and spam folder.'
                    : 'We could not send a sign-in email right now. Please try again shortly.';
            } catch (Throwable $e) {
                error_log('RockCentral Rewards sign-in request failed');
                $error='Sign-in is temporarily unavailable. Please try again.';
            }
        }
    } elseif ($action==='register') {
        $name=field('first_name');$surname=field('last_name');$email=strtolower(field('email'));$consent=field('marketing')==='1';
        if (field('website')!=='') {$error='Please try again.';}
        elseif ($name===''||strlen($name)>120||preg_match('/[\x00-\x1f\x7f]/',$name)||!preg_match('//u',$name)) {$error='Please enter your first name.';}
        elseif ($surname===''||strlen($surname)>120||preg_match('/[\x00-\x1f\x7f]/',$surname)||!preg_match('//u',$surname)) {$error='Please enter your surname.';}
        elseif (strlen($email)>254||!filter_var($email,FILTER_VALIDATE_EMAIL)) {$error='Please enter a valid email address.';}
        elseif (time()-(int)($_SESSION['last_submit']??0)<3) {$error='Please try again in a moment.';}
        else {
            $signupEventId=count($signupGigs)===1 ? (string)$signupGigs[0]['id']
                : (count($signupGigs)>1 ? field('signup_event_id') : null);
            $amountField=field('paid_admissions');
            $signupAmount=$amountField==='' ? 1 : filter_var($amountField,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>100]]);
            if ($signupGigs && $signupAmount===false) {
                $error='Please enter how many eligible tickets are in your group.';
            } elseif (count($signupGigs)>1 && !in_array($signupEventId,array_column($signupGigs,'id'),true)) {
                $error='Please select tonight\'s gig.';
            } else {
                $_SESSION['last_submit']=time();
                try {
                    $registration=rewards_register_and_stamp($name,$surname,$email,$consent,
                        $signupEventId,(int)$signupAmount,$now);
                    $sent=rewards_request_signin($email,$now,$checkinRequested);
                    $_SESSION['receipt']=true;
                    $_SESSION['receipt_auto_stamped']=$registration['stamped'];
                    $_SESSION['receipt_email_sent']=$sent;
                $_SESSION['csrf']=bin2hex(random_bytes(32));
                    header('Location: '.($checkinRequested?'./?checkin=1':'./'),true,303);exit;
                } catch (Throwable $e) {
                    error_log('RockCentral Rewards registration or first stamp unavailable');
                    http_response_code(503);
                    $error='We could not finish your sign-up. Please try your card link or ask staff for help.';
                }
            }
        }
    } elseif ($action!=='') {
        $error='Please refresh the page and try again.';
    }
}
if (isset($_SESSION['flash'])) {$notice=(string)$_SESSION['flash'];unset($_SESSION['flash']);}
$card=null;$gigs=[];
if ($member) {
    try {
        $card=loyalty_card($member['member_id']);
        $gigs=rewards_open_gigs($now);
    } catch (Throwable $e) {
        error_log('RockCentral Rewards card unavailable');
        $error='We could not load your card right now. Please try again.';
    }
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="theme-color" content="#090909"><link rel="icon" href="/favicon.ico">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Montserrat:ital,wght@0,400;0,500;0,600;0,700;0,800;0,900;1,800;1,900&display=swap" rel="stylesheet">
<title>RockCentral Rewards | Reward Pass</title>
<meta name="description" content="Join RockCentral Rewards, check in to comedy nights and see your Reward Pass.">
<style nonce="<?=esc($styleNonce)?>"><?= $cssContent ?></style></head>
<body class="<?= $member && $card ? 'has-member-card' : '' ?>">
<header class="site-header"><div class="header-inner shell">
<a class="brand" href="/" aria-label="RockCentral Promotions home"><img src="/assets/rockcentral-logox.png?v=3" alt="RockCentral emblem"><span class="brand-wordmark" aria-hidden="true"><strong>ROCK<span>CENTRAL</span></strong><small>PROMOTIONS</small></span></a>
<nav class="site-nav" aria-label="RockCentral navigation"><a href="/#shows">UPCOMING SHOWS</a><a href="/#locations">LOCATIONS</a><a href="/venues/">FOR VENUES</a><a class="nav-tickets" href="/#shows">FIND TICKETS</a></nav>
<details class="mobile-nav"><summary>Menu</summary><nav aria-label="RockCentral mobile navigation"><a href="/#shows">Upcoming shows</a><a href="/#locations">Locations</a><a href="/venues/">For venues</a><a class="nav-tickets" href="/#shows">Find tickets</a></nav></details>
</div></header>
<main class="shell main-content">
<?php if ($error!==''): ?><p class="error" role="alert"><?=esc($error)?></p><?php endif; ?>
<?php if ($notice!==''): ?><p class="message" role="status"><?=esc($notice)?></p><?php endif; ?>

<?php if ($verifyPending): ?>
<section class="receipt" aria-labelledby="verify-title">
  <div class="receipt-mark" aria-hidden="true">✓</div>
  <span class="eyebrow">RockCentral Rewards</span>
  <h1 id="verify-title">Open your Reward Pass</h1>
  <p class="lead">You're nearly there</p>
  <p>Tap below to open your personal Reward Pass and see your stamps.</p>
  <form method="post" action="<?= $checkinRequested ? './?checkin=1' : './' ?>">
    <input type="hidden" name="action" value="verify">
    <input type="hidden" name="csrf" value="<?=esc($_SESSION['csrf'])?>">
    <input type="hidden" name="verify_token" value="<?=esc($pendingToken)?>">
    <button type="submit" class="button">Open my Reward Pass</button>
  </form>
</section>
<?php elseif ($member && $card): ?>
<?php if ($redeemReceipt): ?>
<section class="redemption-receipt" role="status" aria-label="Reward redeemed">
  <strong>Tickets redeemed</strong>
  <p><?=esc((string)$redeemReceipt['quantity'])?> free <?= (int)$redeemReceipt['quantity']===1?'ticket':'tickets' ?> redeemed at <?=esc((new DateTimeImmutable((string)$redeemReceipt['redeemed_at']))->setTimezone(new DateTimeZone('Europe/London'))->format('H:i'))?>. Show this confirmation to staff now so they can hand over your tickets.</p>
  <small>Redemption completed. This reward cannot be used again.</small>
</section>
<?php endif; ?>
<div class="member-head">
  <div><span class="eyebrow">RockCentral Rewards</span><h1>Hi, <?=esc((string)$member['first_name'])?></h1><p>Your next free night is getting closer</p></div>
  <form method="post" class="logout"><input type="hidden" name="action" value="logout"><input type="hidden" name="csrf" value="<?=esc($_SESSION['csrf'])?>"><button type="submit" class="quiet signout-link">Sign out</button></form>
</div>
<div class="reward-pass-display">
  <div class="pass-lanyard" aria-hidden="true">
    <span class="pass-webbing"></span>
    <svg class="pass-hardware" viewBox="0 0 48 55" focusable="false" aria-hidden="true">
      <defs>
        <linearGradient id="pass-metal" x1="0" y1="0" x2="1" y2="1">
          <stop offset="0" stop-color="#575a5b"/>
          <stop offset=".24" stop-color="#eee8d5"/>
          <stop offset=".50" stop-color="#a9ada9"/>
          <stop offset=".75" stop-color="#faf6e7"/>
          <stop offset="1" stop-color="#595c5b"/>
        </linearGradient>
      </defs>
      <rect x="17" y="1" width="14" height="12" rx="2" fill="url(#pass-metal)" stroke="#555a5b" stroke-width="1"/>
      <path d="M20 5 H28" stroke="#f9f5e9" stroke-width="1.3" opacity=".65"/>
      <path d="M24 13 V18" fill="none" stroke="#8f9492" stroke-width="4" stroke-linecap="round"/>
      <circle cx="24" cy="22" r="5" fill="none" stroke="#4c5051" stroke-width="4"/>
      <circle cx="24" cy="22" r="5" fill="none" stroke="url(#pass-metal)" stroke-width="2.8"/>
      <path d="M24 28 C17 28 14 33 14 40 C14 48 20 52 26 51 C32 50 35 45 34 41"
            fill="none" stroke="#474a49" stroke-width="7" stroke-linecap="round"/>
      <path d="M24 28 C17 28 14 33 14 40 C14 48 20 52 26 51 C32 50 35 45 34 41"
            fill="none" stroke="url(#pass-metal)" stroke-width="5" stroke-linecap="round"/>
      <path d="M24 29 L34 41" fill="none" stroke="#494d4c" stroke-width="5" stroke-linecap="round"/>
      <path d="M24 29 L34 41" fill="none" stroke="#e4e0d0" stroke-width="2.2" stroke-linecap="round"/>
    </svg>
  </div>
<section class="loyalty-card<?= (int)$card['current_card_visits']===6 ? ' pass-complete' : '' ?>" aria-labelledby="pass-title">
  <span class="pass-slot" aria-hidden="true"></span>
  <?php
    $visits=(int)$card['current_card_visits'];
    $latestReward=$visits===6 && $card['rewards_issued']
      ? $card['rewards_issued'][array_key_last($card['rewards_issued'])]
      : null;
    $earnedTickets=$latestReward ? (int)$latestReward['quantity'] : 0;
    $progressMessage=match ($visits) {
      0 => $card['rewards_redeemed'] ? 'Ready for another round?' : 'Your first stamp awaits',
      1 => 'First stamp collected',
      2 => 'You\'re on your way',
      3 => 'Halfway to free tickets',
      4 => 'Just two more gigs',
      5 => 'Just one more gig',
      6 => $earnedTickets>0
        ? 'You\'ve earned '.$earnedTickets.' free '.($earnedTickets===1?'ticket!':'tickets!')
        : 'All six stamps collected!',
      default => 'Your free tickets are close',
    };
  ?>
  <div class="pass-identity">RockCentral Promotions</div>
  <div class="card-top">
    <h2 id="pass-title"><span>Reward Pass</span></h2>
    <div class="stamp-counter" aria-label="<?=esc((string)$visits)?> of six gigs completed"><?=esc((string)$visits)?> / 6 gigs</div>
  </div>
  <p class="card-progress"><?=esc($progressMessage)?></p>
  <p class="card-subtitle"><?= $visits===6 ? 'All six stamps collected. Redeem with staff to start your next pass.' : 'Six comedy nights. Free tickets for your seventh.' ?></p>
  <div class="stamp-caption"><span>Your stamps</span></div>
  <div class="stamps" role="list">
  <?php for ($i=0;$i<6;$i++): ?>
    <?php $visit=$card['current_card'][$i]??null; ?>
    <div class="stamp <?=$visit?'stamped':''?>" role="listitem" aria-label="<?= $visit ? 'Gig '.($i+1).': '.(int)$visit['paid_admissions'].' paid tickets recorded' : 'Gig '.($i+1).': no stamp yet' ?>">
    <?php if ($visit): ?><strong>✓</strong><small><?=esc((string)$visit['paid_admissions'])?> tickets</small><?php else: ?><span><?=esc((string)($i+1))?></span><?php endif; ?>
    </div>
  <?php endfor; ?>
  </div>
  <div class="card-bottom"><strong><?=esc((string)$card['current_card_paid_admissions'])?> eligible tickets counted</strong><span>One stamp per gig</span></div>
  <?php if ($visits===6 && $latestReward): ?>
    <div class="card-action redeem-action">
      <form method="post" class="redeem-form" action="./">
        <input type="hidden" name="action" value="redeem">
        <input type="hidden" name="csrf" value="<?=esc($_SESSION['csrf'])?>">
        <input type="hidden" name="reward_id" value="<?=esc((string)$latestReward['id'])?>">
        <label for="redeem-swipe">Redeem my <?= $earnedTickets===1?'ticket':'tickets' ?></label>
        <p>Only swipe when a member of staff is ready to hand you your free <?= $earnedTickets===1?'ticket':'tickets' ?>.</p>
        <input class="redeem-swipe" id="redeem-swipe" type="range" min="0" max="100" value="0" step="1" aria-label="Swipe right to redeem <?=esc((string)$earnedTickets)?> free <?= $earnedTickets===1?'ticket':'tickets' ?>">
        <span class="redeem-swipe-caption">Swipe right to redeem</span>
        <details class="redeem-alternative">
          <summary>Can't swipe?</summary>
          <button type="submit">Redeem with a tap instead</button>
        </details>
      </form>
    </div>
  <?php elseif (!$checkinRequested || !$gigs): ?>
    <div class="card-action"><a class="ticket-link" href="/#shows">See upcoming gigs</a></div>
  <?php endif; ?>
</section>
</div>

<?php if ($card['rewards_redeemed']): ?>
<section class="rewards-panel">
<h2>Previous rewards</h2>
<?php foreach (array_reverse($card['rewards_redeemed']) as $reward): ?>
  <article class="earned history"><strong><?=esc((string)$reward['quantity'])?> free <?= (int)$reward['quantity']===1?'ticket':'tickets' ?> redeemed</strong>
  <p><?=esc((new DateTimeImmutable((string)$reward['redeemed_at']))->setTimezone(new DateTimeZone('Europe/London'))->format('j F Y'))?></p></article>
<?php endforeach; ?>
</section>
<?php endif; ?>

<?php if (rewards_should_show_checkin($checkinRequested,$gigs)): ?>
<section class="checkin" aria-labelledby="checkin-title">
  <h2 id="checkin-title">At a gig? Check in</h2>
  <?php if ($card['rewards_pending']): ?>
  <p>Your free tickets are ready. Swipe to redeem them with staff before collecting your next stamp.</p>
  <?php elseif ($gigs): ?>
  <p>One person checks in for the group. Include tickets earned through Reward Pass, as well as bought tickets.</p>
  <form method="post" action="./?checkin=1" class="checkin-form">
  <input type="hidden" name="action" value="checkin"><input type="hidden" name="csrf" value="<?=esc($_SESSION['csrf'])?>">
  <?php if (count($gigs)===1): ?>
    <input type="hidden" name="event_id" value="<?=esc((string)$gigs[0]['id'])?>"><p class="gig-name"><?=esc((string)$gigs[0]['name'])?></p>
  <?php else: ?>
    <label for="event_id">Which gig are you at?</label><select id="event_id" name="event_id" required>
    <?php foreach ($gigs as $gig): ?><option value="<?=esc((string)$gig['id'])?>"><?=esc((string)$gig['name'])?></option><?php endforeach; ?>
    </select>
  <?php endif; ?>
  <label for="paid_admissions">How many eligible tickets in your group?</label>
  <input type="number" id="paid_admissions" name="paid_admissions" min="1" max="100" step="1" inputmode="numeric" value="1" required>
  <details class="checkin-help"><summary>What counts towards your pass?</summary><p>Include bought tickets and free tickets earned through Reward Pass. Don't include other complimentary tickets or Bring a Friend for Free guests.</p></details>
  <button type="submit">Collect my stamp</button>
  </form>
  <?php else: ?>
    <p>Check-in opens at our comedy nights. Your card is here whenever you want to see it.</p>
  <?php endif; ?>
</section>
<?php endif; ?>

<?php elseif ($receipt): ?>
<section class="receipt"><div class="receipt-mark" aria-hidden="true">✓</div><span class="eyebrow">RockCentral Rewards</span><h1>You're in</h1>
<p class="lead">Welcome to the club</p><p>You're a founding member. Keep an eye out for your Christmas gift.</p>
<?php if ($receiptAutoStamped): ?><p>Your first stamp has already been added for tonight's gig. Open your pass using the email link to see it.</p>
<?php elseif ($signupGigs): ?><p>If you were already a member, use your email link to check in to tonight's gig.</p><?php endif; ?>
<?php if ($receiptEmail): ?><p>We've emailed you a secure link to open your digital Reward Pass. Check your spam folder if you cannot see it.</p>
<?php else: ?><p>We couldn't send your card link just now. Your registration is saved. You can request another link below.</p><?php endif; ?>
<a class="button" href="<?= $checkinRequested ? './?checkin=1#signin-title' : './?view=card#signin-title' ?>"><?= $checkinRequested ? 'Request another card link' : 'Get my loyalty card' ?></a></section>

<?php else: ?>
<div class="layout signup-layout">
<section class="hero signup-hero" aria-labelledby="signup-heading">
  <span class="eyebrow">RockCentral Rewards</span>
  <h1 id="signup-heading">Six gigs<br><span class="yellow">Free tickets</span></h1>
  <p class="lead">Every gig gets you closer to your next free night out.</p>
  <p>Join for free, collect a stamp whenever you come to a RockCentral show, and earn free tickets for your seventh.</p>
  <div class="signup-pass-preview" aria-label="Preview of your digital Reward Pass with six empty stamp spaces">
    <span class="signup-preview-slot" aria-hidden="true"></span>
    <div class="signup-preview-identity">RockCentral Promotions</div>
    <div class="signup-preview-top">
      <strong>Reward Pass</strong>
      <span>0 / 6 gigs</span>
    </div>
    <div class="signup-preview-stamps" aria-hidden="true">
      <?php for ($preview=1;$preview<=6;$preview++): ?>
      <span class="signup-preview-stamp"><?=$preview?></span>
      <?php endfor; ?>
    </div>
    <p>All your stamps in one place</p>
  </div>
</section>
<section class="signup" aria-labelledby="signup-title">
  <div class="signup-top">
    <span class="eyebrow">Your pass starts here</span>
    <h2 id="signup-title">Get your Reward Pass</h2>
    <p><?= $signupGigs ? 'Your name, email and tonight\'s group size. Your first stamp is automatic.' : 'Just your name and email. Nothing to download.' ?></p>
  </div>
  <div class="gift">
    <strong>Founding member Christmas gift</strong>
    <p>Sign up now and we'll send you a little something extra for Christmas.</p>
  </div>
  <form method="post" action="<?= $checkinRequested ? './?checkin=1' : './' ?>">
    <input type="hidden" name="action" value="register"><input type="hidden" name="csrf" value="<?=esc($_SESSION['csrf'])?>">
    <label for="first_name">First name</label><input id="first_name" name="first_name" autocomplete="given-name" maxlength="120" required value="<?=esc($name)?>">
    <label for="last_name">Surname</label><input id="last_name" name="last_name" autocomplete="family-name" maxlength="120" required value="<?=esc($surname)?>">
    <label for="email">Email address</label><input id="email" name="email" type="email" autocomplete="email" inputmode="email" maxlength="254" required value="<?=esc($email)?>">
     <?php if ($signupGigs): ?>
       <?php if (count($signupGigs)>1): ?>
         <label for="signup_event_id">Which gig are you attending?</label>
         <select id="signup_event_id" name="signup_event_id" required>
         <?php foreach ($signupGigs as $signupGig): ?><option value="<?=esc((string)$signupGig['id'])?>"><?=esc((string)$signupGig['name'])?></option><?php endforeach; ?>
         </select>
       <?php endif; ?>
       <label for="signup_paid_admissions">How many eligible tickets are in your group tonight?</label>
       <input id="signup_paid_admissions" type="number" name="paid_admissions" min="1" max="100" step="1" inputmode="numeric" value="1" required>
       <p class="fine">Your first stamp is added automatically when you join. Count paid tickets and eligible Reward Pass tickets, not complimentary or Bring a Friend for Free places.</p>
     <?php endif; ?>
    <div class="trap" aria-hidden="true"><label for="website">Leave this empty</label><input id="website" name="website" tabindex="-1" autocomplete="off"></div>
    <label class="choice"><input type="checkbox" name="marketing" value="1" <?=$consent?'checked':''?>><span>Yes, I'd like comedy news, offers and member treats by email. I can unsubscribe any time.</span></label>
    <button type="submit">Get my free Reward Pass</button>
    <p class="fine">Free to join. No app to install.</p>
    <details><summary>How we use your information</summary><p>RockCentral Promotions uses your name and email to administer your membership, send a secure sign-in link, deliver your founding-member gift and record loyalty visits, reported paid admissions and earned rewards. Marketing is optional and separate. To access, correct or delete your details or change marketing preferences, contact <a href="mailto:bookings@rockcentralpromotions.com">bookings@rockcentralpromotions.com</a>.</p></details>
  </form>
</section>
</div>
<?php endif; ?>

<?php if (!$member): ?>
<section class="signin" aria-labelledby="signin-title">
<div class="signin-intro"><h2 id="signin-title">Already got a pass?</h2><p>Pick up where you left off. We'll email you a link to your stamps.</p></div>
<form method="post" action="<?= $checkinRequested ? './?checkin=1' : './' ?>" class="signin-form"><input type="hidden" name="action" value="signin"><input type="hidden" name="csrf" value="<?=esc($_SESSION['csrf'])?>">
<label for="member-email">Your email address</label><input id="member-email" name="email" type="email" autocomplete="email" required maxlength="254" placeholder="you@example.com">
<button type="submit">Email my card link</button>
</form></section>
<?php endif; ?>
</main>
<footer class="shell">RockCentral Promotions <span>Live comedy near you</span></footer>
<script nonce="<?=esc($styleNonce)?>">
document.querySelectorAll('.redeem-swipe').forEach((slider) => {
  let submitting = false;
  slider.addEventListener('change', () => {
    if (submitting) return;
    if (Number(slider.value) >= 95) {
      submitting = true;
      slider.closest('form').requestSubmit();
    } else {
      slider.value = '0';
    }
  });
});
</script>
</body></html>
