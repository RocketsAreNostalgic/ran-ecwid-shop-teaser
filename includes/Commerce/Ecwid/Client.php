<?php
/**
 * Direct requests to the Ecwid REST API.
 *
 * @package RAN_Ecwid_Shop_Teaser
 */

namespace RAN\EcwidShopTeaser\Commerce\Ecwid;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads products and categories straight from Ecwid, without the Ecwid plugin's cache.
 */
final class Client {
	/**
	 * Source of the store ID and API token, read again for each request.
	 *
	 * @var Credentials
	 */
	private Credentials $credentials;

	/**
	 * Set up the client, reading credentials the usual way unless they're given.
	 *
	 * @param Credentials|null $credentials Source of the store ID and API token.
	 */
	public function __construct( $credentials = null ) {
		$this->credentials = $credentials instanceof Credentials ? $credentials : new Credentials();
	}

	/**
	 * Ask Ecwid for products, such as those in one category.
	 *
	 * @param array<string,mixed> $params Query parameters. Null and empty strings are left out of the request.
	 * @return object|\WP_Error Decoded response with an `items` array, or the reason there isn't one.
	 */
	public function search_products( $params ): object {
		return $this->get( 'products', $params );
	}

	/**
	 * Ask Ecwid for one page of the store's categories.
	 *
	 * @param array<string,mixed> $params Query parameters. Null and empty strings are left out of the request.
	 * @return object|\WP_Error Decoded response with an `items` array, or the reason there isn't one.
	 */
	public function get_categories( $params ): object {
		return $this->get( 'categories', $params );
	}

	/**
	 * Send an authenticated request and accept only a response that contains a list.
	 *
	 * The token goes in a header, so it never appears in the URL.
	 *
	 * @param string              $resource_name Either `products` or `categories`.
	 * @param array<string,mixed> $params        Query parameters. Null and empty strings are left out of the request.
	 * @return object|\WP_Error Decoded response with an `items` array, or the reason there isn't one.
	 */
	private function get( string $resource_name, $params ): object {
		$store_id = $this->credentials->get_store_id();
		$token    = $this->credentials->get_token();

		if ( 0 >= $store_id || '' === $token ) {
			return new \WP_Error(
				'ran_ecwid_shop_teaser_missing_credentials',
				__(
					'Activate and configure the official Ecwid plugin, or provide an Ecwid store ID and API token through the ran_ecwid_shop_teaser_store_id and ran_ecwid_shop_teaser_token filters.',
					'ran-shop-teaser-for-ecwid'
				)
			);
		}

		$url = add_query_arg(
			array_filter(
				$params,
				static function ( $value ) {
					return null !== $value && '' !== $value;
				}
			),
			sprintf(
				'https://app.ecwid.com/api/v3/%1$d/%2$s',
				$store_id,
				$resource_name
			)
		);

		$response = wp_remote_get(
			$url,
			array(
				'headers' => array(
					'Authorization' => 'Bearer ' . $token,
					'Accept'        => 'application/json',
				),
				'timeout' => 10,
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$status_code = wp_remote_retrieve_response_code( $response );

		if ( 200 !== $status_code ) {
			return new \WP_Error(
				'ran_ecwid_shop_teaser_bad_response',
				__( 'Ecwid returned an unexpected response.', 'ran-shop-teaser-for-ecwid' ),
				array( 'status' => $status_code )
			);
		}

		$data = json_decode( wp_remote_retrieve_body( $response ) );

		if ( ! is_object( $data ) ) {
			return new \WP_Error( 'ran_ecwid_shop_teaser_bad_json', __( 'Ecwid returned invalid JSON.', 'ran-shop-teaser-for-ecwid' ) );
		}

		if ( ! isset( $data->items ) || ! is_array( $data->items ) ) {
			return new \WP_Error( 'ran_ecwid_shop_teaser_bad_response', __( 'Ecwid returned an unexpected response.', 'ran-shop-teaser-for-ecwid' ) );
		}

		return $data;
	}
}
