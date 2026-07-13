# Simple Popup Block Editor

![WordPress](https://img.shields.io/badge/WordPress-6.0%2B-21759B?logo=wordpress&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-8.3%2B-777BB4?logo=php&logoColor=white)
![WooCommerce](https://img.shields.io/badge/WooCommerce-optional-7F54B3?logo=woocommerce&logoColor=white)
![License](https://img.shields.io/badge/license-GPLv2%20or%20later-blue)
![Version](https://img.shields.io/badge/version-0.3.1-orange)

A lean WordPress plugin for **campaign popups authored in the block editor**,
shown on the front end when server-side display conditions match, and dismissed
per visitor until you start a new campaign.

Built by [Headwall Hosting](https://headwall-hosting.com). It is deliberately
generic — no client-specific hardcoding — so it can be reused across the estate
or published.

## What it does

- Popups are a custom post type (`hw_popup`), edited with the normal Gutenberg
  block editor. The post content **is** the popup body.
- **Multiple popups can be active at once**, each with its own conditions. Per
  request the plugin renders at most one — the eligible popup with the highest
  post ID.
- **Display conditions** combine WHO (logged-in / out / by role) with WHERE
  (include/exclude rule sets: post type, specific content, taxonomy term,
  WooCommerce cart/checkout/account), with exclude always winning.
- **Dismissal** lives in `localStorage`, keyed by popup + campaign term, so it is
  cache-safe; pointing a popup at a different **campaign** (a taxonomy term) makes
  every visitor see it again.

## Who it's for

Site owners who want *one thing done well* — an easy-to-edit campaign popup,
reliably excluded from checkout — without the bloat, telemetry, and upsell of a
full popup/marketing suite. Its defining constraints: **zero outbound HTTP**, no
admin notices or nags, and a front-end payload of a few KB loaded only where a
popup will actually show.

## Documentation

The `docs/` directory is the entry point for developers and administrators:

- [docs/admin-guide.md](docs/admin-guide.md) — creating a popup, setting
  conditions, activating, and switching campaigns
- [docs/display-conditions.md](docs/display-conditions.md) — the WHO ∧ WHERE
  condition model, rule vocabulary, and worked examples
- [docs/architecture.md](docs/architecture.md) — plugin structure, components,
  hook-wiring convention, and the editor build step
- [docs/reference.md](docs/reference.md) — the custom post type, post meta keys,
  options, enums, and defaults
- [docs/hooks.md](docs/hooks.md) — WordPress hooks consumed, the public function
  API, and extension points

This plugin registers no shortcodes.

Project history and active milestones live in
[dev-notes/00-project-tracker.md](dev-notes/00-project-tracker.md); per-version
release notes in [CHANGELOG.md](CHANGELOG.md).

## Status

Pre-release (`0.3.1`). The back end (custom post type, meta, campaign taxonomy,
editor sidebar panel, condition engine, active-popup selection) and the front end
(rendering, triggers, dismissal, accessibility) are complete and verified
headlessly. Being trialled on a live client site; uninstall handling and the
final acceptance pass are next. See the project tracker.

## License

Licensed under [GPLv2 or later](LICENSE). Maintained by
[Headwall Hosting](https://headwall-hosting.com).
