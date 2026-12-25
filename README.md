# RAN Shop Teaser for Ecwid

RAN Shop Teaser for Ecwid is a standalone dynamic WordPress product-grid block.
Its canonical block name is `ran/ecwid-shop-teaser`.

## Features

- Provides editor previews, caching, and theme-independent baseline styling.
- Reads credentials from the installed Ecwid WordPress plugin by default.
- Safely renders last-good cached or filter-provided cards when Ecwid is
  unavailable.
- Keeps diagnostic information editor-only.

## Requirements

- WordPress 6.5 or newer.
- PHP 8.0 or newer.
- An Ecwid store integration, or filters that provide an Ecwid store ID and API
  token.

## Installation

1. Install the plugin in `wp-content/plugins/ran-shop-teaser-for-ecwid`.
2. Activate **RAN Shop Teaser for Ecwid** in WordPress administration.
3. Configure the Ecwid WordPress plugin, or supply credentials through the
   documented filters.

The committed `build/blocks/` directory is required at runtime. Deploy the
plugin with those compiled assets; the source `blocks/` directory is for
development rather than a production fallback.

### Switching from RAN Ecwid Shop Teaser

This plugin used to be called RAN Ecwid Shop Teaser. WordPress treats the two as
different plugins, so the old one won't update to this one. On each site:

1. Install RAN Shop Teaser for Ecwid.
2. Deactivate and delete RAN Ecwid Shop Teaser, then activate the new plugin.
   If both are active, the old one may keep running.
3. Open a page that uses the block and check that it shows your products. Your
   posts and Ecwid settings stay as they are.

## Usage

Insert **RAN Shop Teaser for Ecwid** from the core `Widgets` category. Choose a
category and the number of products in the block inspector. The list includes
categories that are hidden in your shop. If it can't be loaded, or the shop has
1,000 categories or more, enter the category ID instead.

Published visitors receive cards from Ecwid when available. If Ecwid fails, they
receive the last-good cache or valid filter-provided fallback cards. If Ecwid
answers but the category has nothing available, visitors see no products.

The editor uses these routes:

- `GET /ran-ecwid-shop-teaser/v1/ecwid-shop-teaser/categories`
- `POST /ran-ecwid-shop-teaser/v1/ecwid-shop-teaser/preview`
- `POST /ran-ecwid-shop-teaser/v1/ecwid-shop-teaser/refresh`

## External service

The plugin optionally retrieves product data from the Ecwid REST API through
the official Ecwid WordPress plugin or credentials supplied by its filters.
That request sends the configured store ID, API token, category ID, and product
query to Ecwid. In the block editor, the plugin also requests the names of the
store's categories. Both requests are made server-to-server and do not expose
the API token to visitors. Sites using this integration are responsible for
reviewing [Ecwid's terms of service](https://www.ecwid.com/terms-of-service) and
[privacy policy](https://www.ecwid.com/privacy-policy).

## Development

Development uses the shared Node 24.21.0 minimum (Node 24 only), with
pnpm 11.13.1. Run commands from this plugin directory:

```sh
pnpm install --frozen-lockfile
pnpm start
pnpm build
pnpm format:check
pnpm check
composer check
```

Source files live in `blocks/`. Rebuild `build/blocks/` after block changes and
commit the generated runtime assets with their source.

The root package uses the shared WordPress ESLint, Prettier and CSS baseline.
The private `tools/wordpress-build` workspace retains the published WordPress Scripts
30.27.0 compiler with its compatible dependencies. This separates its bundled
legacy lint dependencies from the checks we actually run, without replacing
the WordPress compiler or changing its browser targets, dependency extraction,
RTL output or block discovery. `pnpm install --frozen-lockfile` installs both
packages from one tracked lock; build and start still run from the plugin root.

See [QUALITY.md](QUALITY.md) for PHP source coverage, deterministic quality-tool
tests and the separate WordPress integration lane.

## Agent workflow

See [AGENTS.md](AGENTS.md) for the local Dex workflow, WordPress skills,
generated-asset rules, quality checks, and release guidance.

## Extensibility and compatibility

The plugin registers only `ran/ecwid-shop-teaser`. Rendered markup uses
`.ran-ecwid-shop-teaser*` and `.ran-ecwid-shop-teaser-card*` classes, with
`--ran-ecwid-shop-teaser--*` presentation variables.

Available filters include `ran_ecwid_shop_teaser_store_id`,
`ran_ecwid_shop_teaser_token`, `ran_ecwid_shop_teaser_query_args`,
`ran_ecwid_shop_teaser_product_url`, `ran_ecwid_shop_teaser_product_card`, and
`ran_ecwid_shop_teaser_static_fallback_products`. Fallback cards must supply
an ID, name, price, image URL and alt text, destination URL, and stock state.

## Accessibility and security

Product images require meaningful alternative text, and unavailable products
must preserve their visible state. Category IDs are scoped to their resolved
Ecwid store. Do not expose Ecwid API tokens in public markup or logs; public
fallbacks must not reveal diagnostic details.

## Release lifecycle

`Quality` qualifies ordinary PRs, exact Release Please candidates, and pushes
to protected `main`. It builds the deterministic ZIP and SHA-256 file, keeps
the detailed archive manifest in CI evidence, checks generated block assets
and POT, runs PHP standards and syntax checks, WordPress 6.5/PHP 8.0 and
WordPress 7.2/PHP 8.5 integration, Plugin Check, and installation of the
same ZIP in fresh WordPress.

After exact successful main Quality, the shared Profile B workflow runs Release
Please, which owns version, changelog, release PR, tag, and draft GitHub
Release. Profile B requires successful Quality on the exact release PR head
before its protected-main merge. After that merge, the new main Quality
produces an exact run/attempt artifact; Profile B verifies its promotion
manifest and SHA-256 digests, uploads only the tested ZIP and checksum to the
Release Please draft, publishes immutable, and reads back tag target and asset
digests. Recovery requires a fresh qualified change and a new version/tag.

The unpublished `1.2.3` proposal was superseded and has no tag or release.
WordPress.org publication is a separate optional downstream path and is
disabled by the committed deployment contract.

The read-only WordPress.org observer captures the exact promotion job's raw log
in a private temporary file. Its escape-sequence opt-out applies only to that
file download; the log is never printed and is removed on exit. Admission still
requires one exact pinned download block and verifies the original Quality
run/attempt, artifact, manifest and immutable release digests. Observer contract
tests always enforce this raw transport boundary with strict API fixtures. An
additional real-CLI probe runs against a local HTTP fixture when an installed
GitHub CLI advertises the escape guard; its absence or an older CLI does not
prevent the ordinary package checks.

## License

RAN Shop Teaser for Ecwid is licensed under the [GNU General Public License v2.0
or later](LICENSE) (`GPL-2.0-or-later`).

## Support and contributing

Report reproducible issues at
[RocketsAreNostalgic/ran-shop-teaser-for-ecwid](https://github.com/RocketsAreNostalgic/ran-shop-teaser-for-ecwid/issues).
Include the relevant lint and build output with changes.
