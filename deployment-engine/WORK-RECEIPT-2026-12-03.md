# RockCentral Ops work receipt

**Date:** Thursday 3 December 2026
**State:** LAPTOP-OFF CHECK AND FIRST PRODUCTION RELEASE VERIFIED; ongoing per-project hardening remains
**Scope:** RockCentral Rewards only

## Completed

- Created a source-controlled PHP operations engine on branch `feat/rc-deploy-worker-20261203`
- Installed private code at `~/rockcentral-ops/engine/` on existing StackCP hosting
- Created public POST-only hook at `/rc-ops/hook.php` and read-only safe status at `/rc-ops/status.php`
- Generated a private 64-hex-character HMAC SHA-256 webhook secret in `config.php` outside public_html; the secret was not printed or committed
- Protected private directories with 0700 and source/config with 0600; corrected public endpoint directory to 0755
- Added release allowlist and exact-branch commit validation, private test staging, file backups, automatic rollback on partial publish, queue locking, and receipts
- Created `ops-control` branch and `deploy-requests/rewards.json` with a safe check-only request

## Verified results

- PHP syntax: **PASS** for lib.php, worker.php, simulate-hook.php, hook.php and status.php on hosting
- Public GET status: **HTTP 200**, `status: not-run` before acceptance
- Public GET hook: **HTTP 405**
- Unsigned public POST hook: **HTTP 401**
- Private simulator with valid HMAC signature and immutable ops-control SHA: **HTTP 202**
- Server automatically started the worker after signed request with **no cron** and without manually running worker.php
- Worker fetched Rewards source revision `554d3b57ccb99a7ee43e81c385b17e917948b287`
- Rewards PHP lint and isolated registration tests: **PASS**
- Private receipt and public status: **validated**, source prefix `554d3b57ccb9`, mode `check`, at `2026-12-03T14:21:27+00:00`
- The immutable control request moved to `processed/`; queue empty and failed queue empty
- No production website files changed by this test; customer records untouched
- Second acceptance run: **HTTP 401** for deliberately invalid signature, **HTTP 202 ignored** for wrong repository and wrong ref, **HTTP 200** for valid signed ping, **HTTP 202** for replayed valid push
- Isolated file publication regression: **PASS** for exact allowlist, atomic publishing, previous-content snapshot, symlink safety rejection and automatic rollback after a later-file failure
- Replayed previously processed signed event left the last successful check result unchanged. No production deployment was requested
- Real GitHub webhook was saved by the account owner and initially returned **HTTP 503** for check-only pushes. Private diagnostics identified a `JsonException: Syntax error` at 2026-12-03T14:41:35+00:00
- Cause: GitHub was delivering **application/x-www-form-urlencoded** rather than JSON. The original parser tried `json_decode` on the signed form body. Fixed by verifying HMAC against raw body, then decoding either standard `application/json` or form `payload` as JSON
- New signed form-format simulation: **HTTP 202**, private state `queued`
- **REAL GitHub push after fix:** `ops-control` commit `6a636e60088c333afd5b87e53ef95bfc75f8940f` for request `rewards-check-real-webhook-form-support-d` at 14:42 UTC. The webhook queued the job at **2026-12-03T14:42:10Z**, the server worker completed tests and wrote **status validated** at **14:42:11Z**, then moved request to processed with empty queue and empty failed queue
- Source revision checked `554d3b57ccb99a7ee43e81c385b17e917948b287`. No production files or customer data were modified by this check-only request
- **Second real independent run without Desktop Commander calls:** `ops-control` commit `031d436351bbef11b927ada9aaceda739ead2deb`, request `rewards-check-20261203-no-desktop-e`, mode `check`. GitHub connector submitted it, and an external public HTTP fetch confirmed `validated` at **2026-12-03T14:43:40Z**. No SSH, Desktop Commander, Docker or scheduled tasks were used for this run. The laptop was still powered on, so physically powered-off acceptance remains unverified



## First laptop-off production release

The user confirmed that RockCentral-2 laptop was physically switched off, then asked to add the RockCentral homepage menu to Rewards. No Remote Desktop Commander, SSH, Docker, StackCP scheduled tasks or GitHub Actions were used for the change or verification.

- Updated `rewards/index.php` to show the homepage navigation links for Upcoming Shows, Locations, For Venues and Find Tickets. Added a native `details/summary` menu for narrower screens without JavaScript. Added responsive styling to `rewards/assets/rewards.css`. Customer registration logic and private records were not changed
- Reviewed the live homepage navigation to match actual destinations: `/#shows`, `/#locations`, `/venues/`, and `/#shows` for tickets
- New source revision: `89c64ebb5412c6db117f788c434a260f70918090`
- A check-only request on `ops-control` commit `75a0202675fb67e920400025d0b36517b0411bd3` automatically ran the server tests, returning `validated` at **2026-12-03 15:14:37 UTC**
- With the user's explicit instruction to make the live change, a production request on `ops-control` commit `2050dcaac6666b3d70f9987fa8570cac5ee44d4d` deployed the exact validated revision. Public status reported **deployed** at **2026-12-03 15:15:00 UTC** (revision prefix `89c64ebb5412`, mode `deploy`)
- Independently fetched the live Rewards page, confirmed the RockCentral desktop nav links and the original registration form fields remained present. The mobile menu markup is in the deployed source but its expanded behaviour has not been visually tested on a narrow device
- The worker is configured to keep private prior-file snapshots and roll back partial failures. Its snapshot for this specific production run has **not** been inspected directly because the test deliberately avoided SSH and the switched-off laptop. Disposable rollback tests previously passed
- GitHub and public HTTPS were sufficient to take a request from chat through validation and **live production**. This satisfies the laptop-off deployment goal for Rewards. Other products are not yet wired into the worker

## Remaining steps

- Optional: review GitHub Recent Deliveries and verify ping delivery and branch filtering in GitHub's own UI. Simulated signed negative cases already passed
- Obtain explicit approval for an exact production release before changing `mode` to `deploy`
- Laptop-off acceptance completed by user-reported powered-off run and published Rewards menu. A future follow-up should verify a private production backup snapshot and mobile-menu usability
- After passing those checks, add narrowly scoped contracts for Backstage and performer sites; LearningSetlist needs separate database safeguards

## One-time webhook setup

In GitHub repository Settings > Webhooks > Add webhook:
Payload URL: `https://rockcentralpromotions.com/rc-ops/hook.php`
Content type: `application/json`
Secret: privately read `webhook_secret` from `~/rockcentral-ops/engine/config.php`. Never copy it to GitHub source files or chat.
Events: Just the push event
Active: on

## Safety

Private key and customer data must never enter GitHub or public_html. This worker has no arbitrary command execution API and only ever publishes the explicitly allowlisted Rewards files. On any unexpected result, inspect private logs, leave production unchanged, and follow deployment-engine/README.md. Do not treat a `check` result as production deployment success.
