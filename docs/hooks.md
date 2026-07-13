# Hooks & extension points

## WordPress hooks the plugin registers

All are wired centrally in `Headwall_Popup\Plugin` (see
[architecture.md](architecture.md)).

| Hook | Context | Handler | Purpose |
|---|---|---|---|
| `init` | all | `Plugin::init()` | Register the `hw_popup` CPT + meta and the `hw_popup_campaign` taxonomy; wire campaign enforcement and front-end hooks; load text domain. |
| `admin_init` | admin | `Plugin::admin_init()` | Register the list-table column filters and editor-asset enqueue. |
| `admin_menu` | admin | `Plugin::admin_menu()` | (Reserved; the CPT registers its own top-level menu.) |
| `save_post_hw_popup` | all | `Campaign::on_save_post()` | Ensure every saved popup has a campaign term (a new popup lands on Default). |
| `set_object_terms` | all | `Campaign::on_set_object_terms()` | Trim a popup to a single campaign term on any term change (REST, quick/bulk edit, import). |
| `wp_enqueue_scripts` | front | `Frontend::maybe_enqueue()` | Resolve the winning popup; enqueue the small JS/CSS + localised config only if one wins. |
| `wp_footer` | front | `Frontend::render()` | Print the hidden, accessible dialog markup for the resolved popup. |
| `manage_hw_popup_posts_columns` | admin | `Popup_Controller::add_columns()` | Add the "Active" column. |
| `manage_hw_popup_posts_custom_column` | admin | `Popup_Controller::render_column()` | Render the Active/Inactive badge. |
| `enqueue_block_editor_assets` | editor | `Popup_Controller::enqueue_editor_assets()` | Enqueue the compiled sidebar panel (popup screen only) and localise roles. |

The `hw_popup_campaign` taxonomy also gets `show_admin_column=true`, so campaigns
appear as a column on the Popups list table automatically.

## Public function API

Non-namespaced, prefixed `hw_popup_`, defined in [`functions.php`](../functions.php).
This is the stable surface for themes and other plugins.

| Function | Returns | Description |
|---|---|---|
| `hw_popup_get_active_ids()` | `int[]` | IDs of published, active popups (highest ID first). |
| `hw_popup_is_active( int $post_id )` | `bool` | Whether a popup is live (published and flagged active). |

Example:

```php
if ( function_exists( 'hw_popup_get_active_ids' ) && hw_popup_get_active_ids() ) {
    // A campaign popup is live somewhere on the site.
}
```

## Meta as the integration surface

Activation state, conditions, and behaviour are all **post meta**, and the
campaign is a **taxonomy term** (see [reference.md](reference.md)). Because the
meta is registered with `show_in_rest` and the taxonomy is REST-exposed, both are
scriptable via the REST API and WP-CLI with the usual `edit_post` capability —
this is how the editor sidebar reads and writes every setting, and how you would
automate popup creation. Campaign terms are still trimmed to one per popup
server-side, however you assign them.

## Custom hooks

This version emits **no** custom actions or filters of its own. Extension points
(e.g. a filter over the resolved popup or the localized front-end config) will be
added as concrete needs appear, and documented here.
