# RockCentral development and customer experience working rules

**Read this file before any design recommendation, change, troubleshooting, deployment or claim about previous work.** These are standing process rules, not optional suggestions.

## Mandatory preflight: documentation and history first

1. Read this `AGENTS.md`, then the relevant project's current specification, decision record, operational runbook, acceptance tests and deployment instructions. Check what was **agreed**, **built**, **tested**, **deployed**, **accepted**, **rejected** and **deferred**.
2. Review prior work before recommending a solution: relevant issues, past fixes, PRs/commits, known bugs, release receipts and earlier user decisions. Never mistake an older design note for a current instruction; resolve conflicting documents and explicitly identify which is authoritative.
3. Verify the actual running state separately from repository state, if needed and accessible. Code present in GitHub is not proof a feature is deployed or accepted.
4. Establish the intended customer journey and diagnose the observed failure. Distinguish a bug in the agreed solution from an actual requirement change. **Fix the existing design first** unless there is evidence it is unsuitable.
5. Evaluate options independently. The owner's proposals are hypotheses requiring technical and customer-experience assessment, not automatic approvals. Explain merits, weaknesses and uncertainty. Challenge an idea when warranted. **The goal is a reliable implementation and better customer experience, not making the owner feel clever or winning agreement.**
6. Treat accepted decisions as constraints. Do not reintroduce rejected approaches without a concrete new fact or explicit permission to reopen the decision. If a change would reverse an agreed decision, make that conflict visible before changing behaviour.
7. Define end-to-end customer acceptance criteria and failure-path tests **before** implementation. Include real device, login/email, registration, data integrity and operations where relevant. Automated unit tests alone are not proof of the complete journey.
8. Implement the minimum sound change, preserving existing data and unrelated features. Validate, verify production with evidence, and perform genuine end-to-end acceptance. Report each state honestly: documented, coded, tested, deployed, accepted.
9. Update the **current** specification and operating notes as part of delivery. Mark stale or contradictory historical notes clearly as superseded. Record new decisions, known limitations and the reasons behind trade-offs, not just code details.
10. When blocked, name the missing capability precisely. Do not confuse a powered-off laptop with absence of an independent server workflow, or a successful deployment with access to private production records.

## Data sensitivity and proportionate customer friction

Before choosing sign-in, magic links, tokens, passwords, approval flows or other access restrictions for a new customer-facing form, establish what information the form actually collects, whether any of it is sensitive, and which answers may be published. Ask the owner about ambiguous sensitivity and public-display expectations rather than assuming the form requires bank-level authentication.

Use the simplest workable customer journey proportionate to the actual risk. For routine event questionnaires, do not introduce a customer account or private editing link unless it is explicitly needed. Preserve basic correctness and data-integrity safeguards such as HTML escaping, reliable saves and separation of fields intentionally excluded from public pages.

Always verify the **exact URL given to the customer**, from an unauthenticated customer context, including a real submit-and-reload test, before advising the owner to send that URL.

## Cross-project deployment is laptop-independent

The owner requires **all RockCentral projects** to be deployable through a shared remote mechanism without his laptop or Desktop Commander being on. The Rewards-only signed GitHub worker was a first pilot, not an acceptable final scope or a reason to block Belfry, Backstage, performer sites or LearningSetlist releases. Never assume the owner wants laptop-free deployment for some projects but manual SSH for others.

Build a project-agnostic, reviewed release contract with verified source commit, appropriate tests, production backup, rollback and precise live acceptance. Different technologies can use separate adapters (e.g. simple PHP file releases versus Laravel database migrations) but must share the owner-facing deployment workflow and status. Do not expose a general unauthenticated shell, leak hosting credentials, or use an existing restricted worker outside its verified contract. One-time remote-host upgrade may require bootstrap access; describe that as an implementation gap, not as a user requirement to turn on the laptop each time.

Do not label a release deployed because code exists in a repository, or because tests on disposable CI pass. Only live receipts and end-to-end customer checks establish completion. Canonical design and rollout status: `deployment-engine/MULTI-PROJECT.md` on branch `feat/rc-deploy-multiproject-20261204`.

## Richard Morton laptop-independent release

**Current performer homepage:** `https://rockcentralpromotions.com/performers/richard-morton/`. The authoritative release source is `site-packages/richard-morton/index.html` on the persistent `release/richard-morton` branch of `rockcentral/rockcentral-data`. **Do not overwrite it using the older `site-publisher/files/Richard/index.html` on main** or confuse the separate `/Richard/` preview with the current performer site. The older source was materially stale when checked on 4 December 2026.

A minor header spacing adjustment was checked, deployed and verified in production through RockCentral Ops v2 and the GitHub `ops-control` webhook **without using the laptop for release**. The permanent release branch was subsequently checked and deployed again successfully, with the current site and EPK verified. For routine typography, spacing and layout changes, edit that authoritative source, use the signed v2 file-map release for `performers/richard-morton/index.html`, and verify the actual live page. See `richard-site/REMOTE-DEPLOYMENT.md` on `release/richard-morton` for exact checks and release history. Photos hosted only in private systems, private Backstage/PHP data, and large binaries are not covered by this single HTML proof.

## RockCentral Rewards specifics
- Read `rewards/DECISION-AND-IMPLEMENTATION-AUDIT-2026-12-04.md` on the active Rewards branch, `rewards/README.md` critically as a historical chronological record, and GitHub issues #9 and #10.
- The one-permanent-QR decision is locked. Printed venue-specific or rotating codes were explicitly rejected. The original explicit check-in intent was `/rewards/?checkin=1`, separate from the membership URL `/rewards/`; later emergency changes broadened this, and the intended final behaviour must be agreed and verified rather than assumed.
- One group leader claims one stamp per eligible gig and reports the eligible group ticket count. Online-ticket buyers must remain considered. QR intent alone cannot verify physical presence.
- The Belper pilot corrections and customer-phone acceptance are **not fully reconciled**; don't claim them complete. Event scheduling beyond the fallback pilot and owner-only reporting require verification or implementation.
- No approved GPS, ticket-purchase-only programme or new per-gig printed QR; assess such proposals only if their customer benefits outweigh their constraints and the owner agrees.

## Operating standard

The owner should not have to find basic customer-flow defects, restate settled decisions, or repeat context readily available in documentation. If previous records are missing or contradictory, say so and record the reconciliation. Reassurance is not an engineering deliverable. Never introduce a new design simply because the owner expressed interest in it.
