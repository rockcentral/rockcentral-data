> **Contact & bookings (1 December 2026):** A reusable per-site contact editor now runs in `backstage`, and Richard's new homepage and EPK use its published settings. Existing booking details remain unchanged. See [CONTACT-BOOKINGS-RELEASE-20261201.md](CONTACT-BOOKINGS-RELEASE-20261201.md) for implementation, tests, rollback and remaining limitations.

> **Richard Morton first-client migration update, 1 December 2026:** `/performers/richard-morton/` is now online and its migrated content is connected to `backstage`. `/Richard/` remains online as a reference. Client invitations, full editable bespoke homepage content, isolation/deletion test and handover are **not complete**. See [RICHARD-FIRST-CLIENT-RECEIPT-20261201.md](RICHARD-FIRST-CLIENT-RECEIPT-20261201.md) for verified status and outstanding requirements.

> **Canonical URL decision (1 December 2026):** New hosted public performer websites belong under `/performers/{full-name-slug}/`, e.g. `/performers/richard-morton/`. The current `/Richard/` address is legacy/reference during migration. See [ADR-001-PERFORMER-URLS.md](ADR-001-PERFORMER-URLS.md). Older mentions of `/richard-morton/` as a top-level canonical URL are superseded. No public URL cutover has happened yet.

# RockCentral comedian portfolio, `designer` and `backstage`

**Status (1 December 2026): owner-only live pilot deployed and Google sign-in accepted.** See [DEPLOYMENT-RECEIPT-20261201.md](DEPLOYMENT-RECEIPT-20261201.md) for verified routes, backup receipt, remaining email/invitation and domain migration work. Public website content and LearningSetlist were not changed.

## What is implemented

1. **Registry:** four stable UUID site IDs with unique case-insensitive full-name slugs, legacy aliases, verified domain mapping and a future-proof `site_id` independent of public path or brand. Richard is tagged `pilot` and the other three `pending`.
2. **Accounts:** one separate comedian-platform identity store (not LearningSetlist), with secure password hashing, per-site editor membership, a global designer role, expiring single-use invitations and password reset tokens, throttled login/reset requests, secure cookies, CSRF, audit events, and a Google OIDC option through Google's maintained PHP client. Google is explicitly disabled until configured. Email sends use PHPMailer over authenticated SMTP and require configured and tested delivery.
3. **Interface:** `/designer/` is a portfolio dashboard with all four sites, invitations, and private per-site colour/typography/hero-layout/focal-point drafts. `/backstage/` shows only assigned sites. These draft design options **do not yet alter the live public site**. There is no new drag-and-drop website builder.
4. **Richard adapter:** reads and saves *existing* Richard SQLite articles, gigs, timeline and EPK through their current private core functions, with server-side site permissions. New media uploads go through the EPK module's secure image upload. This does not duplicate the CMS data.

## Intended installation (must complete controlled acceptance before release)

**Never deploy this source under `public_html` wholesale.** Copy `bootstrap.php`, `registry.php`, `auth.php`, `design.php`, `richard.php`, `app.php`, `cli.php`, and `vendor/` to a private directory, e.g. `.comedian-builder/portfolio/`. Copy only the `public` wrappers and stylesheet into `public_html`. Use an isolated `portfolio.sqlite` and keep it outside public_html. Set permissions and back it up independently.

The `public/backstage` and `public/designer` wrappers include `dirname(__DIR__,2).'/.comedian-builder/portfolio/app.php'`. Verify this target against the actual StackCP directory, with a backup and staged verification before any deployment. The rewrite rules handle nested `/backstage/...` and `/designer/...` routes without touching LearningSetlist's existing `/studio/` route. The stylesheet is at `/comedian-assets/style.css`.

Configurable environment variables:

| Variable | Role |
| --- | --- |
| `COMEDIAN_PRIVATE_ROOT` | Existing writable private directory for SQLite and sessions (required in production) |
| `COMEDIAN_ORIGIN` | Exact canonical HTTPS origin, e.g. `https://rockcentralpromotions.com` |
| `COMEDIAN_MAIL_FROM` | Verified sender address for invitation and reset messages |
| `COMEDIAN_SMTP_HOST` | Authorised SMTP host for account emails |
| `COMEDIAN_SMTP_PORT` | SMTP port (normally 587) |
| `COMEDIAN_SMTP_USERNAME` | SMTP account username |
| `COMEDIAN_SMTP_PASSWORD` | SMTP application credential in secure hosting config only |
| `COMEDIAN_SMTP_ENCRYPTION` | `tls` or `ssl` |
| `COMEDIAN_GOOGLE_CLIENT_ID` | Dedicated OAuth web client ID, optional until enabled |
| `COMEDIAN_GOOGLE_CLIENT_SECRET` | Secret in hosting config only, never in repository |
| `COMEDIAN_RICHARD_CORE` | Absolute private path of the **live current** Richard `core.php` after checksum comparison |
| `COMEDIAN_RICHARD_EPK_CORE` | Absolute private path to the reviewed EPK core, after that module is installed |
| `COMEDIAN_OWNER_EMAIL` | Owner account email, used only for CLI bootstrap |
| `COMEDIAN_OWNER_NAME` | Owner display name, optional |

The Google callback URI must be registered **exactly** as `https://rockcentralpromotions.com/backstage/google/callback/`. Do not switch on Google sign-in until both callback and ID-token verification have been exercised end-to-end, with a linked, invited account. `composer install --no-dev --optimize-autoloader` installs `google/apiclient` and `phpmailer/phpmailer`, without committing vendor secrets.

CLI bootstrap via `php cli.php seed` and `php cli.php bootstrap-designer`, with `COMEDIAN_OWNER_EMAIL` set securely. The latter sends an account-creation email if `COMEDIAN_MAIL_FROM` is configured. It does not print user passwords. The owner must establish their own password through the single-use link. **Do not create or invite client accounts until the email transport and permissions tests are verified.**

## Release and regression checks

- Verify a full private database backup and all existing Richard media and PHP files before configuring the adapter. Do not overwrite his current `/Richard/studio/` or replace the underlying `core.php` with the older GitHub version.
- Verify the four registered sites and their IDs cannot be merged by case, alias, name, or domain; duplicate domains must be rejected at the database level.
- Owner sees four sites under `/designer/`. Richard account sees only Richard under `/backstage/` and gets HTTP 404 for Kevin's site even with a crafted URL. A guest is redirected to login. Designer-only invitation and design editing returns HTTP 403 for a comedian.
- Invitation token works once and expires; password reset works once and revokes the previous password. Unknown account reset requests give the same user-facing message. Test delivery and invalid token handling.
- Google client only appears once credentials/dependencies are present; verify valid OIDC ID token, email verification, state and subject matching. Do not infer that a working LearningSetlist Google login automatically registers this separate OAuth client.
- Test Richard content editing using a **copy** of the live SQLite database first. Cover published/draft news and gigs, timeline image requirements, uploaded EPK photos, and content preservation. Test rich-text sanitisation, image limits, and prevent cross-site edits. Then verify live integration by read-only checks before allowing writes.
- Test responsive navigation, password manager autofill, browser back/forward, sign-out, mobile forms, and account recovery.
- Keep all public domains, live EPKs, shops, booking links, and existing Richard Studio intact during development. This is intentionally an isolated release.

## Known limits of this first development candidate

The private design settings are stored and previewed but not connected to each site's published templates. The Richard adapter exposes only fields supported by the safe initial bridge, not every feature of his existing Studio. Other three site content adapters are not yet connected. Password-recovery and invitation sending require hosting mail configuration; Google sign-in requires a dedicated OAuth client and installed library. Custom-domain `/backstage/` redirects and canonical lowercase site paths are subsequent migration/release stages. **Don't represent any of these as live or completed.**

## Google Cloud OAuth setup receipt (1 December 2026)

- Separate Google Cloud project **RockCentral Comedian Websites** created under the RockCentral organisation. This does not modify LearningSetlist's OAuth project or existing client.
- Google Auth Platform application name: **RockCentral backstage**; audience: **External**; publishing status: **Testing**.
- OAuth 2.0 client name: **RockCentral backstage web**; type: **Web application**; authorised JavaScript origin: `https://rockcentralpromotions.com`.
- Exact authorised callback: `https://rockcentralpromotions.com/backstage/google/callback/`.
- Test user registered: `info@rockcentralpromotions.com`. Google client is enabled in Google Cloud, but **the application itself is not yet deployed**, so end-to-end Google sign-in remains untested.
- OAuth client ID stored in the connected laptop's user-private `%LOCALAPPDATA%\\RockCentral\\comedian-sites\\google-client-id.txt`. Client secret is stored only as a **Windows user-DPAPI-encrypted** value in `google-client-secret.dpapi` in the same folder. Never add either to Git, print the secret into logs, put it under public_html, or email it.
- Next deployment task: install the OAuth client ID and secret directly into the hosting application's private configuration. Implement a release-time read of the DPAPI-encrypted secret on the connected authorised Windows account, transfer it through a secure channel to private server configuration without logging, and verify server-side token validation. Keep Google disabled on the public login screen until this is tested.
- The app remains in testing mode. Before inviting other comedians, review the authorised domains, branding, production publishing requirements and any Google test-user limitations.

## Google OAuth configuration receipt (1 December 2026)

The separate Google Cloud project `RockCentral Comedian Websites` now contains a **web application** OAuth client named `RockCentral backstage web` with:
- Allowed JavaScript origin: `https://rockcentralpromotions.com`
- Exact authorised redirect: `https://rockcentralpromotions.com/backstage/google/callback/`
- Audience: External, **Testing** (not published)
- Initial Google test user: `info@rockcentralpromotions.com`

The client JSON was downloaded through the signed-in Google Cloud UI and moved to the **local Windows user's restricted directory** `%LOCALAPPDATA%\RockCentral\secrets\backstage-google-oauth.json` on RockCentral-2. Its ACL was checked and the expected callback, origin and presence of client ID/secret were validated locally without revealing secret values. Never commit or attach this file, nor write the client secret in source or documentation.

**Not yet complete:** copy the credentials securely to hosting environment variables on deployment, install Composer libraries on the target, perform a signed-in browser login round trip, and test the correct pre-existing invited account linking. The OAuth client existing in Google is not evidence that production sign-in works. The separate LearningSetlist project's OAuth configuration was not changed.

The Google project remains in Testing until the client area is live, privacy/brand configuration is complete and launch acceptance has passed. Do not add the comedians as OAuth test users or send invitations prematurely.


## 1 December 2026: layout and manual-gig pilot
The authenticated section selector/order editor, manual gig catalogue, site-scoped gig display preferences, designer-only available sections and per-section colour overrides are now deployed in private management. See [FEATURES-RELEASE-20261201.md](FEATURES-RELEASE-20261201.md) for tested behaviour and important public-renderer limitations. This does **not** yet replace any existing comedian's public gig feed or homepage markup.
