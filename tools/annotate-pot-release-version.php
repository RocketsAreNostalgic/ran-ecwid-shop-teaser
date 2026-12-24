<?php
/**
 * Normalize generated metadata and restore the Release Please annotation.
 *
 * WP-CLI derives the bug-report slug from the checkout directory and writes
 * environment-specific creation and generator metadata. Remove that source of
 * drift so regenerating the POT is reproducible across local worktrees and CI.
 *
 * @package RAN_Ecwid_Shop_Teaser
 */

// phpcs:disable WordPress.WP.AlternativeFunctions -- Standalone CLI process; WordPress and its filesystem API are not loaded.

$ran_ecwid_path     = dirname( __DIR__ ) . '/languages/ran-shop-teaser-for-ecwid.pot';
$ran_ecwid_contents = file_get_contents( $ran_ecwid_path );

if ( false === $ran_ecwid_contents ) {
	fwrite( STDERR, "Could not read the translation template.\n" );
	exit( 1 );
}

$ran_ecwid_contents = preg_replace(
	'/^"Report-Msgid-Bugs-To:.*\\\\n"$/m',
	'"Report-Msgid-Bugs-To: https://wordpress.org/support/plugin/ran-shop-teaser-for-ecwid\\n"',
	$ran_ecwid_contents,
	1
);
$ran_ecwid_contents = preg_replace( '/^"(?:POT-Creation-Date|X-Generator):.*\\\\n"\R?/m', '', $ran_ecwid_contents );

if (
	null === $ran_ecwid_contents ||
	! str_contains( $ran_ecwid_contents, '"Report-Msgid-Bugs-To: https://wordpress.org/support/plugin/ran-shop-teaser-for-ecwid\\n"' )
) {
	fwrite( STDERR, "Could not normalize the translation template metadata.\n" );
	exit( 1 );
}

$ran_ecwid_start = '# x-release-please-start-version';
$ran_ecwid_end   = '# x-release-please-end';

$ran_ecwid_contents = str_replace( array( $ran_ecwid_start . "\n", $ran_ecwid_end . "\n" ), '', $ran_ecwid_contents );

$ran_ecwid_header_end = strpos( $ran_ecwid_contents, "\n\n", strpos( $ran_ecwid_contents, 'msgid ""' ) );

if ( false === $ran_ecwid_header_end ) {
	fwrite( STDERR, "Could not find the translation template header.\n" );
	exit( 1 );
}

$ran_ecwid_contents = substr_replace(
	$ran_ecwid_contents,
	"\n" . $ran_ecwid_end,
	$ran_ecwid_header_end,
	0
);

$ran_ecwid_header_start = strrpos( substr( $ran_ecwid_contents, 0, strpos( $ran_ecwid_contents, 'msgid ""' ) ), "\n" );

if ( false === $ran_ecwid_header_start ) {
	fwrite( STDERR, "Could not find the translation template header start.\n" );
	exit( 1 );
}

$ran_ecwid_contents = substr_replace(
	$ran_ecwid_contents,
	"\n" . $ran_ecwid_start,
	$ran_ecwid_header_start,
	0
);

if ( false === file_put_contents( $ran_ecwid_path, $ran_ecwid_contents ) ) {
	fwrite( STDERR, "Could not write the translation template.\n" );
	exit( 1 );
}
