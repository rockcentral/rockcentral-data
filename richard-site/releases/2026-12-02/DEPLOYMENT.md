# Richard Morton: staged photo refresh
Prepared 2 December 2026. **STAGED ONLY. Nothing deployed.**

## Scope and evidence
Richard's emails on 1 December request:
- New blue-suit photograph as the homepage main image.
- Glee photograph in About, credited visibly to **Richard Wood**. His 23:25 follow-up supplies the preferred crop.
- Black-and-white photograph for publicity downloads. More photographs expected after his next session.
- Time to consider the two Channel 5 quiz-show clips. Leave that decision open; do not remove or expand them without his answer.

The canonical public address currently responds at `/performers/richard-morton/`. The repository's `site-publisher/files/Richard/index.html` is older than the served homepage. The repository also lacks the current shared Backstage portfolio implementation. **Do not deploy that old HTML, legacy single-editor PHP, or change the automatic publisher manifest.** This branch intentionally leaves all of them untouched.

## Files
`photos/` holds original supplied image bytes and four WebP display derivatives. Only the three homepage WebPs go into the public website's `assets/`; publicity-preview.webp is available for EPK use. Originals belong outside public_html in the existing private EPK storage, with access controlled by its published release.

| Original | Pixels | Intended use |
| --- | --- | --- |
| blue-suit-2026.jpg | 1533 × 1385 | Homepage, supplied current 2026 picture |
| glee-crop.png | 585 × 733 | Richard's preferred About crop; no upscaling |
| glee-richard-wood.jpg | 1211 × 1211 | Preserve original Glee image; website credit Richard Wood |
| publicity-bw.jpg | 4234 × 5830 | Approved publicity download original |

Do not automatically add Glee photographs to the downloadable EPK. Richard authorised that photograph for About, with credit; the explicit publicity request is for the B&W photo. Do not invent a photographer attribution for the other images.

## Homepage preparation on laptop/server access
1. Back up the actual current server `index.html` and hash it. Obtain the unprocessed source through SSH, rather than saving PageSpeed's transformed HTTP response.
2. Run Python 3 locally with separate source and candidate paths:
   `python3 prepare-homepage.py current-index.html candidate-index.html`
3. The script checks that exactly one hero figure and About figure exist. It replaces those figures and appends scoped photo/layout CSS. It never writes to the source or deploys. It accepts quoted/unquoted class attributes, and refuses an already-patched page or existing candidate output.
4. Copy hero-960.webp, hero-1533.webp and about-glee.webp into the site's `assets/` without overwriting unrelated assets. Check image hashes against SHA256SUMS.json.
5. Review candidate at 390, 768, 1024 and 1440 pixels, checking photo/caption, head/guitar framing, menu, content width and vertical hero balance. Hero preserves the whole supplied photograph; desktop text starts near the top rather than being vertically centred beside an oversized image. Mobile keeps the existing image-first order. The crop has intrinsic dimensions and no forced landscape crop.
6. Compare source/candidate diff. Expect exactly two replaced figures and one appended style element. Preserve current text, news/archive links, bespoke content, scripts, booking controls, noindex and route handling.
7. Compare the live source hash again immediately before deployment. If changed, regenerate from the new source. Atomically install candidate only after review; retain backup. Check served result after PageSpeed/cache processing.
8. Rollback restores the backed-up homepage. New assets may remain harmlessly unused. Do not restore unrelated database state.

## EPK and booking correction
The anonymous EPK and site-data endpoint were fetched on 2 December. EPK has biographies/credits/video/contact but **no original-photo or ZIP download links yet**. It still links to the quiz-show story. The published contact email is `richnortonsound@gmail.com` (n), whereas Richard's actual sender is `richmortonsound@gmail.com` (m). Treat this as a launch-blocking typo to correct through Richard's current **Contact & Bookings** editor and explicit publish, then verify both homepage and EPK mailto links. Do not alter another performer.

Use the current Richard adapter / shared Backstage press-kit UI, not the legacy epk-core.php importer in this repo:
- Upload `publicity-bw.jpg`, preserving all original bytes. Suggested caption: “Richard Morton, black-and-white publicity photograph”. Alt: “Black-and-white publicity portrait of Richard Morton”. No invented photographer credit.
- Approve the photo, then explicitly publish Richard's EPK snapshot. Approval alone is not publication. Preserve existing bios, quotes, videos and contact configuration.
- Verify anonymous original download dimensions/hash, a genuine ZIP containing approved original and current text, thumbnails, approximate download size, and private draft isolation. The preview WebP is not a substitute for the original.
- If Richard's adapter has no ZIP implementation, obtain and version its current PHP before adding the shared secure ZIP route. Do not patch an unknown private schema blindly.

## Remaining launch checks requiring current application access
- Signed-in homepage editor: expand, edit, draft, preview, publish, reorder/show-hide; retain bespoke archive/conversation/story content. Confirm shared editor changes do not regress Anthony or Dawn.
- Manual and synced gigs editing/publication, protected source values and conflict handling: planned platform work, not implemented by this photo refresh. Calendar write-back is deferred, not a launch prerequisite.
- Archive: confirm thumbnails are optimised and full originals load only on demand. Current homepage includes local archive media and a lightbox, but anonymous HTML alone cannot prove storage/derivative behaviour.
- PDF EPK remains an older requested deliverable, not confirmed built. Generate only from Richard's final published information after contact/photo corrections.
- Richard's final review, mobile checks and launch approval before removing noindex/preview protections.

## Validation performed
- Downloaded all four exact photo files from Richard's latest email; decoded using Pillow and checked dimensions.
- Generated WebPs without upscaling, inspected supplied blue-suit shot and preferred crop visually. Hero 960: 30,072 bytes; hero 1533: 70,106 bytes; About: 19,256 bytes; publicity preview: 7,752 bytes.
- Ran patch against fetched current public markup and old repository markup; checked figure counts, original content preservation and repeat-application refusal.
- Public homepage, public EPK and public JSON responded successfully. Read public links and contact data.
- **Responsive browser validation remains outstanding:** local Playwright has no runnable Chromium; browser installation was blocked by its download host. No claim of visual acceptance or signed-in acceptance.

## Work receipt
Completed: email assessment, original retrieval, optimised display assets, targeted preparer, deployment/rollback instructions, handover draft and source checks.
Outstanding decision: Richard's Channel 5 clips.
Next task: apply candidate to current server source, review responsive layout, correct booking email, publish B&W original through Richard's EPK and verify downloads.
State: **PAUSED, staged for later deployment.**
