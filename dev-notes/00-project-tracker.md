# Simple Popup Block Editor — Project Tracker

**Version:** 0.3.1 (pre-release; target first release 1.0.0)
**Last Updated:** 13 July 2026
**Current Phase:** Milestone 11 (Campaign Taxonomy Refactor) — code complete & headless-verified; browser smoke test + M8/M9 outstanding
**Overall Progress:** ~80% — M1–M7 complete; front-end UI (M3 editor + M6/M7 display) pending a combined browser smoke test, which is the real deploy-day risk

> **Deploy-day note (13 July 2026):** the goal today is "enough to let the client
> set up their first popup," not a fully verified 1.0.0. Before that, we are
> **replacing the campaign-counter model with a campaign taxonomy** — see
> **Milestone 11** below, which supersedes the `_hw_popup_campaign_id` counter
> from M2/M3. The single biggest deploy risk remains the **never-run browser
> smoke test** (M3 editor UI + M6/M7 runtime), not the campaign model.

---

## Overview

A lean, self-contained WordPress plugin that shows **campaign popups** authored
in the Gutenberg block editor, with server-side display conditions and a
`localStorage` dismissal that resets when the client starts a new campaign.
**Multiple popups can be active at once**; per request the plugin renders at most
one — the eligible popup with the highest `post_id`.

Hard constraints (the reason it's bespoke): **zero outbound HTTP**, no admin
notices/nags/upsell, cache-safe (no cookies, no query-var variation), front-end
payload in the low single-digit KB loaded only where a popup will show.

- **Slug / text domain:** `simple-popup-block-editor`
- **Namespace:** `Headwall_Popup` · prefixes `hwp_` / `HWP_` · public API `hw_popup_`
- **PHP:** 8.3+ · **WordPress:** 6.0+ · **WooCommerce:** optional (guarded)

See `01-architecture-plan.md` for the full design and `../CLAUDE.md` for coding
conventions. Requirement spec: `HANDOFF.md` in the source repo.

---

## Resolved Decisions (10 July 2026)

All v1 open questions are settled — the build is unblocked.

- [x] **Public display name:** **"Simple Popup Block Editor"** (neutral, matches
  slug, publishable). Author credited Headwall Hosting / Paul Faulkner.
- [x] **v1 trigger set:** **all three** — time delay, exit-intent (desktop; touch
  = no-op), scroll depth.
- [x] **Backdrop-click to dismiss:** **per-popup toggle, default ON** (config flag
  already in the localized data; off ⇒ only X / ESC close).
- [x] **Frequency modes:** **two only** — "Once until dismissed" (default) +
  "Every page load". "Once per session" **not** in v1.
- [x] **Scheduling** (auto start/stop dates): **deferred to v1.1.** "Active" stays
  a simple toggle in v1.
- [x] **`_hw_popup_priority`:** **not in v1.** Highest-`post_id` is the whole
  selection policy; add the meta later only on a real ordering conflict.
- [x] **CPT drafting workflow:** draft the next campaign as a normal draft post,
  flip **Active** on when ready. No special "next campaign" staging UI.

### Campaign model — revised 13 July 2026 (supersedes the `_hw_popup_campaign_id` counter)

The per-popup integer counter + "Start new campaign" button is being replaced by
a **campaign taxonomy**. Rationale: campaigns become first-class *named* entities
rather than an opaque increment — groupable across popups (shared term → cohort),
manageable via WordPress's free taxonomy list-table, and the dismissal-reset falls
out with **no dedicated code** (a different term is simply a different key). See
Milestone 11 for the build.

- [x] **Campaign identity:** a **non-hierarchical `hw_popup_campaign` taxonomy**
  on `hw_popup`; **exactly one** term per popup (server-enforced).
- [x] **Dismissal key component:** the campaign **term `term_id`** (integer),
  keeping `hw_popup_dismissed_<postID>_<termID>` — `popup.js` unchanged (still an
  integer after the last `_`). Immune to renames; only re-pointing to a *different*
  term resets dismissals.
- [x] **Zero terms → default term.** A registered, protected **"Default"** term
  (created on activation) is the fallback; `postID` in the key keeps popups on the
  default term distinct.
- [x] **Two-or-more terms → deterministic trim:** keep the **lowest `term_id`**,
  strip the rest. Applied on save (clean stored data) **and** on read (the
  `get_campaign_term_id()` helper is the single source of truth for the key, so the
  front end is correct even after a dirty REST/quick-edit/import write).
- [x] **Taxonomy visibility:** `public => false`, `publicly_queryable => false`,
  `hierarchical => false`, `show_in_rest => true` — same "never surface a front-end
  URL / sitemap entry" rule the CPT follows.
- [x] **Known behaviour change (was monotonic):** re-pointing a popup back to a
  *previously-used* term leaves prior dismissers suppressed. Accepted — campaigns
  are now human-named, so reusing a term is a deliberate "resume this campaign" act,
  not an accident. **HANDOFF / AC #6 wording** shifts from "increment the campaign
  id" to "assign a new campaign term."

---

## Milestones

### Milestone 1: Scaffold & Bootstrap ✅

**Status:** Complete
**Priority:** High
**Completed:** 10 July 2026

**Goal:** A minimal plugin that activates cleanly under `WP_DEBUG=true` /
`WP_DEBUG_LOG=true` with zero PHP notices, establishing the file layout and the
house hook-wiring pattern (all hooks in `Plugin`).

- [x] Create `simple-popup-block-editor.php` plugin header (`Requires PHP: 8.3`,
  `Requires at least: 6.0`, GPLv2-or-later, author Headwall Hosting / Paul
  Faulkner, text domain `simple-popup-block-editor`)
- [x] Define `HWP_*` constants (`HWP_NAME`, `HWP_VERSION`, `HWP_DIR`, `HWP_URL`,
  `HWP_ASSETS_URL`, `HWP_BUILD_DIR`/`HWP_BUILD_URL`)
- [x] `defined( 'ABSPATH' ) || exit;` at the top of every PHP file
- [x] Create `constants.php` (namespaced; `POST_TYPE`, `OPT_`, `META_`, `DEF_`)
  with the spec literals: CPT `hw_popup`, meta `_hw_popup_active`,
  `_hw_popup_campaign_id`
- [x] Create `functions-private.php` (namespaced helpers: `get_plugin()`;
  component accessors added per milestone)
- [x] Create `functions.php` stub (public non-namespaced `hw_popup_*` API surface)
- [x] Create `includes/class-plugin.php` skeleton with `run()` / `init()` /
  `admin_init()` and lazy `get_*()` accessors
- [x] Global `$hwp_plugin` + `hwp_plugin_run()` bootstrap; `run()` registers the
  `init` / `admin_init` / `admin_menu` handlers
- [x] `register_activation_hook` / `register_deactivation_hook` stubs
  (deactivation leaves data in place)
- [x] `uninstall.php` stub
- [x] `phpcs.xml` (WordPress standards; prefixes `hw_popup`, `hwp`, `HWP`,
  `Headwall_Popup`; exclude `dev-notes/`, `build/`, `node_modules/`, `assets/`)
- [x] `.gitignore` (`node_modules/`, editor cruft) — **keep `build/` committed**
- [x] `load_plugin_textdomain()` (deferred to `init`) + `languages/` directory
- [x] Verify: activates cleanly on WP 7.0.1, phpcs green, outbound-HTTP grep
  empty — **AC #1** (note: `WP_DEBUG` is off on the dev box, so the
  zero-notices-under-debug check is pending a debug-enabled environment)

---

### Milestone 2: Custom Post Type & Meta ✅

**Status:** Complete
**Priority:** High
**Completed:** 10 July 2026

**Goal:** Register the `hw_popup` CPT (block-editable, never publicly viewable)
with all sidebar-panel post meta, plus the admin menu and an Active/Inactive
column on the list table.

> Note: the component class is `Popup_Controller` (`includes/class-popup-controller.php`),
> reached via `get_popup_controller()` — renamed from the working title `Cpt`.

- [x] `includes/class-popup-controller.php`: register `hw_popup` — `public=false`,
  `publicly_queryable=false`, `exclude_from_search=true`, `show_ui=true`,
  `show_in_rest=true`, `supports=['title','editor','custom-fields']`,
  `has_archive=false`, `query_var=false` — verified on WP 7.0.1
- [x] Register post meta with `show_in_rest` (typed schema) + `auth_callback`
  (`edit_post`):
  - `_hw_popup_active` (bool)
  - `_hw_popup_campaign_id` (int, default 1)
  - `_hw_popup_trigger` (enum: delay / exit_intent / scroll) + `_hw_popup_trigger_value` (int)
  - `_hw_popup_include_rules` (array of `{type,…}` rule objects; empty = Entire site)
  - `_hw_popup_exclude_rules` (array of rule objects; default `woo:checkout` + `woo:cart`)
  - `_hw_popup_audience` (`{ auth: any|in|out, roles: [] }`; default Everyone)
  - `_hw_popup_frequency` (enum: once_dismissed / every_load)
  - `_hw_popup_backdrop` (bool, default true)
- [x] Sanitisation callbacks for each meta: int casts, enum whitelists, and
  rule-array validation that whitelists rule `type`s and casts ids/terms to ints
  (reject unknown types) — verified: bogus rules dropped, roles stripped when
  `auth!=in`, trigger falls back to default — see `01-architecture-plan.md` §5
- [x] Register the CPT (and hook wiring) from `Plugin::init()`
- [x] Top-level admin menu "Popups" with a dashicon (via CPT `show_in_menu`)
- [x] List-table Active / Inactive column badge (`manage_hw_popup_posts_columns` +
  `manage_hw_popup_posts_custom_column`)
- [x] Verify the CPT has no front-end URL (`is_post_type_viewable` = false) and is
  excluded from search — **supports AC #4**

---

### Milestone 3: Editor Sidebar Panel ✅

**Status:** Complete (pending a manual editor smoke test — see below)
**Priority:** High
**Completed:** 10 July 2026

**Goal:** A `PluginDocumentSettingPanel` in the block editor for all popup
settings, built with `@wordpress/scripts`, with the compiled output committed.

> Implementation note: split into ES modules under `src/` (`index`, `panel`,
> `store`, `rules`, `pickers`, `audience`, `campaign`, `constants`) rather than a
> single `sidebar-panel.js`. Two panels registered: "Popup" (behaviour) and
> "Display Conditions". PHP enqueue lives in `Popup_Controller::enqueue_editor_assets()`
> (gated to the popup screen), wired on `enqueue_block_editor_assets`.

- [x] `package.json` + `@wordpress/scripts` (`build` / `start` scripts) — build
  step scoped to the sidebar panel only
- [x] `src/` entry: `registerPlugin` + `PluginDocumentSettingPanel` (gated to
  `hw_popup`), fields built data-driven:
  - [x] **Active** toggle (per-popup; multiple may be active)
  - [x] **Campaign ID** display + **"Start new campaign"** button (confirm dialog)
  - [x] **Trigger** select (Time delay / Exit intent / Scroll depth)
  - [x] **Trigger value** number (hidden when trigger = exit intent; label swaps
    seconds/percent)
  - [x] **Show on** radio (Entire site / Specific conditions) — derived from
    whether the include set is empty
  - [x] **Include rules** builder: add/remove rows, per-row `type` selector
    revealing params — `entire_site` · `front_page` · `post_type` · `singular`
    (post-type-scoped search picker) · `taxonomy` (taxonomy + term picker +
    include-children) · `woo` (cart/checkout/account)
  - [x] **Exclude rules** builder (same vocabulary; default seeded `woo:checkout`
    + `woo:cart` via the registered meta default)
  - [x] **Audience** control: Everyone / Logged-out only / Logged-in only, with a
    roles multi-select nested under "Logged-in only" (roles localized from `wp_roles()`)
  - [x] **Frequency** select (Once until dismissed / Every page load)
  - [x] **Backdrop dismiss** toggle (default ON)
- [x] Persist via the registered post meta (REST) — **verified**: full
  `rest_do_request` write of every field + all rule types returns 200 and
  round-trips (singular now preserves `post_type` for picker scope)
- [x] Wire "Start new campaign" to increment `_hw_popup_campaign_id` (applied to
  edited post; user saves to persist)
- [x] `npm run build` → `build/index.js` + `build/index.asset.php` (**committed**;
  deps: wp-components/core-data/data/editor/edit-post/element/html-entities/i18n/plugins)
- [x] Verify bundle validity (`node --check`), hook registration, and role data
- [ ] **PENDING: manual editor smoke test** — open a popup in wp-admin, confirm
  both panels render, all controls work, the rule builders add/search/remove, and
  Save persists (headless REST path is verified; the React UI itself is not)

---

### Milestone 4: Conditions Engine ✅

**Status:** Complete
**Priority:** High
**Completed:** 10 July 2026

**Goal:** Server-side per-popup condition evaluation with a small, data-driven
rule vocabulary and correct WooCommerce guarding.

> Verified headlessly with an 18-assertion `wp eval-file` harness that navigates
> real permalinks (parse_request → query_posts → register_globals) so the queried
> object is set as on a live request. All 18 pass. (CLI can't resolve WooCommerce
> product single URLs — product rewrites aren't registered under `wp eval` — so
> `post_type` is validated with `post`; the evaluator is post-type-agnostic.)

- [x] `includes/class-conditions.php`: `popup_matches( $post_id ): bool` (SESE) =
  `audience_matches()` AND WHERE result
- [x] `audience_matches( $post_id )` (WHO): Everyone / logged-out / logged-in
  (+ optional role check via `wp_get_current_user()->roles`) — verified incl.
  wrong-role rejection
- [x] WHERE: `included = include_empty || any include rule matches`;
  `excluded = any exclude rule matches`; `where_ok = included && ! excluded`
  (exclude wins; empty include = Entire site) — verified with a positive control
- [x] Per-`type` rule evaluators: `entire_site`, `front_page`, `post_type`,
  `singular`, `taxonomy` (singular-has-term incl. children **and** term archive),
  `woo` (cart/checkout/account) — all verified
- [x] Woo evaluators guarded (`function_exists('is_checkout')`/`is_cart()`/
  `is_account_page()` / `class_exists('WooCommerce')`); `woo` rules inert when
  Woo inactive
- [x] Enumerate no-match branches explicitly (comment why "do nothing")
- [x] Document the block-checkout-on-custom-page fallback (`singular` by page ID)
- [x] Verify: taxonomy match on singular + term archive; post_type targeting;
  audience gating; Woo exclusion; and a combined "show on X except Y" case —
  **AC #4** ✓ (18/18 assertions pass)

---

### Milestone 5: Active State & Selection ✅

**Status:** Complete
**Priority:** High
**Completed:** 10 July 2026

**Goal:** Per-post active state (multiple concurrently active) and the
highest-`post_id` selection rule.

> **Scope change:** the planned separate `Campaign` class (a nonce-protected AJAX
> increment) was **dropped as redundant.** M3's sidebar increments
> `_hw_popup_campaign_id` — and toggles `_hw_popup_active` — via the REST meta
> write, which is already `edit_post`-gated. Activation and campaign-increment are
> therefore just meta writes; no separate server action is needed. Selection lives
> in `Active::resolve_for_request()` (not `Frontend`), keeping `Frontend` (M6)
> focused on enqueue/render.

- [x] `includes/class-active.php`: `get_active_popup_ids()` (small meta query for
  published `hw_popup` with `_hw_popup_active = '1'`, highest ID first),
  `is_active($id)` (publish + active) — **no single-active clearing of siblings**
- [x] ~~`class-campaign.php`~~ — dropped (campaign increment is the REST meta write
  from the sidebar; see scope note)
- [x] Selection in `Active::resolve_for_request(): int` — take active IDs
  (highest first), return the first whose `Conditions::popup_matches()` passes,
  else 0 (SESE)
- [x] Documented seam for a future `_hw_popup_priority` tiebreak (order the active
  query by that meta first, then ID) — **not implemented in v1**
- [x] Public API: `hw_popup_get_active_ids()`, `hw_popup_is_active($id)`
- [x] Verify: active/inactive/draft filtering; two active popups where the higher
  ID wins; fall-through to the next eligible popup; correct per-page targeting;
  0 when none eligible — **AC #3 (multi-active)** ✓ (10/10 assertions pass)

---

### Milestone 6: Front-End Rendering & Assets ✅

**Status:** Complete (front-end display pending a browser smoke test)
**Priority:** High
**Completed:** 10 July 2026

**Goal:** Enqueue and print **nothing** unless a popup wins the request; when one
does, print hidden, accessible markup in `wp_footer` with a small localized
config.

> Verified headlessly with a 19-assertion `wp eval-file` harness. Selection,
> enqueue, typed config, ARIA markup, and block rendering all confirmed; the
> excluded-context skip and unresolved-render guards confirmed for AC #7.

- [x] `includes/class-frontend.php`: `maybe_enqueue()` on `wp_enqueue_scripts` and
  `render()` on `wp_footer`, both registered in `Plugin::init()` (render bails on
  a `resolved_id` of 0, keeping hook registration central)
- [x] Bail-early gates (`should_skip_request()`): `is_admin()`, REST, cron, feeds,
  robots, trackbacks, favicon — before any condition work
- [x] Resolve winning popup (`Active::resolve_for_request()`); if none, enqueue +
  print nothing — **AC #7** ✓
- [x] Enqueue `assets/popup.css` + `assets/popup.js` only when a popup wins
- [x] `wp_footer` render: hidden container, body via the `the_content` pipeline,
  real `<button>` close, `role="dialog"`, `aria-modal="true"`, labelled by title
- [x] Localize config (post id, campaign id, trigger, value, frequency, backdrop)
  — integer/bool casts + `wp_json_encode` via `wp_add_inline_script`
- [x] Verify no cookies set — **AC #13** ✓ (grep clean); identical HTML regardless
  of dismissal (dismissal is client-side only)
- [x] Verify faithful block rendering — **AC #2** ✓ (block body renders via
  `apply_filters('the_content')`); GenerateBlocks body pending the browser test

---

### Milestone 7: Front-End Behaviour (popup.js + popup.css) ✅

**Status:** Complete (runtime behaviour pending a browser smoke test)
**Priority:** High
**Completed:** 10 July 2026

**Goal:** Hand-written vanilla JS (no jQuery) implementing triggers, dismissal,
and full keyboard a11y; minimal CSS.

> Code-complete and `node --check`-clean. Interactive behaviour (triggers firing,
> focus trap, dismissal persistence) is inherently browser-only and is folded into
> the combined smoke test below.

- [x] Read localized config; parse ids as integers
- [x] `localStorage` dismissal: check `hw_popup_dismissed_<postID>_<campaignID>`;
  guarded (private mode) → **show** the popup, never throw (explicit branch) —
  **AC #11**
- [x] Trigger: **time delay** (N seconds)
- [x] Trigger: **exit intent** desktop (`mouseout` toward top); **touch → no-op**
  (explicit empty branch + comment)
- [x] Trigger: **scroll depth** (past N%)
- [x] Show/hide; set dismissal key on close-button / ESC / backdrop-click
- [x] Focus trap while open; restore focus to trigger on close; **ESC closes** —
  **AC #10**
- [x] `frequency`: once-until-dismissed vs every-page-load
- [x] `popup.css`: container/overlay/close only; respects `prefers-reduced-motion`;
  hidden via `[hidden]` (no layout shift / no flash)
- [ ] **PENDING (browser):** dismissal persists across reloads/pages (**AC #5**);
  "Start new campaign" makes a dismissed visitor see it again (**AC #6**); triggers
  fire; focus trap + ESC work

---

### Milestone 8: Uninstall & Data Hygiene 📋

**Status:** Not Started
**Priority:** Medium
**Target:** first

**Goal:** Clean uninstall that removes plugin meta, and (only on an explicit
opt-in) the popup posts; deactivation preserves everything.

- [ ] `uninstall.php`: `defined('WP_UNINSTALL_PLUGIN') || exit;`
- [ ] Remove `_hw_popup_active`, `_hw_popup_campaign_id`, and sidebar-panel meta
- [ ] "Remove all data on uninstall" opt-in setting → also delete `hw_popup` posts
- [ ] Confirm deactivation leaves all data in place
- [ ] Verify no orphaned options/meta after uninstall

---

### Milestone 9: Compliance, A11y & Acceptance Verification 📋

**Status:** Not Started
**Priority:** High
**Target:** first

**Goal:** Prove the plugin meets every acceptance criterion and the hard "leak-
free" rules before release.

- [ ] `phpcs` clean (run `phpcbf` first) — zero violations
- [ ] Grep the finished plugin for `wp_remote_`, `curl_`, `fsockopen`,
  `file_get_contents\s*(\s*['"]https?://` → **empty** — **AC #8**
- [ ] Audit: no global admin notices, dashboard widgets, or upsell UI — **AC #9**
- [ ] Direct HTTP access to each PHP file returns no output — **AC #12**
- [ ] Keyboard/ARIA pass: ESC closes, focus trapped + restored, correct roles —
  **AC #10**
- [ ] Cache-safety pass: no cookies, no query-var variation, identical HTML —
  **AC #13**
- [ ] Full run through all 13 acceptance criteria on `devx.headwall.tech`
- [ ] `readme.txt` (WP.org format) + `LICENSE` (GPLv2-or-later)
- [ ] Bump version to 1.0.0

---

### Milestone 11: Campaign Taxonomy Refactor ✅

**Status:** Code complete & headless-verified (14/14) — browser smoke test outstanding
**Priority:** High (ahead of the client deploy)
**Completed:** 13 July 2026 (shipped in 0.3.0; uninstall cleanup folds into M8)

**Goal:** Replace the per-popup `_hw_popup_campaign_id` integer counter and the
"Start new campaign" button with a **campaign taxonomy** (see the revised
"Campaign model" decisions above). Full scope: model + server enforcement +
rebuilt sidebar control. `popup.js` is untouched (the key's last segment stays an
integer term id).

**Constants (`constants.php`)**
- [x] Add `TAXONOMY = 'hw_popup_campaign'` and default-term constants
  (`DEF_CAMPAIGN_TERM_SLUG = 'default'`, `DEF_CAMPAIGN_TERM_NAME = 'Default'`)
- [x] Deprecate `META_CAMPAIGN_ID` / `DEF_CAMPAIGN_ID` — remove once nothing reads
  them (front-end + sidebar cut over first)

**Model & enforcement (resurrect `includes/class-campaign.php`, dropped in M5)**
- [x] `register_taxonomy()` — `hw_popup_campaign` on `hw_popup`, non-hierarchical,
  `public=false`, `publicly_queryable=false`, `show_in_rest=true`,
  `show_admin_column=true`; registered from `Plugin::init()`
- [x] `ensure_default_term()` — create the "Default" term if absent; called on the
  activation hook (and defensively on read)
- [x] `normalize_terms( $post_id )` — trim to a single term (lowest `term_id`
  survives); zero → assign Default. Wired server-side on save so REST / quick-edit /
  bulk-edit / import writes can't leave a popup multi-termed
- [x] `get_campaign_term_id( $post_id ): int` — SESE single-source-of-truth for the
  key: return the one term, normalizing on read (many → lowest id; none → Default)
- [x] Wire the save-time normalization + taxonomy registration in `Plugin` (house
  rule: all `add_action`/`add_filter` live in `Plugin::run()/init()/admin_init()`)

**Front end (`class-frontend.php`)**
- [x] `build_config()`: source `campaignId` from `Campaign::get_campaign_term_id()`
  instead of `META_CAMPAIGN_ID` — the only front-end change; `popup.js` unchanged
- [x] Verify the localized `campaignId` is still an integer cast

**Editor sidebar (`src/` → rebuild `build/`)**
- [x] Replace `src/campaign.js` (Campaign ID display + "Start new campaign" button)
  with a **single-select campaign-term control** — pick an existing term or create a
  new one; bind to the taxonomy via core-data (`getEntityRecords`/`saveEntityRecord`
  for `taxonomy`, or the post's term selection), enforcing one selection
- [x] Remove the `_hw_popup_campaign_id` field usage from the panel/store
- [x] `npm run build` → commit `build/` (chmod +x node_modules bins first — see
  isp-tick host quirk memory)

**Uninstall (`uninstall.php`, folds into M8)**
- [ ] Remove `hw_popup_campaign` term relationships + the terms themselves on the
  "remove all data" path; leave them in place on a plain deactivation
- [ ] Clean up any orphaned `_hw_popup_campaign_id` post meta from pre-refactor data

**Verify**
- [x] Headless (`wp eval-file`, Paul's style): a fresh popup gets the Default term;
  assigning two terms normalizes to one (lowest id); `get_campaign_term_id()` and
  the localized `campaignId` agree; re-pointing to a new term changes the key
- [ ] Browser: dismiss under term A, re-point to term B, confirm the popup shows
  again (the taxonomy equivalent of **AC #6**) — folds into the M3/M6/M7 smoke test
- [ ] Migration: greenfield at the client (first deploy, no existing popups) — **no
  data migration needed**; the devx demo popup (14613) just picks up Default on its
  next normalize

---

### Milestone 10: Post-v1 Backlog 📋

**Status:** Not Started
**Priority:** Low
**Target:** v1.1+

Deferred by design — build only if a real need appears.

- [ ] `_hw_popup_priority` post meta to override the highest-`post_id` selection
  (sort priority desc, then post_id desc)
- [ ] Scheduling: auto start/stop by date window (turns "active" from a toggle
  into a date-gated state)
- [ ] "Once per session" frequency mode
- [ ] Optional client-owned GitHub release workflow (tag → build release zip
  excluding `dev-notes/`, `.github/`, `phpcs.xml`, `src/`, `node_modules/`)

---

## Technical Debt

_None yet — greenfield._ Track anything deferred during build here (e.g. shortcuts
taken under time pressure, `phpcs` ignores, missing translation `.pot`).

---

## Notes for Development

- **All `add_action`/`add_filter` live in `Plugin::run()` / `init()` /
  `admin_init()`** — components expose handler methods only.
- **SESE**: one `return` per function via a `$result` var; early `return` only as
  a security/perf gate. **Enumerate every no-op branch** with a why-comment.
- **Data-driven output** over heredoc for sidebar fields and admin markup.
- Use constants from `constants.php` — never hardcode option/meta/CPT/magic values.
- Persistent identifiers are spec literals — do not rename: CPT `hw_popup`, meta
  `_hw_popup_active` / `_hw_popup_campaign_id`, localStorage
  `hw_popup_dismissed_<postID>_<campaignID>`.
- At most **one** popup renders per request (highest-`post_id` eligible).
- Keep `build/` committed; the front-end JS/CSS need no build step.
- No `declare(strict_types=1)` (WP/WC interop).
