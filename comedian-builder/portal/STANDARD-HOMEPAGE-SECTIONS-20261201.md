# Standard homepage section editors: Richard Morton pilot
Date: 1 December 2026
Status: Live in backstage; public renderer connected; **existing public content unchanged pending an explicit publish**.

## Editors and responsibilities
- About me: section title and rich-text biography, restricted to paragraphs, bold, italic, lists and HTTPS links. No arbitrary fonts, colours, scripts or inline styling.
- Videos: section title, one featured YouTube URL, optional HTTPS channel URL and button label. Public renderer uses YouTube's privacy-enhanced no-cookie embed.
- Quotes & testimonials: section title and any number of quotes with required source. Per-quote published checkboxes; designer controls the number displayed, default three and selectable one to ten. All saved items remain available without requiring a hard total quote count.
- All editors use per-site draft/published records, audited saves, existing backstage authentication/CSRF/tenant permission checks, and immediate in-editor previews. Source code lives in `standard-sections.php`, `standard-section-pages.php` and `standard-section-editor.js`.
- Entry points: Richard's `backstage` dashboard and the **Edit content** links within the homepage layout editor. Designer's quote display count is at `/designer/section-display/?site={site_id}`.
- The original Richard About/Watch/Reviews content was loaded as initial draft values from the new performer-owned HTML. The records remain `is_active=0` until explicitly published, so installation doesn't unexpectedly change any public text, quotes, or video.
- Public API `/performers/richard-morton/site-data.php` includes only activated, published sections; the existing bespoke site widget can update the titles, about text, featured video, channel link and review cards without affecting the separate interview, radio and archive sections.

## Bespoke block movement contract
The layout engine orders **whole DOM sections**, preserving their images, embeds, event handlers, scripts and IDs. No editable section moves into a static "slot". The current Richard-specific bespoke group attachments are:
- In Richard's own words (conversation/interview) follows **About me**
- Music & Radio and Behind the shows (archive preview) follow **Quotes & testimonials**
These attachments are intentionally site-specific, not features copied into every new comedian's site. They are **not separate editable blocks**, but the homepage editor now explicitly labels these companion relationships beside About and Quotes. Moving Quotes also moves the attached Music & Radio and archive preview. This rule is important to surface in a future UX review before granting clients independent layout control. Protected fixed-position bespoke blocks could be modelled as locked blocks in a future version, but have **not** been implemented in this release.

## Safety and verification
- Existing portfolio foundation suite and section feature tests passed.
- New acceptance tests passed for site isolation, draft/published isolation, rejecting malicious rich-text HTML, validating YouTube IDs, withholding inactive quotes, and designer quote limit.
- All new PHP and JS passed syntax checks in PHP 8.4 and Node.
- Signed-in live UI opened Quotes & testimonials with Richard's actual three reviews and sources; Videos opened with Richard's featured video and his existing YouTube channel URL.
- Public new homepage, content JSON, standalone script, legacy /Richard/ and LearningSetlist returned HTTP 200.
- Rollback copies of the previous app, portal page components, stylesheet, site feed, widgets and homepage were made at `.comedian-builder/backups/portfolio-20261201/richard-standard-sections/`.
- No test publish was made against Richard's actual content.

## Further acceptance
- Compare previews to final public display and review mobile layout, especially with long quotations or lengthy rich text.
- Decide whether bespoke blocks should be represented as explicitly locked independent sections rather than invisible attachments. Do not silently change this behaviour during other layout work.
- Client invitations and portable export remain separate onboarding tasks, not implied by this release.
