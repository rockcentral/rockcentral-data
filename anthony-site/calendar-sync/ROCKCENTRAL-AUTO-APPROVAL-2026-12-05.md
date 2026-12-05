# Publish-first gig ingestion and public listings, 5 December 2026

## Purpose
The primary job is to get viable real gigs in front of the public quickly. RockCentral prefers a plausible gig appearing temporarily and then being corrected or removed to a genuine booking being withheld because details are incomplete. **A missing venue, role, showtime, line-up or ticket link must not trigger a second approval.** Use `Venue TBC`, `Location TBC` and `Info soon` as necessary, but never invent a named host or ticket URL.

## Root cause
The original Google Apps Script `AnthonyProgressiveWorkflow.gs` v1.0.1 only recognised fully structured `Gig <town> <role>` names for autoapproval. Newly imported Brookfield 10 April and 13 November 2027 were correctly classified as gigs, but `Brookfield Barrow upon Trent - RockCentral Promotions` did not match the restrictive venue/role parser. The publisher v0.5.3 also required an assigned single on-stage role.

## Updated, tested rules
**Sources:** `anthony-progressive-workflow.gs` v1.0.3 and `anthony-register-publisher-v050.gs` v0.5.5 on this repository's main branch.

- A newly classified active, confirmed calendar gig with a valid future date and default `Needs review / No` fields is approved for publication even with no role or location. Pre-existing unresolved viable entries can also be published to clear false-negative backlog.
- The private calendar's `awClassify_` logic remains the first boundary preventing personal appointments from entering the register. A test, fixture, holiday, private entry, hold, cancellation or provisional booking is not automatically published.
- Where structured confirmed RockCentral venue/town/address is already known, the public venue and town may be populated. Otherwise use generic public placeholders. Never copy freeform private calendar descriptions or fees into public data.
- Public showtime stays empty if only the private diary block is known. Tickets stay empty until verified; status `Info soon`. Role can remain blank.
- Separate stable source performance keys may produce distinct same-day gig listings even when both venues are unknown. Generic placeholders are not grounds for rejecting one as a duplicate. Existing exact venue/postcode conflicts still require review.
- Linked published events do not disappear silently on source changes; cancellation/date-move review remains in place.

### Tests
- Local Node VM against the actual Apps Script modules: **18 publisher tests and 26 progressive workflow tests pass**, plus a mock that exercises autoapproval and public placeholder writes for an incompletely specified gig.
- GitHub Actions `Anthony gig publish-first checks` passed on 5 December 2026 at commit `5672a4fd0e86fa9697ef7605532bfb0cb8a0bb85`.
- Tests are reproducible with `node anthony-site/calendar-sync/tests/publish-first-node.test.js`.

## Brookfield correction already live
- Private Gig Register rows 80 and 81 were set to `Approved / Yes`.
- Public Sheet rows 97 and 98 contain 10 April and 13 November 2027 Brookfield dates with `Info soon`, no invented time/ticket/role and unique one-way Listing Sync IDs.
- On 5 December the new shared Backstage importer ingested the live public Sheet. Anthony now has 94 canonical published gig records, including those dates exactly once. His public site now reads Backstage, not the separate public Sheet directly.

## Google Apps Script deployment state: **source deployed, scheduled runtime awaiting observation**
The owner enabled the Google Apps Script API for `info@rockcentralpromotions.com` on 5 December 2026. The existing live `Anthony Calendar Gig Sync` project was cloned through `clasp` on RockCentral-2 and its nine source files backed up locally in `%TEMP%\rc-backstage-gig-audit-20261205\apps-script-original-20261205`.

At approximately **13:00 UK time on 5 December 2026**, `clasp push` succeeded: all nine files uploaded to the **same existing project**. Only `AnthonyProgressiveWorkflow.js` and `AnthonyAutoPublisher.js` were changed in the local clone, to v1.0.3 and v0.5.5 respectively. Other live modules and `appsscript.json` were retained. A fresh `clasp pull` into a separate verification folder retrieved all nine modules from Google; SHA-256 hashes for both revised modules, `Code.js`, `AnthonyFastWorkflow.js`, and the manifest matched the pushed source exactly. Google authenticated the connected account as `info@rockcentralpromotions.com`.

**Verification limitation:** `clasp run testAnthonyProgressiveRules` returned a Google storage `NOT_FOUND` error, despite successful source upload and retrieval. Therefore the 18 publisher checks and 26 progressive checks were executed against the exact modules in the local Node/CI test harness, not as standalone functions in Google's Apps Script runtime after upload. There is one existing deployment shown by `clasp deployments` (HEAD). The live time-driven trigger setup was previously inspected, but was not re-read using an authenticated trigger-list API after this upload. Neither triggers nor calendar/private-sheet records were intentionally changed by the `clasp push`.

**Next verification:** observe the next regular `anthonyProgressive15MinuteWorkflow` cycle or run the two tests and a read-only publication preview in the Google Apps Script editor. Confirm new viable future bookings appear in the public feed without another approval, while private entries, holds and cancellations stay excluded. Source deployment is complete; live scheduled execution and false-positive safety are not yet fully verified.

## Other publishing architecture
Backstage is now the authoritative gig record. Anthony and Kevin public Google Sheets continue as read-only upstream enrichment sources that Backstage imports, but the public sites no longer fetch them independently. Backstage protects performer corrections, displays all imported and manually created gigs in the shared editor, and can publish incomplete newly discovered records. The remaining Google Apps Script update removes the upstream approval bottleneck. General ICS/OAuth and automatic calendar write-back remain separate future work.
