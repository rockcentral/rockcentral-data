# Contact & bookings release receipt (Richard Morton pilot)
**Released:** 1 December 2026. **Status:** live in private backstage and new public performer site.

## Scope and single-source principle
- Private editor: `https://rockcentralpromotions.com/backstage/contact/?site=6f7b14de-1b85-495d-8092-607a2442d901`
- New public website: `https://rockcentralpromotions.com/performers/richard-morton/`
- Public EPK: `https://rockcentralpromotions.com/performers/richard-morton/epk/`
- Shared per-site table `site_contact_settings` lives in the central private portfolio SQLite store, with `site_id`, `draft_json`, `published_json` and timestamp; enforced by existing site membership permissions and CSRF checks.
- Standard fields: section heading, introduction, contact method (booking HTTPS website, email address, both), button text, booking URL, public booking email.
- Richard's initial published settings carry forward his existing booking link `https://thecomedyclub.co.uk/comedians/richard-morton`, heading `Get in touch` and existing introduction. **No public contact details were intentionally changed in this release.**
- `Save as draft` permits incomplete values while leaving published details untouched. `Save and publish` requires a nonempty heading and at least one valid, selected contact method, with a valid HTTPS URL and/or email.
- Inactive contact channels are filtered out of the public JSON feed; dormant details remain stored privately for future switching.
- The editor includes instant live preview and a clear display of currently published details. All text is escaped and preview values are assigned as text nodes, never inserted as arbitrary HTML.
- `backstage` displays one Contact & bookings entry in the client dashboard. The Press kit editor now directs the user to that one editor instead of offering competing booking fields; legacy EPK contact values are retained privately when updating the rest of the press kit.
- Richard's bespoke homepage contact layout is preserved. Its heading, intro and booking action now read the published record through `site-data.php` and the existing `site-widgets.js`. The EPK uses the same published contact record even while the independent press-kit content remains in draft.
- The EPK keeps its bespoke `Book Richard` heading, its existing design and optional booking/enquiry buttons. Switching to email-only uses a `mailto:` link; selecting both shows an additional email link.
- Section appearance remains under `designer`; client changes affect content only.

## Test results
- Local PHP 8.4 lint and existing portfolio foundation and site-feature tests passed.
- Contact acceptance tests passed: existing link retained; draft isolation; publish; site isolation; unsafe URL/email rejection; incomplete draft handling; and removal of inactive email from public data.
- Isolated EPK integration tests passed with the three permitted modes (website only, email only and both), using a disposable database and mock contact settings, without changing Richard's real public contact.
- Signed-in live browser review confirmed editor fields, contact-method conditional inputs, live preview, and radio alignment after CSS correction.
- Public HTTP 200 confirmed for new homepage, JSON content feed, EPK and contact-editor assets, as well as existing `/Richard/` and LearningSetlist.
- Final legacy dependency audit: 113 public files, 80 media assets, 6 news articles, 26 timeline milestones, 39 archive entries, **zero detected dependencies on `/Richard/`**.
- Rollback backup of previous portal app/CSS, public widgets and EPK and portfolio SQLite database: `.comedian-builder/backups/portfolio-20261201/richard-contact-release/`.

## Deliberate limits
- The `backstage` visual preview uses the configured section palette but does not reproduce every aspect of the bespoke public layout. The public section remains unchanged in structure.
- No real public contact details were edited simply to test publication. Alternate published states were checked in isolation.
- No SMTP/contact form service was built. The feature supports an email link or an HTTPS booking destination, not a hosted enquiry form.
- The old `/Richard/` folder remains available as a reference; independent legacy-folder isolation test and final client onboarding are separate acceptance steps.
- Reusable settings and editor have been implemented for any performer. The rich public presentation still requires that performer's site template to consume the shared contact record.

## Repository files
`comedian-builder/portal/contact.php`, `contact-pages.php`, `contact-editor.js`, `client-dashboard.php`, `app.php`, `style.css`, `tests/contact.php` and `comedian-builder/performers/richard-morton/site-data.php`, `site-widgets.js`, `epk/index.php`, plus `comedian-builder/migrations/richard-morton/test-contact-epk.py`.
