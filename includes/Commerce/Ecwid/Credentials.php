<?php
/**
 * Ecwid credential access.
 *
 * @package RAN_Ecwid_Shop_Teaser
 */

namespace RAN\EcwidShopTeaser\Commerce\Ecwid;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads the store ID and API token from the Ecwid plugin, and lets filters replace them.
 */
final class Credentials {
	/**
	 * Access to the installed Ecwid plugin, which supplies the defaults.
	 *
	 * @var EcwidPluginAdapter
	 */
	private EcwidPluginAdapter $adapter;

	/**
	 * Set up the credentials, using the installed Ecwid plugin unless an adapter is given.
	 *
	 * @param EcwidPluginAdapter|null $adapter Access to the Ecwid plugin.
	 */
	public function __construct( $adapter = null ) {
		$this->adapter = $adapter instanceof EcwidPluginAdapter ? $adapter : new EcwidPluginAdapter();
	}

	/**
	 * Get the store to read products from, after other code has had a chance to change it.
	 *
	 * @return int Store ID, or 0 when none is configured.
	 */
	public function get_store_id(): int {
		$store_id = $this->adapter->get_store_id();

		/**
		 * Filters the Ecwid store ID used by the product grid.
		 *
		 * The installed Ecwid plugin is the default provider, but themes or
		 * companion plugins may supply credentials without adding block UI.
		 *
		 * @param int                $store_id Resolved Ecwid store ID.
		 * @param EcwidPluginAdapter $adapter Ecwid plugin adapter.
		 */
		return absint( apply_filters( 'ran_ecwid_shop_teaser_store_id', $store_id, $this->adapter ) );
	}

	/**
	 * Get the API token for direct requests. Never print or log it.
	 *
	 * @return string Token, or an empty string when none is available.
	 */
	public function get_token(): string {
		$token = $this->adapter->get_token();

		/**
		 * Filters the Ecwid API token used by the product grid.
		 *
		 * Return an empty string to disable direct REST access. Never expose the
		 * token in rendered markup, logs, or public diagnostics.
		 *
		 * @param string             $token Resolved Ecwid API token.
		 * @param EcwidPluginAdapter $adapter Ecwid plugin adapter.
		 */
		$token = apply_filters( 'ran_ecwid_shop_teaser_token', $token, $this->adapter );

		return is_string( $token ) ? $token : '';
	}

	/**
	 * Tell whether there's both a store ID and a token, so a direct request can be made.
	 *
	 * @return bool
	 */
	public function is_available(): bool {
		return 0 < $this->get_store_id() && '' !== $this->get_token();
	}
}
