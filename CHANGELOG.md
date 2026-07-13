# Changelog

All notable changes to Simple Popup Block Editor will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

This is a pre-1.0 project; minor versions may introduce breaking changes until
the first `1.0.0` release.

---

## [Unreleased]

---

## [0.3.1] - 2026-07-13

### Changed
- **Documentation** — brought `README.md`, `docs/` (admin guide, architecture,
  reference, hooks), `CLAUDE.md`, and the project tracker in line with the campaign
  taxonomy: the campaign is now documented as a `hw_popup_campaign` term (one per
  popup, `Default` fallback), the dismissal key as `..._<postID>_<campaignTermID>`,
  and the `Campaign` / `Frontend` classes and their hooks are described. No
  runtime code change.

---

## [0.3.0] - 2026-07-13

### Changed
- **Campaigns are now a taxonomy, not a counter.** The per-popup
  `_hw_popup_campaign_id` integer and the "Start new campaign" button are replaced
  by a non-public `hw_popup_campaign` taxonomy; each popup belongs to exactly one
  campaign term (enforced server-side — zero terms fall back to a seeded **Default**
  term; two or more are trimmed to the lowest `term_id`). The term's `term_id` is
  the final segment of the `localStorage` dismissal key, so pointing a popup at a
  different campaign resets dismissals — `assets/popup.js` and the key format are
  unchanged (the segment stays an integer). Campaigns are groupable and manageable
  under **Popups → Campaigns**.
- **Editor sidebar** — the Campaign control is now a single-select over the
  taxonomy (pick an existing campaign or create a new one) instead of the campaign-
  ID display + "Start new campaign" button.

### Deprecated
- `META_CAMPAIGN_ID` / `DEF_CAMPAIGN_ID` — retained only so uninstall can clean up
  meta on pre-refactor posts; nothing in the running plugin reads them.

### Added
- **Front-end rendering** (`Frontend`) — on `wp_enqueue_scripts`, resolves the
  winning popup and, only if one wins, enqueues the small JS/CSS and localizes a
  typed config; on `wp_footer`, prints hidden, accessible markup (`role="dialog"`,
  `aria-modal`, labelled by title). Bails early on admin, REST, cron, feed,
  robots, trackback, and favicon requests. Popup body renders through the
  `the_content` pipeline so blocks, shortcodes, and embeds resolve as in a post.
- **Front-end behaviour** (`assets/popup.js`, vanilla, no jQuery) — time-delay,
  exit-intent (desktop; touch is a no-op), and scroll-depth triggers;
  `localStorage` dismissal keyed by popup + campaign term (guarded for private mode —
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
