# iCloud fixture isolation incident and safeguards, 5 December 2026

## Incident and confirmed cause
A test iCalendar event with UID `creatures-1`, title `Creatures opening £75` and date 20 December 2026 was written to the **production Anthony Williams tenant** at 15:16:30 UTC. Source identity `SHA256("creatures-1|")` matched the live `gig_source_links` record. Dawn Bailey's real Creatures gig had a different source identity and remained in her own tenant.

The test harness set `COMEDIAN_PRIVATE_ROOT` to an isolated directory before loading PHP, but production `config.local.php` was still loaded and could override the environment setting. In the observed hosting environment, direct invocation of the test script resolved a non-test root; a new preflight guard detected this and refused to continue. This is the verified isolation failure mechanism; the precise original invocation command was not recovered.

## Production repair
- A consistent SQLite `VACUUM INTO` backup was saved outside public_html under `.comedian-builder/portfolio-data/before-fixture-cleanup-20261205-160321.sqlite` with mode 0600.
- Deleted **only** Anthony's manual_gigs id `d601ea45-34b2-4dd7-87ea-ee4d0b0f3b55` and corresponding source link `bd7d2582-7164-40b0-866f-5a370712768b` in one transaction, with identity assertions and post-checks.
- Confirmed none of the fixture UIDs `creatures-1`, `leeds-2`, `personal-1`, `private-1`, `recurring-1` remain in live gig_source_links.
- Verified Anthony's live `/performers/anthony-williams/site-data.php` contains no Creatures event for 20 December; Dawn's Creatures public listing remains.

## Mandatory safe testing
1. **Never run** `tests/icloud-feed.php` directly from a checkout that contains `src/config.local.php`. Direct invocation must fail closed before any fixture inserts.
2. Run only using `tests/run-isolated.sh`: copies PHP sources to a fresh temporary directory, **excludes config.local.php**, runs the test there, cleans temporary files automatically.
3. Test code checks `realpath(cpRoot()) === realpath($dir)`, under the OS temporary directory, and that no pre-existing `portfolio.sqlite` exists before seeding. It throws an isolation error otherwise.
4. Never point fixtures, import test events or test tenant writes at the live site/production SQLite file. Use separate temporary storage and verify post-test production data does not change.
5. No real iCloud URL or production credentials belong in fixtures or public repositories.

## Verified checks
- Direct running of guarded test from the server staged source (which still has production config) **failed closed**, before executing test data inserts.
- Running the test via the isolated runner, without production configuration, passed all existing iCloud parsing, redaction and link tests.
- The source is currently staged under private hosting `.comedian-builder/backups/icloud-stage-20261205/tests/`. A future Backstage release should integrate this runner and guard into canonical project source and CI; never restore the older unguarded fixture test.

## Further boundary test
Before onboarding another performer's calendar, run a dedicated tenant-isolation acceptance test against **two separate disposable performer records**: importing to one must never create or mutate gigs, approvals or source links in the other. Confirm public feeds individually.
