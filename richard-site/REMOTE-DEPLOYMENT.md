# Richard Morton: laptop-independent site releases

Updated 4 December 2026.

## Purpose

A routine change to Richard's performer homepage must be made, tested, published and verified without Anthony switching on his laptop. **Use the existing RockCentral Ops v2 signed GitHub webhook**, not a separate laptop-based SSH process.

## Current site and source of truth

The current performer website is **https://rockcentralpromotions.com/performers/richard-morton/**. The older https://rockcentralpromotions.com/Richard/ preview exists separately and has different content; do not publish to it when updating the current performer site.

Current homepage source for laptop-independent releases: `site-packages/richard-morton/index.html` on `release/richard-morton` in `rockcentral/rockcentral-data`.

This file was captured from the actual live `public_html/performers/richard-morton/index.html` on 4 December 2026, before the proof change. The live baseline was 60,611 bytes, SHA-256 `d421f43f2c34ff827a1a3a2b1108a08400c3307490085c8ffb68a834e440c675`. The captured source was compared byte-for-byte at decoded-text level to the candidate with only the deliberate 2px change reversed. Do not replace it with `site-publisher/files/Richard/index.html` on `main`; that file represents an earlier design and would overwrite substantial current content.

The source retains the current dynamic widgets, mobile/site motion scripts, hero image, press information and EPK links. This file is UTF-8. Published media assets, dynamically generated content, private databases and Backstage editing systems remain unchanged.

## Smoke-test release

The first non-destructive proof change is `.topbar` desktop `min-height` from `84px` to `82px`, reducing the navigation/header area by 2px. A `data-deploy-check="richard-remote-20261204"` attribute on the existing topbar gives an exact public HTML verification marker without adding visible clutter.

Run `python site-packages/richard-morton/smoke-test.py` on GitHub CI, then send `schema:2` check request to the existing `ops-control` branch's `deploy-requests/release.json`. Release map:
- `source`: `site-packages/richard-morton/index.html`
- `target`: `performers/richard-morton/index.html`

The worker must fetch the exact full 40-character source HEAD. On `validated`, submit an explicit `mode:deploy` request with the **same revision** and new request ID. Use the existing signed webhook, hosting worker, atomic writes and private backups. Validate the live URL in an independent HTTP browser using the new `data-deploy-check` marker, preserved navigation/EPK content, and mobile layout. Recheck that `/Richard/` was not touched. Do not perform a separate SSH or Desktop Commander deployment: that would invalidate the laptop-independent publishing proof.

## Workflow after the proof

For routine typography, spacing and layout changes, edit this exact homepage file through GitHub, run CI/check/deploy, and verify the public page. Keep a predictable release receipt and preserve unrelated site files. Photo replacements that are already available online can use separately staged optimised media assets and the same file-map contract, keeping individual files below the current ~1 MiB worker limit; larger originals and private Backstage media need a future asset adapter. Never overwrite photos only on the host without reconciling source.

Do not deploy any Backstage PHP logic, private SQLite database, user credentials or image-originals via this static homepage contract. Such changes need additional per-project release definitions and validation, but the **same laptop-independent GitHub-to-host mechanism** should be reused.

## Verified live acceptance, 4 December 2026

- CI ran successfully on commit `10cd9462d44554ea67921f9ee414fc065ace9043` of the original staging branch.
- Signed GitHub webhook issued a **check** and the hosting worker reported `richard-morton-site validated` at 15:12:45 UTC.
- The same source revision was **deployed** with the server reporting `richard-morton-site deployed` at **15:13:00 UTC**.
- Independent public-browser inspection confirmed the new `data-deploy-check="richard-remote-20261204"` marker on `/performers/richard-morton/`. The old `/Richard/` page did not acquire the marker, demonstrating it was not overwritten.
- The current performer homepage retained its news content, EPK link, and dynamic scripts. The published public EPK also loaded.
- No Desktop Commander, laptop SSH or local scripts were used **during the check, deployment or live verification**. An earlier, one-off server-file capture was used to reconcile the stale GitHub homepage with the newer live site.
- The permanent branch for future edits is now `release/richard-morton`, carrying the same tested homepage. Use this branch for subsequent checked releases, not the original feature branch.

**Permanent-branch release verified at 15:15 UTC, 4 December 2026.** We promoted the exact accepted homepage blob (SHA `d6bcc6c917e5a5a3d9f71f3dfdf9c515df67b613`) into `release/richard-morton`, with no further visual changes. CI run `47362583655` passed. A new signed **check** at 15:14:56 UTC validated revision `7d2498a93594be64109e4edbb66394157a87625f`, and a **deploy** at 15:15:15 UTC published that same revision. Independent HTTP checks confirmed the release marker, current homepage and EPK still load. This stable branch is the canonical starting point for future routine site changes.

**Scope:** Routine edits to this static performer homepage are laptop-independent. Shared Backstage PHP/database changes, large media assets and the older `/Richard/` preview are **not** proven by this test. Preserve private assets and never silently overwrite the other site.
