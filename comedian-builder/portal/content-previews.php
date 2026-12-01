<?php
declare(strict_types=1);
/** Read-only content previews. These are intended as reusable output components for later public renderer integration. */
function cpPreviewPalette(array $site,string $section): string {
 $style=cpSectionStyle($site['id'],$section);
 $background=$style['background']?:'#20252b';
 $text=$style['text_colour']?:'#f5f5f1';
 $accent=$style['accent']?:'#ff922b';
 return '--preview-bg:'.cpEscape($background).';--preview-text:'.cpEscape($text).';--preview-accent:'.cpEscape($accent).';';
}
function cpGigPreviewMarkup(array $site): string {
 $style=cpPreviewPalette($site,'gigs');
 return '<section class="editor-preview" aria-label="Gig preview"><div class="editor-preview-heading"><div><strong>Live gig preview</strong><p>See how the row changes as you type.</p></div><span class="preview-status" aria-live="polite">Not saved</span></div>'.
 '<div class="gig-preview-card" id="gig-live-preview" style="'.$style.'">'.
 '<div class="gig-preview-date"><strong data-preview="gig-day">--</strong><span data-preview="gig-month">DATE</span></div>'.
 '<div class="gig-preview-details"><strong data-preview="gig-venue">Venue or event</strong><span data-preview="gig-location">Town or city</span><small data-preview="gig-time" hidden></small></div>'.
 '<span class="gig-preview-tickets" data-preview="gig-ticket">Tickets unavailable</span></div>'.
 '<p class="preview-caveat">This is a preview of the new gig-list component. It will match the public site when its renderer is connected.</p></section>';
}
function cpNewsPreviewMarkup(array $site): string {
 $style=cpPreviewPalette($site,'news');
 return '<section class="editor-preview" aria-label="News preview"><div class="editor-preview-heading"><div><strong>Live news preview</strong><p>See how your article will look before saving.</p></div><span class="preview-status" aria-live="polite">Not saved</span></div>'.
 '<div class="news-preview-card" style="'.$style.'"><small data-preview="news-date">Publication date appears when published</small><strong data-preview="news-title">Your headline appears here</strong><p data-preview="news-excerpt">The opening of your article will appear here.</p><span class="news-readmore">Read more →</span></div>'.
 '<details class="news-full-preview" open><summary>Full article preview</summary><div class="news-preview-full" data-preview="news-body" style="'.$style.'"><p>The article text will appear here.</p></div></details>'.
 '<p class="preview-caveat">This previews the new news card and formatted article. Public templates will be connected separately, so their appearance may differ until then.</p></section>';
}
