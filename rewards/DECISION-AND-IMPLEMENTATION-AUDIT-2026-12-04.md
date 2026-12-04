# Reward Pass: decision versus implementation audit
4 December 2026. **Audit only. Not an approved change request or production deployment.**

## Purpose
Prevent repeated solution switching, unsupported declarations of completion and failures to follow agreed requirements. Before any more functionality is changed, compare the original product contract with production code and actual observed behaviour.

## Evidence inspected
- Original pilot launch specification `rewards/PILOT-LAUNCH-GATE.md` on `feat/rewards-lucky-seven-backend-20261203`
- Historical `rewards/README.md` on `feat/rewards-pre-registration-20261203`, including conflicting descriptions of the QR destination
- Current `rewards/index.php` and `rewards/lib/registration.php` on `feat/rewards-pre-registration-20261203`
- Production receipt last confirmed `5885cd8275c3` on 3 December 2026 at 23:22:57 UTC
- Live pilot issues in #9 and venue-presence options in #10

## Agreed decisions (do not silently reopen)
- One permanent QR for every gig, not per-event or rotating printed codes.
- One registered group leader self-reports number of eligible tickets; one stamp per eligible gig, **not** one stamp per group member.
- Six distinct eligible gigs calculate reward from group ticket counts; online buyers must not be excluded without a new explicit business decision.
- Pass is accessible remotely and outside gig hours; a valid stamp may only be collected during an eligible event window.
- Initially the gig-display QR was explicitly specified as `/rewards/?checkin=1`, distinct from the ordinary `/rewards/` membership and card link. The single permanent QR **does not imply identical behaviour of both URLs**.
- A special QR URL by itself does NOT prove physical presence; an offsite user who has it may claim while the gig is open. This was an understood honesty-based trade-off. The owner is now reevaluating how strongly offsite claims should be deterred, but has not approved GPS or a new ticket scheme.
- No current permission to replace the original flow with venue-specific QR, geolocation tracking or direct-sale-only rewards.

## Verified differences from original intended flow
| Behaviour | Original agreement | Current deployed code on last verified revision | Assessment |
| --- | --- | --- | --- |
| Plain `/rewards/` | Sign up, sign in, see card, not necessarily check in | During open gig, `rewards_should_show_checkin` exposes check-in form | Later emergency change broadened check-in access |
| Gig QR `?checkin=1` | Explicit sign-in/check-in intent | Still accepted and check-in POST restricted to it | Keep for backward compatibility |
| New registration during gig | Must complete attendance check-in journey via gig QR | `rewards_register_and_stamp` immediately creates stamp if eligible gig is open | Introduces offsite auto-stamp without QR |
| Returning member | Email verification or remembered device; gig QR goes to check-in | Same core mechanism, but wider page exposes check-in | Customer phone end-to-end not accepted |
| Paid group count | Accurate self-reported eligible tickets | Registration and check-in accept count | Five manual Belper corrections assumed 1 each and need audit |
| Event schedule | All future eligible shows | Fallback hard-codes Belper 3 Dec unless private `events.json` present | Next gig not proven configured |

The historical README currently makes contradictory statements about URL roles. Prior entries are historical evidence, **not** a unified current specification.

## Mandatory next step before code changes
1. Agree the desired one-page customer journey **without introducing a new solution**. Present any genuine unresolved trade-off as an explicit decision. Original `?checkin=1` architecture is the baseline to test, not something to reverse automatically in response to praise.
2. Test first-time and returning customers against that journey, including the exact existing projected QR asset, a real email link, and the member card on phones. Include negative tests: remote member on plain URL, out-of-window scan, duplicate scan and wrong email account.
3. Diagnose and list specific failed assertions before making changes. No new architecture to mask a regression.
4. Implement the **minimum** approved correction; run isolated tests, deploy by immutable revision, perform real on-device acceptance and update only a single current specification. Mark older guidance clearly as historical/superseded.
5. Independently reconcile Belper registrations, ledger and group counts, and set up secure laptop-independent owner-only reporting. Do not publish private records to GitHub.
6. Verify the event register for the next actual gig before advertising check-in.

## Quality gate for assistant
Before proposing or implementing any change, explicitly answer:
- What agreed requirement is being served?
- Is the problem a defect, missing acceptance coverage, or new business requirement?
- What evidence supports the cause?
- Which accepted decision would the change override?
- What exactly will be tested on a real customer device?
- How will production and customer data be verified afterward?

**Do not treat agreement with a user's new idea as technical validation.** Evaluate alternatives against the documented contract, explain trade-offs and challenge unsupported assumptions. Do not claim completion from server tests alone.
