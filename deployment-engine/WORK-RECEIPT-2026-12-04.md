# RockCentral Ops multi-project rollout receipt

Date: Friday 4 December 2026
Project: Belfry event, Lazarus Care Christmas comedy, 12 December 2026
Source at release: `bbf9a8201b5302219056da6ef947b8ad2e51ce95`
Signed deployment request: `belfry-deploy-20261204-01`

## Hosting bootstrap

- RockCentral-2 Desktop Commander device was online. Used the existing SSH key and existing hosting account `rockcentralpromotions.com@ssh.gb.stackcp.com`. No new hosting credentials or deployment service were introduced.
- Confirmed existing `~/rockcentral-ops/engine/` was the original Rewards-only worker and existing Belfry PHP files were present in `~/public_html/belfry/`.
- Created a private 0600 backup before any changes at `~/rockcentral-ops/backups/pre-multiproject-20261204.tgz`, containing original worker/config, webhook/status files, and both Belfry PHP files.
- Cloned the multi-project source to `~/rockcentral-ops/v2-source`. Preserved the existing `engine-source` v1 checkout.
- Hosting PHP 8.3: `php -l` passed for `multiproject.php` and `lib.php`. Host-side regression tests passed for release paths, backups, symlink rejection, rollback and actual temporary Belfry GET/POST/reload/public-private output.
- Ran `deployment-engine/install.sh` from the hosting account root. It reported **Existing webhook secret preserved** and passed PHP lint for installed worker, hook and status endpoint. Existing public Rewards status remained `deployed`, revision `5885cd8275c3`.

## GitHub-to-host release, laptop not used for publishing

- Created `deploy-requests/release.json` on the existing signed `ops-control` branch with `schema:2`, exact public source revision and explicit mappings for `belfry/index.php` and `belfry/details/index.php`.
- Real signed GitHub push queued and ran the host-side check automatically. Public status: `belfry-event validated`, 2026-12-04 **14:48:30 UTC**, source prefix `bbf9a8201b53`.
- Published the same exact revision after passing the check. Public status: `belfry-event deployed`, 2026-12-04 **14:49:12 UTC**, source prefix `bbf9a8201b53`.
- Both URLs returned HTTP 200:
  - https://rockcentralpromotions.com/belfry/
  - https://rockcentralpromotions.com/belfry/details/
- Hosting deployment rollback snapshot for the replaced briefing exists at `~/rockcentral-ops/engine/backups/project-belfry-event-bbf9a8201b53-belfry-deploy-20261204-01/`. A separate initial backup contains the previous briefing and form files.

## Real customer-journey acceptance

From HTTPS to the live site using an ordinary web client, without any login or editing token:

1. Anonymous GET returned HTTP 200, all intended form questions and the `Christmas at The Belfry` presentation; no `not configured yet` error.
2. POST with test function-room, guest-count and a private contact answer completed successfully and followed redirect to HTTP 200.
3. Reopened form contained the saved room answer.
4. Public briefing immediately contained the saved room answer.
5. Private contact answer did **not** appear in the public briefing.
6. Sent a second POST to reset test values. Verified test room value disappeared from the public briefing.
7. Searched connected bookings Gmail and confirmed messages with subject `Belfry event details updated` arrived after test submissions.
8. Rechecked Rewards site: anonymous GET HTTP 200 with expected Rewards content.

**Belfry status: deployed and end-to-end verified.**

## Remaining cross-project considerations

- Initial worker was Rewards-only and its new multi-project release path is now live. The hosting bootstrap used existing SSH once; the Belfry check/deploy itself was triggered by GitHub webhook rather than by copying files over SSH.
- The initial v2 implementation could mask future Rewards requests if `release.json` remained present. A compatibility fix in `deployment-engine/lib.php` was committed at `e86e777d6ae82ed16213cbca090b0441f7a3150e`, passed automated CI, and was installed on the hosting server after PHP and disposable tests passed. The installer again reported **Existing webhook secret preserved**. A second private backup was taken at `~/rockcentral-ops/backups/pre-rewards-compat-fix-20261204.tgz`.
- Verified coexistence using a real signed push to `ops-control`, updating only the original `rewards.json` request. The new worker skipped the already-processed Belfry request and processed Rewards in **check-only** mode, reporting `rockcentral-rewards validated` at **14:54:12 UTC**, source revision prefix `d3e4b285f768`. No Rewards files were deployed. This confirms old and new release paths continue to work with both manifests present.
- Other ordinary PHP/static sites still require explicit packaging and release acceptance; v2 does not automatically onboard every project. LearningSetlist Laravel needs a separate database-safe deployment adapter, and is not covered by file-only publishing.
- The single public status endpoint reports the **last** release, not historical per-project status. Private receipts preserve release records.

The owner’s requirement remains laptop independence for all projects, not just Rewards. Project-specific controls may differ, but the core publishing pathway must be shared and not require Desktop Commander after initial installation.
