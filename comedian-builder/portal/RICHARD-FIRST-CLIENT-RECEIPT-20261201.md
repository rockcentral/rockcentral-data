# Richard Morton: first-client onboarding migration receipt
Date: 1 December 2026
Status: **Technical migration operational; client onboarding / full editable homepage NOT signed off.**
This receipt follows ADR-001-PERFORMER-URLS.md. It is a factual state record, not a statement of completed client handover.

## Canonical public website and legacy reference
- New site: https://rockcentralpromotions.com/performers/richard-morton/
- Old reference: https://rockcentralpromotions.com/Richard/ (still online; no redirect or deletion)
- Full gigs page: https://rockcentralpromotions.com/performers/richard-morton/gigs/
- Public news archive: /performers/richard-morton/news/
- Career gallery: /performers/richard-morton/career/
- Comedy archive: /performers/richard-morton/archive/
- Press kit: /performers/richard-morton/epk/
- Registry now uses the new public URL and /performers/richard-morton/ hosted path; the site remains a pilot.

## Migration facts
- Created a full site-owned copy of 44 MB/111 original files, removed the old password-protected /studio/ from the new public copy, then added the new integration endpoints.
- Original public design preserved. Textual references to /Richard/ rewritten in PHP/HTML/JS/CSS and database fields.
- New performer-owned PHP/data layer at .comedian-builder/performer-sites/richard-morton/. Data source .comedian-builder/performer-sites/richard-morton/data/richard.sqlite is independent of .comedian-builder/data/richard.sqlite.
- Backstage's COMEDIAN_RICHARD_CORE now points at the new performer-owned core. Richard's new uploads and timeline/archival media use /performers/richard-morton/media, rather than /Richard/media. The EPK private module and its originals path also point to performer-owned storage.
- Copied and validated 6 articles, 26 career timeline entries, 39 archive items and 80 public media files. No existing dates were present in the old gigs table. The newer manual gigs catalogue remains site-scoped in the shared portfolio database.
- Initial homepage visibility was matched to the old site: Watch, News, About, Reviews, Career Timeline and Contact visible; Gigs off until enabled. Homepage section order and site section-colour settings are read from portfolio-published settings via site-data.php.
- New full gigs page uses shared `public-gigs.php` (site-scoped and obeying the independent full-page hide-past/count/Show more settings).
- New authenticated archive editor at `/backstage/archive/?site=6f7b14de-1b85-495d-8092-607a2442d901`, showing the 39 items with editing and new upload support.
- Migrated provisional short/medium/long EPK bios into editable **draft** records, retaining `status=draft` and original public content. New EPK PHP renderer uses published profile values when explicitly approved, plus private original photo and dynamically generated biography-download endpoints.
- The new /Richard-independent site uses the shared portal app for management. No change to Kevin, Dawn, Anthony, LearningSetlist, or the existing /Richard/ website.

## Verified checks and limits
- Public HTTP 200: new homepage, site-data JSON, individual news article, archive gallery, career, press kit, full gigs, one migrated media URL. Old /Richard/ and /studio/ still HTTP 200.
- Signed-in Chrome: new public homepage rendered; new archive editor listed 39 entries with thumbnails and controls.
- PHP 8.4 lint, local portfolio foundation tests, site feature tests, dedicated archive tests and new JS syntax checks passed.
- EPK *published* renderer tested against a disposable database with published status. Its updated biography, credits, dynamic downloads and no legacy links passed; **live EPK remains draft**.
- Dependency audit last run: 113 public files, 80 media files, 6 articles, 26 timeline items, 39 archive items, zero references to /Richard/ in scanned text/database, zero broken literal local links.
- Tested no production live-data mutations simply for acceptance. No outgoing client invitation was sent.
- Backups: .comedian-builder/backups/portfolio-20261201/richard-first-client-cutover/ including original configuration, registry, portfolio sqlite snapshot and application and public files.

## Not completed: do not describe this as a final handover
- A controlled old-folder isolation/deletion dry run remains to be performed. **Do not delete /Richard/** yet. Old URL is intentionally kept as a reference without redirects during review.
- Full website content authoring is incomplete: several bespoke homepage text/media blocks (including biography copy, music/radio, interviews, featured videos and contact details) are still static content. Website-section order/toggles and colours are connected, but these sections need reusable structured editors to be independently manageable.
- Press kit provisional copy requires approval before publishing. Static public EPK is still shown while profile status is draft.
- Review public homepage rendering and layout changes across devices, including exact parity of gig/news preview components; client-side signed-in editorial acceptance is not yet complete.
- Client account invitation/email delivery remains disabled pending SMTP configuration and confirmed client contact/approval. The owner can use existing Google sign-in.
- Portable static site + structured export is an accepted architecture requirement but not implemented yet.
- Site-specific legacy redirect maps and public canonical-launch/SEO decisions remain outstanding.

## Clean-room Sarah Johnson test
The new `public-gigs.php` is reusable without changing its code. The remaining homepage/press-site adapter should be generalised before evaluating Sarah's setup as code-free. Do not confuse a copied bespoke Richard homepage with a reusable site template.

## 1 December 2026: homepage order regression fix
- A live manual gig was published for 1 December 2026, but it appeared at the previous static gig section position, rather than directly after the introduction as selected in `backstage`.
- Root causes: the JavaScript gig-list code referenced block-scoped `gigs`, `initialLimit` and `list` variables outside their scope, throwing before it reached section ordering. The original order implementation also substituted sections into their previous slots, leaving bespoke sections between supposedly adjacent managed sections.
- Fix: move gig variables to the correct scope, send all saved section keys (including disabled sections), and move complete section DOM nodes in the selected order. Bespoke `in-conversation`, music/radio and archive preview sections stay attached to their logical parent section rather than being deleted or made editable. Timeline and news media paths were also updated to the new performer namespace.
- Retest: JavaScript syntax checks; two standalone DOM-order regression checks for gigs after the introduction and gigs near the bottom; live browser confirmed Introduction → Live dates → Watch Richard, with the existing published gig intact.
- Corrected the oversized `See all gigs` action, keeping it under the gig listing in the right column; verified the compact link visually in the browser.
- Backups retained under `.comedian-builder/backups/portfolio-20261201/richard-gig-layout-fix/`. No gig records or published homepage preferences were changed.
