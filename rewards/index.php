<?php
declare(strict_types=1);
date_default_timezone_set('Europe/London');
ini_set('session.use_strict_mode','1');
session_name('rc_rewards');
session_set_cookie_params(['lifetime'=>0,'path'=>'/rewards/','secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off','httponly'=>true,'samesite'=>'Lax']);
session_start();
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
$styleNonce = base64_encode(random_bytes(18));
$cssContent = file_get_contents(__DIR__.'/assets/rewards.css');
if ($cssContent === false) { http_response_code(503); exit('Page temporarily unavailable.'); }
header("Content-Security-Policy: default-src 'self'; style-src 'self' 'nonce-{$styleNonce}' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; img-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
function esc(string $s): string {return htmlspecialchars($s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function field(string $k): string {return is_string($_POST[$k]??null)?trim($_POST[$k]):'';}
require __DIR__.'/lib/registration.php';
$error=''; $name=''; $email=''; $consent=false;
$success=($_SESSION['receipt']??false)===true;
unset($_SESSION['receipt']);
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $name=field('first_name'); $email=strtolower(field('email')); $consent=field('marketing')==='1';
    if (!hash_equals($_SESSION['csrf'],field('csrf'))) {$error='Your session expired. Please try again.';}
    elseif (field('website')!=='') {http_response_code(400); $error='Please try again.';}
    elseif ($name==='' || strlen($name)>120 || preg_match('/[\x00-\x1f\x7f]/',$name) || !preg_match('//u',$name)) {$error='Please enter your first name.';}
    elseif (strlen($email)>254 || !filter_var($email,FILTER_VALIDATE_EMAIL)) {$error='Please enter a valid email address.';}
    elseif (time()-(int)($_SESSION['last_submit']??0)<3) {$error='Please try again in a moment.';}
    else {
        $_SESSION['last_submit']=time();
        try {
            register_member($name,$email,$consent,new DateTimeImmutable('now'));
            $_SESSION['receipt']=true;
            $_SESSION['csrf']=bin2hex(random_bytes(32));
            header('Location: ./',true,303); exit;
        } catch (Throwable $e) {
            error_log('RockCentral Rewards registration storage unavailable');
            http_response_code(503); $error='We couldn’t save your sign-up just now. Please try again.';
        }
    }
}
?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#090909"><link rel="icon" href="/favicon.ico"><link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Montserrat:wght@400;500;600;700;800&display=swap" rel="stylesheet"><title>RockCentral Rewards | Join the Club</title><meta name="description" content="Free founding membership. Comedy tickets, first dibs, secret gigs and a special Christmas gift."><style nonce="<?=esc($styleNonce)?>"><?= $cssContent ?></style></head>
<body><header class="site-header"><div class="header-inner shell"><a class="brand" href="/" aria-label="RockCentral Promotions home"><img src="/assets/rockcentral-logox.png?v=3" alt="RockCentral emblem"><span class="brand-wordmark" aria-hidden="true"><strong>ROCK<span>CENTRAL</span></strong><small>PROMOTIONS</small></span></a>
<nav class="site-nav" aria-label="RockCentral navigation">
<a href="/#shows">UPCOMING SHOWS</a><a href="/#locations">LOCATIONS</a><a href="/venues/">FOR VENUES</a><a class="nav-tickets" href="/#shows">FIND TICKETS</a>
</nav>
<details class="mobile-nav"><summary>Menu</summary><nav aria-label="RockCentral mobile navigation"><a href="/#shows">Upcoming shows</a><a href="/#locations">Locations</a><a href="/venues/">For venues</a><a class="nav-tickets" href="/#shows">Find tickets</a></nav></details>
</div></header><main class="shell main-content">
<?php if ($success): ?>
<section class="receipt"><span class="eyebrow">Founding members</span><h1>You’re in</h1><p class="lead">Welcome to the Club</p><p>Thanks for signing up for RockCentral Rewards. If this is your first registration, look out for your very special Christmas gift by email.</p><p>See you at the next comedy night.</p><a class="button" href="https://rockcentralpromotions.com/">Back to RockCentral</a></section>
<?php else: ?>
<div class="layout"><section class="hero"><span class="eyebrow">Something big is coming in 2027</span><h1>Join<br>the <span class="yellow">Club</span></h1><p class="lead">Good things come to those who laugh</p><p>Introducing RockCentral Rewards, our free membership club for people who love live comedy.</p>
<ul class="benefits">
<li><span><strong>Free comedy tickets</strong><small>Earn rewards just for coming to our shows.</small></span></li>
<li><span><strong>First dibs</strong><small>Early access to selected shows and big announcements.</small></span></li>
<li><span><strong>Members-only exclusives</strong><small>Special offers, secret gigs and events.</small></span></li>
<li><span><strong>Little surprises</strong><small>Unexpected treats for our regulars.</small></span></li>
</ul></section>
<section class="signup"><div class="gift"><span class="gift-tag">Founding member exclusive</span><h2>Christmas has come early</h2><p>Sign up now and we’ll send you a very special Christmas gift.</p></div>
<form method="post" action="./"><input type="hidden" name="csrf" value="<?=esc($_SESSION['csrf'])?>">
<?php if ($error!==''): ?><p class="error" role="alert"><?=esc($error)?></p><?php endif; ?>
<label for="first_name">First name</label><input id="first_name" name="first_name" autocomplete="given-name" maxlength="120" required value="<?=esc($name)?>">
<label for="email">Email address</label><input id="email" name="email" type="email" autocomplete="email" inputmode="email" maxlength="254" required value="<?=esc($email)?>">
<div class="trap" aria-hidden="true"><label for="website">Leave this empty</label><input id="website" name="website" tabindex="-1" autocomplete="off"></div>
<label class="choice"><input type="checkbox" name="marketing" value="1" <?=$consent?'checked':''?>><span>Yes, email me news, comedy offers and member exclusives. I can unsubscribe at any time.</span></label>
<button type="submit">Count me in!</button><p class="fine">Free to join, no app or password needed</p>
<details><summary>How we use your information</summary><p>RockCentral Promotions uses your name and email to register your founding membership, send your promised Christmas gift and administer Rewards. We may associate your registration with a comedy night when sign-up takes place during a configured event. Marketing emails are optional and separate. We keep registration details for as long as needed to administer membership, and review inactive records. To access, correct or delete your details, withdraw marketing permission or ask about your data, contact <a href="mailto:bookings@rockcentralpromotions.com">bookings@rockcentralpromotions.com</a>.</p></details>
</form></section></div>
<?php endif; ?>
</main><footer class="shell">RockCentral Promotions <span>Live comedy near you</span></footer></body></html>
