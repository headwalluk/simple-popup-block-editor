# Hooks & extension points

## WordPress hooks the plugin registers

All are wired centrally in `Headwall_Popup\Plugin` (see
[architecture.md](architecture.md)).

| Hook | Context | Handler | Purpose |
|---|---|---|---|
| `init` | all | `Plugin::init()` | Register the `hw_popup` CPT + meta; load text domain. |
| `admin_init` | admin | `Plugin::admin_init()` | Register the list-table column filters and editor-asset enqueue. |
| `admin_menu` | admin | `Plugin::admin_menu()` | (Reserved; the CPT registers its own top-level menu.) |
| `manage_hw_popup_posts_columns` | admin | `Popup_Controller::add_columns()` | Add the "Active" column. |
| `manage_hw_popup_posts_custom_column` | admin | `Popup_Controller::render_column()` | Render the Active/Inactive badge. |
| `enqueue_block_editor_assets` | editor | `Popup_Controller::enqueue_editor_assets()` | Enqueue the compiled sidebar panel (popup screen only) and localise roles. |

Front-end enqueue (`wp_enqueue_scripts`) is added when the front-end rendering
milestone lands.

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

Activation state, the campaign ID, conditions, and behaviour are all **post
meta** (see [reference.md](reference.md)). Because the meta is registered with
`show_in_rest`, it is scriptable via the REST API and WP-CLI with the usual
`edit_post` capability — this is how the editor sidebar reads and writes every
setting, and how you would automate popup creation.

## Custom hooks

This version emits **no** custom actions or filters of its own. Extension points
(e.g. a filter over the resolved popup or the localized front-end config) will be
added as concrete needs appear, and documented here.
