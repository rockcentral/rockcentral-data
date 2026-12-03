# RockCentral Rewards: pilot launch gate

Prepared 3 December 2026. This checklist is a release gate, not a claim that functionality is live.

## Scope decisions

**First shippable product: Lucky Seven check-in pilot.** It uses the existing permanent RockCentral QR at /rewards/, not event-specific printed codes, and one recognised member per group. The member selects the actual gig if multiple are operating that evening, reports paid admissions, receives one stamp per distinct eligible gig and sees their card. After six nonconsecutive gigs, six group sizes determine the free-ticket quantity: sum of paid admissions / six, rounded half up. The next card then begins. No staff or guests need to scan. A BAFF guest never counts as a paid admission. The attendance data is self-reported with admin anomaly review.

**Next product: BAFF campaigns.** Offer by email -> member reserves 0..N free guest places ahead of the event -> the reservation holds capacity -> member separately checks in through the normal venue QR -> member swipes to redeem free guest admissions in front of staff. Offer sent, place reserved, ordinary member check-in and reward redeemed are four different records and must never be treated as interchangeable. Details and testing in [BAFF-RESERVATIONS.md](BAFF-RESERVATIONS.md).

**After BAFF: surprise and delight.** Select members and issue occasional gifts with their own validity and redemption terms. Do not implement premature points, households, individual guest records or staff PINs.

## Current evidence

- [x] Permanent QR destination, founding-member public sign-up and private member record format exist. Earlier 3 December production release and menu update have a server-reported successful deployment. This is not proof that a new gig check-in system is live.
- [x] Lucky Seven PHP domain layer committed on feature branch, plus a disposable regression test file and a written ledger contract.
- [x] BAFF distinction, capacity management, cancellation, expiry and swipe redemption documented.
- [ ] Lucky Seven PHP tests executed against exact committed source and their results recorded.
- [ ] Authentication: secure verified email access for unrecognised devices and remembered sessions for returning members. A typed email alone cannot act as account authentication.
- [ ] Real authoritative gig register integrated, event windows configured with local times, same-night multiple-gig selection exercised.
- [ ] Mobile member check-in form and live card built, with good UX on an actual phone.
- [ ] Correction path and simple read-only admin anomaly review available.
- [ ] Safe deployment contract extended to new code files, while keeping source, tests and private member stores distinct. No arbitrary remote commands or auto-migrations.
- [ ] Private storage backup/restore and idempotent attendance writes tested.
- [ ] Privacy information, terms and member data handling checked for new attendance records, including retention and correction/deletion arrangements.
- [ ] Controlled check-only deployment run, then approved release, then independent live browser acceptance (real sign-in/check-in/card and duplicate prevention).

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
