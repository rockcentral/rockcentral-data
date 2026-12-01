# Homepage editor UX correction: one-stop inline sections
Date: 1 December 2026
Status: **Deployed to Richard's backstage**. This supersedes the former separate links-only homepage layout page.

## User requirement and chosen implementation
The comedian needs one page that combines section position, visibility and inline content editing, similar to the approved concept. Existing specialist editors are not duplicated.

- `/backstage/layout/?site={site_id}` is now **Edit homepage**. Light section cards show section name, short description, on/off circle, accessible Up/Down buttons, a drag handle and a contextual expansion control.
- About me, Videos, Quotes & testimonials and Contact & bookings expand to **inline editable forms**, using the same authoritative content records as their existing standalone editors. The standalone editor routes remain operational for direct links, bookmarks and dashboard usage.
- Gigs, News and Career timeline expand to a short explanation and a direct link into their specialist management editors, rather than building duplicated inline CMS forms.
- Introduction expands to explain its protected designer-owned content. No ordinary comedian can unintentionally edit its bespoke hero image or name.
- Bespoke companions move intact alongside their assigned sections. Richard's In Richard's own words is attached to About me; Music & Radio and archive preview follow Quotes & testimonials. These relationships are displayed in plain language on the respective section cards.
- Appearance choices, custom bespoke blocks and colour/layout styling remain under `designer`.

## Save semantics
This page deliberately has **independent Save layout draft / Publish layout** and **Save content draft / Save and publish content** actions. This prevents an incomplete biography, video or booking detail being published when only rearranging section cards. A content save returns to the same page and reopens its edited section. The renderer changes only after explicit publication.
- Layout inputs use the HTML form attribute `form="homepage-layout-form"` to associate the section checkboxes and order with a dedicated layout form.
- Expanded content forms live separately within their cards. There are no nested forms or competing copies of the content database.
- Existing CSRF, site permission checks, audit logging and validation are reused unchanged.
- Inline About editor supports safe-formatting toolbar and previews; the YouTube editor validates its video and embeds only the approved no-cookie host; quote rows allow adding and removing while preserving source and published flag.
- Contact and booking editor retains independent draft/publish and public contact validation.

## Verification
- Existing portal feature and foundation tests passed, as did standalone standard section content validation tests and PHP/JS syntax checks.
- A new isolated `tests/homepage-inline.php` passed: all eight section cards present; dedicated layout form association; inline About/Video/Quotes/Contact editors; specialist gig/news links; explicit bespoke companion description; four independent content forms; no nested HTML forms.
- Signed-in browser confirmed one-stop page renders with light section cards and correct visibility/reordering controls. The Videos card expands in place, populated with Richard's current title, featured video and channel details.
- Current Richard site was not republished to test the editor. The legacy `/Richard/` folder is left untouched. Backups are in `.comedian-builder/backups/portfolio-20261201/homepage-unified-editor/`.
- The former structural-only homepage preview is deliberately not promoted as a true draft preview. The page now links to the actual live website and makes clear that unpublished drafts cannot be seen there.

## Limitations / further refinements
- Gigs and news are still full specialist management pages, linked from the expanded section card. Their data is not duplicated on the homepage editor.
- This is an inline content editor with previews, **not an exact live-website WYSIWYG preview of the draft layout**. True draft-to-public rendering parity remains outstanding.
- The bespoke companion grouping should later be revisited: Music & Radio naturally deserves its own locked section rather than permanently depending on Quotes.
- Do not add custom style controls to standard client editors; `designer` remains responsible for presentation.
