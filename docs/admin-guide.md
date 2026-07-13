# Admin guide

How to author and manage popups in wp-admin.

## Create a popup

1. Go to **Popups → Add New**.
2. Give it a title (internal only — it labels the popup in the list and is used
   as the dialog's accessible label).
3. Build the popup body with any blocks, exactly as you would a post or page.
   The block content *is* what shows inside the popup.

Open the document settings sidebar (the cog) to find two panels: **Popup** and
**Display Conditions**.

## Panel: Popup

| Field | What it does |
|---|---|
| **Active** | Makes this popup eligible to show. Multiple popups can be active at once — conditions decide where each appears. |
| **Trigger** | *Time delay* (show after N seconds), *Exit intent* (desktop only), or *Scroll depth* (show past N%). |
| **Delay / Scroll depth** | The number for the chosen trigger. Hidden for exit intent. |
| **Frequency** | *Once until dismissed* (default) or *Every page load* (useful for previewing/testing). |
| **Dismiss on backdrop click** | When on, clicking the dark overlay closes the popup. Turn off to require the close button. |
| **Campaign** | The campaign this popup belongs to. Pick an existing campaign or type a name and **Create** a new one. Pointing a popup at a different campaign resets dismissals so everyone sees it again. |

## Panel: Display Conditions

- **Audience** — Everyone, Logged-out visitors only, or Logged-in users only
  (with an optional role restriction).
- **Show on** — *Entire site*, or *Specific conditions* to build an Include set.
- **Include / Exclude** — add condition rows (post type, specific content,
  taxonomy term, WooCommerce page, …). The popup shows where any **Include** rule
  matches and no **Exclude** rule matches; exclude always wins. New popups start
  with WooCommerce **checkout** and **cart** already excluded.

See [display-conditions.md](display-conditions.md) for the full model and
examples.

## Activate

Toggle **Active** on and **Publish/Update**. There is no single-active
restriction — you can have several popups active with different conditions. When
more than one is eligible for the same page, the most recently created (highest
ID) shows.

A draft popup never shows, even if Active is on — publish it first.

## Start (or switch) a campaign

Each popup belongs to exactly one **campaign**. Dismissals are remembered per
visitor **for as long as the popup stays on the same campaign**. When you want
everyone to see the popup again (a new offer, refreshed content), point it at a
different campaign:

1. Edit the popup.
2. Under **Campaign**, either pick another campaign from the list, or type a name
   and click **Create** to make a new one.
3. **Update** the popup to save.

Because the stored dismissal is keyed by the campaign, switching to a different
one invalidates every visitor's dismissal — returning visitors see the popup
fresh on their next page load. There is no per-visitor state to manage, and it is
cache-safe (dismissal lives in the browser's `localStorage`, never in a cookie).

Campaigns are a normal WordPress taxonomy, so you can also manage them (rename,
review, group popups) under **Popups → Campaigns**. Renaming a campaign does *not*
reset dismissals — only moving a popup to a different campaign does.

## Good to know

- On WooCommerce checkout and cart pages, popups are excluded by default.
- Nothing is loaded on pages where no popup will show — no scripts, no styles.
- The plugin makes no outbound network calls and adds no admin notices.
