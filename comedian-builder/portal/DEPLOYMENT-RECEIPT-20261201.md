# comedian portfolio: first live release receipt

Date: 1 December 2026
Status: initial owner-only live pilot. Do not invite comedian users yet.

## Deployed and independently checked

- `https://rockcentralpromotions.com/designer/` routes through the shared private PHP portfolio app and unauthenticated users are redirected to `/backstage/login/`.
- `https://rockcentralpromotions.com/backstage/` and login are live and served by the same account system.
- Anthony's pre-provisioned `info@rockcentralpromotions.com` owner account signed in through the **separate RockCentral backstage Google OAuth client**, and landed at `/designer/` with all four registered sites (Richard, Kevin, Dawn and Anthony).
- Richard's designer site view opened, and the backstage news screen read **six existing articles** from his live SQLite CMS; host preflight also read **26 timeline entries** and zero live gig records, without copying or recreating them.
- Richard's new backstage EPK form loaded successfully, with empty draft biographies and publicity fields. The private `epk-core.php` was installed and did not replace his original core.
- The new private application is at `.comedian-builder/portfolio/`; SQLite data at `.comedian-builder/portfolio-data/`; private hosting configuration is a local `config.local.php` outside public_html, mode 0600. Secrets are deliberately not in GitHub.
- Browser/HTTP checks confirmed original `/Richard/`, `/Richard/studio/` and LearningSetlist `/studio/` remain HTTP 200, and new public routes serve.
- Login HTTP response includes Content Security Policy, no-store cache control and Secure, HttpOnly, SameSite=Lax session cookie.
- Local role and token tests passed (4 sites, immutable IDs, case-independent slugs, invited editor isolation, password reset, designer draft isolation), plus PHP lint and hosting preflight. A designer-site access-control check was tightened before deployment.
- Backups: original Richard `.comedian-builder/core.php`, `public_html/Richard/studio/index.php` and integrity-checked SQLite snapshot in `.comedian-builder/backups/portfolio-20261201/`.

## Deliberately not activated

- Email invitations and self-service password-reset delivery have not been tested with a configured production SMTP transport. Do **not** invite clients yet.
- The Google application is External, **Testing**, with `info@rockcentralpromotions.com` as its test user. Other comedians have not been authorised in the Google testing audience or invited to backstage.
- Kevin, Dawn and Anthony are registered in the portfolio but their website content adapters are marked pending; there is no claim of editorial integration for those sites.
- Richard's old capital-R paths have not been migrated or redirected to `/richard-morton/`. All legacy links remain unchanged.
- Private designer colour/typography/hero settings are drafts and do not modify published HTML. The public EPK implementation is not yet connected as a new live public press-kit route. Richard's existing public EPK remains unchanged.
- Per-domain `/backstage/` routing and additional custom domain aliases remain migration tasks.

## Further acceptance before client rollout

1. Configure secure outbound email delivery and verify real invitation and reset messages, single-use tokens, throttling and account recovery.
2. Test a non-designer account in a live sign-in flow and confirm direct URL isolation for Richard/Kevin/Dawn and designer-only actions. Existing unit tests already cover these rules.
3. Complete Richard EPK publicity content and photo approvals, signed-in content write review and tested backup/rollback.
4. Implement the permanent lowercase public URL migration with redirects, not a directory rename.
5. Add website/domain adapters one by one after verified DNS/hosting ownership and backups.
6. Finish brand/privacy information and appropriate Google app publishing status before expanding beyond approved test users.

This is an owner-only pilot release, not final client handover.
## Post-deployment safety improvement

After the successful owner Google sign-in, the live password recovery/invitation UI was updated to detect unconfigured SMTP and avoid falsely implying an email was sent. The reset route now returns HTTP 503 with a truthful notice until mail is ready; the login page does not advertise a broken recovery link, and invite actions are disabled rather than creating unsent client invitations. The original application files were saved as `initial-auth.php` and `initial-app.php` in the private backup folder before this change. Targeted PHP syntax checks and the foundation test suite passed; subsequent HTTPS checks returned login 200, reset 503, LearningSetlist 200 and Richard home 200.


## Richard timeline photographs restored in backstage

Feedback during pilot: Richard's bespoke timeline had editable text in new backstage but no photographs. The old `/Richard/studio/` did include timeline image upload, preview and removal.

Deployed an adapter correction to `.comedian-builder/portfolio/richard.php` and form/UI change to `.comedian-builder/portfolio/app.php`:
- Original timeline entries now display thumbnail previews in backstage.
- Editing a milestone includes an optional JPEG/PNG/WebP photo upload, current photo preview, detach-photo checkbox, accessible alt text, and same-year sort order.
- Uses the **existing** `uploadSiteImage()` function, existing Richard media path and existing timeline SQLite records. Uploaded replacements are subject to legacy server validation; an unchanged photo is retained automatically.
- Removing a photo detaches it from that milestone when saving a draft. Published entries require an approved image path and non-empty alt text. No live photographs were deleted or uploaded as part of this release.
- PHP lint, foundation test suite and disposable-CMS integration tests passed, including existing-image preservation, sort-order editing, detach-photo behaviour and publication validation. The signed-in browser verified Richard's existing image previews and photo editor on the live site.
- Preserved rollback copies of `app.php` and `richard.php` in the private portfolio backup directory.

A real image-upload-to-live-content acceptance test is still outstanding. Don't create or replace Richard's real photographs solely for testing without approval.

## Richard timeline filter update

Added two independent **Published** and **Draft** checkbox filters above the timeline table (both checked by default). An external same-origin JavaScript file applies the filters immediately without a reload; either, both or neither may be selected. The live count of visible milestones updates as the selections change. Filter applies only to the displayed timeline table, not to the database or public publication status. CSS explicitly hides filtered rows and styles inline checkboxes.

Deployed: `.comedian-builder/portfolio/app.php`, `public_html/comedian-assets/style.css`, `public_html/comedian-assets/timeline-filter.js`, with previous app and CSS backed up in the private release backup directory. PHP lint and the portfolio foundation tests passed. The JavaScript was exercised under Node with both/published-only/draft-only/neither filter states and returned PASS. The deployed asset returns HTTP 200. Existing timeline data is unchanged.
