# ADR-001: Canonical public website paths and migrations
Status: Accepted
Agreed: 1 December 2026
Scope: RockCentral comedian website builder

## Decision
Hosted public performer websites use a common **/performers/{canonical-full-name-slug}/** namespace on rockcentralpromotions.com.

Richard Morton's destination is:
**https://rockcentralpromotions.com/performers/richard-morton/**

Do not use **/richard-morton/** as the canonical hosted public address. Earlier notes and deployment receipts mentioned that shorter path; those references are superseded by this decision.

All site identities must use immutable internal site UUIDs independently of their public path, display name and any custom domain.

## Legacy and preview links
Current Richard public location: **https://rockcentralpromotions.com/Richard/**.
During migration, leave **/Richard/** operational as the historical reference and do not immediately redirect it. Keep original data, images, archives, press-kit files, news, timeline and currently published gig content intact and backed up. When the new site is verified and explicitly launched, permanent (301) redirects are appropriate for established historical public URLs, including applicable individual content paths. Preview URLs do not require perpetual availability after launch.

The first migration must create **/performers/richard-morton/** separately and preserve **/Richard/**, **/Richard/studio/** and their existing URLs until public-launch approval. Do not silently overwrite or rename the existing site folder.

## Multi-domain future
Potential vanity URL: **mycomedywebsite.com/richard-morton/**.
A client's own domain can point at the same performer site. Canonical SEO domain is chosen per performer. All assets and links must be origin/path independent, not hard-coded to `/Richard/`, `/richard-morton/` or a specific vanity domain. Login and cookie/session routing across domains must be designed explicitly.

Keep private management routes consistently lowercase: **/backstage/** (clients) and **/designer/** (owner). Domain-independent integrations do not confer Google Calendar/Sheets OAuth access automatically.

## Authoritative implementation order
1. Build and test a reusable `/performers/{slug}/` public router/template that obtains the relevant site by immutable site identity.
2. Inventory and copy/reuse Richard's data, media, article and archive URLs safely; preserve stable source IDs when possible. Use one authoritative content backend to avoid separate news/gigs/timeline stores.
3. Integrate backed `backstage` site layout ordering, feature toggles, manual gigs, news/EPK and section appearance; previews must render the public component to avoid drift.
4. Verify homepage, individual articles, gallery/archive, media, tickets, imagery, responsive layout, redirects and authorisation without disrupting `/Richard/`.
5. Only after acceptance, switch canonical/public entry and implement appropriate redirect maps from the previous established public addresses.

## Documentation precedence
This ADR is authoritative over shorthand paths in earlier README or deployment receipts. The registry's current `public_url` and `hosted_path` still refer to existing `/Richard/` and must NOT be mistaken for the agreed destination. Change those at tested cutover, not at documentation-only stage.
