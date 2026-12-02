# P-ARCHIVE / SmartDocs — UI & UX Audit and Fix Plan

**Date:** 2 December 2026
**Scope:** every screen reachable as System Administrator (`00001`), at 1440×900 and 375×812, in light and dark mode. 24 screens captured in the in-app browser, plus a scan of the Blade views and CSS.
**Not covered:** the ONLYOFFICE editor itself (Document Server was not running, port 8081), email templates, and the 2FA challenge screen (admin has 2FA off). The employee and manager roles were not logged in separately.

How to use this file: Part 1 is the verdict, Part 2 the research it's measured against, Part 3 the screen-by-screen grades, Part 4 the fix plan. Every fix in Part 4 has an ID and a checkbox. Tick the ones you approve and I'll apply only those, in the phase order given, so the system stays consistent.

---

## Part 1 — Verdict

**Overall grade: D+ (54/100).**

The app *works* and has real depth: document workflow, version history, retention, audit logs, a source-cited AI chat. The interface does not match that depth. It reads like five people built five apps and stitched them together with one green.

Three root problems cause most of what's below.

1. **There is no design system, only accumulated CSS.** The Blade views contain **257 distinct hex colours, 95 font-size values, 66 border-radius values and 59 box-shadow values**, almost all in inline `<style>` blocks and `style=""` attributes. The tokens that exist lie: `--p3-navy` is green `#00A868`, `--p3-yellow` is white `#ffffff`. The project was re-skinned from navy/yellow to green by changing values, not names. Tailwind is configured in `resources/css/app.css` (with the Instrument Sans font) but no layout loads it with `@vite`, so it's dead code. Bootstrap 5.3 from a CDN plus hand-written overrides is what actually renders.

2. **The product doesn't know its own name or shape.** The UI says **P-ARCHIVE** 23 times, **SmartDocs** 28 times, **PANELCO III** 22 times and **Lightning AI** 15 times. Pages use at least four different layouts: the main shell, a settings shell, a chat shell, and *no shell at all* (Edit document, Preview). Admin tools aren't in the main navigation. You reach them only through Settings or the Help page. The Processing Queue, Classification Reviews, Notifications page, Storage Usage and Retention Review have no navigation entry anywhere.

3. **It sits in the gap between AI slop and over-corrected blandness.** It has the first-wave tells: an icon in a tinted rounded square on every card, a gradient hero banner on Help, a pill-chip suggestion soup in chat, "Welcome back, Admin!" filler and slogan headlines. It also has the second-wave tells: one-note green on near-white everywhere, uniform card-with-border-and-shadow on every block, and all-caps letter-spaced eyebrow labels ("GOOD TO KNOW", "RECENTS", "WELCOME BACK"). Numbered 01/02 step markers. Neither layer says anything specific about an electric cooperative's records office.

**What's actually good (keep it):**
- The login screen's split layout is the strongest screen. It's composed, has a clear focal point and uses the brand properly.
- Chat answers with cited source passages. This is the product's real differentiator and the UI shows it honestly.
- Error messages in the Processing Queue are specific and human ("The PDF could not be read. It may be corrupt — please upload a readable copy.").
- The Edit document helper text is genuinely useful ("Set a reminder date; SmartDocs will not automatically archive or delete the document.").
- Dark mode exists and is mostly coherent.
- System Health is honest about state rather than decorative.

---

## Part 2 — Research basis: what counts as "AI slop" and what counts as "too clean"

Sources are listed at the end. Much of the writing on this topic is opinion from design blogs and tool vendors, and they often repeat each other. I've only used patterns that several sources agree on, and the rubric below is mine, built from them.

### 2.1 First-wave AI slop (defaults the model reaches for)

- **Type:** Inter/Roboto/system stack with no pairing and no typographic voice.
- **Colour:** an indigo/violet gradient, or more generally *one saturated brand hue gradient on hero and CTA*; untouched framework palette; light-grey body text below WCAG AA.
- **Layout:** centred hero with a pill badge, three equal feature cards, stat strip with big numbers.
- **Components:** `rounded-2xl` + soft shadow on everything; icon in a tinted rounded square above or beside every card; checkmarks in tinted circles; pulsing dots; every card lifts on hover.
- **Copy:** weightless headlines ("Build faster. Ship smarter."), "Welcome back!" warmth, an arrow welded to every CTA, sparkle or lightning icon for "AI".
- **Process tell:** six or more of these in one file reads as a template. So does consistency drift, where font, colour, radius and nav change from page to page.

### 2.2 Second-wave "too clean" slop (generic *because* it avoids slop)

- **Palette:** a one-note palette (one hue, one ramp, on off-white); cream + terracotta; near-black + one acid accent; "emerald fallback" as the default accent.
- **Chrome:** all-caps letter-spaced eyebrow labels; numbered 01 / 02 / 03 markers; "A · B · C" meta strings; hairline-and-whitespace "broadsheet" restraint.
- **Composition:** restraint applied uniformly everywhere, so nothing is emphasised and the page has no point of view; the same card kit reused and called "premium".
- **Copy:** polished but abstract copy that never names who the product is for or what the user is doing right now.

### 2.3 What a records system for a cooperative actually needs (the target)

This is an internal tool used for hours a day by records staff, department heads and IT. The research on enterprise tools points the other way from marketing-page aesthetics:

- **Density with hierarchy beats whitespace.** Tables are the primary surface. Show more rows and fewer decorative cards. Use tabular numerals for sizes, dates and IDs.
- **Progressive disclosure:** list → detail panel → full page, not modals stacked on cards.
- **Colour carries meaning, not decoration.** The brand colour marks primary actions and current location. Status colours (approved, pending, failed, expired) are reserved and never used decoratively.
- **Specific copy:** name the cooperative's real objects (memorandum, office order, DTR, work order) and the real next action.

### 2.4 Rubric used for grades

Each screen is scored 1–10 on eight dimensions. Overall grade = mean × 10, mapped A ≥ 85, B ≥ 75, C ≥ 65, D ≥ 50, F < 50.

| Dimension | What a 10 looks like |
|---|---|
| Layout | Clear primary region, predictable shell, no dead zones or overflow |
| Components | Same component looks and behaves the same everywhere |
| Elements | Icons, badges and controls each earn their place; none decorative-only |
| Spacing | One spacing scale, consistent rhythm, appropriate density |
| Type hierarchy | 3–4 sizes, one family, the eye knows where to go first |
| Copy | Specific, short, product-true, consistent naming |
| Colour | Tokenised, meaningful, AA contrast, same in both themes |
| Function | Works, gives feedback, no dead ends, responsive |

---

## Part 3 — Screen-by-screen audit

Scores are listed in this order: Layout / Components / Elements / Spacing / Type / Copy / Colour / Function.

### 3.1 Login — **B− (72)** · 8 / 7 / 7 / 8 / 7 / 6 / 8 / 6

- **Security bug (critical):** the page prints the default password to anyone who visits: "Default password: P@55w0rd" (`auth/login.blade.php:197`, and again at `:276`). Remove it.
- The left panel's "Find the right record. Get a clear answer." is the best headline in the app, specific and about the job. Keep it.
- "YOUR COOPERATIVE, CONNECTED" and "WELCOME BACK" are second-wave eyebrow chrome. Two eyebrows on one screen.
- The faint document-and-checkmark illustration and the decorative circles behind the card are low-value ornament.
- "Employee login" plus "Sign in with your PANELCO III account to continue" says the same thing twice.
- The placeholder "00000" for Employee ID reads as a value, not a hint. Use a hint like "5-digit ID, e.g. 00123".
- The arrow welded to "Sign in →" is a first-wave tell.

### 3.2 Dashboard — **D (52)** · 5 / 5 / 4 / 6 / 5 / 3 / 5 / 6

- "Welcome back, Admin! / Glad to have you back! Let's get started." is pure filler. That's 13 words telling the user nothing, and it's the top of the most-visited page.
- **Brand lockup bug:** "P-ARCHIVE" wraps to "P- / ARCHIVE" in the sidebar at every width.
- **Nav jump bug:** `.nav-link.active` adds `margin-top: .75rem` (`layouts/app.blade.php:44`), so the whole nav shifts down depending on which item is active. "Dashboard" moves between y=60 and y=67 across pages.
- The Folders carousel shows eight folders, most saying "0 documents", behind side-scroll arrows. A carousel hides content; empty folders shouldn't be promoted.
- "Recent files", "Shared files" and "All files" are three separate lists of the same objects with three different card and table designs. "All files" duplicates the Library.
- Two primary-looking buttons: "Ask Lightning AI" (outlined green) and "Upload files" (solid **black**). Black is used nowhere else in light mode and turns green in dark mode.
- The table header uses sort-arrow glyphs on every column, uppercase letter-spaced labels, and a different date format from the Library ("26 November 2026" here, "Nov 26, 2026" there).
- **Mobile (375px): broken.** Table headers "FILE NAME" and "CATEGORIES" render on top of each other, and file-type icons overlap category text. Carousels cut cards off mid-card.
- Nothing on the dashboard answers "what needs my attention?" There are 8 failed documents, 6+ pending classification reviews and 2 unread notifications, and none of it appears here.

### 3.3 Upload documents — **C (64)** · 6 / 6 / 5 / 7 / 7 / 6 / 7 / 7

- The page is a narrow centred column (~480px content) while Dashboard and Library are full-width. That's layout drift.
- The "01 Choose files / 02 Document details" numbered markers are a second-wave tell. Two steps don't need numbering.
- "GOOD TO KNOW" eyebrow plus three icon-in-square tips. "Multiple files welcome" is cute copy; "Upload several files or a folder" is clearer.
- The primary "Upload & Queue" button sits top-right at 50% opacity, far from the form it submits. Users finish the form at the bottom and find no button there.
- "Up to 1 GB per upload" needs a source of truth. If PHP `upload_max_filesize` is lower, this is a lie.
- "all optional, all editable" is good honest copy. Keep it.
- The dashed drop-zone with a tinted icon tile is standard and fine.

### 3.4 Document Library — **C− (61)** · 6 / 5 / 5 / 6 / 6 / 4 / 6 / 7

- "Your documents, connected." is a slogan headline. The page is the Library; call it that.
- The page title is green and 28px bold here, black on Dashboard, black with an icon on Notifications, and black at a different size on Queue. Four page-title styles.
- The stat strip ("56 Total documents / 1 Updated this week / 3 Departments / Everything is up to date — Edited versions are saved automatically") is decorative. Only one of these figures drives an action. On mobile it overflows the card horizontally.
- The Folders strip duplicates the Dashboard's but with a different card design (purple-grey folder icon here, green there).
- **Nested scroll:** the table scrolls inside a fixed-height box *inside* a scrolling page. You get two scrollbars, and the page scrolls without moving the table.
- The "Last modified" column contains a date, an uploader avatar and a "v1" version chip stacked together. Three facts in one cell, two of which don't belong to that header.
- Every "Access" cell says "Only you" with a people icon, even for documents uploaded by other users and shared to departments. Either the label is wrong or the icon is.
- Row click opens a full-page ONLYOFFICE preview (see 3.5). There's no detail panel showing versions, workflow status, comments or sharing, which are the features the backend supports.
- Filters (tabs + search + Department + Category) are good and complete. Keep them.

### 3.5 Document preview (row click) — **F (22)** · 2 / 2 / 2 / 3 / 3 / 2 / 3 / 1

- When ONLYOFFICE is down, the user lands on a blank grey page with a red developer message: "OnlyOffice Document Server is not reachable. Start it with `docker compose -f docker-compose.onlyoffice.yml up -d`." End users can't run Docker.
- There's no sidebar, no back button and no document title. The only control is a floating "Edit Document" button that leads to the same broken editor.
- The app already has its own PDF/HTML preview routes (`preview-html`, `pdf`, `view`). It should fall back to them.

### 3.6 Edit document (metadata) — **D (50)** · 3 / 6 / 6 / 6 / 6 / 7 / 6 / 5

- **No app shell:** the sidebar and top bar are gone, and the page header is clipped at the top of the viewport.
- The page says "SmartDocs will not automatically archive…" while every other page says P-ARCHIVE.
- Prefilled selects are tinted green (`.p3-chosen`), which makes them look like success states.
- The department list contains duplicates: "FSD" and "Finance Service Management (FSD)", "OGM" and "Organization General Management (OGM)", "ISD" and "IT Services". This is a data problem, and it's visible here, in Storage Usage and in Departments.
- "Save changes" is an outlined button and "Cancel" an underlined link. The primary action is visually weaker than it should be.
- The helper copy is good.

### 3.7 Lightning AI — empty state — **C− (60)** · 6 / 5 / 4 / 6 / 6 / 5 / 6 / 7

- "Where should we begin?" is a near-verbatim consumer-chatbot opener. It's the most AI-slop line in the product.
- Two rows of chips (recent documents, then five prompt suggestions) plus two dropdowns and a status pill above the input. That's eleven interactive elements before the user types.
- "Translate report to Filipino" and "Find transformer maintenance docs" are good, domain-true suggestions. More like these, fewer generic ones ("Summarize the latest report").
- "Lightning AI" with a lightning-bolt icon is the sparkle-icon tell in a different shape. It also clashes with an *electric cooperative* in a confusing way (lightning means outage risk).
- The chat uses its own shell: mint-green sidebar, no app nav and a "Back to P-ARCHIVE" link. It feels like leaving the product.
- The history sidebar is full of test junk ("dota o ako?", "WHAT IS THE COLOR ON MY SHIRT"). There's no delete or rename.

### 3.8 Lightning AI — conversation — **B− (70)** · 7 / 7 / 7 / 7 / 7 / 7 / 7 / 7

- Source citations with passage snippets are excellent and the core of trust. Keep them.
- Five sources render as five identical full-width bordered cards. Collapse them to a compact numbered list that expands, and link the inline [1] [2] markers to them.
- The answer's own headings ("Document Summary:", "Important Details:") are plain bold text with colons. Answer markdown should render real headings.
- **Answer bloat:** every answer uses the same fixed sections, even when a section is empty ("Corrective Actions: Not identified in the document."), and repeats "(passage [1])" in prose. Answers should lead with the direct answer and skip empty sections (P3-32).
- The timestamp "6:55 AM" floats under the answer with no date.

### 3.9 Notifications — **D+ (55)** · 6 / 5 / 4 / 5 / 6 / 5 / 5 / 6

- The page title has a bell icon. No other page title has an icon, except Storage Usage, which uses a different one.
- Each notification is a full card with border and shadow. Fifteen cards make a wall of boxes. This should be a list with row dividers.
- **Badge soup:** each item carries "READ" or "UNREAD" *and* sometimes "ACTION REQUIRED" *and* a coloured left border *and* a dot. That's four signals for two facts.
- Grouping shows only "EARLIER". There's no "Today" or "This week", so the group label adds nothing.
- Password-reset items have no inline action. "Action required" with no action button is a dead end.
- The test data reasons ("ddddddddd", "hahahah") make the screen look broken. Seed realistic data for demos.

### 3.10 Processing Queue — **C (65)** · 7 / 6 / 6 / 7 / 6 / 8 / 6 / 6

- Has no navigation entry. You reach it only from System Health.
- The summary strip ("Pending 0 · Processing 0 · Completed 48 · Failed 8") is useful but styled as a pill bar that doesn't look interactive. It should filter.
- "Retry" is offered on "Unsupported file type" failures. Retrying can't succeed. Offer "Replace file" or "Delete" instead.
- The error copy is the best in the app.

### 3.11 Recycle bin — **C (66)** · 7 / 6 / 6 / 7 / 6 / 7 / 6 / 7

- It's a plain Bootstrap table. It's the most honest screen, but it doesn't match the Library table styling at all.
- Long titles ("Liquidity Quick Ratio (Cash + Receivables) + Current Liabilities 7.30 Immediate obligations…") wrap to three lines. That's an extraction-title bug upstream, and it should truncate here.
- There's no "Delete permanently" or "Empty bin", and no bulk restore. You can't see how long items stay before purge.

### 3.12 Classification review queue — **C− (60)** · 6 / 5 / 5 / 6 / 6 / 6 / 5 / 6

- Every row has the same yellow "Pending classification review" badge. When every row has the same badge, it carries no information. Drop it and put the count in the title.
- Suggested category and department are in small grey text. They're the content being reviewed, and they should be the most prominent thing in the row.
- Approve and reject should be inline (✓ / ✗), not hidden behind "Review suggestions".

### 3.13 Storage usage — **D+ (56)** · 5 / 5 / 6 / 6 / 5 / 6 / 5 / 6

- A ~400px card floats centred on a 1440px page.
- It shows the duplicate departments (see 3.6).
- Sizes are right-aligned but not in tabular figures. There's no bar or proportion, so the page is a table pretending to be a chart.
- There's no nav entry and no total quota.

### 3.14 Settings — My Account — **D+ (57)** · 5 / 6 / 5 / 6 / 5 / 5 / 6 / 6

- "My Account" appears as the page title *and* as the first card title directly beneath it.
- The top bar shows "Admin"; the form says First Name "System", Last Name "Administrator". Which is the user's name?
- The copy mentions email and contact-number verification, but there's no email or contact field on the page.
- "Save My Account" lives inside the Organization card but saves the Personal details card too. The button is in the wrong box.
- Every input has a leading icon (person, ID card, building). These are decorative and add noise.
- The Settings shell has its own sidebar and loses the app nav. Admin tools (Users, Categories, Departments, System health, Audit logs) live *here*, under "Settings", which is not where anyone looks for them.

### 3.15 Settings — Privacy and security — **D (50)** · 3 / 6 / 5 / 5 / 5 / 6 / 6 / 5

- **Layout bug:** the page loads with a "Session and audit retention" card rendered *above* the page title "Privacy and security". The order is broken.
- An admin-wide setting (session timeout, audit retention) is mixed into a personal-security page.
- "2FA OFF" pill next to the title is easy to miss. For an admin account this should be a prominent warning.
- The password rules are stated twice: in the card description and again under the field.

### 3.16 Settings — Appearance — **C− (60)** · 6 / 6 / 5 / 6 / 6 / 6 / 6 / 6

- Despite the title "Appearance", the page also holds language, email notifications and, further down, "System" settings: app name, support email and AI model/temperature/max tokens. That's personal and system settings mixed.
- Four separate Save buttons on one page ("Save", "Save Preferences", …). It's unclear what each saves.
- The theme toggle duplicates the top-bar sun/moon buttons.

### 3.17 Admin — Users — **C (66)** · 7 / 6 / 6 / 7 / 6 / 6 / 6 / 7

- It's a functional dense table. Good.
- The role badge "System Administrator" vs "Employee" uses the same green pill. Roles should be distinguishable at a glance.
- "2FA: Not enabled" in yellow on every user, including the only admin. That's a real security gap, shown as a cosmetic badge.
- The "Edit" button per row is tiny (≈24px hit area).

### 3.18 Admin — Categories — **C (65)** · 6 / 6 / 5 / 7 / 7 / 7 / 6 / 6

- The tree uses an "└" glyph for child rows. That's fine, but child rows show no document count while parents do, so you can't see which child holds the documents.
- The Keywords column is a truncated comma list. It's unreadable and uneditable from here.

### 3.19 Admin — Departments — **C (65)** · 7 / 6 / 6 / 7 / 6 / 6 / 6 / 6

- It exposes the duplicate department records directly. Fix the data with a merge tool, not CSS.
- "Not configured" in grey italics repeats down a whole column.

### 3.20 Admin — System health — **B− (70)** · 7 / 6 / 7 / 7 / 7 / 7 / 7 / 7

- An honest, useful overview. The best admin screen.
- Two stacked yellow banners say nearly the same thing ("Overall status: Needs attention" and "Document processing needs attention").
- Status badges use four colours (green, yellow, red, teal) plus a grey "Info" and a teal "Configured". The meaning of teal vs green is undefined.

### 3.21 Admin — Audit logs — **D+ (58)** · 4 / 6 / 6 / 6 / 6 / 6 / 6 / 7

- **Layout bug:** the filters (activity select, action input, search input, "Filter" button) float as a stack in the top-right *above* the title row, so the title sits lower than on every other admin page.
- The "Details" column wraps the raw user agent ("Mozilla/5.0 (Windows NT 10.0…") into rows two lines tall. Truncate it and show it on hover or in a detail view.
- The action badges are all green, whether the action was "deleted" or "previewed". A deletion should not look like a success.

### 3.22 Admin — Retention review — **C (64)** · 7 / 6 / 6 / 7 / 7 / 7 / 6 / 6

- Clean empty state. It's not in the Settings sidebar, though, so it's unreachable except from Help.

### 3.23 Help — **D (50)** · 6 / 4 / 3 / 6 / 6 / 4 / 4 / 6

- It's a link directory, not help. There's no "how do I…" content, no FAQ and no explanation of statuses or workflow.
- The green gradient hero banner with a big icon square and pill chips is the most first-wave-slop block in the product.
- Twelve cards, each with a pastel icon tile in a *different* colour (blue, green, yellow, red, purple). It's the only place those colours appear.
- This page is currently the only map of the admin area, which shows the IA problem in 3.2 and 3.14.

### 3.24 404 error — **D (50)** · 6 / 5 / 3 / 6 / 6 / 6 / 5 / 6

- **Image bug:** the cooperative seal is stretched horizontally into a flat oval.
- "Back to Dashboard" is a full-width outlined button. It's fine, but there's no search or back link.

### 3.25 Cross-cutting: dark mode — **C (65)**

- Mostly coherent. However, the table header labels turn **blue** (`#2b579a`-family), a colour that exists nowhere else. The black "Upload files" button turns green, so the primary-button colour changes with theme.

### 3.26 Cross-cutting: mobile (375px) — **F (40)**

- The dashboard table headers overlap, icons overlap text, the Library stats overflow, and carousels cut cards in half.
- The top bar spends four 44px buttons (light, dark, bell, avatar) on 375px.

### Score summary

| # | Screen | Grade |
|---|---|---|
| 3.1 | Login | B− 72 |
| 3.2 | Dashboard | D 52 |
| 3.3 | Upload | C 64 |
| 3.4 | Library | C− 61 |
| 3.5 | Preview | **F 22** |
| 3.6 | Edit document | D 50 |
| 3.7 | AI — empty | C− 60 |
| 3.8 | AI — conversation | B− 70 |
| 3.9 | Notifications | D+ 55 |
| 3.10 | Processing queue | C 65 |
| 3.11 | Recycle bin | C 66 |
| 3.12 | Classification reviews | C− 60 |
| 3.13 | Storage usage | D+ 56 |
| 3.14 | Settings — Account | D+ 57 |
| 3.15 | Settings — Security | D 50 |
| 3.16 | Settings — Appearance | C− 60 |
| 3.17 | Admin — Users | C 66 |
| 3.18 | Admin — Categories | C 65 |
| 3.19 | Admin — Departments | C 65 |
| 3.20 | Admin — System health | B− 70 |
| 3.21 | Admin — Audit logs | D+ 58 |
| 3.22 | Admin — Retention | C 64 |
| 3.23 | Help | D 50 |
| 3.24 | 404 | D 50 |
| 3.25 | Dark mode | C 65 |
| 3.26 | Mobile | **F 40** |

---

## Part 4 — Fix plan

### Principles (apply to every fix)

1. **Tokens first, screens second.** No screen gets restyled until Phase 1 exists. Every later fix uses only tokens and shared components, never new hex values or inline styles.
2. **One shell.** Every authenticated page uses `layouts/app.blade.php`, the same sidebar and the same page header.
3. **Density over decoration.** Tables and lists are the default surface. Cards only group a form or a genuinely distinct object.
4. **Colour means something.** Green = brand, primary action and current location. Status colours = status only. Nothing is coloured for decoration.
5. **One name.** Pick it in D-1 and use it everywhere.
6. **Not the other ditch.** We're not chasing whitespace-heavy "tasteful minimal". The cooperative seal's green and gold are a real identity, so use it with intent rather than sanding it off.
7. **Dense, not crowded.** More information per screen is the goal; more *things* per screen is not. Every row, block and sentence has a budget (P1-8, P1-9, P4-6, P4-7), and Phase 5 checks it.

### Decisions needed before Phase 1

| ID | Decision | My recommendation |
|---|---|---|
| D-1 | Product name | **P-ARCHIVE** as the product, "by PANELCO III" as the owner. Drop "SmartDocs" from the UI and keep it only as the repo name. |
| D-2 | AI feature name and icon | Rename "Lightning AI" to **"Ask P-ARCHIVE"** or **"Records Assistant"**, with a speech-bubble or search icon. Lightning carries outage connotations at a power co-op and is the sparkle tell in disguise. |
| D-3 | Typeface | **IBM Plex Sans + IBM Plex Mono** (for IDs, reference numbers, sizes). It's utilitarian, has strong tabular figures and avoids both Inter (first-wave) and Space Grotesk/Fraunces (second-wave). Self-host or use Google Fonts. Alternative: **Source Sans 3 + Source Code Pro**. |
| D-4 | Accent | Keep cooperative green `#00743F` as brand. Introduce the seal's **gold** `#E0A800` sparingly, for "needs your action" only (pending review, action required). This gives the app a second, meaningful colour rather than one-note green. |
| D-5 | CSS strategy | Keep **Bootstrap 5.3** (it's what renders today) and move all custom CSS into one compiled `resources/css/p3.css` built by Vite. Remove the unused Tailwind config. Switching to Tailwind would be a rewrite. |

---

### Phase 0 — Critical bugs and security (do first; small diffs)

- [ ] **P0-1 · Remove the default password from the login page.** `auth/login.blade.php:197` and `:276`. Replace with "Forgot your ID or password? Ask IT or use *Forgot your password?*". Also force a password change on first login for seeded accounts.
- [ ] **P0-2 · Preview fallback.** When ONLYOFFICE is unreachable, render the built-in preview (`documents.preview-html` / `documents.view`) inside the app shell with a small notice: "Live editing is unavailable right now. Showing a read-only copy." Never show Docker commands to end users. Log them for admins and show them on System Health.
- [ ] **P0-3 · Restore the app shell** on `documents/edit.blade.php` and `documents/preview.blade.php`. Fix the clipped header.
- [ ] **P0-4 · Fix the nav jump.** Remove `margin-top: .75rem` from `.p3-sidebar .nav-link.active` (`layouts/app.blade.php:44`).
- [ ] **P0-5 · Fix the brand wrap.** Give the brand lockup `white-space: nowrap` and size it to fit, or stack the seal above the wordmark.
- [ ] **P0-6 · Fix the 404 logo aspect ratio** (`errors/layout.blade.php`): `object-fit: contain`, with a fixed height and auto width.
- [ ] **P0-7 · Fix the Security settings order.** The page title must come first, then personal security, then (admins only) system session settings.
- [ ] **P0-8 · Fix the Audit logs header.** The title goes in the standard page header, and the filters go in one row beneath it.
- [ ] **P0-9 · Mobile table fix.** Below 768px, tables become stacked rows (name + meta line). Fix the overlapping header and icon in the dashboard table.
- [ ] **P0-10 · Merge duplicate departments** (FSD / Finance Service Management (FSD), OGM / Organization General Management (OGM), ISD / IT Services). Write a one-off migration or command that reassigns users and documents to the kept record, then deletes the duplicate.
- [ ] **P0-11 · Hide "Retry" on non-retryable failures** (unsupported type). Show "Replace file" instead.

### Phase 1 — Design foundations (tokens, type, one stylesheet)

- [ ] **P1-1 · Create `resources/css/p3.css`** and load it with `@vite` in all three layouts. Move every `<style>` block from the views into it, grouped by component. Delete the dead Tailwind `app.css` contents.
- [ ] **P1-2 · Rename and rebuild tokens.** Replace the lying names (`--p3-navy` = green, `--p3-yellow` = white) with honest semantic ones:

  ```css
  :root {
    /* brand */
    --brand-700: #00532D; --brand-600: #00743F; --brand-500: #00A868; --brand-50: #EAF5EE;
    --gold-500:  #E0A800; --gold-50:  #FFF7DB;           /* "needs your action" only */
    /* neutrals (slightly warm, not pure grey) */
    --ink-900: #17201B; --ink-700: #3A463F; --ink-500: #5F6B64; --ink-300: #A9B3AD;
    --line: #E1E6E2; --surface: #FFFFFF; --canvas: #F5F6F4;
    /* status (status only) */
    --ok: #1E7A46; --warn: #B7791F; --danger: #C0392B; --info: #2F6F9F;
    /* scale */
    --radius-sm: 4px; --radius: 8px; --radius-lg: 12px;
    --shadow-1: 0 1px 2px rgb(0 0 0 / .06);
    --space-1: 4px; --space-2: 8px; --space-3: 12px; --space-4: 16px; --space-6: 24px; --space-8: 32px;
  }
  ```

  Dark mode redefines the same names. Target: **≤ 30 colour values, 3 radii, 2 shadows, 6 font sizes** in the whole codebase, down from 257 / 66 / 59 / 95.
- [ ] **P1-3 · Typography scale.** Load the D-3 font. Use six sizes only: 12 (meta), 13 (table), 14 (body), 16 (section title), 20 (page title), 28 (login only). Weights 400 / 500 / 600. Apply `font-variant-numeric: tabular-nums` on all tables, sizes, dates and IDs. Use the mono face for employee IDs, reference numbers and file sizes.
- [ ] **P1-4 · Kill the eyebrow labels.** Remove all-caps letter-spaced micro-labels ("WELCOME BACK", "GOOD TO KNOW", "RECENTS", "YOUR COOPERATIVE, CONNECTED", "EARLIER"). Where a label is needed, use sentence case at 12px, `--ink-500`. Table headers become sentence case at 12px, weight 600, not uppercase.
- [ ] **P1-5 · Icon policy.** Remove icon-in-tinted-square tiles from cards, tips, help and settings inputs. Icons stay only where they speed recognition: file type, nav items, status. Use one size (16px) and one colour (`currentColor`).
- [ ] **P1-6 · Buttons.** Three variants only: Primary (solid brand), Secondary (outline neutral), Danger (outline red → solid on confirm). Same radius, height (36px; 32px in tables) and weight everywhere. No black buttons. No arrows welded to labels.
- [ ] **P1-7 · Badges.** One badge component with a status variant per meaning (ok / warn / danger / info / neutral) and a gold "Needs action" variant. Rule: never show a badge that every row shares.
- [ ] **P1-8 · Density budget.** Applies to every list, table, panel and summary block:
  - Table and list rows: 40px tall (32px in a "compact" table variant), **at most 2 lines** (title + one meta line).
  - **At most 1 visible action per row** (the most common one). Everything else goes in the row's ⋯ menu.
  - **At most 3 facts in a meta line**, separated by " · ". A fourth fact belongs in the detail panel.
  - Summary blocks (Needs your attention, Top folders, Recent activity): **at most 5 items**, then "View all".
  - Detail panel (P3-9): at most 6 metadata fields visible; the rest under "More details".
  - At most **2 filters visible** above a table plus search; extra filters in a "Filters" menu.
  - At most **one badge per row**.
- [ ] **P1-9 · Truncation rule.** Titles, file names, user agents and keyword lists cut to one line with an ellipsis. The full text appears in a native tooltip (`title`) and in the detail view. Never wrap a title to a third line anywhere.

### Phase 2 — Shell, navigation and naming

- [ ] **P2-1 · One app shell.** Chat and Settings use the main sidebar too. Chat history becomes a second column *inside* the content area; settings sub-nav becomes a secondary column or tabs.
- [ ] **P2-2 · Sidebar information architecture:**

  ```
  Dashboard
  Library
  Upload
  Ask P-ARCHIVE
  ── Work
  Review queue        (classification + workflow approvals; count badge)
  Processing          (count of failed; badge only when > 0)
  Recycle bin
  ── Admin            (admins only)
  Users · Departments · Categories · Retention · Audit log · System health · Storage
  ── (bottom)
  Help · Settings
  ```

  Notifications stay a bell with a dropdown, and "View all" opens the page.
- [ ] **P2-3 · Standard page header component** (`<x-page-header title= description= :actions=>`). Title 20px `--ink-900`, an optional one-line description in `--ink-500`, actions right-aligned. No icons, no green titles. Use it on every page.
- [ ] **P2-4 · Naming sweep (D-1, D-2).** Replace every "SmartDocs" in user-facing strings, rename the AI feature, and remove "Lightning". Put strings in `lang/` so they can't drift again.
- [ ] **P2-5 · Top bar.** Merge the sun/moon buttons into one theme toggle. Show the user's real display name. Put the date/time in the dashboard only, or drop it.
- [ ] **P2-6 · Content width rule.** List and table pages are full width. Form pages (Upload, Edit, Settings forms) are max 880px, left-aligned with the header, not centred.

### Phase 3 — Screen fixes (each uses only Phase 1–2 parts)

**Dashboard**
- [ ] **P3-1 · Replace the greeting** with the page header "Dashboard", plus a one-line description of what's waiting, e.g. "3 documents need your review · 8 failed to process".
- [ ] **P3-2 · "Needs your attention" block** at the top: pending reviews assigned to me, failed processing, expiring in 30 days, password-reset requests (admins). Each item links to its filtered list. Hide the block when empty.
- [ ] **P3-3 · Remove the Folders carousel** from the dashboard. Show a compact "Top folders" list of the 6 folders with the most documents, with no empty folders, and "All folders →".
- [ ] **P3-4 · Merge Recent / Shared / All** into one "Recent activity" table (10 rows, tabs: *Mine · Shared with me*). Library owns "all files".

**Library**
- [ ] **P3-5 · Header:** "Library", description "56 documents across 3 departments". Drop the stat strip.
- [ ] **P3-6 · Folders as a left filter rail** (or a collapsible list) instead of a carousel. Same folder component as the dashboard.
- [ ] **P3-7 · Table columns:** Name (+ category/department meta line) · Owner · Modified · Version · Access · ⋯. One fact per column. Remove the inner scroll so the page scrolls.
- [ ] **P3-8 · Fix the Access column** to show the real access (Only me / Department / Anyone with link / Specific people).
- [ ] **P3-9 · Row click opens a right-side detail panel** with preview thumbnail, metadata, version history, workflow status and actions, comments and sharing. "Open" goes to the full preview or editor. This surfaces the backend features that currently have no UI home.

**Upload**
- [ ] **P3-10 · Remove 01/02 markers and the "Good to know" tiles.** Put the format and size limits as one line inside the drop zone: "PDF, DOCX, TXT, PNG or JPG · up to 1 GB each". Check the 1 GB against `upload_max_filesize` and `post_max_size`.
- [ ] **P3-11 · Primary "Upload" button at the bottom of the form**, enabled when files are chosen, labelled with the count ("Upload 3 files").

**Preview / Edit**
- [ ] **P3-12 · Preview page** inside the shell: breadcrumb (Library / Folder / Title), title, actions (Download, Edit, Share, ⋯), the viewer and the detail panel from P3-9.
- [ ] **P3-13 · Edit metadata:** solid primary "Save changes" and secondary "Cancel" button. Remove the green tint on filled selects.

**Ask P-ARCHIVE (chat)**
- [ ] **P3-14 · Empty state:** title "Ask about your documents", one line naming the scope ("Searches 48 documents you can access. Every answer cites its source."), the input, and at most **three** domain suggestions. Move the scope and compare dropdowns into the input's ⋯ menu.
- [ ] **P3-15 · Sources:** compact numbered list ("[1] Practicum Weekly Report — Kia Chenisse V., p.2"), collapsed after 3. Inline [n] markers link to them.
- [ ] **P3-16 · History:** add rename and delete. Group by Today / This week / Older.

**Lists: Notifications · Queue · Reviews · Recycle bin**
- [ ] **P3-17 · Shared list-row component** used by all four: one line of title, one line of meta, right-aligned actions, row dividers, no card per row.
- [ ] **P3-18 · Notifications:** unread = bold title + brand dot; "Needs action" = gold badge with the inline action button ("Review request"). Remove READ/UNREAD badges and the left border. Group by Today / This week / Older.
- [ ] **P3-19 · Processing queue:** the status strip becomes filter tabs (All · Failed 8 · Processing · Completed).
- [ ] **P3-20 · Review queue:** suggested category and department are the row's main content; inline ✓ Accept / ✎ Change / ✗ Reject. Remove the repeated yellow badge.
- [ ] **P3-21 · Recycle bin:** same table as the Library; truncate titles to one line; add "Deleted items are kept for N days"; add bulk restore and (admin) delete permanently, with confirmation.

**Settings and Admin**
- [ ] **P3-22 · Split personal and system settings.** Personal: Profile, Password & 2FA, Appearance & language, Email notifications. System (admin): General (app name, support email), AI, Sessions & audit retention, Backups.
- [ ] **P3-23 · Profile:** one card, one save button at the bottom. Show the email field if verification is described. Remove the decorative input icons.
- [ ] **P3-24 · 2FA prominence:** if the user is an admin and 2FA is off, show a warning banner on Security and a gold "Needs action" item on the dashboard (P3-2).
- [ ] **P3-25 · Users:** role badges distinguishable (Admin = brand solid, Manager = brand outline, Employee = neutral); 2FA column shows ✓ / — instead of a yellow pill on every row; larger Edit hit area.
- [ ] **P3-26 · Categories:** show counts on child rows; keywords show as a count ("12 keywords") that opens an editor.
- [ ] **P3-27 · Audit logs:** colour the action badge by type (create/update = neutral, delete = danger, login failure = warn); truncate the user agent with a tooltip.
- [ ] **P3-28 · System health:** one summary banner, not two. Define the colours: ok / warn / danger / neutral only, no teal.
- [ ] **P3-29 · Storage:** full-width table with a proportional bar per department and tabular figures; move it under Admin.

**Help and errors**
- [ ] **P3-30 · Help:** replace the gradient banner and link grid with real help. Short answers to "How do I upload a folder?", "What do the statuses mean?", "Who can see my document?", "Why did my file fail?", "How do I reset my password?", plus a contact line for IT. The link directory is no longer needed once P2-2 lands.
- [ ] **P3-31 · Error pages:** fixed logo, a one-line explanation, "Go back" plus "Dashboard". Same for 403, 419 and 500.

**AI answers**
- [ ] **P3-32 · Shorter, direct AI answers.** Today answers wrap everything in "Document Summary:" / "Important Details:" scaffolding and print empty sections ("Corrective Actions: Not identified in the document."). Change the system prompt and the answer renderer:
  - Lead with the direct answer in 1–2 sentences.
  - At most 5 bullets after it; no fixed section headings.
  - **Omit sections with nothing to say.** Say "not found in your documents" once, only when the whole question has no answer.
  - Cite inline with [n] (linked to P3-15's source list) instead of repeating "(passage [1])" in prose.
  - Files: the prompt in `app/Services/Ai`, plus `chat/show.blade.php`.

### Phase 4 — Copy pass

- [ ] **P4-1 · Ban list** (search and replace across views): "Welcome back", "Glad to have you back", "Let's get started", "Where should we begin?", "connected." slogans, "Everything is up to date", "welcome" in UI tips, arrows in button labels, "!" outside errors.
- [ ] **P4-2 · Voice rules:** sentence case everywhere; verbs on buttons ("Upload 3 files", "Restore", "Approve"); name the cooperative's real objects (memorandum, office order, DTR, work order); state counts and next actions instead of feelings.
- [ ] **P4-3 · Single date format:** `26 Nov 2026` in tables, `26 Nov 2026, 07:02` where time matters, and relative time ("2 hours ago") only in notifications.
- [ ] **P4-4 · Empty states** say what's empty and the one action to fix it, e.g. "No documents expire in the next 30 days."
- [ ] **P4-5 · Demo data:** reseed notifications, chats and reset reasons with realistic content before any demo or review.
- [ ] **P4-6 · Length budgets:**

  | Text | Limit |
  |---|---|
  | Page title | 1–3 words |
  | Page description | 1 line, about 90 characters, or none |
  | Section or card title | 1–4 words |
  | Helper text under a field | 1 sentence, only where the field is not self-explanatory |
  | Button label | 1–3 words, starting with a verb |
  | Empty state | 2 sentences: what's empty, and the one action |
  | Error message | what went wrong + what to do, 2 sentences |
  | Toast | 1 short sentence, past tense ("Document restored.") |
  | Notification | title ≤ 6 words; body ≤ 1 sentence |

- [ ] **P4-7 · No repeated text.**
  - A card description must not restate its title ("My Account / Update your account" → title only).
  - A page title isn't repeated as the first card's title.
  - Each rule is stated once: password rules appear under the password field only, not in the card description too.
  - The login screen keeps one heading and drops the line that repeats it.
  - Edit document: drop helper text from self-explanatory fields (Reference number, Sender, Recipient); keep the useful ones (Expiration date, Replace file).
  - Placeholders don't repeat the label ("Title" field with "Enter title" placeholder → hint or nothing).

### Phase 5 — Verification (each phase closes with this)

- [ ] **P5-1 · Guard scripts** in `tests/` or as a composer script: fail if any Blade file contains `style="`, `<style`, or a hex colour outside `p3.css`, or if "SmartDocs" or "Lightning" appears in `resources/views` or `lang/`.
- [ ] **P5-2 · Screenshot pass:** all 24 screens at 1440 and 375, light and dark, compared with this audit.
- [ ] **P5-3 · Contrast check:** all text ≥ 4.5:1 (AA), including `--ink-500` on `--canvas` and both themes.
- [ ] **P5-4 · Keyboard pass:** visible `:focus-visible` ring (brand, 2px) on every interactive element; the row detail panel and menus are keyboard reachable.
- [ ] **P5-5 · Feature tests** still pass (`php artisan test`).
- [ ] **P5-6 · Crowding and bloat check.** During the screenshot pass, check every screen against P1-8 and P4-6: lines per row, visible actions per row, badges per row, items per summary block, and words per description, helper, button and empty state. List any screen over budget and fix it before closing the phase. Also check 5 sample AI answers against P3-32.

### Suggested order and size

| Phase | Effort | Risk | Depends on |
|---|---|---|---|
| 0 — Bugs and security | ~1 day | Low | nothing |
| 1 — Foundations | 2–3 days | Medium: touches every view's CSS | D-3, D-4, D-5 |
| 2 — Shell and naming | 1–2 days | Medium: navigation and layout | Phase 1, D-1, D-2 |
| 3 — Screens | 4–6 days | Medium | Phases 1–2 |
| 4 — Copy | ~1 day | Low | can run alongside Phase 3 |
| 5 — Verification | ongoing | — | each phase |

Phase 0 is independent and safe to approve on its own. Phases 1 → 2 → 3 must go in order, or the screens will be restyled twice.

---

## Sources

- [Why AI Design Looks Generic (2026) — superdesign.dev](https://superdesign.dev/blog/why-ai-design-looks-generic)
- [avoid-ai-design — funboy322 (GitHub)](https://github.com/funboy322/avoid-ai-design)
- [AI Slop Fonts and Gradients: The Tells That Give Away AI Design — 925studios](https://www.925studios.co/blog/ai-slop-design-tells)
- [AI Slop Web Design: Complete Guide — 925studios](https://www.925studios.co/blog/ai-slop-web-design-guide)
- [AI Slop Design: Why AI-Generated UI Looks Generic — vibecodekit](https://vibecodekit.dev/ai-slop-design)
- [AI Slop in 2026: The State of the AI-Generated Web — Sailop](https://www.sailop.com/blog/ai-slop-2026-state-of-the-ai-generated-web)
- [Hallmark: Fixing Generic AI-Generated UI](https://rohitraj.tech/notes/anti-ai-slop-design-skill-hallmark-guide-2026)
- [Frontend design skills for coding agents — onei.ai](https://onei.ai/blog/frontend-design-skills-for-coding-agents)
- [Designing for information density — UX Collective](https://uxdesign.cc/designing-for-information-density-69775165a18e)
- [How white space killed an enterprise app — UX Collective](https://uxdesign.cc/how-white-space-killed-an-enterprise-app-and-why-data-density-matters-b3afad6a5f2a) (paywalled; not read in full)
- [Dashboard design best practices — Toptal](https://www.toptal.com/designers/ui/dashboard-design-best-practices)
