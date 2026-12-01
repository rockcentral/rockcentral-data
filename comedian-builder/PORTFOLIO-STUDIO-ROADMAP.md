# Comedian Website Portfolio: central Studio and domain architecture

Status: approved architecture and phased migration plan, 1 December 2026. **Specification, not deployed.** Do not activate client accounts or touch unrelated domains until end-to-end access has been verified.

## Intent

One RockCentral owner account with designer and publishing access to all four initial sites: Richard Morton, Kevin Daniel, Dawn Bailey, and Anthony Williams. Each comedian has an independent login with password reset/change and optional Google sign-in, access only to their assigned website, and no access to designer settings. Use the existing comedian-builder content model and EPK, not a generic drag-and-drop site builder. Preserve the unique visual identity of each site.

## Studio addresses and canonical route resolution

- RockCentral central portal: `https://rockcentralpromotions.com/studio/`. Owner sees portfolio then chooses site. The global login and account recovery live on the same RockCentral origin.
- RockCentral-hosted sites expose a stable `/{site-path}/studio/` entry link. Existing Richard path `/Richard/studio/` must remain a working entry point during migration (case-sensitive). Kevin: `/kevin/studio/`. Anthony: `/anthony/studio/` if that path is served, alongside the custom domain.
- For a site on an independent custom domain, expose `https://<site-domain>/studio/` as a discovery entry point that redirects to RockCentral's central login / Studio for the exact registered site. Do not create a separate app account per domain.
- External-domain handoff uses an **allowlisted, site-ID-based, signed state** (or server-side stored nonce) with short expiry and one-time use. Never accept arbitrary return_url / next / redirect URI. Do not share auth cookies between domains. Prefer redirect to a canonical Studio page on rockcentralpromotions.com, with a View Website link back to the appropriate domain.
- Site registry defines stable site_key, display_name, primary_public_url, hosted_path, verified domain aliases, preview URL, website status, content backend and ownership. Custom domains can change without changing the site_key or content IDs. HTTPS and canonical/SEO redirects must be verified for each alias before enabling.
- Public content URLs must resolve from registered site domain rather than hardcoded `/Richard/`. In particular refactor content/feed/media/EPK endpoints that are currently Richard-specific. Avoid blindly replacing all paths before migration; preserve old links with aliases/redirects.
- Public site design and previews are published separately from content edits. Content editor cannot change fonts, layout, hero crop/focal point, nav structure, colours or section design.

## Initial site inventory (verify before implementation)

| Site | Existing RockCentral route | Domain/ownership status | Migration |
|---|---|---|---|
| Richard Morton | `/Richard/`, current password-only Studio at `/Richard/studio/` | Preview, noindex, not approved | Migrate existing SQLite content and editor to central accounts without publishing unfinished work |
| Kevin Daniel | `/kevin/`, EPK at `/kevin/epk/` | Separately live `kevindanielcomedy.co.uk` is **not** controlled by the current RockCentral staging publisher; `kevindaniel.co.uk` was previously discussed but unconfirmed as active destination | Import public-safe content only; preserve Kevin's private register/Google Sheets gig feed and current live domain until explicit migration plan |
| Dawn Bailey | Not yet verified in publisher repository | Proposed `dawnbaileycomedy.com` in earlier planning; no confirmed live site/path. Earlier site build ZIP may need importing | Recover original site assets, inventory hosting and confirm actual domain before wiring redirects or changing DNS |
| Anthony Williams | `/anthony/` on RockCentral, public website `anthonywilliamscomedy.com` | Existing public site and separate merchandise shop integration | Preserve the live shop/Stripe and gig feed, do not transfer payment settings or overwrite the website when adding Studio |

Do not infer a domain's control or DNS target from a domain name alone; verify certificate, canonical host, and actual document root.

## Accounts, roles, security

- Accounts are global identities within the Comedian Website Portfolio, not shared LearningSetlist accounts. Reuse the already-proven auth design (password hashing, sessions, email verified reset links, Google OAuth) but avoid coupling databases or secret keys.
- Use a maintained auth library/framework where practical. Avoid implementing passwords, OAuth, password-reset tokens or account recovery cryptography from scratch.
- Roles per site: `owner_designer` (Anthony; full control of assigned/managed sites), `comedian_editor` (content and editorial configuration only). Support additional designers later but no self-signup.
- Central auth session scoped to `rockcentralpromotions.com`, HttpOnly, Secure, SameSite appropriate. Server-side RBAC checks on **every** route and mutation, including media, EPK, APIs and preview endpoints. Hidden buttons alone do not enforce permissions.
- Invitation flow: invite registered email; user sets own password through one-time expiring invitation, verifies address, optional Google link. Password reset always via one-use short-expiry email link, rate-limited, no password reminders or sending existing passwords. Notification preferences control non-security nudges separately.
- Account reminder emails: optional weekly/monthly prompts to review stale gigs, photographs and drafts; consent/opt-out supported. Do not send account passwords in reminders. Audit log records access grants and publishing/design changes.
- Use backups, DB migration verification and privilege isolation. No live account activation without signed-in owner and comedian test. Keep Richard's existing password login working until its replacement is verified; then retire safely.

## Content and designer separation

- Shared Studio modules for biographies, news, gigs, EPK, career timeline, photo library and optional site-specific components. Preserve existing non-Studio feeds (Kevin register, Anthony register), and avoid making duplicates another source of truth.
- Owner designer controls: theme and typography, section visibility/layout, hero photo selection and focal point, homepage image variants, designer preview/publish, public domain mappings.
- Comedian editing: approved uploaded images, bios, quotations, public EPK, news, dates, and relevant editorial content. They can suggest hero changes but cannot modify the site's creative design accidentally.
- High-resolution original photos stored privately; optimised previews and responsive web variants derived automatically, with rights/credits and approval. No raw originals in hero HTML.

## Migration/release order

1. Inventory actual deployed source, DNS/domain routes, database and asset backups for all four sites. Record authoritative source and current content feeds.
2. Build a central portfolio registry and an account/role service. Test owner across sites and strict prohibition on cross-site comedian access; test resets, account invitation and optional Google OAuth on a staging origin.
3. Make Richard's existing Studio authenticate through central identity while keeping his content/database and the public site unchanged. Remove the legacy single shared password only after a completed login/recovery/rollback acceptance test.
4. Integrate Richard's new EPK, including copy-bio, publicity originals, and designer-only hero controls. EPK still awaits approved headshots and live test.
5. Add Kevin's RockCentral staging site with imports/adapters for the existing EPK and Sheets-based gig feed, no change to his independent domain by default.
6. Bring Anthony's own website and Dawn's recovered assets into the portfolio after the hosting/source inventory, preserving payment links, external gig feeds and site-specific content.
7. Publish stable per-site `/studio/` entry links, verified domain aliases and redirects. Test all paths on HTTPS, desktop/mobile and Google OAuth permitted redirect URLs.
8. Run role-by-role acceptance testing with representative users; only then invite the comedians and replace any legacy login.

## Non-negotiable acceptance criteria

- Anthony sees all four sites from one sign-in and may manage both publishing and design.
- Richard, Kevin and Dawn each see **only** their own site, with editor functions but no designer configuration or other clients' files.
- Password creation, email verification, reset, password change and Google sign-in work (including multiple linked sign-in methods).
- Stable `/studio/` discovery URL works on every verified public domain and on the actual RockCentral-hosted path; an unknown host or site ID cannot be used as a redirect.
- Correct public/preview URLs, headshots and EPK links regardless of which domain brought the user to Studio.
- Existing public websites, feeds, payment and approved content remain unchanged throughout staged migration.
- Domain or hosting changes require only registry updates plus verified DNS/SSL routing, not a second copy of Studio.

**Implementation note:** The EPK prototype in `comedian-builder/` is still repository-only; Richard's existing Studio is password-based. Neither a shared auth system nor custom-domain Studio redirects are live as of this specification.

## Permanent site identity and lowercase URL standard (approved 1 December 2026)

The live host was checked: `/Richard/` returns HTTP 200, `/richard/` returns HTTP 404, and `/Richard/studio/` returns HTTP 200. The current GitHub publisher manifest is **revision 144**, and historical records show separate PHP/HTML deployments, so repository contents must not be treated as the complete current live site.

**Canonical public paths for the managed portfolio** use full-name, lower-case ASCII slugs: `/richard-morton/`, `/kevin-daniel/`, `/anthony-williams/`, `/dawn-bailey/` (the latter three are planned routes only, not live changes). This avoids ambiguous first-name-only identifiers. For duplicate full names use a confirmed differentiator chosen with the performer, for example `/richard-morton-comedy/`; verify uniqueness case-insensitively and never reuse retired slugs.

Every site has a distinct immutable, opaque **site ID** (UUID or database-generated identifier), unrelated to its slug, full name or domain. Internal foreign keys, content ownership, files, authentication grants, migrations and backups use that site ID. Slugs are unique and changeable aliases. The registry must track `site_id`, `display_name`, `canonical_slug`, `legacy_slugs`, `primary_domain`, `domain_aliases`, `hosted_path`, `owner_user_id`, `status` and timestamps. Enforce uniqueness at database level for both slug and verified host aliases. A slug rename records permanent redirects, and must not cross site boundaries.

**Richard's path migration must be staged and content-preserving**, not a case-only rename of the existing `Richard` directory:
1. Inspect the actual live filesystem and database and take tested backups (including PHP, news, timeline, EPK and private media). Resolve live code differences from old GitHub snapshots.
2. Configure lowercase canonical `/richard-morton/` to serve exactly the same content without copying the database. Refactor hard-coded `/Richard/` URLs, PHP includes, session cookie paths, article slugs, JS fetches, media paths and SEO metadata to resolve from the registry. Keep all legacy article and media URLs responding with redirects or compatible aliases.
3. Keep `/Richard/`, `/richard/` and `/Richard/studio/` usable while migrating. Once lowercase site is tested, issue permanent 301/308 redirects for public GET pages, preserving subpaths and query strings. Use HTTP-safe redirects for Studio sign-in and POST operations; avoid blindly redirecting live form submissions. Update Studio entry to the central service rather than duplicating login/cookies.
4. Verify old and new addresses, including each article, images, timeline, signed-in edits, password reset, EPK and Google callback. Confirm no duplicate content/SEO canonicals, no broken linked CSS, redirects without loops and both case-sensitive and case-insensitive clients.
5. Only after acceptance, retire uppercase as a primary publishing target. Do not let the legacy publisher silently recreate stale capital-R content.

**Standard Studio discovery**: every registered primary domain supports `/studio/`; RockCentral-hosted previews also support `/<canonical-slug>/studio/`. Both lead to the single central authenticated Studio. Existing lowercase first-name routes may remain aliases but new releases should always use full-name canonical paths.

As of this update this is an approved migration specification, **not a claim that redirects or file migrations were deployed**.

## Interface naming decision (1 December 2026)

- **Backstage** is the client-facing name for each comedian's private publishing tools. Use it in navigation, sign-in text, help material and handover guides. Default entry route on each verified website/domain: `/backstage/`; old `/studio/` links must remain compatible where used, especially Richard's existing Studio URL.
- **Designer** is Anthony's privileged management access across the entire comedian website portfolio, with full Backstage content controls plus layout, typography, hero positioning, domain/site configuration and publishing approval.
- Neither role should hijack the existing LearningSetlist at `https://rockcentralpromotions.com/studio/`; this path was confirmed to be already occupied. Select and verify a separate unoccupied canonical Designer route before implementation.
- The terms Backstage and Designer describe user-facing access. Permissions are enforced server-side, not just via hidden navigation items.
- Update earlier proposals referencing a new central `/studio/` portal or client `/studio/` as the default: those are superseded by this decision. Do not break existing bookmarks during rollout.

## Exact lowercase naming convention (1 December 2026)

**Mandatory presentation and support rule:** Always write and refer to the client area as **`backstage`** and Anthony's access as **`designer`**, using lowercase even at the start of a sentence or in a title, label, heading, email, invitation, screenshot annotation, onboarding guide or phone support script. This is an intentional usability decision, not a grammar mistake. It must exactly match the URL segment users are told to type: `/backstage/` or `/designer/` once the corresponding routes have been verified and implemented. Do not title-case or capitalise these names for decoration or copy editing. Existing old-path compatibility remains necessary.


## Development delivery receipt: 1 December 2026

Stages 1–4 have a **source implementation and local acceptance candidate** in [draft PR #3](https://github.com/rockcentral/rockcentral-data/pull/3), branch `feat/comedians-backstage-designer-20261201`. This is **not yet deployed to production**.

- Registry: Richard Morton, Kevin Daniel, Dawn Bailey, Anthony Williams, immutable UUIDs, case-insensitive full-name slugs and protected aliases/domains.
- Identity: scoped comedian editor and global designer roles; password hashing, invite and reset tokens, session and CSRF protection, audit log and optional Google OAuth code. Credentials and mail delivery deliberately remain unconfigured.
- `designer`: four-site management dashboard and per-site private design drafts. `backstage`: restricted client experience.
- Richard: existing private CMS adapters for articles, gigs, timeline and EPK, tested against isolated copied core/database. Other comedians' content adapters are intentionally not migrated yet.
- **Passed on RockCentral-2:** PHP 8.4 syntax checks; SQLite/identity and permissions tests; separate Richard content and EPK integration tests; local HTTP login, 403 designer denial, 404 cross-site denial, editor saves and private design draft. A mismatched form site ID issue was found and fixed during acceptance.
- **Next controlled release gates:** reconcile current live Richard source vs historical repository copy, backup live private SQLite/media, verify hosting module paths and image/GD limits, set authenticated mail delivery and dedicated Google OAuth callback, deploy to isolated non-public staging, complete signed-in acceptance/rollback. Keep existing `/Richard/studio/` and all public sites unchanged until signed off.
