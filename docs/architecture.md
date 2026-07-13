# Architecture

How the plugin is put together, for a developer picking it up.

For the design rationale and build milestones see
[`dev-notes/01-architecture-plan.md`](../dev-notes/01-architecture-plan.md) and
[`dev-notes/00-project-tracker.md`](../dev-notes/00-project-tracker.md). Coding
conventions are in [`CLAUDE.md`](../CLAUDE.md).

## At a glance

- **Namespace:** `Headwall_Popup`
- **Text domain:** `simple-popup-block-editor`
- **PHP:** 8.3+ · **WordPress:** 6.0+ · **WooCommerce:** optional (guarded)
- **Prefixes:** global functions `hwp_` · constants `HWP_` · public API `hw_popup_`
- No Composer, no front-end framework. The only build step compiles the editor
  sidebar panel.

## File layout

```
simple-popup-block-editor.php   Bootstrap: header, HWP_* constants, requires, activation/deactivation, run
constants.php                   Namespaced constants (POST_TYPE, META_*, OPT_*, DEF_*, enums, handles)
functions-private.php           Namespaced helpers: get_plugin(), get_popup_controller(), get_campaign(), get_conditions(), get_active(), get_frontend()
functions.php                   Public non-namespaced API (hw_popup_*)
includes/
  class-plugin.php              Orchestrator — ALL add_action/add_filter registered here
  class-popup-controller.php    Registers the CPT + meta, admin column, editor-asset enqueue
  class-campaign.php            Registers the hw_popup_campaign taxonomy + one-term-per-popup enforcement
  class-conditions.php          popup_matches() — WHO ∧ WHERE evaluation
  class-active.php              Active-popup query + is_active() + resolve_for_request() selection
  class-frontend.php            wp_enqueue_scripts + wp_footer render of the resolved popup
src/                            Editor sidebar panel source (ES modules)
build/                          Committed compiled sidebar panel (index.js + index.asset.php)
assets/                         Front-end popup.js / popup.css (hand-written vanilla)
uninstall.php                   Data teardown on delete (uninstall milestone)
```

## Bootstrap

`simple-popup-block-editor.php` defines the `HWP_*` path/version constants,
`require`s the constants, helpers, and class files, registers the
activation/deactivation hooks, then creates the global `$hwp_plugin` via
`hwp_plugin_run()`, which calls `Plugin::run()`.

## Hook wiring — the house rule

**Almost every `add_action()` / `add_filter()` in the plugin is registered in the
`Plugin` class**, in one of three methods:

- `run()` — called during plugin load (before WP `init`). Registers the
  `init` / `admin_init` / `admin_menu` handlers.
- `init()` — registers the CPT + meta (via `Popup_Controller`) and loads the text
  domain. Front-end enqueue is registered here (front-end rendering milestone).
- `admin_init()` — admin-only wiring: the list-table column filters and the
  editor sidebar enqueue (`enqueue_block_editor_assets`).

Component classes expose only handler methods; `Plugin` owns the wiring.
Components are lazily instantiated behind `Plugin::get_*()` accessors and reached
from `functions-private.php` helpers over the `$hwp_plugin` global.

See [hooks.md](hooks.md) for the concrete list.

## Components

| Class | Responsibility |
|---|---|
| `Plugin` | Orchestrator; registers all hooks; lazy component accessors. |
| `Popup_Controller` | Registers the `hw_popup` CPT and its meta; admin Active column; enqueues the editor sidebar panel. |
| `Campaign` | Registers the `hw_popup_campaign` taxonomy; enforces exactly one campaign term per popup; `get_campaign_term_id()` is the single source of truth for the dismissal key. |
| `Conditions` | `popup_matches( $post_id )` — WHO (audience) ∧ WHERE (include/exclude rules); exclude wins; Woo-guarded. |
| `Active` | `get_active_popup_ids()`, `is_active( $id )`, and `resolve_for_request()` — selects the highest-ID eligible active popup. |
| `Frontend` | On `wp_enqueue_scripts` resolves the winning popup and enqueues assets only if one wins; on `wp_footer` prints the accessible dialog markup. |

A popup's **campaign** is a term in the non-public `hw_popup_campaign` taxonomy
(exactly one per popup, enforced server-side). The term's `term_id` is baked into
the `localStorage` dismissal key, so pointing a popup at a different campaign
resets dismissals with no dedicated server action — the sidebar assigns the term
over REST (already `edit_post`-gated), and the Active toggle is a plain post-meta
write the same way.

## Editor sidebar build

The sidebar panel lives in `src/` (ES modules) and is compiled with
`@wordpress/scripts`:

```bash
npm install      # once
npm run build    # src/ -> build/index.js + build/index.asset.php
npm run start    # watch mode while developing
```

`build/` is **committed** so the plugin installs without a Node toolchain. Only
the sidebar panel needs a build; the front-end assets are plain, hand-written
vanilla JS/CSS.

## Coding standards

WordPress Coding Standards via `phpcs.xml` (run `phpcs` / `phpcbf`). Every PHP
file opens with `defined( 'ABSPATH' ) || die();`. Functions favour single entry /
single exit, with early returns only as security/performance gates, and every
meaningful "do nothing" branch is written out with a comment.
