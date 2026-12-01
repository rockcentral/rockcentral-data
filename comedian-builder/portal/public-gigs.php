<?php
declare(strict_types=1);
/** Reusable, performer-scoped public gig listing; no client-specific data access here. */
require_once __DIR__.'/site-features.php';
function cpRenderPublicGigsPage(array $site): never {
 $prefs=cpFeatureSettings($site)['gig_prefs']['page']??cpDefaultGigPrefs()['page'];
 $data=cpPublicManualGigs($site,'page',true)['shown'];
 $limit=$prefs['limit']==='all'?count($data):max(1,(int)$prefs['limit']);
 $more=!empty($prefs['show_more'])&&count($data)>$limit;
 $style=cpSectionStyle($site['id'],'gigs');
 $bg=$style['background']?:'#161719';$ink=$style['text_colour']?:'#f7f1e7';$accent=$style['accent']?:'#ff922b';
 $esc=static fn($s)=>htmlspecialchars((string)$s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
 header('Content-Type: text/html; charset=utf-8');
 header('X-Content-Type-Options: nosniff');
 $base=rtrim((string)$site['public_url'],'/').'/';
 $title=$esc($site['name']);
 echo '<!doctype html><html lang="en-GB"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Live dates | '.$title.'</title><style>';
 echo ':root{--bg:'.$bg.';--ink:'.$ink.';--accent:'.$accent.'}*{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--ink);font:16px/1.55 system-ui,Arial,sans-serif}.wrap{max-width:1020px;margin:auto;padding:0 23px}header{border-bottom:1px solid #57504b;background:#1a1b1d}.head{display:flex;align-items:center;justify-content:space-between;gap:18px;flex-wrap:wrap;min-height:80px}.brand{font-size:19px;font-weight:900;letter-spacing:-.035em;color:var(--accent);text-decoration:none}nav a{color:#f6eee4;text-decoration:none;font-weight:700}main{padding:55px 0 90px}h1{font-size:clamp(48px,7vw,80px);letter-spacing:-.07em;line-height:1;margin:8px 0 20px}.intro{color:#c7c1b9;margin:0 0 35px}.dates{display:grid;gap:15px}.gig-row{display:flex;gap:20px;align-items:center;background:#242527;border:1px solid #5a5047;padding:19px;border-radius:5px}.date{display:flex;flex-direction:column;min-width:84px;width:84px;border:2px solid var(--accent);background:#090909;color:var(--ink);text-align:center;font-weight:800;flex-shrink:0}.date-weekday,.date-month{display:block;background:var(--accent);color:#111;font-size:11px;font-weight:950;letter-spacing:.12em;line-height:1.2;text-transform:uppercase}.date-weekday{padding:4px 4px 1px}.date-month{padding:1px 4px 4px}.date-day{display:block;padding:7px 4px 8px;font-size:32px;font-weight:950;line-height:1;color:var(--ink)}.place{flex:1;min-width:0}.place strong{font-size:20px;display:block;overflow-wrap:anywhere}.place span{display:block;color:#cbc4bc}.action a,.more{display:inline-flex;align-items:center;justify-content:center;min-height:46px;padding:11px 17px;background:var(--accent);color:#20170f;border:0;font-weight:850;text-decoration:none;cursor:pointer}.action span{font-size:13px;color:#cbc4bc}.more{margin-top:25px}a:focus-visible,button:focus-visible{outline:3px solid #ffce98;outline-offset:4px}[hidden]{display:none!important}footer{border-top:1px solid #4b4541;padding:25px 0;color:#bbb}@media(max-width:650px){.gig-row{flex-wrap:wrap;gap:12px}.date{min-width:78px;width:78px}.action{width:100%}.action a{width:100%}}';
 echo '</style></head><body><header><div class="wrap head"><a class="brand" href="'.$esc($base).'">'.$title.'</a><nav><a href="'.$esc($base).'">Back to website</a></nav></div></header><main class="wrap"><h1>Live dates</h1><p class="intro">Upcoming performances, venues and booking links.</p><div class="dates" id="gigs-list">';
 if(!$data)echo '<p>No confirmed dates currently listed. Please check back.</p>';
 foreach($data as $index=>$gig){
  $date=DateTimeImmutable::createFromFormat('!Y-m-d',$gig['gig_date']);
  $day=$date?$esc($date->format('j')):'?';
  $weekday=$date?$esc(strtoupper($date->format('D'))):'???';
  $month=$date?$esc(strtoupper($date->format('M'))):'???';
  $dateLabel=$date?$esc($date->format('l j F Y')):$esc($gig['gig_date']);
  $venue=$esc($gig['venue']);$town=$esc($gig['town']);$time=$esc($gig['start_time']);
  echo '<article class="gig-row"'.($index >= $limit?' hidden':'').'><time class="date" datetime="'.$esc($gig['gig_date']).'" aria-label="'.$dateLabel.'"><span class="date-weekday">'.$weekday.'</span><span class="date-day">'.$day.'</span><span class="date-month">'.$month.'</span></time><div class="place"><strong>'.$venue.'</strong><span>'.$town.($time!==''?' · '.$time:'').'</span></div><div class="action">';
  if($gig['ticket_url'])echo '<a href="'.$esc($gig['ticket_url']).'" target="_blank" rel="noopener noreferrer">Tickets</a>';
  else echo '<span>Ticket information to follow</span>';
  echo '</div></article>';
 }
 echo '</div>';
 if($more)echo '<button type="button" class="more" id="show-more" data-step="'.$limit.'">Show more gigs</button>';
 echo '</main><footer><div class="wrap">'.$title.' · Live dates</div></footer>';
 if($more)echo '<script>(function(){const button=document.getElementById("show-more");const rows=[...document.querySelectorAll("#gigs-list .gig-row")];let showing='. $limit .';button.addEventListener("click",()=>{showing+=' . $limit .';rows.forEach((r,i)=>r.hidden=i>=showing);if(showing>=rows.length)button.remove()})})();</script>';
 echo '</body></html>';exit;
}
