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
header("Content-Security-Policy: default-src 'self'; style-src 'self' 'nonce-{$styleNonce}' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; img-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
$_SESSION['csrf']??=bin2hex(random_bytes(32));
require __DIR__.'/lib/registration.php';
function esc(string $s): string {return htmlspecialchars($s, ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function field(string $key): string {return is_string($_POST[$key]??null)?trim($_POST[$key]):'';}
function go_card(): never {header('Location: ./?view=card',true,303);exit;}
$now=new DateTimeImmutable('now',new DateTimeZone('Europe/London'));
$error='';$notice='';$name='';$email='';$consent=false;
$receipt=($_SESSION['receipt']??false)===true;
$receiptEmail=($_SESSION['receipt_email_sent']??false)===true;
unset($_SESSION['receipt'],$_SESSION['receipt_email_sent']);
if (isset($_GET['verify'])) {
    try {
        $token=is_string($_GET['verify'])?$_GET['verify']:'';
        $identified=rewards_consume_signin($token,$now);
        if (!$identified || !rewards_member_by_id($identified)) throw new DomainException('Link expired');
        session_regenerate_id(true);
        $_SESSION['member_id']=$identified;
        rewards_set_member_cookie($identified,$now);
        go_card();
    } catch (Throwable $exception) {
        $error='That sign-in link has expired or was already used. Please request a fresh link.';
    }
}
if (isset($_GET['view']) && $_GET['view']==='card' && !isset($_GET['verify'])) {
    $notice='You can check your loyalty card at any time. Checking in is only available during our gigs.';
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
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $action=field('action');
    if (!hash_equals($_SESSION['csrf'],field('csrf'))) {
        $error='Your session expired. Please reload this page and try again.';
    } elseif ($action==='logout') {
        unset($_SESSION['member_id']);
        setcookie('rc_rewards_member','',['expires'=>time()-3600,'path'=>'/rewards/','secure'=>true,'httponly'=>true,'samesite'=>'Lax']);
        session_regenerate_id(true);
        header('Location: ./',true,303);exit;
    } elseif ($action==='checkin' && $member) {
        $eventId=field('event_id');
        $amount=filter_var(field('paid_admissions'),FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>100]]);
        if ($amount===false) $error='Please enter how many paid admissions are in your group.';
        else {
            try {
                $event=loyalty_event_for_checkin($eventId,$now);
                $record=loyalty_checkin($member['member_id'],$eventId,$amount,$now);
                $_SESSION['flash']='Checked in to '.$event['name'].'. Your Lucky Seven card has been updated.';
                if ($record['reward']) {
                    $_SESSION['flash']='Lucky Seven complete! You have earned '.$record['reward']['quantity'].' free '.($record['reward']['quantity']===1?'ticket':'tickets').'.';
                }
                go_card();
            } catch (DomainException $e) {
                $error=$e->getMessage()==='Already checked in to this gig'
                    ? 'You are already checked in to this gig. Your stamp is saved.'
                    : 'This gig is not available for check-in now.';
            } catch (Throwable $e) {
                error_log('RockCentral Rewards check-in could not be saved');
                $error='We could not record your visit. Please try again.';
            }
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
                $sent=rewards_request_signin($email,$now);
                $notice=$sent
                    ? 'If that email is registered, we have sent a secure sign-in link. Check your inbox and spam folder.'
                    : 'We could not send a sign-in email right now. Please try again shortly.';
            } catch (Throwable $e) {
                error_log('RockCentral Rewards sign-in request failed');
                $error='Sign-in is temporarily unavailable. Please try again.';
            }
        }
    } elseif ($action==='register') {
        $name=field('first_name');$email=strtolower(field('email'));$consent=field('marketing')==='1';
        if (field('website')!=='') {$error='Please try again.';}
        elseif ($name===''||strlen($name)>120||preg_match('/[\x00-\x1f\x7f]/',$name)||!preg_match('//u',$name)) {$error='Please enter your first name.';}
        elseif (strlen($email)>254||!filter_var($email,FILTER_VALIDATE_EMAIL)) {$error='Please enter a valid email address.';}
        elseif (time()-(int)($_SESSION['last_submit']??0)<3) {$error='Please try again in a moment.';}
        else {
            $_SESSION['last_submit']=time();
            try {
                register_member($name,$email,$consent,$now);
                $sent=rewards_request_signin($email,$now);
                $_SESSION['receipt']=true;
                $_SESSION['receipt_email_sent']=$sent;
                $_SESSION['csrf']=bin2hex(random_bytes(32));
                header('Location: ./',true,303);exit;
            } catch (Throwable $e) {
                error_log('RockCentral Rewards sign-up storage unavailable');
                http_response_code(503);
                $error='We could not save your sign-up. Please try again.';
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
<link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Montserrat:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<title>RockCentral Rewards | Lucky Seven</title>
<meta name="description" content="Join RockCentral Rewards, check in to comedy nights and see your Lucky Seven loyalty card.">
<style nonce="<?=esc($styleNonce)?>"><?= $cssContent ?></style></head>
<body>
<header class="site-header"><div class="header-inner shell">
<a class="brand" href="/" aria-label="RockCentral Promotions home"><img src="/assets/rockcentral-logox.png?v=3" alt="RockCentral emblem"><span class="brand-wordmark" aria-hidden="true"><strong>ROCK<span>CENTRAL</span></strong><small>PROMOTIONS</small></span></a>
<nav class="site-nav" aria-label="RockCentral navigation"><a href="/#shows">UPCOMING SHOWS</a><a href="/#locations">LOCATIONS</a><a href="/venues/">FOR VENUES</a><a class="nav-tickets" href="/#shows">FIND TICKETS</a></nav>
<details class="mobile-nav"><summary>Menu</summary><nav aria-label="RockCentral mobile navigation"><a href="/#shows">Upcoming shows</a><a href="/#locations">Locations</a><a href="/venues/">For venues</a><a class="nav-tickets" href="/#shows">Find tickets</a></nav></details>
</div></header>
<main class="shell main-content">
<?php if ($error!==''): ?><p class="error" role="alert"><?=esc($error)?></p><?php endif; ?>
<?php if ($notice!==''): ?><p class="message" role="status"><?=esc($notice)?></p><?php endif; ?>

<?php if ($member && $card): ?>
<div class="member-head">
  <div><span class="eyebrow">RockCentral Rewards</span><h1>Hi, <?=esc((string)$member['first_name'])?></h1><p>Your digital loyalty card, ready whenever you need it</p></div>
  <form method="post" class="logout"><input type="hidden" name="action" value="logout"><input type="hidden" name="csrf" value="<?=esc($_SESSION['csrf'])?>"><button type="submit" class="quiet">Sign out</button></form>
</div>
<section class="loyalty-card" aria-labelledby="lucky-title">
  <div class="card-top"><div><span class="eyebrow">Your loyalty card</span><h2 id="lucky-title">Lucky Seven</h2></div><div class="stamp-counter"><?=esc((string)$card['current_card_visits'])?> / 6 gigs</div></div>
  <p>Come to six RockCentral comedy nights and earn free tickets for your seventh</p>
  <div class="stamps">
  <?php for ($i=0;$i<6;$i++): ?>
    <?php $visit=$card['current_card'][$i]??null; ?>
    <div class="stamp <?=$visit?'stamped':''?>" aria-label="<?= $visit ? 'Visit '.($i+1).': '.(int)$visit['paid_admissions'].' paid admissions' : 'Visit '.($i+1).': not yet checked in' ?>">
    <?php if ($visit): ?><strong>✓</strong><small><?=esc((string)$visit['paid_admissions'])?> paid</small><?php else: ?><span><?=esc((string)($i+1))?></span><?php endif; ?>
    </div>
  <?php endfor; ?>
  </div>
  <div class="card-bottom"><strong><?=esc((string)$card['current_card_paid_admissions'])?> paid admissions recorded on this card</strong><span>Each gig counts once</span></div>
</section>

<section class="rewards-panel">
<h2>Your rewards</h2>
<?php if ($card['rewards_issued']): ?>
<?php foreach (array_reverse($card['rewards_issued']) as $reward): ?>
  <article class="earned"><strong><?=esc((string)$reward['quantity'])?> free <?= (int)$reward['quantity']===1?'ticket':'tickets' ?> earned</strong><p>Lucky Seven card completed. Valid for standard RockCentral comedy nights, subject to event exclusions. Redemption details will follow.</p></article>
<?php endforeach; ?>
<?php else: ?><p>Keep checking in at our comedy nights. Your free tickets will appear here when you finish six visits.</p><?php endif; ?>
</section>

<section class="checkin" aria-labelledby="checkin-title">
  <h2 id="checkin-title">Check in to tonight's gig</h2>
  <?php if ($gigs): ?>
  <p>One person checks in for the group. Only count the people who have paid for admission, not complimentary or BAFF tickets.</p>
  <form method="post" class="checkin-form">
  <input type="hidden" name="action" value="checkin"><input type="hidden" name="csrf" value="<?=esc($_SESSION['csrf'])?>">
  <?php if (count($gigs)===1): ?>
    <input type="hidden" name="event_id" value="<?=esc((string)$gigs[0]['id'])?>"><p class="gig-name"><?=esc((string)$gigs[0]['name'])?></p>
  <?php else: ?>
    <label for="event_id">Which gig are you at?</label><select id="event_id" name="event_id" required>
    <?php foreach ($gigs as $gig): ?><option value="<?=esc((string)$gig['id'])?>"><?=esc((string)$gig['name'])?></option><?php endforeach; ?>
    </select>
  <?php endif; ?>
  <label for="paid_admissions">How many paid admissions in your group?</label>
  <input type="number" id="paid_admissions" name="paid_admissions" min="1" max="100" step="1" inputmode="numeric" value="2" required>
  <p class="fine">Honesty scheme. We'll trust your count and review unusual patterns if needed.</p>
  <button type="submit">Add my Lucky Seven stamp</button>
  </form>
  <?php else: ?>
    <p>There's no gig open for check-in right now. Your loyalty card is always available here, and you'll be able to check in when you arrive at our next comedy night.</p>
  <?php endif; ?>
</section>

<?php elseif ($receipt): ?>
<section class="receipt"><span class="eyebrow">RockCentral Rewards</span><h1>You're in</h1>
<p class="lead">Welcome to the Club</p><p>Thanks for joining. Your founding-member Christmas gift is still on its way.</p>
<?php if ($receiptEmail): ?><p>We've sent you a secure link to open your digital loyalty card. Check your inbox, and your spam folder if necessary.</p>
<?php else: ?><p>We couldn't send your card link just now. Your registration is saved. You can request another link below.</p><?php endif; ?>
<a class="button" href="./?view=card">Open my loyalty card</a></section>

<?php else: ?>
<div class="layout">
<section class="hero"><span class="eyebrow">RockCentral Rewards</span><h1>Join<br>the <span class="yellow">Club</span></h1>
<p class="lead">Good things come to those who laugh</p>
<p>Register free, check in when you visit one of our comedy nights and build up your Lucky Seven card. Come to six gigs and earn free tickets for your seventh.</p>
<ul class="benefits">
<li><span><strong>One check-in for your group</strong><small>Tell us how many paid admissions are in your group. Nobody else needs a phone.</small></span></li>
<li><span><strong>Your card, wherever you are</strong><small>See your stamps and earned rewards any time. No password or app to install.</small></span></li>
<li><span><strong>More good things coming</strong><small>Special offers, Bring a Friend for Free nights and occasional surprises.</small></span></li></ul>
</section>
<div class="signup">
<div class="gift"><span class="gift-tag">Founding member exclusive</span><h2>Christmas has come early</h2><p>Join now and we'll send you a very special Christmas gift.</p></div>
<form method="post" action="./">
<input type="hidden" name="action" value="register"><input type="hidden" name="csrf" value="<?=esc($_SESSION['csrf'])?>">
<label for="first_name">First name</label><input id="first_name" name="first_name" autocomplete="given-name" maxlength="120" required value="<?=esc($name)?>">
<label for="email">Email address</label><input id="email" name="email" type="email" autocomplete="email" inputmode="email" maxlength="254" required value="<?=esc($email)?>">
<div class="trap" aria-hidden="true"><label for="website">Leave this empty</label><input id="website" name="website" tabindex="-1" autocomplete="off"></div>
<label class="choice"><input type="checkbox" name="marketing" value="1" <?=$consent?'checked':''?>><span>Yes, email me news, comedy offers and member exclusives. I can unsubscribe at any time.</span></label>
<button type="submit">Count me in!</button><p class="fine">Free to join, no app or password needed</p>
<details><summary>How we use your information</summary><p>RockCentral Promotions uses your name and email to administer your membership, send a secure sign-in link, deliver your founding-member gift and record loyalty visits, reported paid admissions and earned rewards. Marketing is optional and separate. To access, correct or delete your details or change marketing preferences, contact <a href="mailto:bookings@rockcentralpromotions.com">bookings@rockcentralpromotions.com</a>.</p></details>
</form>
</div></div>
<?php endif; ?>

<?php if (!$member): ?>
<section class="signin" aria-labelledby="signin-title">
<h2 id="signin-title">Already a member?</h2><p>See your loyalty card from anywhere. Enter the email you joined with and we'll send you a secure sign-in link.</p>
<form method="post" class="signin-form"><input type="hidden" name="action" value="signin"><input type="hidden" name="csrf" value="<?=esc($_SESSION['csrf'])?>">
<label for="member-email">Your email address</label><input id="member-email" name="email" type="email" autocomplete="email" required maxlength="254" placeholder="you@example.com">
<button type="submit">Email my card link</button>
</form></section>
<?php endif; ?>
</main>
<footer class="shell">RockCentral Promotions <span>Live comedy near you</span></footer>
</body></html>
