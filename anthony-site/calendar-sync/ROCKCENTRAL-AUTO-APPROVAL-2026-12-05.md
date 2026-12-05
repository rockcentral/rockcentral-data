# RockCentral-confirmed gig autoapproval, 5 December 2026

## Customer requirement
Confirmed RockCentral promotions entered in the Gigs calendar should appear on Anthony's website automatically as **Info soon** even where the line-up, ticket link, show start or MC have yet to be booked. Do not request a second approval for dates Anthony already explicitly accepted. Unconfirmed holds, cancellations and test events must not publish.

## Root cause and production finding
- The existing 15-minute progressive workflow **is active** in Google Apps Script project `Anthony Calendar Gig Sync` (verified from the live Triggers screen on 5 December 2026).
- The `awProgTown_` parser only recognises `Gig <town> <role>`. The 10 April and 13 November 2027 calendar entries were instead titled `Brookfield Barrow upon Trent - RockCentral Promotions`. The importer treated them as gigs, but progressive autoapproval could not infer a venue/town or on-stage role and left private register rows 80-81 as `Needs review / No`.
- The register-led publisher additionally rejected an unassigned on-stage role. This requirement is unsuitable for RockCentral's own shows where a venue/date is confirmed before acts/MC are booked.
- The generic `Anthony Gig Sync v0.8.6` text in alert emails is the **alert module version**, not proof that the progressive workflow is absent.
- Calendar start 18:00 is a **diary/set-up block**, not a verified public showtime.

## Corrected narrow rule (code versions v1.0.2 and v0.5.4)
For **new rows only**, progressive autoapproval can accept a confirmed, active calendar gig without a named MC if all the following hold:
1. The calendar title ends with ` - RockCentral Promotions` (or spaced en dash), not a test/hold/cancelled/provisional/double/placeholder.
2. Location is a structured comma-delimited `Venue, Town, ...postcode` with at least four segments, a recognisable UK postcode, and a plausible venue and town. Never infer town from a venue name or use a street/unit as town.
3. Booking state is Confirmed; date is current/future; private row was newly imported in the current sync; review/publish state is their untouched initial `Needs review` / `No`.
4. If a role is mentioned, it must be unambiguous. If not yet allocated, public Role stays **blank**, never automatically MC.
5. Public headline uses `RockCentral Promotions · <venue> Comedy Club` where appropriate; public Venue and Town come only from the parsed location; public Time and Ticket URL remain empty; status is `Info soon`.
6. Existing private rows, ignored approvals, conflicting identities, changed dates, holds, and previously published records retain existing protections. No automatic removal of a published gig.

Other promoters retain the original strict `Gig <town> <role>` logic.

## 5 December live data correction
- Private register: rows 80 and 81 updated to `Approved / Yes`, with public show title, venue and town populated. No confirmed public start or host was invented.
- Public gig feed: rows 97 and 98 inserted for 10 April and 13 November 2027 with `Info soon`, blank time/ticket/role, and one-way SHA-256 Listing Sync ID for each corresponding private Performance Key.
- Re-read both spreadsheets after writes and verified values/keys. Site browser rendering and exact published CSV freshness require separate verification.

## Source
- `anthony-progressive-workflow.gs` v1.0.2
- `anthony-register-publisher-v050.gs` v0.5.4

## Acceptance criteria before claiming deployment of revised automatic rule
- Both updated files installed in **the existing** Apps Script project, replacing the corresponding live `AnthonyProgressiveWorkflow.gs` and `AnthonyAutoPublisher.gs` files (do not add duplicate publishers).
- `testAnthonyProgressiveRules` and `testAnthonyRegisterPublisher` both pass on the live project.
- Preview confirms existing Brookfield gigs are linked, not new duplicate candidates.
- Existing scheduled handlers `anthonyProgressive15MinuteWorkflow` and `onAnthonyProgressiveRegisterEdit` remain enabled and no extra trigger is installed.
- Test with a fresh, confirmed RockCentral venue-date and a valid structured location; check publication with blank role and no ticket, then repeat idempotently. Negative test with a test/hold or non-RockCentral gig.
- Confirm live website view separately from spreadsheet state.

## Status
GitHub source committed and private/public Sheet corrections verified on 5 December 2026. **Apps Script code deployment not completed.** On 5 December, a signed-in live browser reached the correct Apps Script project and verified that `AnthonyProgressiveWorkflow.gs` is still v1.0.1. Transfer of the complete GitHub sources into the editor failed due repeated browser content-extraction timeouts. No live script source, tests or triggers were changed. Next deployment must replace the two files with v1.0.2/v0.5.4 and run the specified tests. Both Brookfield dates remain verified approved in private register and present in public sheet.
