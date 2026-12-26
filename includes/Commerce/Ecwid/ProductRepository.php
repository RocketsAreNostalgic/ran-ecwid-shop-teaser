<?php
/**
 * Products for the block, and what to show when Ecwid can't be reached.
 *
 * @package RAN_Ecwid_Shop_Teaser
 */

namespace RAN\EcwidShopTeaser\Commerce\Ecwid;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Loads products from Ecwid, saves them for a while, and falls back to older ones if Ecwid fails.
 *
 * @phpstan-type ProductCard array{id:int,name:string,price:string,image_url:string,image_alt:string,url:string,enabled:bool,in_stock:bool}
 */
final class ProductRepository {
	/**
	 * Fields to ask for in direct requests, which keeps the response small.
	 *
	 * @var string
	 */
	const RESPONSE_FIELDS = 'items(id,name,enabled,inStock,defaultDisplayedPriceFormatted,imageUrl,thumbnailUrl,media,url),total,count,offset,limit';

	/**
	 * Access to the installed Ecwid plugin, which is asked first.
	 *
	 * @var EcwidPluginAdapter
	 */
	private EcwidPluginAdapter $adapter;

	/**
	 * Ecwid API client, for when the Ecwid plugin has no products to give.
	 *
	 * @var Client
	 */
	private Client $client;

	/**
	 * Why the last fetch failed, or an empty string.
	 *
	 * @var string
	 */
	private string $last_error_message = '';

	/**
	 * Set up the repository, using the installed Ecwid plugin and a new API client unless they're given.
	 *
	 * @param EcwidPluginAdapter|null $adapter Access to the Ecwid plugin.
	 * @param Client|null             $client Ecwid API client.
	 */
	public function __construct( $adapter = null, $client = null ) {
		$this->adapter = $adapter instanceof EcwidPluginAdapter ? $adapter : new EcwidPluginAdapter();
		$this->client  = $client instanceof Client ? $client : new Client( new Credentials( $this->adapter ) );
	}

	/**
	 * Get the products for a block, from the saved copy when it's still fresh.
	 *
	 * After a failure, Ecwid isn't asked again for two minutes, so an outage
	 * doesn't slow down every page view.
	 *
	 * @param array<string,mixed> $attributes Block attributes.
	 * @return array{products:array<int,ProductCard>,source:string,message:string} Products, where they came from, and a message for editors.
	 */
	public function get_product_cards( $attributes ): array {
		$query = $this->query_from_attributes( $attributes );

		if ( 0 >= $query['category'] ) {
			return array(
				'products' => array(),
				'source'   => 'missing-category',
				'message'  => __( 'Choose an Ecwid category before publishing this product grid.', 'ran-shop-teaser-for-ecwid' ),
			);
		}

		$fresh = get_transient( $this->fresh_cache_key( $query ) );

		if ( is_array( $fresh ) ) {
			return array(
				'products' => $fresh,
				'source'   => 'fresh-cache',
				'message'  => $this->no_products_message( $fresh ),
			);
		}

		$cached_failure = get_transient( $this->negative_cache_key( $query ) );

		if ( false !== $cached_failure ) {
			$message = is_string( $cached_failure ) && '' !== $cached_failure
				? $cached_failure
				: __( 'Ecwid is temporarily unavailable.', 'ran-shop-teaser-for-ecwid' );

			return $this->fallback_response( $query, $message, $attributes );
		}

		return $this->load_product_cards( $query, $attributes );
	}

	/**
	 * Discard the fresh copy and any recent failure, and load the products again.
	 *
	 * The last good products are kept, in case Ecwid can't be reached.
	 *
	 * @param array<string,mixed> $attributes Block attributes.
	 * @return array{products:array<int,ProductCard>,source:string,message:string} Products, where they came from, and a message for editors.
	 */
	public function refresh_product_cards( $attributes ): array {
		$query = $this->query_from_attributes( $attributes );

		if ( 0 >= $query['category'] ) {
			return array(
				'products' => array(),
				'source'   => 'missing-category',
				'message'  => __( 'Choose an Ecwid category before refreshing this product grid.', 'ran-shop-teaser-for-ecwid' ),
			);
		}

		delete_transient( $this->fresh_cache_key( $query ) );
		delete_transient( $this->negative_cache_key( $query ) );

		return $this->load_product_cards( $query, $attributes );
	}

	/**
	 * Load products, save the outcome, and fall back only when Ecwid fails.
	 *
	 * An empty category is a valid answer. It replaces the last good products, so
	 * sold-out or removed products don't stay on the page.
	 *
	 * @param array{store_id:int,category:int,limit:int,show_unavailable:bool} $query Normalized query.
	 * @param array<string,mixed>                                              $attributes Block attributes.
	 * @return array{products:array<int,ProductCard>,source:string,message:string} Products, where they came from, and a message for editors.
	 */
	private function load_product_cards( array $query, $attributes ): array {
		$products = $this->fetch_product_cards( $query );

		if ( is_array( $products ) ) {
			$ttl = max( 60, absint( $attributes['cacheTtl'] ?? 300 ) );
			set_transient( $this->fresh_cache_key( $query ), $products, $ttl );

			if ( empty( $products ) ) {
				delete_transient( $this->last_good_cache_key( $query ) );
			} else {
				set_transient( $this->last_good_cache_key( $query ), $products, WEEK_IN_SECONDS );
			}

			return array(
				'products' => $products,
				'source'   => 'ecwid',
				'message'  => $this->no_products_message( $products ),
			);
		}

		$message = '' !== $this->last_error_message
			? $this->last_error_message
			: __( 'Ecwid product data could not be loaded.', 'ran-shop-teaser-for-ecwid' );

		set_transient( $this->negative_cache_key( $query ), $message, 2 * MINUTE_IN_SECONDS );
		$this->maybe_log_fallback_message( $query, $message );

		return $this->fallback_response( $query, $message, $attributes );
	}

	/**
	 * Explain to editors why a successful answer has nothing to show.
	 *
	 * @param array<int,ProductCard> $products Product cards.
	 * @return string Message, or an empty string when there are products.
	 */
	private function no_products_message( array $products ) {
		return empty( $products )
			? __( 'This category has no products to show. Products need a photo, and must be in stock unless you show unavailable products.', 'ran-shop-teaser-for-ecwid' )
			: '';
	}

	/**
	 * Turn block attributes into a query that's safe to use in requests and cache keys.
	 *
	 * @param array<string,mixed> $attributes Block attributes.
	 * @return array{store_id:int,category:int,limit:int,show_unavailable:bool}
	 */
	private function query_from_attributes( $attributes ): array {
		$show_unavailable = ! empty( $attributes['showUnavailable'] );
		$credentials      = new Credentials( $this->adapter );

		$query = array(
			'store_id'         => $credentials->get_store_id(),
			'category'         => absint( $attributes['categoryId'] ?? 0 ),
			'limit'            => min( 24, max( 1, absint( $attributes['limit'] ?? 12 ) ) ),
			'show_unavailable' => $show_unavailable,
		);

		/**
		 * Filters the normalized Ecwid product query for a product grid.
		 *
		 * The category ID is scoped to the resolved Ecwid store ID. The returned
		 * array is normalized again before cache keys or API requests are built.
		 *
		 * @param array<string,mixed> $query Normalized query.
		 * @param array<string,mixed> $attributes Block attributes.
		 */
		$filtered_query = apply_filters( 'ran_ecwid_shop_teaser_query_args', $query, $attributes );

		if ( ! is_array( $filtered_query ) ) {
			return $query;
		}

		return array(
			'store_id'         => absint( $filtered_query['store_id'] ?? $query['store_id'] ),
			'category'         => absint( $filtered_query['category'] ?? $query['category'] ),
			'limit'            => min( 24, max( 1, absint( $filtered_query['limit'] ?? $query['limit'] ) ) ),
			'show_unavailable' => array_key_exists( 'show_unavailable', $filtered_query ) ? ! empty( $filtered_query['show_unavailable'] ) : $query['show_unavailable'],
		);
	}

	/**
	 * Fetch cards through the Ecwid plugin first, then directly from Ecwid.
	 *
	 * @param array{store_id:int,category:int,limit:int,show_unavailable:bool} $query Normalized query.
	 * @return list<ProductCard>|false Cards, which are empty when nothing matches, or false when Ecwid gave no usable answer.
	 */
	private function fetch_product_cards( array $query ): array|false {
		$this->last_error_message = '';

		$plugin_result = $this->adapter->search_products( $this->request_params( $query, false ) );
		$cards         = $this->normalize_result( $plugin_result, $query );

		if ( ! empty( $cards ) ) {
			return $cards;
		}

		// The Ecwid plugin can't filter by stock, so ask again in case its results were all sold out.
		$result = $this->client->search_products( $this->request_params( $query, true ) );

		if ( ! is_wp_error( $result ) ) {
			return $this->normalize_result( $result, $query );
		}

		// Without credentials for direct requests, the Ecwid plugin is the only source.
		if ( 'ran_ecwid_shop_teaser_missing_credentials' === $result->get_error_code() && $this->has_every_product( $plugin_result ) ) {
			return array();
		}

		$this->last_error_message = $this->format_wp_error_message( $result );

		return false;
	}

	/**
	 * Tell whether a result lists the whole category, so nothing was left out by the limit.
	 *
	 * @param mixed $result Search result, which should be an object.
	 * @return bool
	 */
	private function has_every_product( $result ): bool {
		return is_object( $result )
			&& isset( $result->items, $result->total )
			&& is_array( $result->items )
			&& absint( $result->total ) <= count( $result->items );
	}

	/**
	 * Describe a failed request to editors, with the HTTP status when there is one.
	 *
	 * @param \WP_Error $error Reason the request failed.
	 * @return string
	 */
	private function format_wp_error_message( \WP_Error $error ): string {
		$data        = $error->get_error_data();
		$status_code = is_array( $data ) && isset( $data['status'] ) ? absint( $data['status'] ) : 0;
		$message     = $error->get_error_message();

		if ( 0 < $status_code ) {
			return sprintf(
				/* translators: 1: HTTP status code. 2: Error message. */
				__( 'Direct Ecwid REST request failed with HTTP %1$d: %2$s', 'ran-shop-teaser-for-ecwid' ),
				$status_code,
				$message
			);
		}

		return sprintf(
			/* translators: %s: Error message. */
			__( 'Direct Ecwid REST request failed: %s', 'ran-shop-teaser-for-ecwid' ),
			$message
		);
	}

	/**
	 * Write a failure to the debug log when WordPress has one, and never to the page.
	 *
	 * @param array{store_id:int,category:int,limit:int,show_unavailable:bool} $query Normalized query.
	 * @param string                                                           $message Failure message.
	 * @return void
	 */
	private function maybe_log_fallback_message( array $query, $message ): void {
		if ( ! defined( 'WP_DEBUG_LOG' ) || ! WP_DEBUG_LOG || '' === $message ) {
			return;
		}

		error_log( // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			sprintf(
				'[ran-shop-teaser-for-ecwid] Ecwid product grid fallback for store %d, category %d, limit %d: %s',
				absint( $query['store_id'] ?? 0 ),
				absint( $query['category'] ?? 0 ),
				absint( $query['limit'] ?? 0 ),
				$message
			)
		);
	}

	/**
	 * Build the search parameters for one of the two ways to reach Ecwid.
	 *
	 * @param array{store_id:int,category:int,limit:int,show_unavailable:bool} $query Normalized query.
	 * @param bool                                                             $include_response_fields Whether to name the fields to return, which only direct requests support.
	 * @return array<string,mixed>
	 */
	private function request_params( array $query, bool $include_response_fields ): array {
		$params = array(
			'category' => $query['category'],
			'limit'    => $query['limit'],
		);

		if ( empty( $query['show_unavailable'] ) ) {
			$params['enabled'] = 'true';
			$params['inStock'] = 'true';
		}

		if ( $include_response_fields ) {
			$params['responseFields'] = self::RESPONSE_FIELDS;
		}

		return $params;
	}

	/**
	 * Turn an Ecwid answer into cards, leaving out products that can't be shown.
	 *
	 * @param mixed                                                            $result Search result, which should be an object with an `items` array.
	 * @param array{store_id:int,category:int,limit:int,show_unavailable:bool} $query Normalized query.
	 * @return list<ProductCard>
	 */
	private function normalize_result( $result, array $query ): array {
		if ( ! is_object( $result ) || empty( $result->items ) || ! is_array( $result->items ) ) {
			return array();
		}

		$cards = array();

		foreach ( $result->items as $item ) {
			$card = $this->normalize_product( $item, $query );

			if ( ! empty( $card ) ) {
				$cards[] = $card;
			}
		}

		return $cards;
	}

	/**
	 * Turn one Ecwid product into a card.
	 *
	 * A product needs an ID, a name, a photo and an address. Sold-out and disabled
	 * products are left out unless the block shows unavailable ones.
	 *
	 * @param mixed                                                            $product Product from Ecwid, which should be an object.
	 * @param array{store_id:int,category:int,limit:int,show_unavailable:bool} $query Normalized query.
	 * @return ProductCard|array{} Card, or an empty array to leave the product out.
	 */
	private function normalize_product( $product, array $query ): array {
		$id      = absint( $product->id ?? 0 );
		$name    = isset( $product->name ) ? trim( (string) $product->name ) : '';
		$enabled = ! isset( $product->enabled ) || (bool) $product->enabled;
		// phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Ecwid API response field.
		$in_stock = ! isset( $product->inStock ) || (bool) $product->inStock;

		if ( 0 >= $id || '' === $name ) {
			return array();
		}

		if ( empty( $query['show_unavailable'] ) && ( ! $enabled || ! $in_stock ) ) {
			return array();
		}

		$image_url = $this->get_product_image_url( $product );
		$url       = isset( $product->url ) ? (string) $product->url : '';

		if ( '' === $url ) {
			$url = $this->adapter->get_product_url( $id );
		}

		/**
		 * Filters a product URL before it is used in product-card data.
		 *
		 * @param string              $url Product URL.
		 * @param int                 $id Ecwid product ID.
		 * @param object              $product Raw Ecwid product object.
		 * @param array<string,mixed> $query Normalized query.
		 */
		$url = apply_filters( 'ran_ecwid_shop_teaser_product_url', $url, $id, $product, $query );
		$url = is_string( $url ) ? esc_url_raw( $url ) : '';

		if ( '' === $url || '' === $image_url ) {
			return array();
		}

		$card = array(
			'id'        => $id,
			'name'      => $name,
			// phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Ecwid API response field.
			'price'     => isset( $product->defaultDisplayedPriceFormatted ) ? (string) $product->defaultDisplayedPriceFormatted : '',
			'image_url' => $image_url,
			'image_alt' => $this->get_product_image_alt( $product, $name ),
			'url'       => $url,
			'enabled'   => $enabled,
			'in_stock'  => $in_stock,
		);

		/**
		 * Filters normalized product-card data before it is cached or rendered.
		 *
		 * Return an empty value to remove the product from the grid.
		 *
		 * @param array<string,mixed> $card Normalized card data.
		 * @param object              $product Raw Ecwid product object.
		 * @param array<string,mixed> $query Normalized query.
		 */
		$card = apply_filters( 'ran_ecwid_shop_teaser_product_card', $card, $product, $query );

		return $this->normalize_product_card( $card );
	}

	/**
	 * Find the address of a product's photo, trying the main one before the gallery.
	 *
	 * @param object $product Product from Ecwid.
	 * @return string Address, or an empty string when the product has no photo.
	 */
	private function get_product_image_url( $product ): string {
		foreach ( array( 'imageUrl', 'thumbnailUrl', 'originalImageUrl' ) as $field ) {
			if ( ! empty( $product->{$field} ) && is_string( $product->{$field} ) ) {
				return $product->{$field};
			}
		}

		if ( ! empty( $product->media->images ) && is_array( $product->media->images ) ) {
			foreach ( $product->media->images as $image ) {
				foreach ( array( 'imageOriginalUrl', 'imageUrl', 'thumbnailUrl' ) as $field ) {
					if ( ! empty( $image->{$field} ) && is_string( $image->{$field} ) ) {
						return $image->{$field};
					}
				}
			}
		}

		return '';
	}

	/**
	 * Find a description of a product's photo for people who can't see it.
	 *
	 * @param object $product Product from Ecwid.
	 * @param string $fallback Text to use when Ecwid has no description.
	 * @return string
	 */
	private function get_product_image_alt( $product, string $fallback ): string {
		if ( ! empty( $product->media->images ) && is_array( $product->media->images ) ) {
			foreach ( $product->media->images as $image ) {
				if ( ! empty( $image->alt ) && is_string( $image->alt ) ) {
					return $image->alt;
				}
			}
		}

		return $fallback;
	}

	/**
	 * Choose what to show when Ecwid fails: the last good products, then any from the fallback filter.
	 *
	 * @param array{store_id:int,category:int,limit:int,show_unavailable:bool} $query Normalized query.
	 * @param string                                                           $message Reason for the failure, for editors.
	 * @param array<string,mixed>                                              $attributes Block attributes.
	 * @return array{products:array<int,ProductCard>,source:string,message:string} Products, where they came from, and a message for editors.
	 */
	private function fallback_response( array $query, $message, $attributes ): array {
		$last_good = get_transient( $this->last_good_cache_key( $query ) );

		if ( is_array( $last_good ) && ! empty( $last_good ) ) {
			return array(
				'products' => $last_good,
				'source'   => 'last-good-cache',
				'message'  => $message,
			);
		}

		if ( isset( $attributes['staticFallbackEnabled'] ) && false === $attributes['staticFallbackEnabled'] ) {
			return array(
				'products' => array(),
				'source'   => 'fallback-disabled',
				'message'  => $message,
			);
		}

		$fallback_products = $this->static_fallback_products( $query, $attributes );

		if ( empty( $fallback_products ) ) {
			return array(
				'products' => array(),
				'source'   => 'fallback-empty',
				'message'  => $message,
			);
		}

		return array(
			'products' => $fallback_products,
			'source'   => 'filter-fallback',
			'message'  => $message,
		);
	}

	/**
	 * Get replacement products from other code on the site. The plugin has none of its own.
	 *
	 * @param array{store_id:int,category:int,limit:int,show_unavailable:bool} $query Normalized query.
	 * @param array<string,mixed>                                              $attributes Block attributes.
	 * @return list<ProductCard>
	 */
	private function static_fallback_products( array $query, $attributes ): array {
		/**
		 * Filters fallback products used when live Ecwid data and last-good
		 * cache are unavailable.
		 *
		 * Generic plugin runtime provides no site-specific products. Themes or
		 * companion plugins can return product-card arrays with id, name, price,
		 * image_url, image_alt, url, enabled, and in_stock keys.
		 *
		 * @param array<int,array<string,mixed>> $products Fallback products.
		 * @param array<string,mixed>            $query Normalized query.
		 * @param array<string,mixed>            $attributes Block attributes.
		 */
		$products = apply_filters( 'ran_ecwid_shop_teaser_static_fallback_products', array(), $query, $attributes );

		return $this->normalize_product_cards( $products );
	}

	/**
	 * Clean a list of cards supplied by a filter, leaving out any that can't be shown.
	 *
	 * @param mixed $products List of cards, which should be an array.
	 * @return list<ProductCard>
	 */
	private function normalize_product_cards( $products ): array {
		if ( ! is_array( $products ) ) {
			return array();
		}

		$normalized = array();

		foreach ( $products as $product ) {
			$card = $this->normalize_product_card( $product );

			if ( ! empty( $card ) ) {
				$normalized[] = $card;
			}
		}

		return $normalized;
	}

	/**
	 * Clean one card after filters have run, because a filter can return anything.
	 *
	 * @param mixed $product Card, which should be an array.
	 * @return ProductCard|array{} Card, or an empty array when the name, photo or address is missing.
	 */
	private function normalize_product_card( $product ): array {
		if ( ! is_array( $product ) ) {
			return array();
		}

		$name      = sanitize_text_field( (string) ( $product['name'] ?? '' ) );
		$image_url = esc_url_raw( (string) ( $product['image_url'] ?? '' ) );
		$url       = esc_url_raw( (string) ( $product['url'] ?? '' ) );

		if ( '' === $name || '' === $image_url || '' === $url ) {
			return array();
		}

		$image_alt = sanitize_text_field( (string) ( $product['image_alt'] ?? '' ) );

		if ( '' === $image_alt ) {
			$image_alt = $name;
		}

		return array(
			'id'        => absint( $product['id'] ?? 0 ),
			'name'      => $name,
			'price'     => sanitize_text_field( (string) ( $product['price'] ?? '' ) ),
			'image_url' => $image_url,
			'image_alt' => $image_alt,
			'url'       => $url,
			'enabled'   => ! isset( $product['enabled'] ) || (bool) $product['enabled'],
			'in_stock'  => ! isset( $product['in_stock'] ) || (bool) $product['in_stock'],
		);
	}

	/**
	 * Name the saved copy that's used until it's due to be checked again.
	 *
	 * @param array{store_id:int,category:int,limit:int,show_unavailable:bool} $query Normalized query.
	 * @return string
	 */
	private function fresh_cache_key( array $query ): string {
		return 'ran_ecwid_shop_teaser_' . md5( wp_json_encode( $query ) );
	}

	/**
	 * Name the copy that's kept for a week, in case Ecwid can't be reached.
	 *
	 * @param array{store_id:int,category:int,limit:int,show_unavailable:bool} $query Normalized query.
	 * @return string
	 */
	private function last_good_cache_key( array $query ): string {
		return 'ran_ecwid_shop_teaser_last_' . md5( wp_json_encode( array( $query['store_id'], $query['category'], $query['limit'], $query['show_unavailable'] ) ) );
	}

	/**
	 * Name the record of a recent failure, which stops repeated requests.
	 *
	 * @param array{store_id:int,category:int,limit:int,show_unavailable:bool} $query Normalized query.
	 * @return string
	 */
	private function negative_cache_key( array $query ): string {
		return 'ran_ecwid_shop_teaser_fail_' . md5( wp_json_encode( $query ) );
	}
}
