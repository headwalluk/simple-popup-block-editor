# Reference

The custom post type, post meta, options, and enum values. All are defined as
constants in [`constants.php`](../constants.php) under the `Headwall_Popup`
namespace — never hardcode these literals elsewhere.

## Custom post type

| | |
|---|---|
| Slug | `hw_popup` |
| Constant | `POST_TYPE` |
| Visibility | `public=false`, `publicly_queryable=false`, `exclude_from_search=true` |
| Editing | `show_ui=true`, `show_in_rest=true`, `supports=['title','editor','custom-fields']` |
| Menu | Top-level "Popups" (`show_in_menu=true`, dashicon `MENU_ICON`) |

The popup has no front-end URL of its own; it only ever renders inside another
page. The post content is the popup body.

## Campaign taxonomy

| | |
|---|---|
| Slug | `hw_popup_campaign` |
| Constant | `TAXONOMY` |
| Attached to | `hw_popup` |
| Visibility | `public=false`, `publicly_queryable=false`, `hierarchical=false`, `rewrite=false` |
| REST | `show_in_rest=true` (so the sidebar can read/assign terms) |
| Default term | `Default` (`DEF_CAMPAIGN_TERM_SLUG` / `DEF_CAMPAIGN_TERM_NAME`), seeded on activation |

A popup belongs to **exactly one** campaign term, enforced server-side
(`Campaign::normalize_terms()` on save and on any term change: zero terms → the
Default term; two or more → the lowest `term_id` survives). The term's `term_id`
is the final segment of the `localStorage` dismissal key, so pointing a popup at a
different campaign resets dismissals with no dedicated server action.
`Campaign::get_campaign_term_id( $post_id )` is the single source of truth, and
normalises on read as well as write.

> The pre-0.3.0 `_hw_popup_campaign_id` integer counter (`META_CAMPAIGN_ID` /
> `DEF_CAMPAIGN_ID`) is **deprecated** — superseded by this taxonomy. The
> constants remain only so uninstall can clean up meta left on pre-refactor posts;
> nothing in the running plugin reads them.

## Post meta

All meta is single, REST-exposed (with a schema for the array/object fields),
server-side sanitised, and gated by an `edit_post` auth callback.

| Meta key | Constant | Type | Default |
|---|---|---|---|
| `_hw_popup_active` | `META_ACTIVE` | bool | `false` |
| `_hw_popup_trigger` | `META_TRIGGER` | string (enum) | `delay` |
| `_hw_popup_trigger_value` | `META_TRIGGER_VALUE` | int | `3` |
| `_hw_popup_include_rules` | `META_INCLUDE_RULES` | array of rule objects | `[]` (= entire site) |
| `_hw_popup_exclude_rules` | `META_EXCLUDE_RULES` | array of rule objects | `[woo:checkout, woo:cart]` |
| `_hw_popup_audience` | `META_AUDIENCE` | object `{auth, roles[]}` | `{auth: any, roles: []}` |
| `_hw_popup_frequency` | `META_FREQUENCY` | string (enum) | `once_dismissed` |
| `_hw_popup_backdrop` | `META_BACKDROP` | bool | `true` |

### Rule object shapes

Each rule in an include/exclude set is an object with a `type` and type-specific
params (see [display-conditions.md](display-conditions.md)):

```
{ "type": "entire_site" }
{ "type": "front_page" }
{ "type": "post_type", "post_type": "product" }
{ "type": "singular", "ids": [12, 34], "post_type": "page" }   // post_type is UI scope only
{ "type": "taxonomy", "taxonomy": "product_cat", "terms": [5], "include_children": true }
{ "type": "woo", "target": "checkout" }                         // cart | checkout | account
```

Unknown rule types and malformed rules are dropped by the sanitiser.

### Audience object

```
{ "auth": "any" | "in" | "out", "roles": ["shop_manager", ...] }
```

`roles` only applies when `auth` is `in` (logged-in only); it is cleared
otherwise.

## Options

| Option | Constant | Purpose |
|---|---|---|
| `hw_popup_remove_all_data` | `OPT_REMOVE_ALL_DATA` | When set, uninstall also deletes popup posts (uninstall milestone). |

## Enum values

| Group | Constants | Values |
|---|---|---|
| Trigger | `TRIGGER_DELAY` / `TRIGGER_EXIT_INTENT` / `TRIGGER_SCROLL` | `delay` / `exit_intent` / `scroll` |
| Frequency | `FREQ_ONCE_DISMISSED` / `FREQ_EVERY_LOAD` | `once_dismissed` / `every_load` |
| Audience auth | `AUTH_ANY` / `AUTH_IN` / `AUTH_OUT` | `any` / `in` / `out` |
| Rule type | `RULE_ENTIRE_SITE` / `RULE_FRONT_PAGE` / `RULE_POST_TYPE` / `RULE_SINGULAR` / `RULE_TAXONOMY` / `RULE_WOO` | `entire_site` / `front_page` / `post_type` / `singular` / `taxonomy` / `woo` |
| Woo target | `WOO_CART` / `WOO_CHECKOUT` / `WOO_ACCOUNT` | `cart` / `checkout` / `account` |

## Front-end assets & client storage

| | Constant | Value |
|---|---|---|
| Front-end handle (js + css) | `HANDLE_FRONTEND` | `hw-popup-frontend` |
| Editor sidebar handle | `HANDLE_SIDEBAR` | `hw-popup-sidebar` |
| Localized config object | `JS_CONFIG_OBJECT` | `window.hwPopupConfig` |
| localStorage dismissal key | `DISMISS_KEY_PREFIX` | `hw_popup_dismissed_<postID>_<campaignTermID>` |

The final segment is the popup's campaign `term_id` (`Campaign::get_campaign_term_id()`),
still an integer — so `assets/popup.js` and the key format are unchanged from the
counter model.
