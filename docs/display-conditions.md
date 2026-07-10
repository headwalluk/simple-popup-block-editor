# Display conditions

Whether a popup shows on a given request is decided by **two independent
dimensions**, combined with AND:

> **show if ( the visitor matches — WHO ) AND ( the page matches — WHERE )**

Evaluation is entirely server-side (`Headwall_Popup\Conditions::popup_matches()`),
so nothing is shipped to pages where the popup won't show.

## WHO — audience

A single control:

| Setting | Matches |
|---|---|
| **Everyone** (`any`) | every visitor (default) |
| **Logged-out visitors only** (`out`) | visitors who are not logged in |
| **Logged-in users only** (`in`) | logged-in users; optionally restricted to selected roles |

Roles nest under "Logged-in users only". With no roles selected, any logged-in
user matches; with roles selected, the user must have at least one of them.

## WHERE — include & exclude rule sets

Two rule sets decide *where*:

- **Include** — the popup may show where **any** include rule matches. An empty
  include set means **Entire site**.
- **Exclude** — the popup never shows where **any** exclude rule matches.
- **Exclude always wins** over include.

```
included = include is empty  OR  any include rule matches
excluded = any exclude rule matches
where    = included AND NOT excluded
```

This pair expresses everything without a mode switch:

| You want | Include | Exclude |
|---|---|---|
| Only on the blog category | `taxonomy: blog` | — |
| Everywhere except checkout | *(empty)* | `woo: checkout` |
| On blog posts, but not post 42 | `taxonomy: blog` | `singular: 42` |

New popups pre-seed the exclude set with WooCommerce **checkout** and **cart**.

## Rule vocabulary

| Rule | Matches when… |
|---|---|
| **Entire site** | always (the include default) |
| **Front page** | the site front page |
| **All of a post type** | the request is a single item of that post type |
| **Specific content** | the current single post/page/product ID is in the list |
| **Taxonomy term** | a single post carries a listed term (optionally including child terms), **or** the request is that term's archive page |
| **WooCommerce** | the cart, checkout, or my-account page (see below) |

## Worked examples

**Front-page welcome for new visitors, account notice for members** — two active
popups:

- Popup A — Audience: *Logged-out only*; Include: *Front page*.
- Popup B — Audience: *Logged-in only*; Include: *WooCommerce → My Account*.

Each shows only in its own context. If two active popups both match a request,
the one with the **higher post ID** shows (see
[architecture.md](architecture.md)).

**Site-wide sale banner, off the checkout funnel:**

- Include: *(empty — entire site)*; Exclude: *WooCommerce → Checkout* and *Cart*
  (the defaults).

## WooCommerce notes

- All Woo checks are guarded — on a site without WooCommerce, `woo` rules never
  match and nothing errors.
- `is_checkout()` / `is_cart()` / `is_account_page()` cover the standard Woo
  pages, including the block-based Checkout/Cart/Account blocks **on those
  pages**.
- If you place a Woo **block** on a *custom* page, target that page with a
  **Specific content** (by-ID) rule instead.
