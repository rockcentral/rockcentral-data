# RockCentral Rewards: founding member pilot
Prepared 3 December 2026. Founding-member pilot deployed earlier today. **Lucky Seven member-card/check-in pilot deployed at 16:25 GMT** from exact source `0b95b98d5f7d4121713589093860087ca7209a3b`. Public anonymous page verified. Full authenticated email and check-in flow still awaiting a genuine live-device acceptance.

## Deploy
Copy only this rewards directory to the site's public_html/rewards directory. PHP 8.0+ with sessions and a working outbound `mail()` transport is required; no database extension, dependency install or external API. Apache 2.4 .htaccess is provided; confirm host permits Options and Require. Remove README.md and tests from the public deployment if copying the whole directory, or deny access to them. Do not deploy from a public Git working tree and never commit customer data.

Default storage is <parent of DOCUMENT_ROOT>/rockcentral-private/rewards/registrations.jsonl. Use RC_REWARDS_DATA_DIR if hosting layout differs. It MUST be outside all public web roots and not served by an alias; restrict it to the site user, back up securely. The application refuses a path under the current document root, but cannot detect other domains' document roots. Confirm write permissions and HTTPS. Files are private, locked, deduplicated on lower-case email, and duplicate sign-ups return the same generic receipt without altering existing consent.

## Live Rewards and tonight's gig

The new universal printed and projected QR points at `https://rockcentralpromotions.com/rewards/?checkin=1`. The ordinary `https://rockcentralpromotions.com/rewards/` address is a balance and registration page and must never offer check-in just because a gig is currently open. Registered people can request a one-time email sign-in link and access their card from home or at a gig, with a signed remembered-device cookie. The card is available outside gig hours. For tonight only, a fallback eligible Belper comedy night is set for 3 December 2026, 18:00 to midnight GMT. One member can report the number of paid admissions for their group, one stamp per distinct gig. Six nonconsecutive gig check-ins award the average paid group size rounded half up as free tickets for later redemption. A real gig register sync and actual email delivery acceptance are pending. Free BAFF guests and complimentary admissions never count as paid visits. No one has been artificially checked in.

## Original founding-member notes
* Balance and registration page: https://rockcentralpromotions.com/rewards/
* Universal QR destination (registration and gig check-in): https://rockcentralpromotions.com/rewards/?checkin=1
* Display screen: https://rockcentralpromotions.com/rewards/screen/ (full-screen browser, landscape)
* Permanent universal QR destination: https://rockcentralpromotions.com/rewards/?checkin=1
* Belper candidate window is configured for 3 December 2026, 18:00 to midnight London time. Confirm against actual show timing before deployment. All other registrations have null event_candidate; no other events are assumed. Time-based association is an unverified candidate, not proof of attendance. Founding member status and first visit candidate are saved for future migration.
* Gift promised once per unique founding email. The promised founding-member gift, automated gig schedule integration and redemption are not implemented. Passwordless email-link generation, remembered sessions, private attendance ledger and live stamps are deployed, but outgoing email delivery and real-user check-in still require acceptance. Confirm the gift and arrange delivery to all qualifying sign-ups, regardless of optional marketing consent. Do not substitute a prize draw for a promised gift.
* The registration notice and separate unchecked marketing opt-in are included. Confirm contact address, full privacy information (including applicable lawful bases, retention, rights and regulator information) and gift email arrangements prior to launch. No marketing email is sent by this module.

## Data and access
Read-only private JSONL is the pilot's system of record. Every row has immutable member_id, timestamp, name, lower-case email, founding status, pending gift status, marketing choice and consent version/time, event candidate and unverified flags. Never attach or export customer records to GitHub; restrict access to authorised staff. For an initial count: wc -l <private path>/registrations.jsonl. For gift fulfillment use the private records; marketing lists must filter on opt-in and honour later withdrawals. Confirm secure backup, deletion/correction and unsubscribe process before launch.

## Release gates
1. PHP lint index.php and lib/registration.php; run private local tests.
2. In a disposable test store, submit with consent off and on, repeat mixed-case email, check duplicate count and no consent overwrite. Verify invalid input and session token rejection. Verify receipt and storage failure handling. Check a scan on an actual phone, mobile form layout and fullscreen projector legibility.
3. Verify the data directory is outside every public web root, 0700 directory/0600 file, and not reachable from the web. Check HTTPS, no directory listings and no web access to lib. Remove test rows by discarding the disposable test store (never truncate a live store).
4. Deploy only after the above and gift/privacy review. Keep other site directories untouched.

## Distinct BAFF reservation workflow

Advance BAFF **offer issued** does not hold seats. Member **reserves** an accepted number against the gig's controlled BAFF quota before the deadline. At the gig, their ordinary Lucky Seven **check-in** is independent; then BAFF **redemption** happens through a simple swipe in front of staff. Those are four separate records. Reservation/redeem engine is not built or deployed. See `rewards/BAFF-RESERVATIONS.md` on the `feat/rewards-lucky-seven-backend-20261203` feature branch.

## Next phase
Connect the permanent endpoint to authoritative event schedule, handle multiple concurrent events, email-based secure recovery and identity verification, attendance check-in and single-use reward redemption, authenticated administration, member exclusives and fulfilment audit. Keep the **new universal QR** unchanged after the switch. Introduce stronger rate limiting if abused. Pilot form has session throttling and a honeypot, not comprehensive bot prevention.

## Editorial and design rules (confirmed 3 December 2026)

These are explicit requirements for Rewards and future RockCentral work. Do not reintroduce them during redesigns or styling fixes:

- **No small caps:** never use CSS `font-variant: small-caps`, `font-variant-caps: all-small-caps`, or artificially letterspaced mini-uppercase labels. Use normal sentence case and readable body sizing. The existing official RockCentral logo is preserved as supplied.
- **No decorative numbering:** no 01/02/03 or numbered benefit badges unless order is meaningful.
- **No decorative dashes or strokes:** no em dashes in copy and no pseudo-element yellow bars as replacement for numbered bullets. Use spacing and hierarchy instead.
- **No full stops at the end of headings:** applies to hero headlines, cards, slide headings, and confirmation titles. Normal sentences in body copy can keep punctuation.
- Keep the black and yellow official RockCentral brand. Do not redesign unrelated application flows or alter registration data.

## Customer-facing marketing refresh, 3 December 2026

The public front end now sells the benefit first: **"Six comedy nights. Free tickets for your seventh."** Registration remains free and keeps the separate, unchecked marketing opt-in. The founding-member Christmas gift promise remains. The page no longer describes group check-in mechanics, remote card access, or system features as if they were customer benefits.

For members, the earned-ticket section appears only when a reward exists. Check-in retains the exact paid-admissions eligibility rule but moves detailed exclusions into expandable help. The customer receipt and returning-member sign-in copy are shorter. The projection/QR screen uses the same benefit-led message. Backend, event windows, reward maths, private storage, CSRF, email links and duplicate checks are unchanged.

Release discipline: the edits to index.php, CSS and screen/index.html must pass PHP syntax and isolated Rewards tests via the laptop-independent check request. Keep the existing permanent QR URL. Production publishing is a distinct action; confirm its status separately and verify that the real landing page still displays all form fields before declaring this live.

## Customer-first front-end release verification, 3 December 2026

- Published production source: `19adcf763395454724bdab0093236a7f7a96be72`.
- Server worker's independent `check` completed `validated` at 16:33:34 GMT, running PHP lint and disposable Rewards regression tests.
- Server worker reported `deployed` at **16:35:07 GMT**, same exact revision.
- Independently inspected public `/rewards/`: the new “More laughs / More rewards” hero, sixth-to-seventh free-ticket proposition, gift panel, registration fields, separate optional marketing opt-in and returning-member email sign-in all appeared.
- Independently inspected `/rewards/screen/`: the QR screen now leads with “Love comedy? Get rewarded”, shows the free-ticket benefit and retains the same QR target. The original QR SVG and private data were not modified.
- **Not tested** in this copy-only release: an actual registration or authenticated member check-in on a live phone. Continue the already planned on-site acceptance separately. The Christmas gift fulfilment remains outstanding.

## Universal QR joining and check-in, 3 December 2026

A single QR works at every venue with or without a projector. **New QR target:** `https://rockcentralpromotions.com/rewards/?checkin=1`. This is a printed, static QR which can also be used on the projection slide. The ordinary `/rewards/` URL is for registration, sign-in and reading card balances without offering check-in.

A new visitor scanning at a gig registers through the normal form. Their email verification/sign-in link preserves the check-in intent; following that link opens the card with an event check-in panel if a registered show is currently open. Returning members with a remembered session see the event panel immediately. A returning member without a session requests the usual email sign-in link. The check-in POST also requires the special link parameter, not just an open event window. After a successful stamp, the member returns to the ordinary card.

**This is an accidental-check-in deterrent, not attendance verification.** Anyone deliberately saving or sharing the QR URL can still access it from home. The system does not prove physical presence; do not describe it as doing so. Secure email verification remains required for an unfamiliar device. There is no GPS, rolling QR or on-site code.

**Tonight's event limitation:** the existing fallback register holds Belper on 3 December, 18:00 to midnight GMT. This change does not add tomorrow's Heanor show or configure future schedules. Ensure eligible events are populated separately before relying on the QR at future gigs.

Testing: validate QR payload scans to the exact URL above, test that normal `/rewards/` does not offer a check-in form for a member, and confirm member and new registration flows from the QR. Keep private customer data and rewards untouched. Previous printed QR still opens the rewards balance/sign-up page but no longer starts a check-in.

## Universal QR production acceptance, 3 December 2026

- Exact source revision deployed: `a4a39dec7382fceb1555071f2ab924ca35ec953c` (source: Rewards universal QR and check-in-only entry).
- Laptop-independent server validation: `validated` at **16:47:17 GMT**, including PHP lint and the disposable Rewards registration/loyalty tests.
- Production worker: `deployed` at **16:47:37 GMT** for the same revision.
- Checked both unauthenticated live URLs. The standard `/rewards/` remains the public membership/balance entry, and `/rewards/?checkin=1` remains public registration/check-in entry. Verified `/rewards/screen/` references `../assets/qr.svg?v=20261203-universal` and says “Scan to join or check in”.
- The provided standalone PNG QR was independently decoded and confirmed to point exactly to `https://rockcentralpromotions.com/rewards/?checkin=1`. The source SVG was generated from the same bit matrix.
- Registration, loyalty records, reward calculations and business logic remain intact. **The actual authenticated flow and a real member's email link/check-in remain to be accepted on an attendee phone tonight.** Do not mistake server-side regression tests for live-end-to-end acceptance.
- Known schedule limitation: only the hardcoded Belper 3 December pilot is guaranteed by the fallback implementation if the private authoritative `events.json` has not been supplied. The 4 December Heanor gig needs checking against the private schedule before announcing its check-in.

## Visual polish and stamp reveal, 3 December 2026

This is a presentation-only refresh with no changes to registration, magic links, check-in rules, points calculations, customer records or the universal QR. Public hero and form, successful registration receipt, member card and check-in panels now fade in gently. The receipt has a simple yellow tick, and the Lucky Seven card has a restrained darker gradient.

The member card immediately renders all six stamp positions from server data. A brief, visual-only “Check one, two...” soundcheck line transitions into “Your stamps” while the six positions rise in sequentially over well under one second. There is **no fake network loading**, no additional network request and no JS dependency. An earned stamp is a filled yellow roundel with a tick and the number of *paid admissions on that particular gig*, shown as “N paid”. It does **not** represent N individually checked-in accounts. Empty positions are dark numbered roundels. The total paid admissions and visit count remain visible. The check-in form still only appears on `?checkin=1`.

Animations respect `prefers-reduced-motion`, in which all information displays immediately with no movement. The card, forms, keyboard focus and server-side errors remain accessible without animation. Check this on the customer's phone, including the no-stamp and earned-stamp states. Do not claim to have seen a live earned stamp until an authenticated test is completed.

## Visual polish deployment receipt, 3 December 2026

- Server-side `check` validated exact source `28f4b1b158e0c3662dba2115b0a689f4eb1964a0` at **16:55:48 GMT**. Production deployment of the same revision reported **deployed** at **16:56:08 GMT**.
- Confirmed the normal public Rewards landing page was still available with sign-up and returning-member copy after deployment. No customer record was accessed or changed.
- New decorative animation uses CSS and is automatically bypassed for reduced-motion preferences. No altered magic-link handling, backend stamp calculations, event schedule, or QR target.
- **Outstanding visual acceptance:** the authenticated member card's six animated stamps have not been inspected with a real signed-in browser session. The user's current zero-stamp card is ideal for this check. After a genuine gig check-in, separately verify a single yellow stamped roundel appears with the group's recorded paid admissions.

## Approved Lucky Seven ticket-card design, 3 December 2026

The live member view is now modelled on the approved second mock-up, implemented as responsive HTML and CSS rather than a static graphic. The card keeps its bold yellow edge and side ticket notches. The title “Lucky Seven” is a strong italic, **sentence-case** heading on a clean yellow background. The six empty stamp positions include a subtle repeating radial spoke treatment inspired by the RockCentral emblem; checked-in stamps show a yellow tick and the recorded paid-admission count. An outlined, sentence-case visit-count badge sits beside the title. The plain yellow link to upcoming gigs is shaped like a ticket with edge notches, with **no decorative arrows**.

Marketing states vary by current card progress: an empty card invites the first stamp; cards with one to five visits acknowledge real progress; a card that has reset after completing six visits invites a new round. The member greeting uses regular Montserrat rather than unnecessarily capitalised display lettering, and sign-out is deliberately unobtrusive. The card only offers upcoming gigs when there is no currently open QR-driven check-in panel, so it cannot displace check-in at the venue.

This is a **presentation-only change**. It does not touch registration, consent, magic links, QR destinations, gig eligibility, the check-in POST, stamp calculations, issued rewards or private data. No user-facing swooshes, forced small caps, synthetic loading sequences or stock-style imagery have been added. Existing gentle stamp entrance animations remain, with reduced-motion support. The pass border/notches and spokes are CSS only and do not require new assets or JavaScript.

Acceptance: the live sign-in and QR routes should remain intact. Verify the mobile card on a signed-in phone, particularly narrow screens, six stamps, ticket button and correct paid count when a genuine paid visit is recorded. Server validation and public landing-page checks alone do not constitute a visual acceptance of a private member session.

## Lucky Seven ticket-card production release

- **Thursday 3 December 2026**, server-side validation at **17:11:55 GMT**, state `validated`, for exact source `4b3f470da66104311ce0f7e4376037c103381f04`.
- Production deployment of the same revision reported `deployed` at **17:12:16 GMT** through the laptop-independent webhook/worker.
- Independently fetched both the ordinary public `/rewards/` and QR entry `/rewards/?checkin=1` after the release. Both served the normal registration and returning-member experience.
- The protected member card itself cannot be independently visually inspected without a member's active verified session. The on-device visual review of the ticket frame, stamp sizing, typography and ticket-shaped gigs link is therefore awaiting Anthony's review; do not claim this was visually accepted already.
- No registration, sign-in, QR, private storage, check-in or reward-calculation code was changed in this release. CSS and member-facing HTML only.

## Customer naming update and backstage lanyard, 3 December 2026

The approved customer-facing name is now **Reward Pass**, as part of RockCentral Rewards. **Lucky Seven was a working title and must not appear in public headings, confirmation messages, email marketing, or the pass itself.** The underlying six-attendance / seventh-night reward calculation is unchanged. The pass interior reads “RockCentral Promotions” above a prominent “Reward Pass” title; the member greeting still identifies the programme as RockCentral Rewards.

The previously approved physical-pass treatment is restored as lightweight, decorative inline SVG metal clip, woven CSS lanyard and a punched slot in the top of the ticket-style border. It does not add an image asset, permission, network request, app dependency, clickable control or loading delay. It is decorative and hidden from accessibility APIs. Spoke-pattern stamps, ticket-shaped upcoming-gigs link, group paid-admissions records, reduced-motion support and mobile layout remain.

Release acceptance: server syntax/tests must pass. Verify public registration and QR endpoints remain available after deploy. The signed-in pass's visual fit on a real phone must be confirmed in the user's authenticated browser session, not inferred from the mock-up. Do not claim that unverified visual acceptance is complete.

## Reward Pass naming and lanyard live deployment receipt

- Source revision `e7c294b3675cb37a42ec25cc156275dcfb2f6124` passed the independent server-side `check` at **17:18:49 GMT on 3 December 2026**.
- Same revision reported **deployed** at **17:19:00 GMT** using the laptop-independent deployment worker.
- External public verification returned `RockCentral Rewards | Reward Pass` and updated member-facing promotional copy on both `/rewards/` and the universal QR destination `/rewards/?checkin=1`.
- User authentication, real check-in and payment counts were not touched in this release. The private member-only card's final lanyard dimensions and visibility still require visual review by a signed-in user.

## Reward Pass lettering and clip refinement, 3 December 2026

Anthony requested a straighter, more plausible lanyard clip and the Reward Pass label in Bebas Neue, black on the existing yellow title panel. Replaced the earlier bent rotating metal hook with a centred, closed metal loop and straight webbing. Changed only the title font styling and decorative SVG/CSS; retained the six-spoke stamps, ticket notches, yellow border, ticket-shaped gig button and reduced-motion styling.

- Production code revision: `6db6ce390138764379431750bfbab3cb1add3f01`.
- Server-side check: `validated` at 17:24:21 GMT.
- Production deployment: `deployed` at 17:25:04 GMT, same revision, via the laptop-independent signed webhook.
- Public landing page checked after deployment: registration fields, marketing opt-in and returning-member email sign-in still appear. This does **not** verify the protected pass visually; its final size/alignment remains for the user to inspect in their authenticated session.
- No changes to member storage, registration, permissions, consent, email links, QR, check-in mechanics or reward calculations.

## Reward Pass compact-lanyard and spacing revision, 3 December 2026

Following visual feedback on a signed-in phone screenshot, the member pass received a smaller, more conventional swivel clip (48 × 55 SVG versus 64 × 78), a 25% narrower woven strap, and a smaller punched slot. “Reward Pass” remains black Bebas Neue on yellow and is larger at desktop and mobile sizes. The “Hi, [first name]” greeting is slightly smaller. Reduced spacing before and after the six stamps makes the badge shorter without changing the six-in-a-row stamps, ticket edge, programme text, paid-admission information or ticket-shaped gigs link. No em dashes, unnecessary numbering or decorative arrows were added.

- Changed only `rewards/index.php` decorative SVG and `rewards/assets/rewards.css`.
- Exact tested and deployed source: `5876db65126c5027fe6c0153a324888cf4b3372c`.
- Independent server worker: `validated` at 17:29:37 GMT, then `deployed` at 17:30:03 GMT using the laptop-independent deployment mechanism.
- The public Rewards landing page was still available after deployment. The authenticated badge layout has **not** been inspected after this release in a genuine signed-in session. Anthony's mobile screenshot review is the next visual acceptance step.
- Existing registration, universal QR, check-in and reward issuance behaviour are unchanged.

## Sequential stamp animation, 3 December 2026

The 0.7-second “Check one, two...” label flash was confusing on the member pass, so the decorative teaser has been removed. “Your stamps” is now static. Existing stamps appear one by one left to right using CSS-only staggered animation. Start delays are 0.65, 0.90, 1.15, 1.40, 1.65 and 1.90 seconds, with a 0.4-second rise/fade per stamp. The first begins after the card's entrance; all content is rendered from the server immediately and this does not affect the data loading or check-in experience. For reduced-motion users, the animations are disabled and all stamps display immediately.

- Code edits: `rewards/index.php` heading markup and `rewards/assets/rewards.css` only. No member data, back-end, QR, form, business rules, or award logic changes.
- Exact source revision: `0b1f14622c82e17714c9e1160a44a61715f3fbe5`.
- Independent worker validation `validated` at 17:32:22 GMT, then production `deployed` at 17:32:39 GMT. Public Rewards entry remained available.
- Private signed-in pass visuals need an on-device review after release. The server validated the PHP/tests; it does not simulate the visual timing in a signed-in browser.

## Staff-witnessed Reward Pass redemption and reset, 3 December 2026

Product clarification: Completing a pass is not the same as redeeming its earned free tickets. The sixth distinct eligible gig creates a reward and leaves **six gold stamps** visible with the earned-ticket quantity and an explicit **Redeem my ticket(s)** gesture. A customer swipes the horizontal confirmation control **in front of staff**. The reward is then recorded as redeemed in the private append-only loyalty ledger. The customer sees a one-time dated/timed confirmation on the next screen to show staff, who hand them their free tickets. A clearly labelled tap alternative is provided for accessibility and no-JavaScript browsers. Staff should watch the live confirmation, not accept a screenshot as proof.

Redemption is separate from attendance. It resets the visible pass to **zero stamps**, but does not create a check-in or automatically bar check-in for a future gig. The next check-in displays one new completed stamp. A free ticket **earned through Reward Pass** is eligible for that check-in, using the normal group admission count. Bring a Friend for Free and other complimentary guests remain excluded. The unchanged historical internal ledger field `paid_admissions` now represents loyalty-eligible tickets (paid plus earned Reward Pass tickets) in the customer-facing count; **do not treat this ledger field as an authoritative financial paid-sales report**.

To avoid the sixth-pass celebration disappearing without redemption, the server refuses to issue a new stamp while an earned reward remains unredeemed. The member sees a simple reminder to swipe with staff first. This is separate from existing one-check-in-per-gig duplicate protection. Staff witnessing is a process rule, **not** server-side proof of presence or staff authentication. No staff identity has been added and there is no location gate.

Engineering:
- New private `reward_redeemed` ledger row references the exact `reward_issued.id`, ticket quantity, member and timestamp. Issuance and redemption are appended under an exclusive file lock. Second-use and other-member attempts are rejected. Existing rewards and history are retained, no customer data migrated or deleted.
- `loyalty_card()` now exposes pending/redeemed rewards, holds completed stamps while pending, clears them on redemption and starts with one at the next gig. The existing quarter-second stamp reveal remains.
- Front end includes a nonce-authorised inline gesture handler (one short script under CSP), 58px-wide swipe affordance, a tap alternative, staff-facing receipt, pending-reward guard and redeemed history. The general site, QR target and registration remain untouched.
- Regression tests cover hold through six, refusal of a premature seventh check-in, ownership check, one-time redemption, zero reset, seventh and thirteenth gig rollover, and two full reward cycles.
- Exact validation: source `4ecc1952bc5bf9d702fc012f6e39e1b82b462c80` `validated` **17:40:56 GMT**, `deployed` **17:41:13 GMT** on Thursday 3 December 2026 through the laptop-independent worker.
- Public unauthenticated sign-up and QR entry remain available after deploy. **Not yet visually accepted**: the real signed-in six-stamp card, swipe gesture, receipt handover, and actual live data path. The server tests used disposable member/ledger fixtures, not genuine customer rewards.

## Guest sign-up page visual alignment, 3 December 2026

The public registration view now matches the established black-and-yellow physical Reward Pass design instead of reading as a generic promotion. The desktop layout has a concise invitation on the left and a bordered, high-contrast sign-up card on the right. The invitation includes a scaled down **empty** pass preview with a punched slot, a yellow Bebas Neue title, a `0 / 6 gigs` counter, six RockCentral spoke-style stamp slots, and ticket-edge notches. It is a decorative preview, **not** a logged-in member balance.

The sign-up card has the same yellow title panel, restrained founder's Christmas gift callout, and a notched yellow **Get my free Reward Pass** button. Returning members have a streamlined sign-in panel below. On mobile the layout stacks with reduced headline sizes, a compact preview, an easy-to-use form and a full-width returning-member email button. The guest page continues to use the existing main RockCentral menu.

No authentication, email, QR, check-in, redemption, reward or data-store code paths were changed in this release. The original fields, mandatory first name/email, optional unchecked marketing opt-in, spam-protection field, consent details, CSRF and sign-in entry remain intact. The gift remains the promised Christmas gift, not a draw or a discount.

- Changed files: `rewards/index.php` guest-markup only and `rewards/assets/rewards.css` scoped responsive guest styles.
- Exact production code revision: `287ef922190c36ee1a711586e2e42e0c54a43d69`.
- Server status: `validated` 17:48:05 GMT; `deployed` 17:48:20 GMT, Thursday 3 December 2026.
- Confirmed the live public page shows the revised hero text, pass preview, registration heading, founding-member gift and returning-member sign-in. The server validation covered the existing PHP/regression suite. A signed-in session was not used for this visual verification and a human mobile design review remains desirable.

## First name and surname registration, 3 December 2026

New members enter their first name, surname and email address. The surname is required for new registrations (including check-in-QR registrations) and stored in the private `registrations.jsonl` record as `last_name` alongside the existing `first_name`. Email remains the unique membership key; two different people may legitimately share a first name or full name. Registration checks the surname using the same control-character, UTF-8 and maximum-length rules as the first name.

The signed-in greeting remains `Hi, [first name]`. The existing public sign-in-by-email flow, opt-in and security controls are unchanged. Historic member records created without `last_name` continue to load and check in normally; no forced migration or modification of real customer data was performed. **The existing first member's surname has not been silently populated**. Any private-record backfill can be handled separately using a secure, authorised process rather than changing identities based only on a first name.

Files changed: `rewards/index.php`, `rewards/lib/registration.php`, `rewards/tests/registration-test.php`. Regression checks include two Daves with different surnames/emails, duplicate-email de-duplication and continued use of a pre-change surname-free record, in addition to the existing rewards tests. Source revision `7d2a8378eb9963d8c59ea53f22e92d288474dfbf` passed the independent server check at **18:03:39 GMT**, then deployed at **18:03:56 GMT**, Thursday 3 December 2026. The public sign-up page remained available.

Note: the live storage is a protected JSON-lines file, not an SQL database. A future admin member lookup should display full names **and** email addresses, and support searching by both. No new admin interface or membership search was added in this release.

## Reporting and data export requirement

The owner needs to see who checks in to each gig, check-in frequency, group ticket counts, member engagement across shows, and reward issue/redemption history. All underlying pilot records are already in private `registrations.jsonl` and `ledger.jsonl`, with gig metadata in private `events.json` (or the current single-gig fallback). Join by immutable `member_id` and `event_id`. Newly registered members have `first_name`, `last_name`, `email`; legacy members may lack `last_name`.

Proposed secure **owner-only reporting**: date/gig-filtered check-in history, member search by first/surname/email, total distinct member check-ins per event, summed eligible group admissions, visits per member across events, issued/redemption history, and CSV exports for permitted operational purposes. Keep member reports and event reports separate. Define metrics clearly: a member check-in is **one group-leader attendance record**, not proof of each guest's identity; `paid_admissions` is legacy field name and now counts paid plus Reward Pass free tickets, **not audited paid sales**; sign-ups/event candidates are not verified attendances or advance bookings. The gig schedule must be maintained if event names and future dates are to be reported correctly. No named guest-level report is possible unless those guests independently register/check in.

Do not expose raw JSONL files or identifiable CSV reports through a public unauthenticated URL, site assets or GitHub. Require owner/staff authentication, tight authorisation, private storage, appropriate download controls and applicable privacy/retention rules; marketing-only extracts must respect separate marketing opt-in. The report/export UI is **not yet implemented**. Keep storage portable: existing JSONL can be exported to CSV or migrated to SQL later without dropping historical member IDs or event references.

## Future RockCentral member dashboard: reporting and rewards

**Roadmap, not a live feature.** No need to build the dashboard tonight or automatically tomorrow. The owner can ask for an authorised one-off inspection of private check-in records while volume is low. A private, searchable admin dashboard becomes useful when ongoing attendance reporting, campaign management and reward issuance make manual inspection inconvenient.

Make this **one coherent RockCentral membership administration area**, rather than a disconnected reporting screen and separate offer-delivery tool:

- **Members:** Search by first name, surname or email, with full name and email shown together to distinguish people sharing a name. View gig/check-in history, distinct attended shows, self-reported group sizes, six-stamp progress, earned and redeemed free tickets, and any individually issued offers. Preserve existing member IDs, optional historic missing surnames, and the difference between an account holder and their unnamed guests.
- **Shows and attendance:** Filter by date, venue and event; show which registered members checked in, how many member check-ins, and how many loyalty-eligible group tickets were reported. Export role-authorised CSVs. Never treat unverified event-candidate sign-ups as attendances, nor the legacy `paid_admissions` field as audited financial ticket sales: it includes free Reward Pass tickets.
- **Issue member offers:** From one member's record or a chosen audience, create and issue **Bring a Friend for Free (BAFF)**, surprise-and-delight treats, founding-member gifts, or other defined offers. Configure the offer wording, quantity, eligible show/date or validity window, redemption conditions, and if relevant a separate cap or reservation deadline. Provide a preview of exactly what will appear on the member's Reward Pass and when. This is the future way for RockCentral to add something to a customer's membership.
- **BAFF-specific workflow:** Preserve the separate already-agreed model in `rewards/BAFF-RESERVATIONS.md` on branch `feat/rewards-lucky-seven-backend-20261203`: **offer issued** does not hold places; **guest places reserved** atomically consumes a defined BAFF quota; **staff-witnessed swipe redemption** uses the reserved places but does not deduct capacity a second time. Normal member check-in is independent and BAFF guests do not count as loyalty-eligible admissions. Record issue, accepted reservation, changes, cancellation, expiry and redemption separately. Don't allow an offer or a click to silently overbook a gig.
- **Surprise and delight:** A simpler one-off member entitlement that appears as a clearly named treat on their pass, with an optional expiry, staff-witnessed one-time redeem control where appropriate, and an audit record. No seat reservation should be required unless the particular treat actually uses limited show capacity. Keep this separate from the six-visit earned-ticket reward, so the two do not reset or overwrite each other.
- **Campaigns and notifications:** Issue an offer to selected members or an explicitly approved segment, preview recipients and estimated impact, and record who was selected, who was actually issued the offer, whether a message was sent, and subsequent claim/booking/redemption. Email marketing permission remains separate from membership administration: choose a lawful basis for each message type and honour unsubscribes. Do not build a general marketing engine before it's needed.
- **Controls and audit:** Owner/staff authentication, scoped permissions, one-use redemption, time-stamped issue/amend/cancel/redeem actions, idempotent requests, correction/withdrawal rules, and member privacy. No member data or exported customer lists in the public website or GitHub.

**Release sequence (indicative):** (1) Pilot check-ins and ordinary Reward Pass function; (2) secure member lookup, attendance reports and CSV exports when needed; (3) a small manual issue-to-one-member surprise-and-delight flow; (4) BAFF campaign creation, member reservation/quota, redemption and reporting; (5) optional member targeting, batch offers and notification automation. The simpler one-off reward flow can be built earlier if an actual event requires it. This is an agreed direction, **not** a commitment to implement by the next day, and none of these dashboard features should be represented as already deployed.

