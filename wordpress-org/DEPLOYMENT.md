# WordPress.org deployment

**RAN Shop Teaser for Ecwid technical documentation** · Rockets Are Nostalgic

---

Publishing to WordPress.org is turned off. While `enabled` is `false` in [`deployment.json`](deployment.json), releases go only to GitHub, and the deployment script refuses to run.

When it's on, each new GitHub release that isn't a prerelease is also sent to WordPress.org. The workflow first checks that the release files are the ones CI tested. A problem on the WordPress.org side doesn't affect the GitHub release.

## Turn it on

Do this only after WordPress.org has approved the plugin and given it a slug.

1. On GitHub, create an environment named `wordpress-org` that needs a reviewer's approval and only accepts the `main` branch. Add `WORDPRESS_ORG_USERNAME` and `WORDPRESS_ORG_PASSWORD` to it, and nowhere else.
2. In `deployment.json`, set `wordpressOrgSlug` to the approved slug and `enabled` to `true`.
3. Set `syncListingAssets` to `true` only if the images in `wordpress-org/assets/` should be sent too. They replace the ones on WordPress.org.
4. Merge the change through a reviewed pull request. It applies from the next release.

## If a deployment fails

Run the failed workflow again. If the version is already on WordPress.org with the same files, the run finishes without changing anything.

The script stops rather than guess when WordPress.org has different files for that version, has a newer version, or has the new files in `trunk` without a tag. The last one means an earlier run stopped partway. Don't work around it by changing `trunk` by hand. Fix the cause and publish a new version.

## Where next

- [Releases](../RELEASE.md): how a version is built and published.
- [Quality checks](../QUALITY.md): how to run the checks on your own computer.
