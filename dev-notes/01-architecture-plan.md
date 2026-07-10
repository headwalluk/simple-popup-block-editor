# Architecture & Build Plan

**Plugin:** Simple Popup Block Editor (`simple-popup-block-editor`)
**Namespace:** `Headwall_Popup`
**Status:** Pre-build — design agreed, nothing implemented yet
**Last Updated:** 10 July 2026

This is the design/analysis companion to `00-project-tracker.md` (which holds the
milestone checklists) and `../CLAUDE.md` (which holds the coding conventions).
The authoritative requirement spec is `HANDOFF.md` in the source repo
(`/home/pfaulkner/Projects/hosting/headwall-popup/HANDOFF.md`). Where this doc
and the spec disagree, **this doc wins** — it records the two deliberate
departures from the spec agreed on 10 July 2026 (see "Departures from the spec").

---

## 1. What we're building

A lean WordPress plugin that shows campaign popups authored in the Gutenberg
block editor. Each popup is a `hw_popup` custom post; its post content *is* the
popup body. Display conditions are evaluated **server-side**; the front end ships
a few KB of vanilla JS/CSS and **only** on pages where a popup will actually
show. Dismissal lives in `localStorage`, keyed by post + campaign id, so a
"Start new campaign" click makes every visitor see the popup again with zero
server-side per-visitor state.

Hard rules (unchanged from the spec, and the reason we're building bespoke rather
than using Popup Maker / Hustle):

- **Zero outbound HTTP, ever.** No `wp_remote_*`, `curl_*`, `fsockopen`, remote
  `file_get_contents`, or third-party asset loads. A grep of the finished plugin
  must come back empty.
- **No admin notices / nags / dashboard widgets / upsell.**
- **Cache-safe.** No cookies, no query-var variation, no per-request server
  state. Identical HTML to dismissed and non-dismissed visitors.

---

## 2. Departures from the spec (agreed 10 July 2026)

The spec was drafted for a **single site-wide** popup on **PHP 7.4+**. Two
changes were agreed with Paul:

### 2.1 PHP baseline → 8.3+

Minimum PHP is now **8.3+**, matching WordPress core's recommended requirement
(the spec's 7.4 / "no 8.x-only syntax" line is superseded). Modern syntax is
fine. House rule retained: **no `declare(strict_types=1)`** — it breaks
WordPress/WooCommerce interop. Plugin header: `Requires PHP: 8.3`.

### 2.2 Single-active → multiple concurrent active popups

This is the material architectural change. The spec modelled a single live popup
via a `hw_popup_active_id` **option pointer**, with activating B clearing A.
**We are replacing that with multiple concurrently-active popups.**

Motivating example: one popup targets the front page for logged-out visitors;
another targets the WooCommerce My Account pages for logged-in visitors. Both are
active; each has its own conditions.

**Model:**

- Active state is **per-post**, stored in `_hw_popup_active` post meta
  (`'1'`/absent). There is no single-active enforcement and no `hw_popup_active_id`
  option — activating one popup never deactivates another.
- The spec's warning against per-post active meta ("could drift") applied *only*
  to single-active enforcement, where two sources of truth could disagree. With
  multiple-active there is exactly one source of truth per post, so the drift
  concern doesn't apply.

**Per-request selection rule:**

1. Query the active, published `hw_popup` posts (`_hw_popup_active = '1'`).
2. Keep those whose include/exclude conditions match this request.
3. Render the **one eligible popup with the highest `post_id`**. Post ids are
   unique, so there is never a tie; effectively the newest-authored eligible
   popup wins.
4. If nothing is eligible, render nothing.

At most **one** popup renders per request — so the front-end footprint and a11y
model are unchanged from the single-popup design.

**Deferred escape hatch:** if a client ever hits a real ordering conflict, add a
`_hw_popup_priority` integer post meta and sort by *priority desc, then post_id
desc*. Not built in v1 — the highest-`post_id` rule is the entire v1 selection
policy. Resist building a targeting/weighting engine (that's the Popup Maker path
we're avoiding).

---

## 3. File layout

```
simple-popup-block-editor/
  simple-popup-block-editor.php   # plugin header, HWP_* constants, requires, bootstrap
  constants.php                   # namespaced constants (OPT_/META_/DEF_/…)
  functions-private.php           # namespaced plugin-scope helpers (get_plugin(), get_active()…)
  functions.php                   # OPTIONAL public non-namespaced API (hw_popup_* prefix)
  includes/
    class-plugin.php              # orchestrator — ALL add_action/add_filter live here
    class-cpt.php                 # register hw_popup CPT + post meta, list-table column
    class-active.php              # per-post active state + query active popups
    class-conditions.php          # popup_matches() include/exclude + Woo guards
    class-campaign.php            # campaign-id increment ("Start new campaign")
    class-frontend.php            # resolve → enqueue → wp_footer render → localize
  src/
    sidebar-panel.js              # editor PluginDocumentSettingPanel (compiled → build/)
  build/                          # COMMITTED compiled editor asset + *.asset.php
  assets/
    popup.js                      # vanilla front-end (trigger + dismissal + a11y)
    popup.css                     # minimal container/overlay styling (< ~5 KB)
  uninstall.php
  readme.txt                      # WP.org-format readme
  LICENSE                         # GPLv2-or-later
  package.json                    # @wordpress/scripts build for the sidebar panel only
  phpcs.xml
  dev-notes/                      # this plan + tracker (not shipped)
```

Names are guidance; internal consistency matters more than matching exactly.

---

## 4. Component responsibilities

Hook wiring follows the house rule: **all `add_action`/`add_filter` are
registered in `Plugin` (`run()` / `init()` / `admin_init()`)**; component classes
expose only handler methods. Components are lazily built behind `Plugin::get_*()`
accessors and reached via `functions-private.php` helpers over the global
`$hwp_plugin`.

| Class | Responsibility |
|---|---|
| `Plugin` | Orchestrator. Registers every hook. Owns lazy component accessors, activation/deactivation, admin menu. |
| `Popup_Controller` | Registers `hw_popup` (`public=false`, `publicly_queryable=false`, `exclude_from_search=true`, `show_ui=true`, `show_in_rest=true`, `supports=['title','editor','custom-fields']`). Registers post meta with `show_in_rest` + `auth_callback` (`edit_post`). List-table Active/Inactive column. Enqueues the editor sidebar panel. (Working title in early drafts: `Cpt`.) |
| `Active` | `get_active_popup_ids()` (meta query, highest ID first), `is_active($id)`, and `resolve_for_request()` (selection). Per-post `_hw_popup_active`; multiple may be active. |
| `Conditions` | `popup_matches($post_id)` — AND of WHO (audience: auth + roles) and WHERE (include/exclude rule sets). Woo-guarded. Exclude wins. See §5. |
| `Frontend` | `wp_enqueue_scripts`: bail-early gates → `Active::resolve_for_request()` → enqueue + `wp_footer` render only if one wins → localize config. |

> **No `Campaign` class.** The originally-planned nonce-protected AJAX increment
> was dropped as redundant: the editor sidebar increments `_hw_popup_campaign_id`
> (and toggles `_hw_popup_active`) via the REST meta write, already `edit_post`-gated.

### 4.1 Selection lives where?

- `Active` owns *which popups are active* (the query) **and** the selection.
- `Conditions` owns *does one popup match this request*.
- `Active::resolve_for_request(): int` composes them: walk active IDs (highest
  first), return the first whose `Conditions::popup_matches()` passes, else `0`.
  Single entry / single exit. `Frontend` just calls it.

---

## 5. Display conditions (design agreed 10 July 2026)

The condition system is the most load-bearing part of the plugin and the place
where Popup Maker-style bloat creeps in. It's split into **two orthogonal
dimensions**, combined with AND:

> **show if ( the page matches — WHERE ) AND ( the visitor matches — WHO )**

Keeping WHERE and WHO in separate controls (rather than one mixed rule list) is
the elegance decision: it avoids per-rule "is this AND or OR?" ambiguity.

### 5.1 WHERE — page targeting: Include + Exclude rule sets

Two rule sets, **not** a top-level mode switch. Rules **OR** within a set (each
rule *widens* that set); **exclude always beats include**:

```
included = include_is_empty OR any( rule matches for rule in include_rules )
excluded = any( rule matches for rule in exclude_rules )
where_ok = included AND NOT excluded          # exclude wins
```

An empty include set means "Entire site" (the spec's "Show on: Entire site"
radio is just the UI affordance for include-is-empty). This pair subsumes both of
the phrasings originally floated, and one they didn't cover:

| Intent | Include | Exclude |
|---|---|---|
| Only show on the blog category | `taxonomy: blog` | — |
| Show everywhere except checkout | *(empty = Entire site)* | `woo: checkout` |
| Show on blog posts, except post 42 | `taxonomy: blog` | `singular: 42` |

### 5.2 WHERE — the rule vocabulary (lean set; data-driven)

Each rule is a small `{ type, …params }` object. Adding a type later = one
evaluator branch + one sidebar control. No nesting, no condition-group tree.

| `type` | Params | Matches when… |
|---|---|---|
| `entire_site` | — | always (include default) |
| `front_page` | — | `is_front_page()` |
| `post_type` | `post_type` | current singular is of that post type |
| `singular` | `ids[]` | current singular's ID is in the list (posts/pages/products) |
| `taxonomy` | `taxonomy`, `terms[]`, `include_children` | current **singular** has a listed term (optionally via children) **OR** current page is that **term's archive** |
| `woo` | `target` = `cart`\|`checkout`\|`account` | the matching guarded Woo conditional tag is true |

Deliberately **out of scope** for v1 (revisit only on request): `search`, `404`,
date/author archives, per-rule AND/OR nesting, arbitrary condition groups, and
the mode switch.

### 5.3 WHO — audience (auth + roles)

A single closed control, AND'd on top of WHERE:

```
Audience:  ( ) Everyone            ← default ("both")
           ( ) Logged-out only
           ( ) Logged-in only  → [optional] restrict to roles: [ multi-select ]
```

Roles imply logged-in, so the role multi-select nests under "Logged-in only". An
empty role list under "Logged-in only" means *any* logged-in user. Role options
come from `wp_roles()->get_names()`.

### 5.4 Evaluation (SESE)

```
Conditions::popup_matches( $post_id ): bool
    $result = false
    if ( audience_matches( $post_id ) ) {          // WHO — AND gate first (cheap)
        $included = include_empty || any include rule matches
        $excluded = any exclude rule matches
        $result   = $included && ! $excluded       // exclude wins
    }
    return $result
```

### 5.5 Defaults & storage

- **Defaults:** include = empty (Entire site); exclude pre-seeded with
  `woo: checkout` + `woo: cart`; audience = Everyone.
- **Meta:** `_hw_popup_include_rules`, `_hw_popup_exclude_rules` (arrays of rule
  objects), `_hw_popup_audience` (`{ auth, roles[] }`) — all registered with a
  `show_in_rest` schema + `edit_post` `auth_callback`, with server-side
  sanitisation that whitelists rule `type`s and casts ids/terms to ints.
- Rules and the sidebar controls are built from arrays + small render helpers,
  not heredoc.

### 5.6 WooCommerce guarding & caveats

- Every Woo call is guarded (`function_exists('is_checkout')` /
  `is_cart()` / `is_account_page()` / `class_exists('WooCommerce')`) — these
  functions don't exist on non-Woo sites and will fatal.
- `is_checkout()`/`is_cart()`/`is_account_page()` cover the standard Woo pages
  (classic shortcode *and* the block Checkout/Cart/Account on those pages). If a
  site places the checkout **block** on a *custom* page, the `singular` rule (by
  page ID) is the documented fallback.
- The `woo` rule type is inert (never matches) when WooCommerce is inactive.

---

## 6. Campaign ID & dismissal (the bespoke-worthwhile bit)

- Integer `_hw_popup_campaign_id` per popup, starting at 1.
- Front end stores dismissal in `localStorage` at
  `hw_popup_dismissed_<postID>_<campaignID>`. Present → don't show.
- "Start new campaign" increments the campaign id → every prior dismissal key is
  now stale → everyone sees the popup fresh. No server-side per-visitor state.
- **`localStorage`, never a cookie** (a cookie varies the request and breaks
  full-page caching). Guard for `localStorage` being unavailable (private mode) —
  degrade to *showing* the popup, never throw. Enumerate that branch explicitly.

Because dismissal is keyed by `postID`, the multi-popup change needs no dismissal
changes — each popup is independently dismissible.

---

## 7. Triggers (v1)

- **Time delay** (default): show N seconds after load.
- **Exit intent** (desktop): `mouseout` toward top of viewport. **Touch → no-op**,
  written as an explicit empty branch with a comment (no reliable "leaving"
  signal on touch).
- **Scroll depth**: show past N% of the document.

Frequency: `Once until dismissed` (default) vs `Every page load` (previews/testing).

---

## 8. Accessibility & front-end behaviour

- Container ships `display:none`; JS reveals only after the trigger fires **and**
  the dismissal check passes. No layout shift, no flash.
- `role="dialog"`, `aria-modal="true"`, labelled by the popup title.
- Focus moves in on open and is **trapped**; returns to the triggering context on
  close. **ESC closes.** Close is a real `<button>` with an accessible label.
  Optional backdrop-click to dismiss.
- Respect `prefers-reduced-motion` for open/close transitions.

---

## 9. Security

- `show_in_rest` post meta uses an `auth_callback` requiring `edit_post`.
- Active toggle / "Start new campaign" are nonce-protected and cap-gated
  (`edit_posts` / `manage_options` as appropriate).
- Body rendered through the normal block/content pipeline (trusted editor).
- Config localized to the front end is cast/escaped (`wp_json_encode`, integer
  casts on ids).
- Every PHP file starts with `defined( 'ABSPATH' ) || exit;`.

---

## 10. Resolved decisions (10 July 2026)

All settled — the build is unblocked. Mirrored in the tracker.

- **Public display name:** "Simple Popup Block Editor" (neutral, matches slug,
  publishable). Plugin header `Plugin Name: Simple Popup Block Editor`; author
  Headwall Hosting / Paul Faulkner.
- **v1 trigger set:** ship **all three** — time delay, exit-intent (desktop;
  touch = no-op), scroll depth.
- **Backdrop-click to dismiss:** **per-popup toggle, default ON.** Sidebar toggle
  → `backdrop` config flag (already localized). Off ⇒ only X button / ESC close.
- **Frequency modes:** **two only** — "Once until dismissed" (default) + "Every
  page load". "Once per session" is *not* in v1 (revisit if a client asks).
- **Scheduling** (auto start/stop dates): **deferred to v1.1.** "Active" stays a
  plain toggle; no date-window state in v1.
- **`_hw_popup_priority`:** **not in v1.** Highest-`post_id` is the entire v1
  selection policy; add the meta later only on a real ordering conflict.
- **CPT drafting workflow:** draft the next campaign as a normal draft post, flip
  **Active** on when ready. No dedicated "next campaign" staging UI.

---

## 11. Acceptance criteria (from the spec, adjusted for multi-active)

The 13 spec criteria still apply, with #3 reinterpreted for the new model:

- **#3 (was single-active):** *Multiple* popups may be active at once. Where more
  than one is eligible for a request, exactly one renders — the highest-`post_id`
  eligible popup — and each popup's active state is clearly indicated in wp-admin.
- All others unchanged: clean activate/deactivate under `WP_DEBUG`; faithful
  block rendering (incl. GenerateBlocks); trigger behaviour; Woo checkout/cart
  exclusion; localStorage dismissal persistence; "Start new campaign" resets;
  zero enqueue where nothing shows; empty grep for outbound-HTTP calls; no admin
  nags; keyboard/ARIA/focus-trap; graceful `localStorage`-unavailable; direct
  PHP-file access yields nothing; cache-friendliness (identical HTML, no cookies).
