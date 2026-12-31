# Page document changes

All additions are optional; documents written before them validate and render as before.

## 2026-12-31: tilt, picture frame, heading font, bands and rough edges

`design`:

| Token | Values | Default |
|---|---|---|
| `tilt` | `none` `slight` `strong`: links, pictures and gallery pictures sit a little off level, each block by a different amount (`cl-tilt-slight` / `cl-tilt-strong` on `.cl-page`) | `none` |
| `image_frame` | `none` `taped`: image blocks, gallery pictures and featured links sit on a paper print held by a strip of tape (`cl-frame-taped`) | `none` |
| `text.font`, `text.heading_font` | the font enum gained `system-slab`; `heading_font` also takes `inherit` (the text font, even over a theme that sets its own) and is the font of the name, headings and section titles (`--cl-head-font`) | `heading_font`: `inherit` |
| `text.family`, `text.heading_family` | `^[A-Za-z0-9 _-]*$`, 60: the name of a font the site or the page's custom CSS loads, tried before the built-in stack | none |

`props_group` (both need a `background`; without one they do nothing):

| Prop | Values | Default |
|---|---|---|
| `bleed` | bool: the section is a band as wide as the page (`cl-section--bleed`); its blocks stay in the column; vertical padding is fixed at 36px | false |
| `edge` | `none` `chipped` `flecked`: a rough top edge in the colour the background starts with (`cl-section--edge cl-section--edge-{value}`, `--cl-edge`) | `none` |

- The plugin loads no font files. A named font shows only where the site (theme mode) or the page's custom CSS (`@font-face`) provides it.
- `tilt` and `image_frame` belong to the theme: choosing a theme clears a page's own values, like colours and buttons. A page can still set `none` over a theme that turns them on.
- New preset `workshop` (teal, orange buttons, slab headings, `tilt: slight`, `image_frame: taped`).
- The edge artwork is two inline SVG masks in `frontend.css`; no request is made.
- `ai-ops.v1.json` regenerated with `php bin/build-ai-schema.php`.

## 2026-12-19: `amazon` block

New block type `amazon` (`props_amazon`, all optional): a product on Amazon with the site's Associates link.

| Prop | Values | Default |
|---|---|---|
| `asin` | `^([A-Z0-9]{10})?$`: the Amazon product id (empty = none). The editor takes a pasted product link and stores the id. | none |
| `display` | `card` `button` (a `cl-link cl-link--classic` button) | `card` |
| `button_text` | string, 40 | "View on Amazon" |
| `title` | string, 120; shown instead of Amazon's title, and whenever Amazon supplies none | Amazon's title |
| `subtitle` | string, 160 | none |

- The link is `https://{marketplace}/dp/{asin}?tag={partner tag}`, built from the `amazon_marketplace` and `amazon_partner_tag` settings, never page JSON. It goes through `/go/{block_id}/` so clicks count (`tracking`) and carries `rel="sponsored nofollow noopener"`.
- With Creators API credentials (`amazon_credential_id`, `amazon_credential_secret`) the block shows Amazon's title and picture; without them, or when Amazon refuses, it shows its own title and no picture.
- Product data is cached for 12 hours and a rendered page for at most 12 more. A page whose Amazon data is missing is cached for at most 15 minutes.
- `ai-ops.v1.json` regenerated with `php bin/build-ai-schema.php`.

## 2026-11-05: weekly schedules, sections, configurable headings

### `schedule.weekly` (every block)

```json
"schedule": {"start": null, "end": null,
             "weekly": {"days": [1, 2, 3, 4], "start": "12:30", "end": "14:00"}}
```

- `days`: ISO weekdays, 1 = Monday to 7 = Sunday, 1 to 7 unique entries (stored sorted).
- `start`, `end`: 24-hour `HH:MM` in the **site timezone** (`wp_timezone()`).
- A window belongs to the day it starts on. An `end` at or before `start` runs past midnight
  (`22:00`–`01:00` on Friday covers Friday 22:00 to Saturday 01:00); equal times mean a full day.
- When both are set, the one-off `start`/`end` range and the weekly window must both hold.
- `"weekly": null` is accepted and removes the window.
- DST: times are wall-clock times resolved with `DateTimeImmutable` in the site zone. A start in the
  spring-forward gap moves to the first valid minute after it (02:30 becomes 03:30); an ambiguous
  fall-back time resolves to its first occurrence.
- Evaluated in `src/Render/Schedule.php`; used by the renderer, `/go/`, vCard and subscribe
  (`PageStore::reachable_block()`).

### `group` is now a Section

The type name stays `group`; the editor and AI prompt call it "Section". New props:

| Prop | Values | Default |
|---|---|---|
| `heading` | string, 120 | `title` if set |
| `description` | string, 280 | none |
| `collapsible` | bool | true when the legacy `title` is set, else false |
| `collapsed` | bool (start closed, with `collapsible`) | false |
| `background` | same object as `design.background` (now the shared `$defs/background`) | page background |
| `padding` | `none` `sm` `md` `lg` | `md` with a background, else `none` |
| `radius` | `inherit` `none` `sm` `md` `lg` | `inherit` (the page radius) |
| `text_color` | hex or `""` | page text; with a background and no colour, the page text if it reaches 4.5:1, else black or white |
| `layout` | `list` `grid` | `list` |

Children use the section's text colour (`--cl-text` and `--cl-muted` set on the section).
Hiding or scheduling a section hides all of its children, on the server and in the JS fallback.
Section text against its background is a contrast pair (`Contrast::section_pairs()`, `sectionIssue()`
in the editor) and a non-blocking `low_contrast` warning at `/blocks/{i}/props/text_color`.
Image backgrounds on sections ignore `blur`.

### `heading` props

`size` (`sm` `md` `lg` `xl`, default `md`), `align` (unchanged), `weight` (`normal` `bold` `black`,
default `bold`), `color` (hex or `""`), `uppercase` (bool), `subtext` (string, 160), `divider`
(`none` `line` `dots`, CSS only), `spacing` (`tight` `normal` `loose`, space above), `emoji`
(string, 16) or `icon` (icon slug, as on links; the emoji wins). Classes: `.cl-heading--{size}`,
`--{weight}`, `--upper`, `--{spacing}`, `--div-{line|dots}`.

### Schema plumbing

`design.background` became `{"$ref": "#/$defs/background"}`; `bin/build-ai-schema.php` copies the
new def into `schemas/ai-ops.v1.json`.

## Caching

- A page where any visible block or section has a one-off or weekly schedule that can still change
  defines `DONOTCACHEPAGE` before output (standalone and theme modes, in `template_redirect`; the
  shortcode/block embed mode defines it while rendering) and, for anonymous visitors on pages
  without a password, sends `Cache-Control: public, max-age=N`, where N is the seconds until the
  next schedule boundary, at least 60 and at most 24 hours. Pages without such schedules keep the
  default behaviour (no constant, no header).
- The render cache (transient) still expires at the next boundary of anything on the page
  (schedules, countdowns, NEW flags, latest posts), capped at `Cache::MAX_TTL` (12 hours).
- `/go/` redirects and the vCard download define `DONOTCACHEPAGE` and send
  `Cache-Control: no-store, no-cache, must-revalidate, max-age=0`. Every `crazylinks/v1` REST
  route (subscribe, confirm, unsubscribe included) sends `Cache-Control: no-store` and defines
  `DONOTCACHEPAGE`.
- JS fallback for HTML that a cache still serves: every block or section that was visible at
  render time carries `data-cl-end`, the moment its open window closes (one-off end or the end of
  the current weekly window, following back-to-back windows). `frontend.js` hides it after that.
  It only ever hides: a block outside its window is not in the HTML at all, so nothing can appear
  early; it reappears only when the server renders the page again.

## 2026-11-06: `product` block

New block type `product` (`props_product`, all optional): a store product, or the newest products, with a Buy button.

| Prop | Values | Default |
|---|---|---|
| `mode` | `single` `latest` | `single` |
| `product_id` | integer >= 0 (0 = none); the product in the connected store (single mode) | 0 |
| `count` | 1 to 12 (latest mode) | 3 |
| `category` | product category slug, `^[a-z0-9_-]*$`, 60 (latest mode) | all |
| `display` | `card` `button` (a `cl-link cl-link--classic cl-link--thumb` button) | `card` |
| `show_price` | bool | true |
| `button_text` | string, 40 | "Buy" |
| `title` | string, 120; replaces the product name (single mode) | product name |
| `subtitle` | string, 160 (single mode) | none |

- The store address is the `store_url` plugin setting, never page JSON. Without it, WooCommerce on the same site is used.
- The Buy link goes to the product page on the store (never the cart), through `/go/{block_id}/` (single) or `/go/{block_id}/{product_id}/` (latest) so clicks count (`tracking`).
- A cached page is valid for at most 15 minutes (the product data can change).
- Sections accept it as a child like any other block. `ai-ops.v1.json` is regenerated with `php bin/build-ai-schema.php`.
- The older `woo_products` placeholder type is unchanged and still renders nothing.


## 2026-11-06: email capture routed to Mailchimp

`props_email_capture`, all optional:

| Prop | Values | Default |
|---|---|---|
| `destination` | `local` `mailchimp` (enum gained `mailchimp`) | `local` |
| `audience_id` | Mailchimp audience id, `^[0-9a-z]{6,20}$`; must be one of the site's configured audiences | the site default audience |
| `tags` | up to 10 strings of at most 40 characters (unchanged shape; now used for Mailchimp) | none |

- `mailchimp` sends sign-ups to the account connected under Settings → Integrations; Mailchimp sends the confirmation email and the plugin sends none. The API key and the default audience are settings, never page JSON.
- The default `pending_text` for a Mailchimp block is "Check your email to confirm your subscription." (template and REST message).
- `ai-ops.v1.json` regenerated with `php bin/build-ai-schema.php`.
