# BAFF nights: advance reservations and on-the-night redemption

**Status:** Agreed design documented on 3 December 2026. No BAFF booking, capacity, email sending or redemption code is deployed. This is separate from Lucky Seven, and must not be represented as working.

## The three different events we must not confuse

| Event | Meaning | Affects capacity | Marks attendance |
|---|---|---|---|
| Offer issued | Member is entitled to request up to an allocated number of free guest places for a particular show | **No** | **No** |
| Places reserved | Member has told RockCentral they will bring N free guests, and the event has accepted and held N places | **Yes** | **No** |
| Reward redeemed | Member swipes at the venue in front of staff, confirming N reserved BAFF admissions are used | Reservation was already held; do **not** deduct capacity again | Records **N claimed BAFF guest admissions**, separate from loyalty check-in |

A fourth, independent action is the regular member's **Lucky Seven check-in**. It logs one attended gig and the member-reported **paid** admissions. BAFF free admissions must **never** be counted as paid admissions, nor earn a loyalty stamp/credit themselves.

## Simple member flow

1. RockCentral chooses one gig from the authoritative event register and creates a BAFF campaign with a maximum free-guest allocation, e.g. up to **two** BAFF guest admissions per invited member, a specific reservation deadline, redemption window and expiry.
2. RockCentral emails qualifying members a secure, directly accessible offer link: "We've added up to two Bring a Friend for Free guest places to your rewards for [show]. **Reserve the places you'd like before they run out.**" Do not claim that places are guaranteed until a reservation succeeds. Promotional sends require valid marketing permission or another documented lawful basis.
3. Member opens their rewards from the email without a password. If the link is no longer valid, email verification safely restores their account. No need for every guest to own a phone, join or provide details.
4. They choose **0, 1 or 2** free guest places (bounded by the member's issued offer allowance), then tap **Reserve**. Clearly confirm the **actual accepted** number, show the venue, gig date, reservation deadline and any exclusion. If there are insufficient places, show an accurate unavailable state, not a false confirmation.
5. Until a configured amendment deadline, the member can change their number or cancel. Reducing/cancelling **releases** capacity. Increasing only succeeds if that many places are still available.
6. At the gig, they scan the existing **permanent** RockCentral QR code and identify the gig if multiple shows overlap. The normal loyalty check-in is independent and shows their current card. Any **reserved BAFF offer for that gig** appears beneath the loyalty card.
7. They show the BAFF reward to staff and **swipe to redeem**, like the Too Good To Go interaction. There is no staff PIN, extra phone, staff authentication or door bottleneck. The server changes reserved entitlements to redeemed exactly once, returns a clear fresh confirmation, and prevents a second redemption.
8. If not redeemed within the configured event expiry, unused BAFF entitlements expire. An existing reservation holds capacity until the chosen release policy/deadline; expiring a reward must not cause double counting of capacity.

**Important:** Being emailed an offer is **not** a reservation. Reserving is **not** a check-in. Check-in is **not** BAFF redemption. Redemption is **not** a second capacity reservation.

## Capacity rules and race safety

- Administrators specify the physical event capacity or usable free-guest allocation, taking account of ordinary sold tickets and other holds. We must not claim accurate overall availability unless there is a reliable current sales/door count, or RockCentral explicitly manages a smaller dedicated BAFF quota.
- **First release should use a separately configured BAFF quota.** It is far more predictable than trying to reconcile TixEvery and cash/paper tickets in real time. The organiser manually chooses a safe number of BAFF places to offer.
- The sum of active BAFF reservations must never exceed that configured quota. **Reserve and modify must re-check available quota under one server-side exclusive lock/transaction**, otherwise simultaneous claims could overbook.
- The system must support no seats left, reservation changes, cancellation, campaign withdrawal, and admin correction with audit history.
- Once booked, a reservation is honoured until its stated expiry/cancellation policy. Campaign offer expiry and reservation expiry are separate concepts. No silent cancelling of an already-confirmed reservation simply because an unclaimed offer deadline passes.
- If a member arrives without reserving, the BAFF reward is not automatically valid for admission. Staff may allow an exception if capacity permits; record an admin override separately later.
- A BAFF redemption of two free guests is a single simple swipe, with a recorded quantity of two. Don't accidentally issue two loyalty stamps or count those two as paid admissions.
- Each BAFF offer is event-bound, quantity-bound, signed/authorised to a verified member and subject to clear cancellation and expiry rules. Replays or concurrent taps must not double-redeem.
- The identity of individual free guests is not needed for this offer.

## Private data model for development

Store event IDs, member IDs, campaign IDs, offer IDs, reservation IDs, counts and server timestamps, but never personal data in GitHub. Suggested state transitions:

- **Offer:** issued -> available -> expired/withdrawn (availability depends on campaign deadline and quota; the initial issued offer is not a seat held)
- **Reservation:** none -> confirmed(quantity) -> amended(quantity) / cancelled / used / expired (immutable audit events preferred)
- **Redemption:** one immutable event referencing a confirmed reservation, recording actual BAFF guest admissions used at the venue

Use idempotency and server-side atomic transitions for all writes. Avoid a user-visible submit that appears successful before capacity is actually held.

## Reports

Keep independent counts for invitations sent, offer links opened (optional), members reserving, *places reserved*, members checking in, reservations redeemed, *BAFF guest admissions redeemed*, cancellations, expires and no-shows. An unredeemed reservation is a hold, not a confirmed attendance. A redemption is a staff-observed claim, not absolute proof of physical presence; the business accepts this small honesty risk.

## Release order

1. **Lucky Seven pilot:** verified member recognition, current-gig selection, self-reported paid group size, single check-in per gig, loyalty card and six-gig reward calculation.
2. **BAFF campaign pilot:** admin event/offer/quota, member email offers, secure **reserve/change/cancel**, capacity-held confirmation, event-scoped swipe-to-redeem, expiry and usage report.
3. **Surprise and delight:** issue unsolicited one-off gift entitlements under appropriate messaging/consent rules, with a clear validity and redemption path.

## Acceptance scenarios to test before BAFF launch

- 100 eligible members offered two possible free places each does **not** hold 200 seats automatically.
- 10-seat BAFF quota: five simultaneous two-place reservations succeed, an eleventh seat is rejected; a cancellation makes released places available again.
- Member reserves two, changes to one, then back to two only if capacity allows.
- Offer expired before reservation does not create a new booking; confirmed booking survives an offer-claim deadline if its terms say so.
- Member checks in to the gig; this **does not** redeem BAFF.
- Member swipes to redeem two; two free admissions recorded once, capacity not deducted a second time, a repeated swipe cannot add more.
- Member reports two paid admissions plus two BAFF guests: Lucky Seven records only the **two paid admissions**.
- No smartphone is needed for friends, and the one shared member account controls reservations and rewards.
- Member cancellation, event rescheduling/cancellation, mail failures and admin correction preserve an auditable status.
- All member links require appropriate authentication. Do not trust bare email entry as proof of identity.

## Principles

No unnecessary staff intervention, no mandatory app/password, no printing event-specific QR codes, no individual guest accounts, no automatic entitlement from merely receiving an email. The venue QR stays the same. Keep the UX light, the admin controls simple and the source of capacity explicit.
