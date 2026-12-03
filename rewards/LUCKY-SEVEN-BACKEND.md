# Lucky Seven backend, staged 3 December 2026

## Status

**Pilot deployed on 3 December 2026 at 16:25 GMT**, source SHA `0b95b98d5f7d4121713589093860087ca7209a3b`. Public `/rewards/` now includes registration, secure email-link sign-in, remembered device access, member card and event-gated group check-in. The original static QR destination remains unchanged. GitHub PHP 8.0/8.4 tests and the hosting no-write check passed before deploying. Hosting reported `deployed`; the public page returned the new title and content. **Still unverified in production:** outgoing sign-in email, authenticated card after verification, and an actual phone check-in. No synthetic attendance was written to live customer records.

## Agreed offer

Lucky Seven rewards **six distinct qualifying RockCentral gigs**, not consecutive months, dates or ticket transactions. One member can check in an entire group with one phone. They report the number of **paid admissions** at that gig. Free/BAFF/complimentary admissions do not earn Lucky Seven credit. There is **one stamp per member per distinct gig** regardless of group size. After six gigs, sum the six paid-admission counts, divide by six and round to the nearest whole ticket, with .5 rounded up. Award those free tickets once, then begin a new six-gig card. A person's six solo gigs earns one free ticket. Six gigs with four paid admissions earns four free tickets. The sample 4, 2, 3, 4, 3, 2 earns three. Rewards can be redeemed at ordinary RockCentral events, with appropriately communicated exclusions for unusually priced special events. The free-ticket redemption and expiry policy have not yet been implemented.

## Staged domain layer

- The laptop-independent pilot's deployed runtime stores the loyalty and passwordless logic in `rewards/lib/registration.php` because the established protected publisher only allows that library, `index.php` and CSS. `rewards/lib/loyalty.php` remains a compatibility wrapper for isolated tests. PHP 8.0+ is supported; no external API, paid service or database driver is required.
- Existing `registrations.jsonl` remains the member source of truth. Lookups use opaque member IDs and never put customer emails into the attendance ledger.
- Private `events.json` can supply eligible gigs and check-in windows, alongside `registrations.jsonl`, outside all web roots. **When absent**, the limited 3 December 2026 Belper gig window is the only pilot fallback. This is *not* yet an automatic authoritative gig register sync.
- Private `ledger.jsonl` appends one `checkin` row per member/gig and, on every sixth check-in, a `reward_issued` row in the **same exclusively locked append**. No changes to existing registration rows.
- Concurrent duplicate check-ins are rejected under the ledger lock. Current count and earned rewards are available through `loyalty_card()`.
- Abnormally high declared group sizes are flagged for later review, never rejected merely because they differ from historical attendance. The input bounds of 1–100 are technical safeguards, not a published group-size limit.
- Ledger entries include timestamps and immutable opaque identifiers, enabling later corrections, audit views and redemption records. Corrections and redemptions are **not yet implemented**.

### Private events configuration example

A schedule sync will need to produce data of this shape without writing into the web root. Three gigs on the same evening may coexist; the customer will eventually choose theirs.

```json
[
  {
    "id": "belper-2027-01-07",
    "name": "Belper Comedy Club",
    "loyalty_eligible": true,
    "checkin_opens_at": "2027-01-07T18:00:00+00:00",
    "checkin_closes_at": "2027-01-07T23:00:00+00:00",
    "lucky_seven_redemption_eligible": true
  }
]
```

Use unique, stable event IDs. The final check-in page must only show gigs currently inside their configured windows, with a clear choice if more than one is active. The QR remains **https://rockcentralpromotions.com/rewards/**. Treat sign-up-time `event_candidate` as *unverified* and do not convert it into a retrospective loyalty stamp.

## Safety before production

1. **Done for deployed version:** the runtime library, entry page and `rewards/tests/registration-test.php` were syntax-checked and tested in disposable stores on PHP 8.0 and 8.4, then passed the server check-only worker. The feature branch's separate `loyalty-test.php` is additional test scaffolding.
2. **Implemented, awaiting live acceptance:** passwordless 20-minute one-use email link, remembered signed 30-day device cookie, no bare email stamp access. Verify email delivery and login on an actual phone.
3. Implement event synchronisation from the authoritative gig register and agree exact attendance windows. Never accept an arbitrary event ID or a check-in on a closed date.
4. **Deployed:** member card and self-reported paid-admission form, separate from door ticket processing. Add a correction route and test phone layout.
5. Build safe staff-only anomaly review and correction audit (without penalising honest irregular group sizes). Agree the free-ticket redemption action and lifecycle.
6. Review privacy retention, export/deletion, actual private-data backups and rollback rehearsal. The existing file-only deployer published only allowlisted source files and did not alter private member records.
7. **Check-only, deployment and public live fetch completed.** Complete member sign-in, mail-delivery, live gig check-in and duplicate protection acceptance before calling the entire journey verified.

## BAFF reservations are separate from attendance

See [BAFF-RESERVATIONS.md](BAFF-RESERVATIONS.md) for the complete agreed journey, capacity guarantees, state changes, reporting, acceptance tests and launch order. An email offer is **not** a seat reservation. A member explicitly reserves 0, 1 or 2 offered free places in advance, with an atomic quota check; the existing permanent QR then supports a separate Lucky Seven check-in at the venue. A reserved BAFF reward is shown below the card and **swiped to redeem** in front of staff. Reserving, checking in and redeeming are separate operations; free guest places must not count as paid Lucky Seven admissions. The BAFF backend and member-facing functionality have not been built or deployed.

## Next capabilities

**BAFF campaigns:** Target a named gig and selected opted-in/otherwise lawfully contactable recipients. Issue each member a fixed quantity of event-bound free-admission entitlements, valid only through that event's expiry. Display them below the card; use a simple customer swipe in front of staff to redeem and record used/expired status. Redemptions and BAFF free admissions never create Lucky Seven paid-admission credits.

**Surprise and delight:** Manually select members and send a surprise entitlement (free admission, discount or treat) with a clear validity window and recorded fulfilment. Build this on the same private reward ledger, after BAFF is proven. Do not assume marketing permission from membership alone.

**Measurement:** track distinct check-ins, reported paid admissions, six-gig completions, rewards issued/redeemed/expired, BAFF take-up, returning members and flagged outliers. Check-ins are self-reported, not independent proof of attendance.

## UI constraints

Use RockCentral's actual black/yellow branding, normal sentence case, restrained styling, no small caps, no unnecessary numbering, no decorative dashes, no diagonal-link arrows, and no full stops on headings. No generated theatre-poster appearance.

## Deployment boundaries

Feature branch: `feat/rewards-lucky-seven-backend-20261203`. Verified release request `rewards-lucky-seven-pilot-live-20261203` used `ops-control`, after no-write check against the same exact source SHA. Worker reported `deployed`. A merge alone is **not** proof of a release. Never commit personal data, tokens or private event/member data.
