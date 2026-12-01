# Homepage layout and manual gigs: owner-pilot release
Date: 1 December 2026. Scope: private comedian website management, not a replacement of any existing public renderer.

## Deployed routes
- `/backstage/layout/?site={UUID}`: per-site section enable/disable and reorder, drag handles and keyboard-accessible up/down buttons; draft save, approved configuration save, link to a private structural preview.
- `/backstage/preview/?site={UUID}`: private **structural** preview of enabled sections and eligible manual gigs. Not the public website or a visual approximation of the final bespoke theme.
- `/backstage/gigs/?site={UUID}`: per-site manual gigs with date, venue, town, optional ticket URL/start time, draft or published status, edit, duplicate with fresh date, optional duplicate review, and suggestions for previously entered venues. Published status is catalogue eligibility, not proof that an existing public site has been updated.
- `/designer/features/?site={UUID}`: choose which optional sections the comedian may enable.
- `/designer/section-style/?site={UUID}`: private per-section background/text/accent overrides or inherit from general brand; restricted to designer.
- `/designer/gigs-preferences/?site={UUID}`: independent homepage and full-gigs-page preferences (hide past, initially display 5/10/20/all, Show more), including real-time disable of Show more when All selected.

## Defaults
- Homepage: 5 upcoming gigs, hide past on, Show more off. Future public renderer should offer a See all gigs link where the full gigs page exists.
- Full gigs page: 10 upcoming gigs, hide past on, Show more on.
- Only approved section IDs can be ordered; disabled sections preserve their configured position. Richard's Timeline is a bespoke option registered for Richard, not for other comedians.
- All times interpreted in Europe/London for date-only current/past comparisons; gig events happening today remain eligible today.

## Ownership and safety
- Designer can enable site features and configure individual section appearance.
- Editors are limited to sites they belong to, can switch on available sections and change order, and can add or edit their site's manual gigs. Existing site roles and CSRF checks are reused.
- Source-tagged, site-scoped manual gigs are stored in `portfolio-data/portfolio.sqlite`, separate from Richard's existing CMS database. Existing RockCentral or other gig registers, Stripe/shop, legacy gigs and LearningSetlist are untouched.
- Potential duplicate gigs (same date and case-insensitive venue) require explicit confirmation; no record is automatically overwritten.
- User-supplied HTML and URLs are escaped/validated; all style overrides accept only optional six-digit hex colours, preventing injection.
- New public assets: `section-order.js`, `gig-form.js`, `gigs-preferences.js`. Existing `timeline-filter.js` remains unchanged.

## Testing and release evidence
- Both existing portfolio foundation suite and new `tests/site-features.php` passed in local PHP 8.4 Docker. Verified draft/approved ordering, bespoke feature availability, cross-site gig isolation, duplicate warnings, draft exclusion, upcoming gig display and preference logic, and section-specific styling validation.
- Host PHP syntax checks passed before copying the management files.
- Signed-in live Chrome checks: Richard's designer site view, backstage homepage layout and manual gig form, independent designer gig display prefs (including corrected full-page 10-gig default) and section appearance form all loaded successfully.
- Unauthenticated private route redirects to login; static JS endpoints return HTTP 200. Existing `/studio/` (LearningSetlist) and `/Richard/` remain HTTP 200.
- Reversible backups of the prior app and CSS were copied to `.comedian-builder/backups/portfolio-20261201/features-release/`.

## Integration work still required
- **Public rendering not yet connected**: no new manual gig is shown on an existing comedian's public site by this release; toggling or approving sections does not yet alter the public page's section ordering. The private preview is structural, not a true theme preview.
- Carefully map public website templates individually, especially Richard's bespoke layout and existing legacy gigs. Migrate or reconcile his legacy gig records before turning on a second public source.
- Build actual public Show more interactions and homepage See all gigs links from the saved preferences, integrate private design overrides with theme inheritance.
- Configure SMTP and test actor invitations, end-to-end external editor accounts, and production content publishing before wider comedian rollout.
- Future optional enhancements: paste-booking-message extraction and CSV import. They are not included in this release.

This release intentionally keeps new management capabilities usable in a private owner pilot without risking currently live websites.
