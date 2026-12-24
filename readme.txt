=== ONOMARK Trademark Check ===
Contributors: beingeniis
Donate link: https://onomark.com
Tags: trademark, brand name, name check, woocommerce, trademark search
Requires at least: 5.8
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Check a brand or product name against the live US and Canadian trademark registers before you launch it, powered by the ONOMARK API.

== Description ==

Launching a product under a name that is already a registered trademark is an expensive mistake. ONOMARK Trademark Check lets you screen a name against the live trademark registers first, from inside WordPress.

You get:

* **A verdict, not a pile of data.** Each check returns one of four verdicts — conflict, high risk, review recommended, or clear — with the closest matching trademarks and a plain-language explanation of the risk.
* **A settings page** (Settings > ONOMARK Check) where you paste your own ONOMARK API key, choose who may run checks, and test the connection.
* **A front-end form** you can place on any page with the `[onomark_check]` shortcode or the ONOMARK Check Gutenberg block. Visitors enter a name, pick the register (United States, Canada, or both) and see the verdict summary on the spot.
* **A WooCommerce product tab.** When WooCommerce is active, each product gets a "Trademark check" tab where you save the brand the product is sold under and check it without leaving the product editor. The last verdict is remembered on the product.

**How billing works.** The plugin uses your own ONOMARK API account. A name check costs 100 credits for the first 500 checks in a month, then 75, then 50 (credit packs start at €10 for 1,000 credits). New API accounts get 25 free trial credits, valid 15 days, no card required. If a check cannot be completed because a register source does not answer, the charge is refunded in full. Because every front-end check spends your credits, the form defaults to logged-in users only and includes a per-visitor daily limit; both can be changed in the settings.

**Coverage, stated plainly.** The API name search covers the United States and Canadian registers. It is a screening tool: it does not replace advice from a trademark attorney, and a "clear" verdict is not a guarantee that a name can be registered. Full written reports, including a logo comparison for the US and EU registers, are available at [onomark.com](https://onomark.com).

**External service.** This plugin connects to the ONOMARK API, operated by BE INGENIIS S.A.S. When a check runs, the name typed into the form and your API key are sent over HTTPS to the API gateway (`nqnqpbusjrsartwjfznu.supabase.co`) so the check can be performed and billed to your account. No other data leaves your site, and nothing is sent when no check is running. ONOMARK terms: https://onomark.com/terms/ — ONOMARK privacy policy: https://onomark.com/privacy/.

== Installation ==

1. Upload the `onomark-trademark-check` folder to `/wp-content/plugins/`, or install the plugin through the WordPress plugins screen.
2. Activate the plugin through the 'Plugins' screen in WordPress.
3. Go to Settings > ONOMARK Check and paste your ONOMARK API key. You can get a free key with trial credits in the [ONOMARK developer panel](https://onomark.com/developers/panel/).
4. Use the "Test connection" button (it runs one email validation, billed at 1 credit) to confirm the key works.
5. Add the `[onomark_check]` shortcode or the ONOMARK Check block to any page.

== Frequently Asked Questions ==

= Where do I get an API key? =

Create a free account at [onomark.com/developers](https://onomark.com/developers/) and generate a key in the developer panel. New accounts receive 25 free trial credits, valid 15 days, with no card required. Keys start with `onmk_`.

= How much does a check cost? =

Checks are billed by the ONOMARK API in prepaid credits: 100 credits per trademark name check for the first 500 checks in a calendar month, 75 credits up to 2,000, then 50. Credit packs cost €10 for 1,000 credits, €50 for 6,250 and €200 for 33,000, and paid credits never expire. The connection test on the settings page costs 1 credit.

= Which registers are searched? =

The United States and Canadian trademark registers. A separate ONOMARK service checks names together with a logo against the US and EU registers; it is available as a written report at onomark.com.

= Can visitors run checks on my site? =

Only if you allow it. By default the front-end form is limited to logged-in users, and a per-visitor daily limit (20 by default) applies either way. Both settings are on the plugin settings page. Checks you run yourself in wp-admin (settings page tool and WooCommerce tab) are not rate limited.

= What happens if a check fails? =

If a register source does not answer, the API refunds the charge in full and the plugin shows an error message. Failed checks do not count against the front-end daily limit.

= Does the plugin send my visitors' data anywhere? =

No. The only data sent to the ONOMARK API is the name being checked and your API key. Visitor IP addresses are never sent or stored; the rate limiter keeps only a one-day counter keyed by a hash of the IP address, stored as a WordPress transient on your own site.

= Is a "clear" verdict a guarantee I can use the name? =

No. The check is a screening tool over the registers listed above. Trademark risk also depends on unregistered rights, your goods and services, and the country you sell in. For an important launch, get a full report and advice from a trademark attorney.

== Screenshots ==

1. The front-end check form placed with the shortcode, showing a verdict and the closest matches.
2. Settings > ONOMARK Check: API key, access control, daily limit and the connection test.
3. The "Try a check" tool on the settings page.
4. The Trademark check tab on the WooCommerce product editor, with the saved brand name and last verdict.

== Changelog ==

= 1.1.0 =
* Paid-distribution build: Freemius SDK integrated for plugin licensing, updates and opt-in (the purchase buys the plugin; trademark checks keep consuming ONOMARK API credits exactly as before).

= 1.0.0 =
* First release: settings page with API key, access control and daily limit; [onomark_check] shortcode and Gutenberg block; WooCommerce product trademark-check tab; connection test.

== Upgrade Notice ==

= 1.1.0 =
Licensing build for the paid distribution channels. No change to how checks work or how API credits are billed.

= 1.0.0 =
First release.
