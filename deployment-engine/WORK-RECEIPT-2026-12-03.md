# RockCentral Ops work receipt

**Date:** Thursday 3 December 2026
**State:** PAUSED pending one-time GitHub webhook configuration and laptop-off acceptance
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

## Remaining steps

- GitHub settings page was opened on RockCentral-2, and the private webhook secret was successfully copied to the local clipboard. **Still confirm that the webhook was saved**. The secret was not printed to chat.
- Configure a GitHub push webhook on **rockcentral/rockcentral-data** using the private secret and URL `https://rockcentralpromotions.com/rc-ops/hook.php`
- Verify real GitHub `ping` delivery and a subsequent `ops-control` check-only push
- Reconfirm idempotency and wrong-ref handling with **real GitHub deliveries** once the webhook is configured
- Obtain explicit approval for an exact production release before changing `mode` to `deploy`
- Prove a laptop-off request is received and the live result appears in public status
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
