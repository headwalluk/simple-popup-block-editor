# Changelog

All notable changes to Simple Popup Block Editor will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

This is a pre-1.0 project; minor versions may introduce breaking changes until
the first `1.0.0` release.

---

## [Unreleased]

### Added
- **Front-end rendering** (`Frontend`) — on `wp_enqueue_scripts`, resolves the
  winning popup and, only if one wins, enqueues the small JS/CSS and localizes a
  typed config; on `wp_footer`, prints hidden, accessible markup (`role="dialog"`,
  `aria-modal`, labelled by title). Bails early on admin, REST, cron, feed,
  robots, trackback, and favicon requests. Popup body renders through the
  `the_content` pipeline so blocks, shortcodes, and embeds resolve as in a post.
- **Front-end behaviour** (`assets/popup.js`, vanilla, no jQuery) — time-delay,
  exit-intent (desktop; touch is a no-op), and scroll-depth triggers;
  `localStorage` dismissal keyed by popup + campaign (guarded for private mode —
  degrades to showing); close via button, ESC, or backdrop click; focus trap with
  restore; "once until dismissed" vs "every page load" frequency.
- **`assets/popup.css`** — minimal overlay/dialog/close styling; respects
  `prefers-reduced-motion`; hidden via the `[hidden]` attribute (no flash / no
  layout shift).

### Notes
- No cookies, no query-var variation — identical HTML regardless of dismissal
  state (dismissal is purely client-side), so it is full-page-cache friendly.

---

## [0.2.0] - 2026-07-10

The back-end build: the custom post type, editor sidebar panel, condition
engine, and active-popup selection are complete and verified on WordPress 7.0.1.

### Added
- **`hw_popup` custom post type** — block-editable, never publicly viewable
  (`public=false`, `exclude_from_search=true`), with a top-level "Popups" admin
  menu and an Active/Inactive list-table column.
- **Popup post meta** — active flag, campaign ID, trigger + value, include and
  exclude rule sets, audience, frequency, and backdrop, all registered with REST
  schemas, server-side sanitisers, and `edit_post` auth callbacks.
- **Editor sidebar panel** (`@wordpress/scripts`) — two document panels ("Popup"
  and "Display Conditions") covering every setting, including add/remove rule
  builders with search pickers for posts and terms, and a "Start new campaign"
  action. Compiled output is committed so installs need no Node toolchain.
- **Condition engine** (`Conditions`) — `popup_matches()` evaluates WHO (auth
  state + optional role restriction) AND WHERE (include/exclude rule sets; rules
  OR within a set; exclude wins; empty include = entire site). Rule vocabulary:
  entire site, front page, post type, specific content, taxonomy term (singular
  and term archive, with child-term expansion), and WooCommerce
  cart/checkout/account (guarded for Woo being active).
- **Multiple concurrently-active popups with selection** (`Active`) — per-post
  active state (no single-active enforcement); `resolve_for_request()` returns
  the eligible active popup with the highest post ID.
- **Public function API** — `hw_popup_get_active_ids()` and
  `hw_popup_is_active( $post_id )`.
- Project scaffold: bootstrap, namespaced constants/helpers, `Plugin`
  orchestrator (all hooks registered centrally), `phpcs.xml`, and developer
  documentation under `docs/` and `dev-notes/`.

### Notes
- No outbound HTTP, admin notices, telemetry, or upsell — by design.
- WooCommerce is optional; all Woo checks are guarded.

## [0.1.0] - 2026-07-10

### Added
- Initial plugin scaffold and bootstrap: plugin header, `HWP_*` constants,
  namespaced `constants.php` / `functions-private.php` / `functions.php`, the
  `Plugin` orchestrator skeleton (`run()` / `init()` / `admin_init()`),
  activation/deactivation stubs, `uninstall.php` stub, and coding-standards
  configuration. Activates cleanly with no PHP notices.
