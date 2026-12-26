# RAN Shop Teaser for Ecwid

**Overview** · Rockets Are Nostalgic

---

RAN Shop Teaser for Ecwid puts a few products from your Ecwid shop on any page or post. You choose a category, and the block shows each product's photo, name and price, with a link to buy it.

It suits a site that's mostly about something else, such as a museum, band or charity, where many visitors never open the shop page. When a price changes in Ecwid, or a product sells out, the page catches up by itself.

For example, a museum with a new exhibition might make an Ecwid category for the gifts that go with it, then add the block to the exhibition page:

![An exhibition page with four products below the text. Each has a photo, a name and a price.](https://raw.githubusercontent.com/RocketsAreNostalgic/ran-shop-teaser-for-ecwid/main/wordpress-org/assets/screenshot-1.jpg)

## What you need

- WordPress 6.5 or newer.
- PHP 8.0 or newer.
- An Ecwid shop on a plan that includes API access, which is how the block reads your products.
- The official Ecwid plugin, connected to your shop. A developer can [supply the details in code](#for-developers) instead.

## Install

1. Download `ran-shop-teaser-for-ecwid-<version>.zip` from [Releases](https://github.com/RocketsAreNostalgic/ran-shop-teaser-for-ecwid/releases). Don't use GitHub's **Source code** archives.
2. In WordPress, open **Plugins → Add Plugin → Upload Plugin**, upload the ZIP, and activate **RAN Shop Teaser for Ecwid**.

The plugin doesn't update itself. To update, upload the ZIP from a newer release the same way, and let WordPress replace the installed version. Your blocks keep their settings.

**If you have RAN Ecwid Shop Teaser,** that's this plugin under its old name. WordPress treats them as two plugins, so one won't replace the other. Install this one, deactivate and delete the old one, then activate this one. If both are active, the old one may keep running. Blocks already on your pages will carry on working.

## Use

1. Edit a page or post, and add the **RAN Shop Teaser for Ecwid** block from the Widgets section.
2. In the block's settings, choose a category from **Ecwid category**. Your products should appear in the editor.
3. Choose how many products to show, from 1 to 24.

The list of categories includes any that you've hidden in your shop, so you can make a category only for this block. If the list can't be loaded, or your shop has 1,000 categories or more, you can enter the category's ID instead.

The block starts with your theme's fonts and colors. In its settings you can change the shape of the photos, the width of the cards, the space between them, and the size, weight and color of the names and prices.

Your site keeps a copy of your products, so it can take about an hour to notice a change in Ecwid. To see it sooner, open the page in the editor, select the block and choose **Refresh Ecwid data**. If the page was already open, reload it first.

## For developers

You can use the block without the Ecwid plugin by supplying the store ID and API token in code. Keep the token out of your theme, for example in a constant in `wp-config.php`:

```php
add_filter( 'ran_ecwid_shop_teaser_store_id', fn() => 1234567 );
add_filter( 'ran_ecwid_shop_teaser_token', fn() => MY_ECWID_TOKEN );
```

These filters change what the block shows:

- `ran_ecwid_shop_teaser_query_args`: the category, the number of products, and whether to include unavailable ones.
- `ran_ecwid_shop_teaser_product_url`: the address that a product links to.
- `ran_ecwid_shop_teaser_product_card`: a product's details. Return an empty value to leave the product out.
- `ran_ecwid_shop_teaser_static_fallback_products`: products to show when Ecwid can't be reached and there's no saved copy. Each one is an array with `id`, `name`, `price`, `image_url`, `image_alt`, `url`, `enabled` and `in_stock`. It needs at least a name, an image and a URL.

Changes from the URL and card filters are saved with the products, so choose **Refresh Ecwid data** after you edit them.

To style the block in your theme, use the classes that start with `ran-ecwid-shop-teaser`.

## Limits worth knowing first

- **Products that don't appear:** the block leaves out products without a photo. It also leaves out products that are sold out, unless you turn on **Show unavailable products**. If your Ecwid settings hide sold-out products across the whole shop, they stay hidden here too.
- **Choosing products:** you choose a category, not single products. Each block has one category, and a page can have more than one block.
- **No shop pages:** the block doesn't add a shop page, a cart or a checkout. Ecwid still does all of that.
- **If Ecwid can't be reached:** visitors see the last products the block loaded, for at least a week. After that, or if nothing was saved, they see nothing. They never see an error, but people who can edit posts see a message that says why the block is empty.
- **On multisite:** each site shows products from the shop in its own Ecwid settings.
- **Deleting the plugin:** the products disappear from your pages, and your shop doesn't change. The plugin has no settings to remove, and its saved copies expire by themselves.
- **Privacy:** your site sends Ecwid your store ID, your API token, the category, how many products to show and the address of your shop page. It doesn't send anything about your visitors, and it never shows them the token. Product photos load straight from the address Ecwid gives for each one, so each visitor's browser contacts that server, which can see their IP address. You're responsible for your own Ecwid account and for telling your visitors about this. See Ecwid's [terms of service](https://www.ecwid.com/terms-of-service) and [privacy policy](https://www.ecwid.com/privacy-policy).

## Where next

- [Quality checks](https://github.com/RocketsAreNostalgic/ran-shop-teaser-for-ecwid/blob/main/QUALITY.md): how to run the checks on your own computer.
- [Releases](https://github.com/RocketsAreNostalgic/ran-shop-teaser-for-ecwid/blob/main/RELEASE.md): how a version is built and published.
- [Support](https://github.com/RocketsAreNostalgic/.github/blob/main/SUPPORT.md): what to include in a question or bug report, and what to leave out.
- [Contributing](https://github.com/RocketsAreNostalgic/.github/blob/main/CONTRIBUTING.md): how to report issues and suggest changes.
- [Security](https://github.com/RocketsAreNostalgic/.github/blob/main/SECURITY.md): how to report a security problem privately.

## License

Licensed under [GPL-2.0-or-later](LICENSE). The license doesn't cover the Rockets Are Nostalgic™ name and logos, which are our trademarks. This project is independent, and isn't affiliated with or endorsed by WordPress, Ecwid or Lightspeed.
