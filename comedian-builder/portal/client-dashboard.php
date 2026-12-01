<?php
declare(strict_types=1);
/** Client-facing dashboard: content-first, never exposes design controls. */
function cpClientDashboard(array $site): string {
 $id=rawurlencode($site['id']);
 $base='/backstage/';
 $richard=$site['adapter']==='richard';
 $settings=cpFeatureSettings($site);$available=$settings['allowed'];
 $link=static fn(string $path)=>$base.$path.'?site='.$id;
 $news=$link('content/').'&kind=articles';
 $career=$link('content/').'&kind=timeline';
 $gigs=$link('gigs/');
 $press=$link('epk/');
 $layout=$link('layout/');
 $live=trim((string)$site['public_url']);
 $body='<div class="client-dashboard"><div class="client-welcome"><div><p class="eyebrow">'.cpEscape($site['name']).' · your website</p><h2>Welcome to backstage</h2><p>Keep your dates, news and publicity looking their best.</p></div>';
 if($live!=='')$body.='<a class="client-visit" href="'.cpEscape($live).'" target="_blank" rel="noopener noreferrer">View my website ↗</a>';
 $body.='</div>';
 $body.='<div class="client-actions">';
 if(in_array('gigs',$available,true))$body.='<a class="client-action client-action-primary" href="'.cpEscape($gigs.'#gig-editor').'"><span class="client-action-icon" aria-hidden="true">＋</span><span><strong>Add a gig</strong><small>Get a new date listed</small></span><span aria-hidden="true">↗</span></a>';
 if($richard && in_array('news',$available,true))$body.='<a class="client-action" href="'.cpEscape($news.'#article-editor').'"><span class="client-action-icon" aria-hidden="true">＋</span><span><strong>Add news</strong><small>Share an announcement</small></span><span aria-hidden="true">↗</span></a>';
 $body.='</div>';
 $body.='<section class="client-group"><div class="client-group-heading"><h2>Manage your content</h2><p>Choose what you want to update</p></div><div class="client-list">';
 $items=[];
 if(in_array('gigs',$available,true))$items[]=['♧','Gigs','Dates, venues and ticket links',$gigs];
 if($richard && in_array('news',$available,true))$items[]=['▤','News','Articles and announcements',$news];
 if($richard && in_array('timeline',$available,true))$items[]=['★','Career highlights','The moments that tell your story',$career];
 if($richard)$items[]=['▤','Comedy archive','Posters, photographs and memorabilia',$link('archive/')];
 if($richard)$items[]=['▣','Press kit','Biographies and publicity photographs',$press];
 foreach(CP_EDITABLE_SECTIONS as $key=>$label){if(in_array($key,$available,true))$items[]=['▦',$label,'Edit homepage content and choose what to publish',$link('section-content/').'&section='.$key];}
 $items[]=['✉','Contact & bookings','Booking links and public contact details',$link('contact/')];
 foreach($items as [$icon,$label,$description,$url]){
  $body.='<a class="client-list-row" href="'.cpEscape($url).'"><span class="client-list-icon" aria-hidden="true">'.$icon.'</span><span class="client-list-copy"><strong>'.cpEscape($label).'</strong><small>'.cpEscape($description).'</small></span><span class="client-chevron" aria-hidden="true">›</span></a>';
 }
 $body.='</div></section>';
 $body.='<section class="client-group"><div class="client-group-heading"><h2>Your website</h2><p>Choose which sections appear and move them around</p></div><div class="client-list"><a class="client-list-row" href="'.cpEscape($layout).'"><span class="client-list-icon" aria-hidden="true">▦</span><span class="client-list-copy"><strong>Homepage layout</strong><small>Show, hide and reorder your sections</small></span><span class="client-chevron" aria-hidden="true">›</span></a></div></section>';
 if(!$richard)$body.='<p class="client-footnote">Some content editors will be available when this website is connected to backstage.</p>';
 $body.='</div>';return $body;
}
