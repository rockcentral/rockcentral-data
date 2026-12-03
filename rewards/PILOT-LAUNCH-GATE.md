# RockCentral Rewards: pilot launch gate

Prepared 3 December 2026. **Pilot deployed at 16:25 GMT** from source revision `0b95b98d5f7d4121713589093860087ca7209a3b`. The hosting worker returned `deployed` and the unauthenticated public page was fetched successfully. Full member login, email delivery and real-gig check-in remain to be accepted before calling the complete experience proven.

## Scope decisions

**First shippable product: Lucky Seven check-in pilot.** It uses the existing permanent RockCentral QR at /rewards/, not event-specific printed codes, and one recognised member per group. The member selects the actual gig if multiple are operating that evening, reports paid admissions, receives one stamp per distinct eligible gig and sees their card. After six nonconsecutive gigs, six group sizes determine the free-ticket quantity: sum of paid admissions / six, rounded half up. The next card then begins. No staff or guests need to scan. A BAFF guest never counts as a paid admission. The attendance data is self-reported with admin anomaly review.

**Next product: BAFF campaigns.** Offer by email -> member reserves 0..N free guest places ahead of the event -> the reservation holds capacity -> member separately checks in through the normal venue QR -> member swipes to redeem free guest admissions in front of staff. Offer sent, place reserved, ordinary member check-in and reward redeemed are four different records and must never be treated as interchangeable. Details and testing in [BAFF-RESERVATIONS.md](BAFF-RESERVATIONS.md).

**After BAFF: surprise and delight.** Select members and issue occasional gifts with their own validity and redemption terms. Do not implement premature points, households, individual guest records or staff PINs.

## Current evidence

- [x] Permanent QR destination, founding-member public sign-up and private member record format exist. Earlier 3 December production release and menu update have a server-reported successful deployment. This is not proof that a new gig check-in system is live.
- [x] Lucky Seven PHP domain layer committed on feature branch, plus a disposable regression test file and a written ledger contract.
- [x] BAFF distinction, capacity management, cancellation, expiry and swipe redemption documented.
- [x] Lucky Seven PHP regression tests and syntax executed successfully on PHP 8.0 and 8.4, plus StackCP server check-only validation of the final exact source.
- [x] Passwordless email sign-in, one-time 20-minute links and signed 30-day remembered-device cookies are implemented. **Still to accept:** actual outgoing email delivery and successful login from a phone.
- [ ] Authoritative gig register sync and multiple-overlapping-gig browser test. Pilot includes a single Belper 3 December 2026 window (18:00 to midnight London time) and can read a private `events.json` for additional gigs; no sync is live yet.
- [x] Member check-in form and live card deployed, with permanent QR and group paid-admission input. **Still to accept:** complete real phone flow with a real verified member.
- [ ] Admin anomaly review and correction screens. Ledger flags unusual groups; no admin display yet.
- [x] Initial functionality deployed within the original strict three-file application allowlist (index, registration library, CSS), without widening its arbitrary execution rights or touching private member data.
- [x] Deployment uses previous-file snapshots; disposable tests prove idempotent attendance writes and private permissions. **Still to do:** independent inspection of actual production backup and a restoration rehearsal.
- [ ] Privacy information, terms and member data handling checked for new attendance records, including retention and correction/deletion arrangements.
- [x] Controlled exact-source check-only validation, production release and public anonymous Rewards page fetch. **Still to do:** full authenticated mobile sign-in, actual mail delivery, live check-in and duplicate-scan acceptance.

## Launch acceptance tests

- New member arrives using registered email; secure verification is required on unfamiliar device, but returning recognised member has minimal friction.
- Member sees the correct gig(s) now open. A different day or an expired window cannot be checked in.
- One QR on the wall and one phone per group: entering 4 paid admissions awards **one** gig stamp plus 4 paid admissions, not 4 stamps.
- Repeat check-in by the same account and gig cannot create another stamp; an error is clear and gentle.
- Six distinct gigs with paid admissions 4, 2, 3, 4, 3, 2 yields 3 free tickets. Six solo gigs yields 1. Monthly gaps make no difference. A seventh gig begins a new cycle.
- An abnormally large declared group triggers admin review only, without blocking an otherwise valid check-in.
- No free BAFF or complimentary admission is counted as a paid admission.
- Public pages never expose private members or files, and authentication/session tokens cannot be reused to look up other members.

## Four-hour build-window judgement

Treat this as a **timeboxed attempt at the first Lucky Seven pilot**, not a commitment to ship everything. Prioritise identity, gig selection, check-in/card, safe deployment and genuine acceptance. Do not schedule or send BAFF campaign emails before reservation and quota control are fully tested. The four-hour aspiration does not justify skipping authentication or backup safeguards.

## Release evidence vocabulary

- **Documented:** Written behaviour and acceptance criteria exist.
- **Committed:** Source checked into an isolated branch.
- **Tested:** Exact-source test process ran successfully; record which checks.
- **Deployed:** Approved release process confirmed production version.
- **Accepted:** Actual mobile user flow works against live hosting.

Keep these states separate in updates. Do not claim a live Rewards launch on the basis of registration alone.
