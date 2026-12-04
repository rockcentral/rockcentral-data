# RockCentral Ops: one deployment service for RockCentral projects

Updated 4 December 2026

## Owner requirement

**The owner's requirement is laptop-independent deployment of all RockCentral projects, not just Rewards.** The initial Rewards-only seven-file worker was a proof of concept. Its fixed scope must not be presented as the intended long-term architecture. Anthony does not want to power on his laptop for some projects but not others.

One hosting-side deployment service must be able to release approved changes to RockCentral sites, event pages, Backstage/performer websites and LearningSetlist. Project-specific validation or data migrations belong in release adapters; they must not require a separate laptop-based deployment mechanism. Do not solve this by introducing another service, browser login, or a customer-facing password.

**Production safeguards remain proportionate:** authenticated control via signed GitHub webhook and immutable revision; dry-run checks; backup of overwritten files; rollback; no public access to private records or hosting secrets. These protect the server without adding friction for customers filling out low-sensitivity forms.

## What has been implemented in this branch

- Original webhook and queue stay in place. New request format is `schema: 2` in `deploy-requests/release.json` on the signed `ops-control` branch, rather than a fixed seven-file manifest.
- `deployment-engine/multiproject.php` validates an explicit `project`, an exact `rockcentral/*` source repository and branch, a full 40-character revision and a `source` to `target` file map. No shell command is accepted from the manifest.
- It stages source files from the exact reviewed Git commit, optionally verifies SHA-256, runs PHP lint on all PHP files and performs an atomic file-only publish within the existing `public_html` root.
- Existing files are copied into private per-release backups before replacement. A mid-release failure restores previously replaced files. Symlink traversal, parent-directory escapes and private/config paths are rejected.
- The existing Rewards-only request remains available as a v1 fallback until adoption of the single v2 release control file. **After a v2 request is introduced on ops-control, all new requests including Rewards must update release.json.** This is a release-control transition, not independent per-project request queues.
- The existing private installer now installs the adapter alongside the original worker; existing secret/config is preserved. Public status reports the actual most recently processed project.
- Automated CI runs isolated PHP file safety/rollback tests and an actual disposable Belfry form journey: unauthenticated GET, POST with venue and private answers, persisted JSON, reload and selective public information. See `.github/workflows/multiproject-tests.yml`. CI must be green for the exact candidate commit.

## Belfry as first additional project

The deployable Belfry files, without customer answers or secrets, are packaged at:
- `site-packages/belfry-2026/public/index.php` to target `belfry/index.php`
- `site-packages/belfry-2026/public/details/index.php` to target `belfry/details/index.php`

Source was copied from the approved `rockcentral/backstage` Belfry event branch as a **public release artifact**, so the hosting worker does not need private GitHub credentials for this first upgrade. Future edits should be made in the source project then repackaged, not manually forked in two places.

The deploy request must identify this public repository/branch's **exact HEAD** and a unique request ID. Example:

```json
{
  "schema": 2,
  "project": "belfry-event",
  "repository": "rockcentral/rockcentral-data",
  "source_branch": "feat/rc-deploy-multiproject-20261204",
  "revision": "USE_ACTUAL_VERIFIED_40_CHARACTER_COMMIT",
  "request_id": "belfry-deploy-unique-id",
  "mode": "check",
  "files": [
    {"source":"site-packages/belfry-2026/public/index.php","target":"belfry/index.php"},
    {"source":"site-packages/belfry-2026/public/details/index.php","target":"belfry/details/index.php"}
  ]
}
```

Run check-only, inspect receipt, deploy the **same source revision** on explicit owner approval, verify https://rockcentralpromotions.com/belfry/details/ with a real test submission and reload, and verify only shareable answers show on https://rockcentralpromotions.com/belfry/. Restore previous test values and verify that no original proposal or acceptance records have been overwritten unexpectedly.

**Do not update ops-control for Belfry until the new server worker has been installed and checked.** The old server worker knows only Rewards; a premature control-branch push would trigger the old worker instead.

## Hosting bootstrap and verified first release

**Completed 4 December 2026.** The upgraded worker was installed on the existing StackCP account using the already-authorised SSH connection. Existing webhook secret and Rewards files were preserved. A private backup of the original worker and Belfry pages was recorded. The host-side PHP lint and disposable regression tests passed.

A real signed GitHub push triggered the host worker without using the laptop for publishing. The Belfry **check** was validated at 14:48:30 UTC and the subsequent **deploy** completed at 14:49:12 UTC. Both Belfry URLs returned HTTP 200. A real anonymous HTTPS submission persisted, reloaded into the form, updated public details while hiding the private contact field, and test data was cleaned. Notification emails reached bookings Gmail.

After finding a compatibility issue with future Rewards requests, the installed worker was upgraded again with the source fix. The original Rewards v1 route subsequently processed a real signed **check-only** request from `ops-control` and reported `validated` at **14:54:12 UTC**, source prefix `d3e4b285f768`, without publishing any Rewards changes. Both v1 and v2 manifests may now coexist.

See [WORK-RECEIPT-2026-12-04.md](WORK-RECEIPT-2026-12-04.md) for detailed evidence, backup locations and release identifiers. This shows laptop-independent deployment for a second PHP website, not automatic readiness for all future application stacks.

## Additional adapters required before the *whole* requirement is complete

- **Performer/Backstage web files:** can use the v2 file-map mechanism where release sources are accessible, with site-scoped tests and existing production backups.
- **Static sites and shared assets:** file-map mechanism or existing proven static publisher, using the same release status reporting and no need for local PC.
- **LearningSetlist Laravel application:** needs an audited controlled adapter for release directories, Composer/artisan commands, database backup, migration compatibility, maintenance mode and rollback. Generic overwrites inside public_html are **not** a sufficient or approved Laravel deployment.
- **Large assets and batches:** v2 prototype currently limits each source file to the worker command's output window (about 1 MiB) and each request to 100 files. It is not yet a complete large-release system.
- **Private repositories:** require an authorised read-only server-side GitHub credential or a reviewed public release bundle. No passwords/tokens in source or public URLs.
- **Self-update:** future releases of the engine itself should be installed through a reviewed and rollback-tested mechanism. Do not create unrestricted remote shell or code execution endpoints to solve the bootstrap.

## Status, as of 4 December 2026

- Owner requirement of laptop-free deployment across all projects: documented
- Multi-project file-only release worker: installed and proven on hosting
- Belfry Christmas briefing and organiser form: **published and end-to-end tested**
- Existing Rewards release path: **check-only tested after multi-project rollout**, no production Rewards change
- Original server worker and Belfry files: privately backed up
- Remaining: scoped onboarding for other static/PHP websites, automatic release reporting per project, large-file/private-repo support and a database-safe LearningSetlist Laravel adapter

**Current honest completion claim:** laptop-independent file-based publishing has been proven beyond Rewards. The entire multi-stack deployment roadmap is not yet complete.
