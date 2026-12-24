<?php
/**
 * WordPress integration-test bootstrap.
 *
 * @package RAN_Ecwid_Shop_Teaser
 */

$ran_ecwid_tests_dir = getenv( 'WP_TESTS_DIR' );
$ran_ecwid_autoload  = dirname( __DIR__ ) . '/vendor/autoload.php';

if ( ! $ran_ecwid_tests_dir ) {
	$ran_ecwid_tests_dir = '/tmp/wordpress-tests-lib';
}

if ( ! file_exists( $ran_ecwid_tests_dir . '/includes/functions.php' ) ) {
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- Report missing test host before WordPress is loaded.
	fwrite( STDERR, "WordPress test library not found. Set WP_TESTS_DIR before running PHPUnit.\n" );
	exit( 1 );
}

if ( file_exists( $ran_ecwid_autoload ) ) {
	require_once $ran_ecwid_autoload;
}

if ( ! defined( 'WP_TESTS_PHPUNIT_POLYFILLS_PATH' ) ) {
	// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- WordPress's test bootstrap reads this constant.
	define( 'WP_TESTS_PHPUNIT_POLYFILLS_PATH', dirname( __DIR__ ) . '/vendor/yoast/phpunit-polyfills' );
}

require_once $ran_ecwid_tests_dir . '/includes/functions.php';

tests_add_filter(
	'muplugins_loaded',
	static function () {
		require dirname( __DIR__ ) . '/ran-shop-teaser-for-ecwid.php';
	}
);

require $ran_ecwid_tests_dir . '/includes/bootstrap.php';
