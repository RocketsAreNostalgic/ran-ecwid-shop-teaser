<?php
/**
 * Guarded adapter around the installed Ecwid plugin.
 *
 * @package RAN_Ecwid_Shop_Teaser
 */

namespace RAN\EcwidShopTeaser\Commerce\Ecwid;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Uses the Ecwid plugin's functions only when they exist, so this plugin works without it.
 */
final class EcwidPluginAdapter {
	/**
	 * Get the store ID saved by the Ecwid plugin.
	 *
	 * @return int Store ID, or 0 when none is saved.
	 */
	public function get_store_id(): int {
		if ( function_exists( 'get_ecwid_store_id' ) ) {
			return absint( get_ecwid_store_id() );
		}

		return absint( get_option( 'ecwid_store_id' ) );
	}

	/**
	 * Get the API token held by the Ecwid plugin. Never print or log it.
	 *
	 * @return string Token, or an empty string when the plugin is missing or not connected.
	 */
	public function get_token(): string {
		if ( class_exists( '\Ecwid_Api_V3' ) && is_callable( array( '\Ecwid_Api_V3', 'get_token' ) ) ) {
			$token = \Ecwid_Api_V3::get_token();

			if ( is_string( $token ) ) {
				return $token;
			}
		}

		return '';
	}

	/**
	 * Search products through the Ecwid plugin, which keeps its own cache of the answers.
	 *
	 * @param array<string,mixed> $params Search parameters.
	 * @return mixed What the Ecwid plugin returned: normally an object, or false when the search failed. False too when the plugin isn't active.
	 */
	public function search_products( $params ) {
		if ( ! class_exists( '\Ecwid_Api_V3' ) ) {
			return false;
		}

		$api = new \Ecwid_Api_V3();

		if ( ! is_callable( array( $api, 'search_products' ) ) ) {
			return false;
		}

		return $api->search_products( $params );
	}

	/**
	 * Build the address of a product on this site, for products that Ecwid sent without one.
	 *
	 * @param int $product_id Product ID.
	 * @return string
	 */
	public function get_product_url( $product_id ) {
		if ( class_exists( '\Ecwid_Store_Page' ) && is_callable( array( '\Ecwid_Store_Page', 'get_product_url_default_fallback' ) ) ) {
			return (string) \Ecwid_Store_Page::get_product_url_default_fallback( $product_id );
		}

		if ( class_exists( '\Ecwid_Store_Page' ) && is_callable( array( '\Ecwid_Store_Page', 'get_store_url' ) ) ) {
			return trailingslashit( (string) \Ecwid_Store_Page::get_store_url() ) . '#!/p/' . absint( $product_id );
		}

		return home_url( '/shop/#!/p/' . absint( $product_id ) );
	}
}
