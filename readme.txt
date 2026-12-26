=== RAN Shop Teaser for Ecwid ===
Contributors: rocketsarenostalgic
Tags: ecwid, products, product grid, shop, block
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 8.0
<!-- x-release-please-start-version: -->
Stable tag: 1.3.2
<!-- x-release-please-end: -->
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/old-licenses/gpl-2.0.html

Show a few products from your Ecwid shop on any page or post. Pick a category, and names, photos and prices come straight from your shop.

== Description ==

If you sell through Ecwid, your products live on your shop page. The people reading your home page or your latest post may never get that far.

RAN Shop Teaser for Ecwid puts a small selection of your products where people are already reading. You choose a category from your shop, and the block shows each product's photo, name and price, with a link to buy it. It suits a museum, band, charity or maker whose site is mostly about something else, and who would like more visitors to notice the shop.

= An example =

Suppose you're a small museum with an exhibition opening. You make an Ecwid category called "Exhibition gifts" and add four products to it. Then you add the block to the exhibition page and choose that category.

When you change a price in Ecwid, the page catches up by itself, usually within about an hour. If a product sells out, it drops off the page. You don't have to edit the page either time.

= How it differs from Ecwid's own blocks =

Ecwid's plugin has a block that puts a category from your shop on a page, and blocks for a single product. Use those if you want people to browse or buy without leaving the page.

This block is for the step before that. It's only pictures, words and links, so it adds no shop scripts to the page, and it can look like the rest of your site.

= Making it yours =

The block starts with your theme's fonts and colors. You can:

* show from 1 to 24 products.
* make the photos landscape, square or portrait, with square, soft or round corners.
* change the size, color and weight of the names and prices.
* set the width of the cards and the space between them.
* keep sold-out products on the page, marked "Unavailable".

You see your real products in the editor while you do this.

= If Ecwid can't be reached =

Visitors see the last products the block loaded, for at least a week. They never see an error message. If there's nothing saved to show, the block stays empty for them.

= What you need =

You need an Ecwid shop on a plan that includes API access, which is how the block reads your products. You also need the official Ecwid plugin, connected to your shop.

The block doesn't add a shop page, a cart or a checkout. Ecwid still does all of that.

== Installation ==

1. Install the official Ecwid plugin and connect it to your shop.
2. In **Plugins → Add Plugin**, search for "RAN Shop Teaser for Ecwid", then install and activate it.
3. Edit a page and add the **RAN Shop Teaser for Ecwid** block.
4. In the block's settings, choose a category from **Ecwid category**. Your products should appear in the editor.

== Frequently Asked Questions ==

= Why is one of my products missing? =

Check that it has a photo, because the block leaves out products without one. It also leaves out products that are sold out, unless you turn on **Show unavailable products**, and any that you've turned off in Ecwid. If your Ecwid settings hide sold-out products across the whole shop, they stay hidden here too.

= I changed a product. Why does my page still show the old one? =

Your site keeps a copy of your products, so that it doesn't have to ask Ecwid every time someone visits. It can take about an hour to notice a change. To see it sooner, open the page in the editor, select the block and press **Refresh Ecwid data** in its settings. If the page was already open, reload it first. If your site has a caching plugin, you may need to clear that too.

= Can I choose products one by one? =

Not in the block. Make a category in Ecwid for the products you want, and choose that. If you don't want people to see the category in your shop, you can hide it in Ecwid and still use it here.

= Can I show different products on different pages? =

Yes. Each block has its own category, and you can have more than one on a page.

= Does it work with my theme? =

It should. It works in the block editor, and doesn't need a block theme.

= Can I use it without the Ecwid plugin? =

Yes, with some code. A developer can supply your store ID and API token with the `ran_ecwid_shop_teaser_store_id` and `ran_ecwid_shop_teaser_token` filters.

= Does it work on multisite? =

Yes. Each site shows products from the shop connected in its own Ecwid settings.

= What happens if I delete the plugin? =

The products disappear from your pages. Your shop doesn't change. The plugin has no settings to remove, and its saved copies of your products expire by themselves.

== External services ==

This plugin gets your products from Ecwid by Lightspeed.

* **When the block needs up-to-date products,** your site sends Ecwid your store ID, your API token, the category, how many products to show and the address of your shop page. This happens when someone visits a page with the block, or edits one. The plugin doesn't send Ecwid anything about the visitor, and never shows them your token.
* **When you choose a category in the editor,** your site also asks Ecwid for the names of your categories.
* **When someone views the page,** their browser loads the product photos from the address Ecwid gives for each one, usually on Ecwid's servers. Like any image on another website, this shares their IP address with that server.

You may need to mention this in your privacy policy. See Ecwid's [terms of service](https://www.ecwid.com/terms-of-service) and [privacy policy](https://www.ecwid.com/privacy-policy).

This plugin is made by [Rockets Are Nostalgic](https://rocketsarenostalgic.com/). It isn't affiliated with Ecwid or Lightspeed. We also make [other WordPress plugins](https://wordpress.org/plugins/author/rocketsarenostalgic/).

== Screenshots ==

1. A museum's exhibition page, with four products from its shop.
2. The block in the editor, with its category and product settings.
3. The same products with round photos and left-aligned text.

== Changelog ==

= 1.4.0 =

* The plugin has a new name. It used to be RAN Ecwid Shop Teaser. If you have that one, deactivate and delete it before you activate this one. The blocks on your pages will carry on working.
* Choose a category by its name instead of typing its ID. The list includes categories you've hidden in your shop.
* If everything in a category sells out or is removed, the old products no longer stay on the page.
* Products in a short last row are now the same width as the ones above them.
* If a category has nothing to show, the editor tells you what might be wrong.

See the [full history](https://github.com/RocketsAreNostalgic/ran-shop-teaser-for-ecwid/blob/main/CHANGELOG.md) on GitHub.
