# ONOMARK Trademark Check — WordPress plugin

Check a brand or product name against the live US and Canadian trademark
registers before you launch it, powered by the
[ONOMARK API](https://onomark.com/developers/).

**Download the installable plugin:** `onomark-trademark-check-1.0.0.zip`
(WP Admin → Plugins → Add New → Upload Plugin).

## What it does

- **Settings page** (Settings → ONOMARK Check): paste your own ONOMARK API
  key, choose who may run front-end checks (logged-in users by default),
  set a per-visitor daily limit, and test the connection (1 credit).
- **`[onomark_check]` shortcode and Gutenberg block**: a name-check form
  for any page — name + register (United States, Canada, or both) — that
  shows the verdict (conflict / high risk / review / clear), the closest
  matches and a plain-language explanation.
- **WooCommerce product tab**: when WooCommerce is active, each product
  gets a "Trademark check" tab to save the brand it is sold under and check
  it from the product editor; the last verdict is stored on the product.

## Billing

Checks run against your own ONOMARK API account and are billed in prepaid
credits: 100 credits per name check for the first 500 checks in a month,
then 75, then 50. New accounts get 25 free trial credits (15 days, no
card). A check that cannot be completed is refunded in full. Full written
reports, including a logo comparison for the US and EU registers, are at
[onomark.com](https://onomark.com).

## Notes

- The plugin talks to exactly one external service: the ONOMARK API
  gateway. The only data sent is the name being checked and your API key.
- WordPress.org directory metadata lives in `readme.txt`; directory assets
  (icons) live in `.wordpress-org/`.
- License: GPL-2.0-or-later. See `LICENSE`.

## Support

support@onomark.com — https://onomark.com/developers/
