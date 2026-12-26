<?php
/**
 * Constants that PHPStan can't see, because the plugin or WordPress sets them at runtime.
 *
 * @package RAN_Ecwid_Shop_Teaser
 */

define( 'RAN_ECWID_SHOP_TEASER_PLUGIN_DIR', dirname( __DIR__, 2 ) . '/' );
// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- WordPress core constant, missing from the stubs.
define( 'MINUTE_IN_SECONDS', 60 );
// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- WordPress core constant, missing from the stubs.
define( 'WEEK_IN_SECONDS', 604800 );
