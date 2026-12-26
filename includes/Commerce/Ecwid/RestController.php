<?php
/**
 * REST routes used by the block in the editor.
 *
 * @package RAN_Ecwid_Shop_Teaser
 */

namespace RAN\EcwidShopTeaser\Commerce\Ecwid;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Gives the block editor its product preview, refresh button and category list.
 */
final class RestController {
	/**
	 * Namespace of the editor's routes.
	 *
	 * @var string
	 */
	const REST_NAMESPACE = 'ran-ecwid-shop-teaser/v1';

	/**
	 * Register the editor's preview, refresh and category routes.
	 *
	 * @return void
	 */
	public static function register(): void {
		register_rest_route(
			self::REST_NAMESPACE,
			'/ecwid-shop-teaser/preview',
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( self::class, 'preview_product_grid' ),
				'permission_callback' => array( self::class, 'can_refresh' ),
				'args'                => self::route_args(),
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/ecwid-shop-teaser/refresh',
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( self::class, 'refresh_product_grid' ),
				'permission_callback' => array( self::class, 'can_refresh' ),
				'args'                => self::route_args(),
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/ecwid-shop-teaser/categories',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( self::class, 'list_categories' ),
				'permission_callback' => array( self::class, 'can_refresh' ),
			)
		);
	}

	/**
	 * List the store's categories for the block's category setting.
	 *
	 * @return \WP_REST_Response|\WP_Error Categories, or the reason they can't be listed.
	 */
	public static function list_categories(): \WP_REST_Response|\WP_Error {
		return rest_ensure_response( ( new CategoryRepository() )->get_categories() );
	}

	/**
	 * Describe the settings that the preview and refresh routes accept.
	 *
	 * @return array<string,array<string,mixed>>
	 */
	private static function route_args(): array {
		return array(
			'categoryId'            => array(
				'type'              => 'integer',
				'required'          => true,
				'sanitize_callback' => 'absint',
			),
			'limit'                 => array(
				'type'              => 'integer',
				'default'           => 12,
				'sanitize_callback' => 'absint',
			),
			'showUnavailable'       => array(
				'type'    => 'boolean',
				'default' => false,
			),
			'cacheTtl'              => array(
				'type'              => 'integer',
				'default'           => 300,
				'sanitize_callback' => 'absint',
			),
			'staticFallbackEnabled' => array(
				'type'    => 'boolean',
				'default' => true,
			),
		);
	}

	/**
	 * Allow the routes only for people who can edit posts, because they use the shop's API access.
	 *
	 * @return bool
	 */
	public static function can_refresh(): bool {
		return current_user_can( 'edit_posts' );
	}

	/**
	 * Get products for the editor preview, using the saved copy when there is one.
	 *
	 * @param \WP_REST_Request $request Request with the block's settings.
	 * @return \WP_REST_Response
	 */
	public static function preview_product_grid( $request ): \WP_REST_Response {
		$repository = new ProductRepository();
		$result     = $repository->get_product_cards( self::attributes_from_request( $request ) );

		return self::response_from_result( $result );
	}

	/**
	 * Discard this plugin's saved copy for one set of block settings, and load the products again.
	 *
	 * @param \WP_REST_Request $request Request with the block's settings.
	 * @return \WP_REST_Response
	 */
	public static function refresh_product_grid( $request ): \WP_REST_Response {
		$repository = new ProductRepository();
		$result     = $repository->refresh_product_cards( self::attributes_from_request( $request ) );

		return self::response_from_result( $result );
	}

	/**
	 * Pick out the block settings that decide which products to load.
	 *
	 * @param \WP_REST_Request $request Request with the block's settings.
	 * @return array<string,mixed> Block attributes.
	 */
	private static function attributes_from_request( $request ): array {
		return array(
			'categoryId'            => $request->get_param( 'categoryId' ),
			'limit'                 => $request->get_param( 'limit' ),
			'showUnavailable'       => $request->get_param( 'showUnavailable' ),
			'cacheTtl'              => $request->get_param( 'cacheTtl' ),
			'staticFallbackEnabled' => $request->get_param( 'staticFallbackEnabled' ),
		);
	}

	/**
	 * Turn loaded products into the response that the editor preview expects.
	 *
	 * @param array{products:array<int,array<string,mixed>>,source:string,message:string} $result Products, where they came from, and a message for editors.
	 * @return \WP_REST_Response
	 */
	private static function response_from_result( array $result ): \WP_REST_Response {
		return rest_ensure_response(
			array(
				'count'    => count( $result['products'] ),
				'source'   => $result['source'],
				'message'  => $result['message'],
				'products' => array_map( array( self::class, 'serialize_product' ), $result['products'] ),
			)
		);
	}

	/**
	 * Reduce a product card to the fields the preview shows, and clean each one.
	 *
	 * @param array<string,mixed> $product Product card. It may come from a cache, so nothing about it is assumed.
	 * @return array{id:int,name:string,price:string,image_url:string,image_alt:string,url:string}
	 */
	private static function serialize_product( $product ): array {
		return array(
			'id'        => absint( $product['id'] ?? 0 ),
			'name'      => sanitize_text_field( (string) ( $product['name'] ?? '' ) ),
			'price'     => sanitize_text_field( (string) ( $product['price'] ?? '' ) ),
			'image_url' => esc_url_raw( (string) ( $product['image_url'] ?? '' ) ),
			'image_alt' => sanitize_text_field( (string) ( $product['image_alt'] ?? '' ) ),
			'url'       => esc_url_raw( (string) ( $product['url'] ?? '' ) ),
		);
	}
}
