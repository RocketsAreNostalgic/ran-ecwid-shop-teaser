# Releases

Release Please prepares each version from the commits on `main`. The shared [release workflow](https://github.com/RocketsAreNostalgic/.github/blob/main/docs/release/RELEASE_PROFILE_B.md) then publishes the exact ZIP that CI tested. Don't create tags or upload files by hand.

## Publish a version

1. Merge reviewed pull requests. After `Quality` passes on `main`, Release Please opens or updates a draft release pull request.
2. Check that `Quality` passed on that pull request, and that `readme.txt` has a changelog entry for the version. If GitHub is holding the `Quality` run for approval, approve it.
3. Mark the pull request ready for review, and merge it.
4. After `Quality` passes on `main` again, the ZIP and its checksum from that run are published on GitHub.
5. Check the published release. It can't be changed afterwards.

If a release is wrong, fix the cause and publish a new version. Never replace or rebuild an old one.

## Changelogs

Release Please writes `CHANGELOG.md` from commit titles, for developers. People who use the plugin read the changelog in `readme.txt`, and we write that by hand.

Add the `readme.txt` entry in the same pull request as the first change users will notice, under the next version number. Release Please gives a feature the next minor version and a fix the next patch version. If a later change raises that number, update the heading. No check looks for a missing entry, so look for it in review.

## Version numbers

Release Please keeps the version the same in the plugin header and its version constant, `readme.txt`, `package.json`, the translation template and `.release-please-manifest.json`. In most of them it finds the place to change by the `x-release-please` markers.

Keep the colons in the `readme.txt` markers. Without them, WordPress stops reading the headers there and misses the stable tag and license.

## Check the ZIP locally

```sh
pnpm release:verify
```

To keep a copy in `dist/`, run `bash scripts/create-release-assets.sh v<version>` with the current version. You also need `jq`, `unzip` and `sha256sum`.

Only the files listed in `tools/build-release.php` go in the ZIP: the main plugin file, `includes/`, `build/blocks/`, the translation template, `readme.txt` and `LICENSE`.

## Update the translation template

Run `pnpm i18n:pot` after you change any PHP or block source file, because the template records line numbers. Don't add translations to the plugin. They're made on WordPress.org once the plugin is listed there.

## Before submitting to WordPress.org

The first submission is made by hand, with the ZIP from a published GitHub release. Before you send it:

1. Confirm that the `rocketsarenostalgic` account and the name `ran-shop-teaser-for-ecwid` are still right.
2. Check `readme.txt` with the [WordPress.org readme validator](https://wordpress.org/plugins/developers/readme-validator/).
3. Install the ZIP on a clean site with the official Ecwid plugin connected to a shop. Check the preview in the editor, the products on the page, a sold-out product with **Show unavailable products** on, and that you can reach each product with the keyboard.
4. Make Ecwid unreachable, and check that the last products stay on the page. Check that a visitor who isn't logged in never sees an error.
5. Turn off the Ecwid plugin, and check that the block works with the store ID and token filters.
6. Confirm that the artwork and screenshots in `wordpress-org/assets/` are ours to use there, and still look like the plugin.

After approval, follow [WordPress.org deployment](wordpress-org/DEPLOYMENT.md) to turn on automatic publishing.
