# Quality checks

**RAN Shop Teaser for Ecwid technical documentation** · Rockets Are Nostalgic

---

Run these checks before you open a pull request. CI runs the same ones.

## What you need

- Node.js 24.21.0 and pnpm 11.13.1.
- PHP 8.0 or newer with the `zip` extension, and Composer 2.
- WP-CLI 2.12.0, for the translation template.
- Python 3 and `jq`.

```sh
composer install --no-interaction
pnpm install --frozen-lockfile
```

Installing the packages also turns on a commit hook. It rebuilds the block and the translation template when you change their source, and stops the commit if you haven't staged the results.

## Run the checks

```sh
composer check
pnpm check
pnpm check:generated
pnpm release:verify
```

- `composer check` covers PHP syntax, coding standards, tests of the PHP tools, and PHPStan at level 5.
- `pnpm check` covers `package.json`, JavaScript, styles and formatting. It also tests the script that checks a release before it goes to WordPress.org.
- `pnpm check:generated` rebuilds `build/blocks/` and the translation template, and fails if either differs from the committed files.
- `pnpm release:verify` builds the plugin ZIP twice, checks its contents and version and that both copies are identical, then discards them.

`composer standards:fix` and `pnpm format` fix most formatting problems for you.

Every function needs a docblock with types. The checks catch a missing JavaScript one, but not a missing PHP `@return`, so look for that in review. Leave native PHP types off values that come from block attributes, Ecwid, a cache or a filter. They can be anything, and a native type would turn a surprise into a fatal error.

After you change a file in `blocks/`, run `pnpm build` and commit `build/blocks/` with it. `pnpm start` rebuilds as you work. WordPress only loads the built files.

## Run the WordPress tests

These need the WordPress test library and a database you can throw away, because the tests empty it:

```sh
WP_TESTS_DIR=/path/to/wordpress-tests-lib composer test:integration
```

They use made-up Ecwid answers, so you don't need a shop.

## Checks that run only in CI

- CI runs the WordPress tests, and installs the ZIP on a new site, with the oldest and newest supported WordPress and PHP versions.
- [Plugin Check](https://github.com/RocketsAreNostalgic/.github/blob/main/docs/quality/QUALITY_WORKFLOWS.md#plugin-check) runs on the ZIP, and fails on errors and warnings.
- PHPStan has to cover every PHP file in the ZIP. If you add one outside the folders in `phpstan.neon.dist`, add it there too.

There are no automated browser tests, so try editor changes in the block editor.

## Where next

- [Overview](README.md): what the plugin does, and how to install and use it.
- [Releases](RELEASE.md): how a version is built and published.
- [WordPress.org deployment](wordpress-org/DEPLOYMENT.md): what turns on publishing there.
