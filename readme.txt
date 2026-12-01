=== Graffiti Shops by System Boys ===
Contributors: systemboys
Tags: woocommerce, variations, color swatches, bulk order, spray paint
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.1.21
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

One-screen bulk variation ordering and color/image/label swatches for WooCommerce stores with many variations.

== Description ==

Graffiti Shops by System Boys adds two tools to any WooCommerce variable
product, built for stores with large catalogs (many colors, sizes or
finishes per product) — the typical case for a spray paint store for
graffiti art, though it works just as well on any store with variable
products:

* **Bulk Variation Input** — replaces the native variation dropdown with a
  grid, one line per color/variation (name, stock and a quantity field),
  with a live total next to the add-to-cart button. Customers can order
  several different variations at once, instead of repeating "pick
  variation → add to cart" one at a time.
* **Variation Swatches** — turns WooCommerce's native variation dropdown
  into visual swatches (color circles, image thumbnails or text labels)
  for each attribute term, with automatic out-of-stock detection and
  optimized for catalogs with 200+ variations per product.
* **Styles** — a settings screen with a live preview to customize the
  font, size, corners, spacing and +/- button style of the Bulk Variation
  Input grid, no CSS required.

All three modules are free with no usage limitations — they work the same
whether a product has 5 variations or 500.

= Pro version =

A Pro version of this same plugin exists with additional modules for
stores that sell by box/pack, manage customer role-based pricing
(wholesale, distributor...), or need a quick bulk stock/price management
screen. The Pro version is not required for the free modules above to
work at 100%.

== Installation ==

1. Upload the `graffiti-shops-by-system-boys` folder to
   `/wp-content/plugins/`, or install the plugin directly from
   Plugins → Add New.
2. Activate "Graffiti Shops by System Boys" from the Plugins menu.
3. Go to any existing variable product (or create one) with exactly two
   variation attributes (for example, color and size/capacity), create
   the variations, and save the product. In the "Bulk Variation Input"
   panel in the sidebar, activate the grid and choose which attribute
   goes in rows and which in columns. Check that the grid now appears on
   the product's public page, instead of the native dropdown.
4. To pick the color/image/label for each attribute term, go to
   Products → Attributes → Configure terms and edit any term: you'll see
   a new field depending on the attribute type (Color, Image or Label)
   you chose for that attribute under Products → Attributes.
5. Customize the grid's appearance from GraffShops → Styles, in the admin
   menu.

== Frequently Asked Questions ==

= Do I need to configure anything for the Bulk Variation Input grid to show up? =

Yes: the product needs exactly two variation attributes — for example,
one for color and one for size/capacity (like "400ml"). On the product's
edit screen, add both attributes, create the variations for every
combination you want to sell, and save the product. Once saved, the
"Bulk Variation Input" panel in the sidebar lets you activate the grid
and choose which attribute goes in rows and which in columns. Products
with only one variation attribute, or more than two, aren't supported —
the panel will tell you so instead of showing the row/column pickers.

= Do I need to configure anything for the swatches to show up? =

Yes, two steps: first, under Products → Attributes, choose the "Color",
"Image" or "Label" type for the attribute you want (for example, the
attribute you use for your products' color). Second, under Products →
Attributes → Configure terms, edit each term and fill in the color,
upload the image, or type the label.

= Does it work with products that aren't spray paint? =

Yes. Both free modules work with any WooCommerce variable product, with
no logic specific to paint or graffiti.

= How many variations does it support? =

It's been tested on real catalogs with 200+ variations per product. Above
a configurable threshold, the swatches module uses a lighter, cached
version of the data so it doesn't slow down page load.

= Can I disable the swatches on a specific product? =

Yes, there's a "Disable swatches" switch on that product's editor that
reverts to WooCommerce's native dropdown just for it.

= What's the difference with the Pro version? =

The Pro version adds entirely new modules (box/pack sales, customer
role-based pricing, bulk stock management, B2B content) — it doesn't
change or limit anything in the three free modules described above.

== Screenshots ==

1. Bulk Variation Input grid on a product page, one line per variation
   with a live total next to the add-to-cart button.
2. Color swatches on a product's variation dropdown.
3. The "GraffShops → Styles" admin screen, with a live preview of the
   grid.
4. Color field for an attribute term under Products → Attributes →
   Configure terms.

== Changelog ==

= 1.1.21 =
* Internal: addressed WordPress.org plugin review feedback about internal
  code prefixes not being recognized as uniquely tied to this plugin -
  renamed the B2B, Fixed Pack and Stock Manager modules' classes/
  constants/functions to be rooted in the plugin's own GSSB_ prefix, and
  renamed the Freemius SDK wrapper function to match it too. No behavior
  change, no change to the free feature set.

= 1.1.20 =
* Internal: documented (via PHPCS inline annotations) several already-safe
  patterns the automated WordPress.org review scanner can't see on its own
  (nonce verification done in a shared helper method or via WooCommerce's
  own product-save nonce, WooCommerce-specific sanitizers like wc_clean(),
  array input sanitized per-field after the raw read, wc_help_tip()'s own
  internal escaping). No behavior change, no change to the free feature
  set.

= 1.1.19 =
* Addressed WordPress.org plugin review feedback: the shared admin menu
  slug ("graffshops") wasn't unique enough, so it's now prefixed
  ("gssb-graffshops").

= 1.1.18 =
* Fixed a fatal error in Bulk Variation Input when a variable product has
  no variation attributes configured (for example, right after the Catalog
  Seed licensing cleanup clears an unlicensed product). The grid now
  renders empty instead of crashing the page.
* Internal: removed the temporary admin test button used while verifying
  the Catalog Seed licensing cleanup in 1.1.13-1.1.17. No change to the
  free feature set.

= 1.1.17 =
* Internal: fixed the Catalog Seed licensing safety net not re-wiping a
  product on a second license downgrade if it had already been wiped once
  before and was later restored by a Premium/Pro re-import - the daily
  cleanup task was permanently skipping it. No change to the free feature
  set.

= 1.1.16 =
* Internal: the Catalog Seed importer now also flags a product as
  imported when it reconciles an already-existing SKU, not only when it
  creates a brand new one - fixes a case where a re-imported product's
  global attributes were correctly cleared on license downgrade but the
  product itself stayed published instead of reverting to draft. No
  change to the free feature set.

= 1.1.15 =
* Internal: the Catalog Seed licensing safety net now also covers the
  global product attributes created by the importer (Products ->
  Attributes), not just the imported products themselves. No change to
  the free feature set.

= 1.1.14 =
* Internal: the Catalog Seed importer's licensing safety net now also
  permanently clears imported attributes/variations on a daily schedule
  while the license isn't Premium/Pro, in addition to the instant
  hide-from-storefront guard. No change to the free feature set.

= 1.1.13 =
* Internal: licensing safety net for the premium Catalog Seed importer,
  no change to the free feature set.

= 1.1.12 =
* Hardened input sanitization in the Styles settings screen and in the
  Variation Swatches "add new term" AJAX endpoint.
* Replaced a couple of direct database queries with WooCommerce's own
  cached/public attribute APIs.

= 1.1.6 =
* Updated the bundled Freemius SDK to 2.13.5 (security update released
  independently of their regular schedule).

= 1.1.5 =
* Fixed a bug where Bulk Variation Input could reject a valid cart
  submission and report no stock available.
* Fixed the live preview on the Styles settings page not updating for
  font, size, border radius, gap, shadow or layout changes.
* Fixed the "add new term" swatch modal in Variation Swatches not
  working after the v1.1.0 internal rename.

= 1.1.0 =
* Addressed WordPress.org plugin review feedback: moved inline `<style>`
  output to `wp_enqueue_style()`/`wp_add_inline_style()`, hardened nonce
  and POST data sanitization in Bulk Variation Input, and lengthened all
  internal code prefixes to at least 4 characters.

= 1.0.9 =
* Fixed Plugin URI and Author URI being identical in the plugin header
  (WordPress.org requires them to be different).

= 1.0.8 =
* Clarified in the FAQ and installation steps that Bulk Variation Input
  requires exactly two variation attributes, created variations and a
  saved product before the row/column pickers appear.

= 1.0.7 =
* First public release. Includes the Bulk Variation Input, Variation
  Swatches and Styles modules.
