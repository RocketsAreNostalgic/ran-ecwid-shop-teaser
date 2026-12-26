<?php
/**
 * Template that WordPress includes to render the ran/ecwid-shop-teaser block.
 *
 * @package RAN_Ecwid_Shop_Teaser
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Block attributes, which WordPress defines before it includes this file.
 *
 * @var array<string, mixed> $attributes
 */

// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The renderer escapes dynamic values and returns complete block markup.
echo \RAN\EcwidShopTeaser\Commerce\Rendering\EcwidProductGrid::render( $attributes );
