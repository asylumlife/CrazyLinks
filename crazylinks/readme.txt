=== CrazyLinks ===
Contributors: asylumlife
Tags: link in bio, linktree, links, bio link, landing page
Requires at least: 7.0
Tested up to: 7.1
Requires PHP: 8.1
Stable tag: 0.3.9
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A self-hosted link-in-bio page builder. Your link page, your domain, your data. No rent, no fees, no shutdowns.

== Description ==

CrazyLinks adds link-in-bio pages to your own WordPress site, the kind of page Linktree sells. It is free, runs on your server and keeps your data in your database. Pages live at `yoursite.com/l/your-page`, load fast in the Instagram and TikTok in-app browsers, and count views and clicks without cookies.

= Features =

* A visual page editor with drag-and-drop ordering, a live preview and tabs for links, design, settings and analytics. Pages are their own post type, with revisions and a schema-checked JSON format.
* Links as a classic button, a button with a thumbnail on the left or right, or a large image card. Each link can have a subtitle, a badge, a NEW flag that expires on a date you choose, an attention animation and a pin.
* Page layouts: list, two-column grid, or a large first link.
* Blocks: profile header, links, social icons, heading, text, divider, image, gallery, latest posts, product (from WooCommerce on this site or a separate store), Amazon product (your Associates link, with Amazon's picture and title when the Creators API is connected), video, embed, email sign-up form, contact card, countdown (one-off or repeating weekly, in three sizes), map link, payment buttons, Sections that group blocks (optionally collapsible), spacer, and custom HTML for administrators.
* Social icons for 37 networks and contact types, drawn as inline SVG from the Simple Icons set. Other plugins can add icons with a filter.
* Payment buttons for Buy Me a Coffee, Ko-fi, PayPal.me, Venmo, Cash App, Stripe Payment Links, Patreon and GoFundMe. The button opens the service itself; no money passes through your site.
* 15 design presets (light, dark, gradient, bold, pastel, mono, neon, earthy, frosted glass, patterned, workshop). Every preset meets WCAG AA contrast, and some switch to a dark variant when the visitor's device prefers it. You can override any colour, font, button shape, radius or background (solid, gradient, image or pattern).
* Weekly schedules: show or hide any block or Section on chosen days and times in the site's timezone, or within a date range.
* Named QR codes for each page, one per place you print it, each tracked as its own traffic source.
* Analytics without cookies: views and clicks per link, per social platform, per product and per traffic source, a time-of-day chart and a visit-by-visit activity list, with CSV exports.
* Email sign-ups stored on your site with double opt-in, a Subscribers screen and CSV export, or sent to a Mailchimp audience.
* Optional AI editing in the page editor, and editing from Claude Desktop or Claude Code through the MCP Adapter plugin.
* Three ways to show a page: standalone with no theme CSS or JavaScript, inside your theme's header and footer, or anywhere with the "CrazyLinks Page" block or the `[crazylinks id="123"]` shortcode.
* A click redirect at `/l/your-page/go/{block}` for links, images and payment buttons, with optional UTM tags, bot filtering and rate limiting.
* Contact cards can offer a "Save contact" vCard download at `/l/your-page/vcard/`.
* Password-protected link pages show only WordPress's password form until the visitor enters the password.
* A REST API under `crazylinks/v1`.
* Front end with no remote scripts, styles or fonts. Styles and a small script are printed inline.

= Privacy =

Analytics are first-party and cookie-free. Each event stores a visitor hash made from the IP address, user agent and a salt that changes every day (UTC) and is then discarded; the raw IP is never written to the database. The daily salt is stored outside the autoloaded options and combined with your site's secret keys. Rate limits and duplicate detection use a separate short-lived keyed hash of the IP alone. Referrer host, device class, operating system and in-app browser name are stored. Raw events are kept for 90 days by default (configurable) and daily totals are kept until the plugin's data is deleted. Analytics can be turned off in CrazyLinks → Settings.

Honest limitation: someone who can read both your database and your site configuration on the same day could test candidate IP addresses against that day's hashes. CrazyLinks adds suggested text covering this, and everything else it stores, to Settings → Privacy → Policy Guide.

Embed previews (the oEmbed request described below) can be switched off in CrazyLinks → Settings.

Email sign-ups (the Email capture block) store the address, the consent text shown at the time, timestamps and the page and block it came from. No IP address or browser details are stored with a sign-up. Confirmation is double opt-in by default, every email carries an unsubscribe link, and sign-ups appear in the WordPress personal-data export and erasure tools. Unconfirmed and unsubscribed addresses are removed after 90 days by default.

= External services =

CrazyLinks makes no requests to external services on its own, except the optional ones below. It loads no remote scripts, styles or fonts. Sign-up confirmation emails are sent with your site's own mail function (`wp_mail`), so no third-party email service is contacted unless you have configured one for WordPress as a whole, or you route a sign-up block to Mailchimp (see below).

The only outbound request is optional and author-initiated: when someone saves a page that contains an **Embed** block or a **Video** block with a video URL, WordPress's built-in oEmbed client asks the provider of that URL for embed details (title, thumbnail, player HTML). Only these providers are allowed: YouTube, Vimeo, Spotify, SoundCloud, TikTok, X/Twitter and Instagram. What is sent is the URL the author entered. The response is cached on the page, so visitors never trigger the request. The provider's player loads in the visitor's browser only after they tap the embed. Provider terms and privacy policies:

* YouTube: https://www.youtube.com/t/terms, https://policies.google.com/privacy
* Vimeo: https://vimeo.com/terms, https://vimeo.com/privacy
* Spotify: https://www.spotify.com/legal/end-user-agreement/, https://www.spotify.com/legal/privacy-policy/
* SoundCloud: https://soundcloud.com/terms-of-use, https://soundcloud.com/pages/privacy
* TikTok: https://www.tiktok.com/legal/terms-of-service, https://www.tiktok.com/legal/privacy-policy
* X/Twitter: https://x.com/tos, https://x.com/privacy
* Instagram: https://help.instagram.com/581066165581870, https://privacycenter.instagram.com/policy

**Your store (optional, off until you set an address).** If you enter a store address under CrazyLinks → Settings → Store, the site contacts that address to read product data for the Product block: the store's public WooCommerce Store API (`/wp-json/wc/store/v1/products`) and, for the settings status line, the site name from `/wp-json/`. Only the request itself is sent (a plain GET with a CrazyLinks user agent): no cookies, no visitor data, no information about your site or its users. It is the only address CrazyLinks ever requests for products, it is never taken from a page or from visitor input, and redirects are not followed. Answers are cached for 15 minutes, and the last good answer is kept so a store that is down does not empty your page. Visitors' browsers load the product image from the store's image address and follow the Buy link to the store, which has its own privacy policy. With no address set, the Product block uses WooCommerce on the same site (if installed) and contacts nothing.

**Amazon (optional, off until you save credentials).** The Amazon product block links to a product on Amazon with the Associates partner tag you save under CrazyLinks → Settings → Amazon; that alone contacts nothing. If you also save Creators API credentials there, the site asks Amazon for the product's title and picture: it sends your credential ID and secret to the Login with Amazon token endpoint of your marketplace's region (`https://api.amazon.com/auth/o2/token`, `https://api.amazon.co.uk/auth/o2/token` or `https://api.amazon.co.jp/auth/o2/token`) to get an access token, then sends the product IDs on the page, your partner tag and your marketplace to the Creators API (`https://creatorsapi.amazon/catalog/v1/getItems`). No visitor data is sent. Answers are cached for 12 hours. Visitors' browsers load the product picture from Amazon's image servers (`m.media-amazon.com`) without a referrer, and follow the link to Amazon. Amazon's terms and privacy notice: https://affiliate-program.amazon.com/help/operating/agreement, https://www.amazon.com/gp/help/customer/display.html?nodeId=468496

**Mailchimp (optional, off until you connect it).** If you choose Mailchimp under CrazyLinks → Settings → Integrations, save an API key and set an Email sign-up block to send its sign-ups to Mailchimp, the site sends each sign-up from that block to the Mailchimp Marketing API (`https://<data center>.api.mailchimp.com/3.0`, the data center taken from your key). What is sent: the email address, the block's tags, the audience (list) it goes to and the time the visitor gave consent. No IP address, browser details or other visitor data is sent. Mailchimp then emails the visitor to confirm. The site also asks Mailchimp for your audience names when you open the settings or the block (cached for 10 minutes), tests the key when you press "Test connection", creates a webhook when you press "Register webhook in Mailchimp", sends confirmed subscribers when you start a Backfill, and deletes an address from Mailchimp when you erase it with Tools → Erase Personal Data. Mailchimp calls back the site's webhook address (protected by a secret) when someone confirms or unsubscribes. Blocks that keep "This site's list" never contact Mailchimp. Mailchimp's terms and privacy policy: https://mailchimp.com/legal/terms/, https://mailchimp.com/legal/privacy/ (Intuit Global Privacy Statement)

Gallery, latest posts, countdown, map and payment blocks make no requests. Map blocks are plain links to Google Maps or Apple Maps that open only when a visitor taps them.

Developers can turn this off with `add_filter( 'crazylinks_fetch_oembed', '__return_false' );`.

**AI providers (optional, off by default).** If the site owner turns on AI editing under CrazyLinks → Settings and ticks the consent box, CrazyLinks sends requests through the WordPress AI Client (WordPress 7.0+) to whichever AI provider the owner connected in Settings → Connectors, for example Anthropic (Claude), Google (Gemini) or OpenAI. A request is sent only when a signed-in user with the "Use CrazyLinks AI" capability presses "Propose changes" or asks for suggestions in the page editor, or when an AI agent the owner connected through the MCP Adapter uses an AI ability the owner enabled. Each request contains what the user typed and the link page being edited (profile, design and blocks, without custom HTML or custom CSS). "Build from this site" adds the site title and tagline, recent published post titles and links, menu links and the user's public profile links; "Ask about analytics" adds click totals per link for the last 30 days. Provider keys, email addresses, subscribers and visitor data are never sent. The provider's terms and privacy policy apply: Anthropic https://www.anthropic.com/legal/privacy, Google https://policies.google.com/privacy, OpenAI https://openai.com/policies/privacy-policy. CrazyLinks keeps a log of AI requests (who, when, what was asked, the proposed changes, model and token counts) for 90 days by default; the retention and the logging of request text can be changed in settings.

== Installation ==

1. Upload the `crazylinks` folder to `/wp-content/plugins/` and activate it.
2. Go to **CrazyLinks → Add Link Page**, add blocks in the editor and publish.
3. Visit `yoursite.com/l/your-page/`.

WP-CLI: `wp crazylinks demo` creates a sample page; `wp crazylinks validate page.json` checks a document; `wp crazylinks rollup` runs the analytics rollup now.

== Frequently Asked Questions ==

= Is it really free? =

Yes. There is no paid tier, no account and no service to sign up for. The plugin runs entirely on your own site.

= How do I build a page? =

Go to CrazyLinks > Add Link Page and add blocks in the editor; the preview beside it updates as you type. `wp crazylinks demo` creates a sample page that uses every block.

= Can I change the /l/ part of the address? =

Yes, in CrazyLinks > Settings. The rewrite rules are rebuilt automatically. Existing links using the old base stop working.

= Will it break other URLs on my site? =

No. CrazyLinks adds three rewrite rules under its base (the page, its click redirect and its vCard download). If no link page has the requested slug, WordPress resolves the URL normally, so a real page at `/l/something` keeps working. The settings screen warns if existing content uses the base slug.

= Does it slow down the rest of my site? =

No. Nothing is loaded on pages that don't show a link page.

= Does it work with my theme? =

The standalone mode ignores your theme completely. Theme mode prints the page inside your theme's header and footer, and the block and shortcode place it in any content.

= Does it handle payments? =

No. Payment blocks are links to the payment service. The service takes the payment and you deal with it directly.

= How quickly does the latest posts block update? =

Rendered pages are cached. Publishing or unpublishing a post clears the cache straight away, and a page with a latest posts block is rebuilt at least every 15 minutes in any case.

= Can I add my own social icons? =

Yes. Use the `crazylinks_icons` filter to register a slug, a title and the `d` attribute of a 24x24 path. See docs/hooks.md.

= Can visitors subscribe by email? =

Yes. Add an Email capture block. Sign-ups are stored on your site, confirmed by email (double opt-in, which you can switch off), and listed under CrazyLinks → Subscribers with CSV export. Hooks let a newsletter plugin take over storage.

= How does the AI editing work? =

It is off until you switch it on. Connect an AI provider in Settings → Connectors (WordPress 7.0 or newer), then enable AI under CrazyLinks → Settings. In the page editor's AI tab you describe a change in plain words; CrazyLinks shows a before/after preview and a list of the proposed changes, and nothing is saved until you press Apply. Every applied change is a normal revision you can undo. AI agents connected through the MCP Adapter plugin can use the same abilities if you enable them.

= Can I edit pages from Claude Desktop? =

Yes, and the site needs no AI provider key for it: the model runs on your own Claude account. Install and activate the MCP Adapter plugin (by WordPress.org), enable the CrazyLinks abilities you want under CrazyLinks → Settings → AI editing (List pages, Read a page, Editing guide, Preview changes, Save changes), create a dedicated WordPress user with an Application Password, and add the connection snippet shown in the "External agents (MCP)" box to Claude Desktop or Claude Code. Claude reads the editing guide, previews its changes and saves them through the same validation as the editor; each save is a revision marked "AI (external)". You can require that such changes wait for your confirmation in the page editor. Full steps: docs/mcp.md in the plugin folder.

= Does it add a "Made with CrazyLinks" line? =

Only if you switch it on. The footer credit is off by default; turning it on in the page's Settings tab adds one small line linking to the plugin's wordpress.org page with a nofollow link.

= Where do the icons come from? =

Simple Icons, released under CC0. See LICENSE-icons.txt. The logos remain trademarks of their owners.

== Screenshots ==

1. A demo page in the Midnight preset: profile header, a featured link card, thumbnail and icon links.
2. Countdown, map link, video facade and gallery blocks.
3. Latest posts, payment buttons, contact card and social icons.
4. The same page in the Brutalist, Pastel and Glass presets.
5. The page editor: the Links tab with the live preview.

== Changelog ==

= 0.3.9 =
* New: Workshop theme. Deep teal with orange buttons, slab-serif headings, links and pictures a little off level, and pictures in a paper frame held by tape.
* New: design options any theme can use. In the Design tab: Tilt (none, slight, strong), Picture frame (taped print), a separate Heading font, a slab-serif font, and "Your own font" for a font your site or the page's custom CSS already loads. On a Section with a background: Full-width band, and a chipped Top edge that paints over what is above it.

= 0.3.8 =
* New: Amazon product block. Paste a product's Amazon link; the block links to it with your Associates partner tag and counts clicks. With Creators API credentials (CrazyLinks → Settings → Amazon) it shows Amazon's own picture and title for the product. Without them it works as a link with your own title. The Associates disclosure is printed under the first Amazon product on a page.
* Fix: a profile banner now shows whenever the header layout is Banner or Hero, including on a page with no name, avatar or bio. The avatar styles "Hero (full width)" and "Banner with avatar" never drew anything and are removed; the header layout is the one control for the banner.
* New: QR codes. In the page editor's Settings tab, make a named QR code for each place you print it (a conference badge, a flyer, a business card) and download it as PNG or SVG. They all open the same page, and Analytics counts each one as its own source ("QR code: Conference badge") with its views, clicks and most clicked links, in the sources table, the Activity list and the CSV exports. Renaming a QR code keeps its picture and its history. The pictures are drawn in your browser; nothing is sent to an outside service.

= 0.3.7 =
* Security: only a user who can manage CrazyLinks (an administrator) can change a page's "External AI agents need my confirmation" setting. An agent account can no longer switch it off for itself; the toggle is read-only for other users.
* Change: an autoplaying Video block shows the player controls, so visitors can pause it or turn the sound on.
* Change: CSS class names made consistent. If your custom CSS uses the old names, update it: `cl-pinned` is now `cl-block--pinned`, `cl-tile-2x1` / `cl-tile-2x2` are `cl-block--tile-2x1` / `cl-block--tile-2x2`, `cl-heading--div-line` / `cl-heading--div-dots` are `cl-heading--divider-line` / `cl-heading--divider-dots`, `cl-product-link` is `cl-product__link`, and the Image block's link and caption have the classes `cl-figure__link` and `cl-figure__caption`.

= 0.3.6 =
* Fix: the Time of day chart put some events in the wrong hour in timezones with a half-hour offset.
* Fix: analytics figures given to AI editing could miss the most recent days.
* Fix: a database upgrade that was interrupted is now finished on the next load; network activation and deactivation cover every site.
* Fix: the confirmation email states the real lifetime of its link.
* Fix: accessibility: linked images without alt text get a name, an email sign-up block with empty button text shows "Subscribe", and the sign-up form is labelled by its heading.
* Fix: editor: quick date-range switches in the Analytics tab no longer show the wrong range, a failed autosave is reported as a connection problem and retried, the image overlay colour can be cleared, and shortcut hints match the platform.
* Fix: REST: page routes no longer reveal whether an id exists to callers without access; deleting a page already in the trash returns 410.
* Change: code clean-up throughout with no change to pages or settings: duplicated logic merged, long statements split, dead code removed.

= 0.3.5 =
* New: "Activity" on the Analytics screen: visits in time order, newest first, each with the time it started, where the visitor came from, the device, and every page view and click in order with its time. 50 visits per page, with an activity CSV. A visit is one visitor on one day, found through the daily visitor hash; nobody is identified.
* New: "Time of day" on the Analytics screen: views and clicks per hour, in the site timezone.
* Change: a payment button without its own label is named by its service ("Support me on Ko-fi") in analytics instead of by its address.

= 0.3.4 =
* New: the Countdown block has a Size setting: large (as before), medium or small.

= 0.3.3 =
* New: "What each source clicks" on the Analytics screen and in the editor's Analytics tab: views, clicks and the most clicked links per traffic source (campaign tag, the app the page was opened in, or the referring site), with a sources CSV. Each click is matched to the same visitor's visit that day; no cookies are used.
* New: a newest-products Product block lists its clicks per product.
* New: the Countdown block can repeat every week: pick the days, and how long the after-the-end text and link stay up before it counts down to the next one.

= 0.3.2 =
* New: clicks on social icons are counted per platform. The Analytics screen and the editor's Analytics tab list each platform under the Socials row, and the links CSV has a `social_icon` row per platform with a new `item_id` column. Clicks from before this version stay in the Socials total as "Earlier clicks (platform not recorded)".

= 0.3.1 =
* New: Mailchimp for the Email sign-up block: Settings → Integrations (API key, default audience, Test connection, webhook), per-block destination, audience and tags, Mailchimp's own confirmation email, retries with backoff, webhook updates, Sync column, Retry sync and Backfill on the Subscribers screen, `wp crazylinks subscribers sync` and `test-connection`, and an adapter interface for other email services

= 0.3.0 =
* New: Product block (WooCommerce on the same site or a separate store through the Store API), newest-products mode, store setting, search-products ability

= 0.2.4 =
* New: a setting to turn off the MCP Adapter's default server, so only the CrazyLinks MCP server stays reachable; the settings box lists what the default server also exposes.
* Change: preview-operations and apply-operations return only the blocks the operations touched; pass include_document: true to get the whole page.
* Change: the minimum WordPress version is now 7.0 (the AI features call the core AI Client, which needs it); the plugin refuses to load on older versions.
* Change: Plugin Check clean-up: subscriber, AI log and rate-limiter queries now use `%i` identifier placeholders so every statement is fully prepared, and the unneeded manual `load_plugin_textdomain()` call is gone (WordPress loads translations itself).

= 0.2.3 =
* Change: the "CrazyLinks agent" role is created automatically on activation and on update (sites without WP-CLI get it too), so it can be picked under Users → Add New.

= 0.2.2 =
* Security: link pages no longer appear in WordPress's own archive, search and feed URLs for the post type (for example `/?post_type=crazylinks_page&feed=rss2`), which listed every published page's stored content to anyone, hidden and scheduled blocks included. Pages are still served only at their own address.
* Security: "Propose changes" with operations written by the agent now counts against the AI request limit, like "Save changes" already did.
* New: `wp crazylinks mcp agent-role [--assign=<login>]` creates a "CrazyLinks agent" role that can edit link pages and nothing else; the settings box and docs now recommend it instead of Editor for the account an AI agent connects with.

= 0.2.1 =
* Fix: in a Section set to the two-column grid, links with an icon, emoji or thumbnail kept the single-column badge strip beside their text, so titles sat about 20px left of center and wrapped early; badges in those tiles now sit in the corner like the page-wide grid.
* Fix: buttons with an icon, emoji or thumbnail are now the same 56px height as plain buttons (they were 68px), and an emoji sits in the same 44px box as a brand icon, so emoji and icon buttons line up, in lists and in grid tiles alike.
* Change: in a grid Section that holds only links, all tiles share one height across rows; a collapsible Section's title is centered like the other Section titles.
* Change: the Claude Desktop and Claude Code snippets in Settings carry your WordPress login name, and the docs name the usual mistake (using the Application Password's name as the username), which only produced a bare 401.

= 0.2.0 =
* New: edit link pages from Claude Desktop and Claude Code through the MCP Adapter plugin. Three new abilities for assistants that write the changes themselves: get-editing-guide, preview-operations and apply-operations (expected_modified conflict check, idempotency keys, rate limits shared with AI proposals, "AI (external)" revisions, AI history rows with source mcp).
* New: when the MCP Adapter is active, CrazyLinks offers its own MCP server at /wp-json/crazylinks/mcp listing only the abilities you enabled (setting and `crazylinks_mcp_server` filter). Abilities also carry the MCP exposure flags, so the adapter's default server reaches exactly the enabled ones.
* New: with "require confirmation", changes from external agents wait in the page editor's AI tab with a preview, Apply and Discard, also on sites without an AI provider.
* New: "External agents (MCP)" box in Settings with the adapter status, endpoints and Claude Desktop / Claude Code snippets; `wp crazylinks mcp status` and `wp crazylinks mcp guide`.
* Change: saves from external agents are refused (409) while another user has the page open in the editor.

= 0.1.6 =
* Change: AI requests no longer ask the provider for schema-constrained output (Anthropic rejects the operations grammar as too large). The model is asked for a bare JSON object, which the server validates against the full schema with one retry. The `crazylinks_ai_structured_output` filter turns provider-side schemas back on.

= 0.1.5 =
* Fix: Anthropic's strict structured output rejects open objects, so block props now travel as a JSON string inside the response and are decoded before validation.

= 0.1.4 =
* Fix: Anthropic rejected the full operations schema as too large a grammar ("compiled grammar is too large"). The provider now receives a compact envelope (about 7 KB instead of 90 KB) and the full validation runs on the server as before.

= 0.1.3 =
* Fix: on a site where settings had never been saved, the first save silently dropped the AI section (WordPress sanitizes twice when it creates the option). The option is now created on activation and the sanitizer is safe to run twice.

= 0.1.2 =
* Fix: the "Turn on AI editing" box unticked itself on save when the separate consent box was left empty. There is now one opt-in box that carries the consent statement.

= 0.1.1 =
* Fix: publishing or saving a page that had no slug yet crashed the request (the slug sanitizer received the REST request object). Found on the first live install.

= 0.1.0 =
* Phase 1 developer preview.
* Security hardening after independent review.
* Analytics screen with daily chart, per-block table, breakdowns and CSV export; Views, Clicks and CTR columns on the pages list.
* Email sign-ups: double opt-in, unsubscribe links, Subscribers screen, CSV export, personal-data exporter and eraser, retention settings.
* Editor: alt-text and contrast warnings, post locking, drag between groups, focal-point picker, bento tile sizes, optional footer credit; social icon clicks are tracked.
* AI editing (WordPress 7.0+): propose and apply changes from plain-language instructions with before/after preview, title and bio suggestions, abilities for MCP agents, usage limits and an AI log.
