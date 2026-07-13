# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

A small, self-contained WordPress plugin that shows **campaign popups**,
authored in the Gutenberg block editor, with server-side display conditions and
a dismissal that persists (via `localStorage`) until the client starts a new
campaign. Multiple popups can be active at once — each carries its own
conditions, and per request the plugin renders **at most one** (the eligible
popup with the highest `post_id`). It is deliberately lean: no build framework on
the front end, **zero outbound HTTP**, no admin notices, no telemetry, no upsell.

The full requirement spec is at `HANDOFF.md` in the source repo
(`/home/pfaulkner/Projects/hosting/headwall-popup/HANDOFF.md`). Read it before
making non-trivial changes — it defines the acceptance criteria this build is
measured against.

- **Plugin slug / text domain:** `simple-popup-block-editor`
- **PHP namespace:** `Headwall_Popup`
- **PHP:** 8.3+ (matches WordPress core's recommended requirement — modern
  syntax is fine; but do NOT use `declare(strict_types=1)`, it breaks
  WordPress/WooCommerce interop)
- **WordPress:** 6.0+ (block editor / `registerPlugin` era)
- **WooCommerce:** optional. Every Woo check must guard for Woo being active.
- **No build system on the front end** — `assets/popup.js` and `assets/popup.css`
  are hand-written vanilla. The **only** build step is the editor sidebar panel
  (`@wordpress/scripts` compiles `src/` → `build/`); keep `build/` committed so
  installing the plugin never requires a Node toolchain.

## Why this plugin exists

Bespoke because off-the-shelf (Hustle, Popup Maker) ships hundreds of KB of
framework, phones home, and carries upsell/telemetry surface for what is a
single-campaign message popup. The whole point is: **less code, zero network
footprint, cache-safe, and a dismissal model that resets cleanly on a new
campaign** — see the "Campaign ID" section below, which is the reason bespoke
wins.

## Naming & Prefixes

Persistent identifiers are **spec-mandated literals** — do not rename them, they
are baked into the acceptance-criteria grep tests and any installed site's data:

| Thing | Value |
|---|---|
| CPT | `hw_popup` |
| Active-state meta (per post) | `_hw_popup_active` |
| Campaign taxonomy (one term per popup) | `hw_popup_campaign` |
| Campaign ID meta *(deprecated — replaced by the taxonomy)* | `_hw_popup_campaign_id` |
| Include rules meta | `_hw_popup_include_rules` |
| Exclude rules meta | `_hw_popup_exclude_rules` |
| Audience meta | `_hw_popup_audience` |
| localStorage dismissal key | `hw_popup_dismissed_<postID>_<campaignTermID>` |

Code-side prefixes:

- **PHP namespace:** `Headwall_Popup` (all class/helper code lives under it — no
  per-class name prefix needed).
- **Global bootstrap functions** (main file, `uninstall.php`): `hwp_` prefix
  (e.g. `hwp_plugin_run()`, `hwp_deactivate()`).
- **Global constants** (main file): `HWP_` prefix (`HWP_DIR`, `HWP_URL`,
  `HWP_VERSION`, `HWP_NAME`).
- **Namespaced constants** (`constants.php`): no prefix; use category prefixes
  `OPT_`, `META_`, `DEF_` (their *values* are the `hw_popup_*` literals above).
- **Public third-party API functions** (`functions.php`, non-namespaced):
  `hw_popup_` prefix.
- Text domain: `simple-popup-block-editor`.

## Commands

```bash
phpcs                   # Check WordPress coding standards compliance
phpcbf                  # Auto-fix coding standards violations
phpcs includes/         # Check a specific directory

npm run build           # Compile src/sidebar-panel.js → build/ (@wordpress/scripts)
npm run start           # Watch-mode build while developing the sidebar panel
```

Always run `phpcs` before committing. Config lives in `phpcs.xml` (WordPress
standards; registered prefixes: `hw_popup`, `hwp`, `HWP`, `Headwall_Popup`).

## Architecture

```
simple-popup-block-editor/
  simple-popup-block-editor.php   # plugin header, constants, requires, bootstrap
  constants.php                   # namespaced constants (OPT_/META_/DEF_)
  functions-private.php           # namespaced plugin-scope helpers (get_plugin(), ...)
  functions.php                   # OPTIONAL public non-namespaced API for 3rd parties
  includes/
    class-plugin.php              # orchestrator — ALL hooks registered here
    class-cpt.php                 # register hw_popup CPT + post meta
    class-active.php              # single-active pointer + activate/deactivate
    class-conditions.php          # evaluate include/exclude rules, Woo checkout/cart
    class-frontend.php            # enqueue + wp_footer render + localize config
    class-campaign.php            # hw_popup_campaign taxonomy + one-term-per-popup enforcement
  src/
    sidebar-panel.js              # editor PluginDocumentSettingPanel (compiled → build/)
  build/                          # COMMITTED compiled editor asset + asset.php
  assets/
    popup.js                      # vanilla front-end (trigger + dismissal + a11y)
    popup.css                     # minimal container/overlay styling (< ~5 KB)
  uninstall.php
  readme.txt                      # WP.org-format readme
  LICENSE                         # GPLv2-or-later
  dev-notes/                      # project tracker & pattern notes (not shipped)
```

### Entry point & bootstrap

`simple-popup-block-editor.php` defines the `HWP_*` constants, `require_once`s
`constants.php`, `functions-private.php`, `functions.php`, then the `includes/`
class files, registers the activation/deactivation hooks, and creates the global
`$hwp_plugin` instance via `hwp_plugin_run()`, which calls `Plugin::run()`.

### Hook registration — the house rule

**Register the vast majority of `add_action()` / `add_filter()` calls in the
`Plugin` class**, in one of three methods (mirrors the Bullfix ERP template):

- `run()` — called from the bootstrap before WP has initialised. Registers the
  `init` / `admin_init` / `admin_menu` handlers and any early always-on hooks.
- `init()` — the `init` action handler. Registers the CPT and its post meta
  (via `Cpt`), and any front-end hooks that must wait for `init`.
- `admin_init()` — the `admin_init` action handler. Admin-only wiring.

Do **not** scatter `add_action`/`add_filter` across the codebase. Component
classes (`Cpt`, `Active`, `Conditions`, `Frontend`, `Campaign`) expose the
*handler methods*; `Plugin` owns the *wiring*. Components are lazily
instantiated behind `get_*()` accessors on `Plugin`, and reached from helpers in
`functions-private.php` (`get_plugin()`, `get_active()`, etc.) via the global
`$hwp_plugin`.

### Component responsibilities

- **`Cpt`** — registers `hw_popup` with `public => false`,
  `publicly_queryable => false`, `exclude_from_search => true`, `show_ui => true`,
  `show_in_rest => true`, `supports => ['title','editor','custom-fields']`.
  The popup must **never** render as a standalone front-end page. Registers post
  meta (`show_in_rest` + `auth_callback` gating `edit_post`) for the sidebar-panel
  fields. (The campaign is a taxonomy term, not meta — see `Campaign` below.)
- **`Active`** — per-post active state (**multiple popups may be active at
  once**), stored in the `_hw_popup_active` post meta. No single-active
  enforcement, no clearing of siblings — activating B leaves A active too.
  Provides `get_active_popup_ids()` (one small `WP_Query`/`get_posts` meta query
  for published `hw_popup` posts flagged active), `is_active( $id )`, and the
  toggle setter. Also drives the admin indicator (list-table Active/Inactive
  column badge + editor sidebar state). The toggle is nonce-protected and
  capability-gated. If no popup is active, the front end enqueues **nothing**.
- **`Conditions`** — `popup_matches( $post_id )` evaluates one popup **server-
  side** against the current request. Two orthogonal dimensions AND'd together:
  **WHO** (audience — auth state + optional role restriction) and **WHERE** (an
  Include rule set + an Exclude rule set; rules OR within a set, **exclude beats
  include**, empty include = Entire site). Lean data-driven rule vocabulary only:
  `entire_site`, `front_page`, `post_type`, `singular` (specific IDs), `taxonomy`
  (term + children, singular or term archive), `woo` (cart/checkout/account). No
  mode switch, no nested condition groups. Every Woo check is guarded
  (`function_exists()` / `class_exists('WooCommerce')`). Full design in
  `dev-notes/01-architecture-plan.md` §5 — read it before touching conditions.
- **`Frontend`** — on `wp_enqueue_scripts`: bail early for admin/REST/feeds/etc.,
  then **resolve the popup for this request** — take the active popup ids, keep
  those whose `Conditions::popup_matches()` passes, and select the eligible popup
  with the **highest `post_id`** (see selection rule below). **Only if a popup
  wins** enqueue the small JS+CSS and print its hidden markup in `wp_footer`. On
  any non-matching/excluded page, or when nothing wins: enqueue and print
  nothing. Renders the body via `do_blocks()` + a `the_content` filter pass.
  Localizes a small config object (post id, campaign term id, trigger, trigger
  value, frequency, backdrop flag) with integer casts and `wp_json_encode`.
- **`Campaign`** — registers the non-public `hw_popup_campaign` taxonomy and
  enforces **exactly one** campaign term per popup (server-side, on save and on any
  term change): zero terms → a seeded **Default** term; two or more → the lowest
  `term_id`. `get_campaign_term_id()` is the single source of truth for the
  dismissal key (normalises on read too). No custom endpoint — the sidebar assigns
  the term over REST, already `edit_post`-gated.

### Multiple active popups & the selection rule

Several popups can be active simultaneously, each with independent conditions
(e.g. one on the front page for logged-out visitors, another on the WooCommerce
My Account pages for logged-in visitors). Per request:

1. `Active::get_active_popup_ids()` — the active, published `hw_popup` posts.
2. Keep those whose `Conditions::popup_matches()` passes for this request.
3. From the eligible set, render the **one with the highest `post_id`**. Ties
   don't occur (post ids are unique); the newest-authored active popup wins.
4. If the eligible set is empty, render nothing.

The highest-`post_id` tiebreak is intentionally the *whole* selection policy for
v1 — do not build a targeting/weighting engine. A `_hw_popup_priority` post-meta
override (sort by priority desc, then `post_id` desc) is the documented,
deferred escape hatch **only if** clients hit a real ordering conflict.

### Campaign & dismissal model (the important bit)

This is why the plugin is bespoke — implement it precisely:

- Each popup belongs to **exactly one campaign**, a term in the non-public
  `hw_popup_campaign` taxonomy (server-enforced; zero terms fall back to a seeded
  **Default** term). `Campaign::get_campaign_term_id()` is the single source of
  truth.
- The front end stores dismissal in `localStorage` under
  `hw_popup_dismissed_<postID>_<campaignTermID>` — the final segment is the
  campaign term's `term_id` (still an integer). On load, if the key is present the
  popup does not show.
- **Pointing a popup at a different campaign resets dismissals.** Because the key
  embeds the term id, every previously-dismissed visitor now has a stale key and
  sees the popup fresh — no server-side per-visitor state, no dedicated action
  (a different term is simply a different key). *(This replaces the pre-0.3.0
  integer counter + "Start new campaign" button; the localStorage key format is
  unchanged, so `assets/popup.js` did not change.)*
- **Use `localStorage`, never a cookie.** A cookie would vary the request and
  break full-page caching across the estate. Guard for `localStorage` being
  unavailable (private mode) — degrade to *showing* the popup, don't throw.

### Triggers (v1)

Time delay (default, N seconds), Exit intent (desktop `mouseout` toward top of
viewport — **no-op on touch**, enumerate that branch explicitly), Scroll depth
(past N% of document).

## Key Conventions (Paul's PHP style — apply throughout)

- **Single entry, single exit (SESE).** Prefer one `return` at the bottom using
  a `$result` variable. Early `return` is acceptable **only** as a security or
  performance short-circuit gate (e.g. capability/nonce failure, or bailing the
  enqueue path for admin/REST before doing condition work).
- **Enumerate every branch.** Where a meaningful condition leads to "do nothing"
  — exit-intent on touch, `localStorage` unavailable, no active popup — write the
  empty branch with a short comment saying *why* no action is taken. Implicit
  no-ops make later readers wonder if a case was forgotten.
- **Data-driven output over heredoc.** Build sidebar fields and admin/markup
  output from arrays + small render helpers, not large heredoc blocks.
- **Hooks in `Plugin`.** Register `add_action`/`add_filter` in
  `Plugin::run()`/`init()`/`admin_init()`; implement handlers in the component
  classes. Public (non-namespaced) helpers for third parties go in
  `functions.php`; namespaced plugin-scope helpers go in `functions-private.php`.
- **Use constants from `constants.php`** — never hardcode an option name, meta
  key, CPT slug, or magic value.
- WordPress Coding Standards otherwise: tabs for indentation; every PHP file
  starts with `defined( 'ABSPATH' ) || exit;`.

## Non-negotiable constraints (from the spec)

- **Zero outbound HTTP, ever.** No `wp_remote_*`, `curl_*`, `fsockopen`,
  `file_get_contents('http…')`, or third-party asset loads anywhere. A grep of
  the finished plugin for these must return empty. No telemetry, no "check for
  news", no version pings beyond WP's own update mechanism.
- **No admin notices / nags / dashboard widgets / upsell.** The plugin adds
  nothing to the global admin notice area.
- **Cache-safe.** No cookies set, no query-var variation, no per-request server
  state. Identical HTML served to dismissed and non-dismissed visitors. Do not
  move dismissal server-side to "optimise".
- **Performance.** Nothing enqueued where no popup will show. Front-end JS+CSS
  in the low single-digit KB. Condition evaluation is cheap: one small meta query
  for the active popups (typically 0–2), then a handful of conditional-tag checks
  per candidate and a max-by-`post_id` selection. No other DB work.
- **Accessibility.** Focus moves into the popup on open and is **trapped**;
  returns to the trigger on close. **ESC closes.** Close is a real `<button>`
  with an accessible label. `role="dialog"`, `aria-modal="true"`, labelled by the
  popup title. Respect `prefers-reduced-motion`. No layout shift / no flash —
  container ships `display:none` and JS reveals it only after trigger + dismissal
  checks pass.
- **Security.** `show_in_rest` post meta uses an `auth_callback` requiring
  `edit_post`. Activate/deactivate/"start new campaign" are nonce-protected and
  capability-gated (`edit_posts` / `manage_options` as appropriate). Config
  values localized to the front end are cast/escaped (`wp_json_encode`, integer
  casts on IDs). The popup *body* is rendered through the normal block/content
  pipeline (authored by a trusted editor).
- **Uninstall.** `uninstall.php` removes the plugin's post meta
  (`_hw_popup_active`, the sidebar-panel meta, and any leftover
  `_hw_popup_campaign_id` from pre-0.3.0 posts) and — only if an explicit "remove
  all data" setting is ticked — the popup posts, the `hw_popup_campaign` terms, and
  their relationships. Deactivation leaves data in place.

## Gotchas

- **Woo detection must guard first.** `is_checkout()`/`is_cart()` don't exist on
  non-Woo sites and will fatal — wrap in `function_exists()`. They cover both
  classic shortcode and standard block Woo pages; if a site puts the checkout
  *block* on a custom page, the exclude-by-page-ID rule is the documented
  fallback.
- **Never let the CPT render publicly.** `public => false` gives it no front-end
  URL. Double-check no theme/SEO plugin resurfaces it in sitemaps/search.
- **Render the body with `do_blocks()` + a `the_content` pass** so embeds,
  shortcodes, and dynamic blocks resolve as in a normal post. Test with a
  GenerateBlocks-built body (the house builder).
- **Editor sidebar build output stays committed** so the dev repo installs
  without Node. The front-end JS needs no build.
- **Bail early in the enqueue path** for `is_admin()`, REST, feeds, favicons, and
  no-active-popup — before doing any condition work.

## Resolved v1 decisions (10 July 2026)

All settled; see `dev-notes/` for rationale. The build follows these:

- **Display name:** "Simple Popup Block Editor" (slug unchanged); author Headwall
  Hosting / Paul Faulkner.
- **Triggers:** ship all three — time delay, exit-intent (desktop; touch no-op),
  scroll depth.
- **Backdrop-click dismiss:** per-popup toggle, **default ON** (`backdrop` config
  flag); off ⇒ only X / ESC close.
- **Frequency:** two modes only — "Once until dismissed" (default) + "Every page
  load". No "once per session" in v1.
- **Deferred to later:** scheduling / auto start-stop dates (v1.1);
  `_hw_popup_priority` selection override (only on a real ordering conflict).
- **Drafting workflow:** draft the next campaign as a normal draft, flip Active
  when ready — no dedicated staging UI.

## Reference files

- `HANDOFF.md` (source repo) — the authoritative requirement spec & acceptance
  criteria.
- `dev-notes/00-project-tracker.md` — milestones, TODOs, technical debt.

## Commit messages

```
type: brief description

- Detail 1
- Detail 2
```

Types: `feat:` `fix:` `refactor:` `chore:` `docs:` `style:` `test:`
