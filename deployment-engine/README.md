# RockCentral Ops deployment engine

**Current owner requirement: laptop-independent deployment across all RockCentral projects.** The Rewards-only design below is the verified **v1 pilot**, not the intended final scope. A v2, project-agnostic file release adapter and its current status are documented in [MULTI-PROJECT.md](MULTI-PROJECT.md). **V2 is now installed**, and the Belfry form was published and end-to-end tested on 4 December 2026. The legacy Rewards check also passed after the compatibility fix. See [the verified rollout receipt](WORK-RECEIPT-2026-12-04.md). The Laravel/other-project adapters remain future work. Do not read the v1 seven-file restriction as a permanent user requirement.


**Owner:** RockCentral Promotions
**Purpose:** Deploy approved code without Anthony's laptop, StackCP scheduled tasks, GitHub Actions or Desktop Commander
**Scope:** Rewards only at first. This is not a general remote terminal or a fourth product platform

## Architecture

GitHub's existing repository is the source of truth. A commit to a dedicated ops-control branch carries a fixed-format deployment request. GitHub sends a signed push webhook to our hosting. Our self-hosted PHP endpoint verifies the HMAC SHA-256 signature, repository and branch, queues the immutable request, and starts an independent on-demand worker. The worker runs tests and, for an explicitly approved production request, publishes an allowlisted group of files.

No polling and no cron. Code execution, backups and receipts stay on our existing StackCP server. GitHub Actions are not used.

## Source and installed paths

- deployment-engine/lib.php: release contracts, git fetch, validation, atomic publishing and rollback
- deployment-engine/worker.php: queue consumer, locking and private receipts
- deployment-engine/public/hook.php: POST-only HMAC-verified webhook
- deployment-engine/public/status.php: safe public status, without internal logs
- deployment-engine/install.sh: idempotent installer preserving secret
- deployment-engine/simulate-hook.php: CLI-only signed test
- Private installed code: ~/rockcentral-ops/engine/
- Private config: ~/rockcentral-ops/engine/config.php (0600)
- Public endpoints: /rc-ops/hook.php and /rc-ops/status.php
- Approved site target: ~/public_html/rewards/
- Customer data: ~/rockcentral-private/rewards/, never touched by this worker

Install from the hosting account directory containing public_html:

    git clone --depth=1 --single-branch --branch feat/rc-deploy-worker-20261203 https://github.com/rockcentral/rockcentral-data.git rockcentral-ops/engine-source
    bash rockcentral-ops/engine-source/deployment-engine/install.sh

For a later update, review changes, run git -C rockcentral-ops/engine-source pull --ff-only, then rerun the same installer. Never serve the private engine directory directly.

## GitHub webhook configuration

One-time repository administrator action at rockcentral/rockcentral-data → Settings → Webhooks → Add webhook.

- Payload URL: https://rockcentralpromotions.com/rc-ops/hook.php
- Content type: application/json
- Secret: the webhook_secret in ~/rockcentral-ops/engine/config.php. Read privately through SSH and paste directly into GitHub. Never paste into chat or commit it.
- Events: just the push event
- Active: yes

The current GitHub connector lacks a webhook creation action, so this step must be verified separately. The server generates a 64-hex-character secret and preserves it on reinstall. Rotate server and GitHub together if compromised.

Only signed pushes for rockcentral/rockcentral-data on refs/heads/ops-control are accepted. Other repositories, refs and events are ignored. Unauthenticated requests are rejected.

## Request contract

Create or update deploy-requests/rewards.json on the ops-control branch:

    {
      "project": "rockcentral-rewards",
      "source_branch": "feat/rewards-pre-registration-20261203",
      "revision": "FULL_40_CHARACTER_APPROVED_SOURCE_SHA",
      "request_id": "rewards-check-unique-identifier",
      "mode": "check"
    }

check fetches and runs PHP syntax checks plus Rewards registration regression tests without publishing.
deploy also publishes fixed files, only AFTER Anthony explicitly approves the exact production revision.
Change request_id for each new job. Duplicate requests are suppressed.
A revision must match the current head of the fixed allowed source branch or the request fails.
A signed webhook is NOT, by itself, proof of human release approval. Treat write access to ops-control as production authority and restrict it. A private dedicated controls repository is a possible later security improvement, not a prerequisite for the first test.

## What it may and may not publish

Only these paths: rewards/index.php, rewards/.htaccess, rewards/lib/registration.php, rewards/lib/.htaccess, rewards/assets/rewards.css, rewards/assets/qr.svg, rewards/screen/index.html. The file list is hard-coded. No arbitrary shell commands, user-specified paths, SQL migrations, deleting files or copying an entire repository. Private customer registrations are never altered.

Release steps: fetch exact source revision; create disposable private staging; run php -l on the app and registration library; execute the isolated registration test; copy approved files with temporary files and atomic rename; retain previous content in private per-release backups; produce private logs and a minimal status.

## Testing and diagnostics

Public status: https://rockcentralpromotions.com/rc-ops/status.php
Manual queued-job recovery, from the hosting account:

    /usr/bin/php ~/rockcentral-ops/engine/worker.php

Simulate the GitHub webhook after installing the server and creating ops-control:

    /usr/bin/php ~/rockcentral-ops/engine/simulate-hook.php THE_EXACT_40_CHARACTER_OPS_CONTROL_HEAD

The simulation signs a minimal test payload using the private secret without printing it.

Additional signed acceptance scenarios, all CLI-only:

    /usr/bin/php ~/rockcentral-ops/engine/simulate-hook.php THE_SHA bad-signature
    /usr/bin/php ~/rockcentral-ops/engine/simulate-hook.php THE_SHA wrong-ref
    /usr/bin/php ~/rockcentral-ops/engine/simulate-hook.php THE_SHA wrong-repo
    /usr/bin/php ~/rockcentral-ops/engine/simulate-hook.php THE_SHA ping
    /usr/bin/php ~/rockcentral-ops/engine/simulate-hook.php THE_SHA form

File publishing and rollback acceptance uses a **disposable** temporary public_html tree and does not touch the live site:

    /usr/bin/php ~/rockcentral-ops/engine-source/deployment-engine/tests/publish-test.php

This tests exact allowlists, previous-version snapshot, symlink rejection and rollback if a later replacement fails.

Required acceptance evidence:
- PHP syntax checks
- Public status returns 200 with no secrets or private paths
- Wrong HTTP method to hook gives 405; unsigned POST gives 401
- A valid signed check request gives 202, then validated status
- An unchanged request does not redeploy
- The wrong repo or branch does not deploy
- Production deploy only with explicit authorisation
- Test the actual live HTTP endpoint after production deploy
- One real request and status check with the laptop switched off

Webhook requests and queued work are logged privately. If background spawning fails, the pending queue remains for manual worker execution. Failed queue items move to engine/failed/ and detailed errors remain server-side, not publicly visible.

## Backups and rollback

Before overwriting each changed file, the worker copies its previous content to engine/backups/rewards-<revision>-<request_id>/ under the same relative path. If a later file replacement fails it attempts to restore already-written files. This covers a file deployment only and is not a database rollback. Do not point this worker at LearningSetlist's migrations.

Manual rollback: identify the specific private release snapshot, verify its files, then restore only those exact files to public_html/rewards/, keeping the current state as another snapshot first. Record the rollback result in the work receipt.

## Security and operational limits

The GitHub push webhook accepts either `application/json` or GitHub's `application/x-www-form-urlencoded` encoding. In both cases, verify HMAC SHA-256 against the exact unmodified raw HTTP request body **before** parsing anything. For form encoding, decode the `payload` value as JSON after HMAC validation. This was added after actual GitHub webhooks returned 503 due to a JSON syntax error in the initial parser.

The public hook writes a bounded last-delivery state to `~/rockcentral-ops/engine/last-delivery.json`. Exceptions are recorded only in private `last-hook-error.log`; neither includes the signed request body or secret. When troubleshooting, compare these with the immutable processed queue receipt and public status. Never expose the private diagnostic files through HTTP.

The webhook shared secret and control files stay outside all public web roots. The public status endpoint exposes only project, state, time, revision prefix and mode. Public hook accepts POST only. All executable commands are fixed argv arrays. The allowlisted repository and branch are hardcoded.

The server must be able to spawn an independent worker from PHP. Test this on the real hosting before declaring laptop independence. The worker needs internet access to fetch GitHub and correct permissions for private folders and the Rewards files. GitHub webhook delivery is still a dependency of the notification mechanism; it is not GitHub Actions.

The operating model once platforms are mature is content managed through platform authoring interfaces, occasional code changes through this deployment engine. Do not grow this into a general deployment SaaS.

## RockCentral design rules

No small caps. No unnecessary numbering. No decorative em dashes or pseudo-element dashes. No full stops on headings. Preserve the official black, yellow and RockCentral identity.

## Work receipt

Update this documentation with the observed installation and test outcomes after each acceptance run. Installation, signed acceptance, configured GitHub webhook and laptop-independent production release are separate milestones. Never mark an untested item complete.
