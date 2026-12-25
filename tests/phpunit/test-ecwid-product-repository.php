<?php
/**
 * Product repository caching and fallback tests.
 *
 * @package RAN_Ecwid_Shop_Teaser
 */

use RAN\EcwidShopTeaser\Commerce\Ecwid\ProductRepository;

class RAN_Ecwid_Shop_Teaser_Product_Repository_Test extends WP_UnitTestCase {
	const ATTRIBUTES = array(
		'categoryId' => 7,
		'limit'      => 4,
	);

	/**
	 * Response returned for Ecwid product requests.
	 *
	 * @var array<string,mixed>
	 */
	private $response;

	/**
	 * Supply credentials and replace the Ecwid API with a controlled response.
	 *
	 * @return void
	 */
	public function set_up() {
		parent::set_up();

		add_filter(
			'ran_ecwid_shop_teaser_store_id',
			static function () {
				return 123;
			}
		);
		add_filter(
			'ran_ecwid_shop_teaser_token',
			static function () {
				return 'test-token';
			}
		);
		add_filter(
			'pre_http_request',
			function () {
				return $this->response;
			}
		);
	}

	/**
	 * Build an Ecwid API response.
	 *
	 * @param string $body Response body.
	 * @param int    $status HTTP status code.
	 * @return array<string,mixed>
	 */
	private function response( $body, $status = 200 ) {
		return array(
			'headers'  => array(),
			'body'     => $body,
			'response' => array(
				'code'    => $status,
				'message' => '',
			),
			'cookies'  => array(),
			'filename' => null,
		);
	}

	/**
	 * Build a response with one product.
	 *
	 * @param bool $in_stock Whether the product is in stock.
	 * @return array<string,mixed>
	 */
	private function product_response( $in_stock = true ) {
		return $this->response(
			(string) wp_json_encode(
				array(
					'items' => array(
						array(
							'id'       => 1,
							'name'     => 'Poster',
							'enabled'  => true,
							'inStock'  => $in_stock,
							'imageUrl' => 'https://example.com/poster.jpg',
							'url'      => 'https://example.com/poster/',
						),
					),
					'total' => 1,
				)
			)
		);
	}

	/**
	 * Responses in which Ecwid has nothing for visitors to buy.
	 *
	 * @return array<string,array{0:bool}>
	 */
	public function empty_answers() {
		return array(
			'no products returned'  => array( false ),
			'only sold-out product' => array( true ),
		);
	}

	/**
	 * Remove sold-out products, including from the copy used when Ecwid fails.
	 *
	 * @dataProvider empty_answers
	 *
	 * @param bool $sold_out Whether Ecwid returns the sold-out product.
	 * @return void
	 */
	public function test_empty_category_replaces_the_last_good_products( $sold_out ) {
		$repository     = new ProductRepository();
		$this->response = $this->product_response();
		$this->assertCount( 1, $repository->refresh_product_cards( self::ATTRIBUTES )['products'] );

		$this->response = $sold_out ? $this->product_response( false ) : $this->response( '{"items":[],"total":0}' );
		$result         = $repository->refresh_product_cards( self::ATTRIBUTES );
		$this->assertSame( array(), $result['products'] );
		$this->assertStringContainsString( 'no matching products', $result['message'] );

		$cached = $repository->get_product_cards( self::ATTRIBUTES );
		$this->assertSame( 'fresh-cache', $cached['source'] );
		$this->assertSame( array(), $cached['products'] );
		$this->assertStringContainsString( 'no matching products', $cached['message'] );

		$this->response = $this->response( '', 503 );
		$this->assertSame( array(), $repository->refresh_product_cards( self::ATTRIBUTES )['products'] );
	}

	/**
	 * Unusable Ecwid answers.
	 *
	 * @return array<string,array{0:string,1:int}>
	 */
	public function failures() {
		return array(
			'server error'     => array( '', 503 ),
			'invalid JSON'     => array( 'not json', 200 ),
			'no list of items' => array( '{"errorMessage":"Try later"}', 200 ),
		);
	}

	/**
	 * Keep showing the last good products when Ecwid fails.
	 *
	 * @dataProvider failures
	 *
	 * @param string $body Response body.
	 * @param int    $status HTTP status code.
	 * @return void
	 */
	public function test_failure_keeps_the_last_good_products( $body, $status ) {
		$repository     = new ProductRepository();
		$this->response = $this->product_response();
		$repository->refresh_product_cards( self::ATTRIBUTES );

		$this->response = $this->response( $body, $status );
		$result         = $repository->refresh_product_cards( self::ATTRIBUTES );

		$this->assertSame( 'last-good-cache', $result['source'] );
		$this->assertSame( 'Poster', $result['products'][0]['name'] );
	}

	/**
	 * Reserve filter-provided products for failures, not for an empty category.
	 *
	 * @return void
	 */
	public function test_empty_category_does_not_show_fallback_products() {
		add_filter(
			'ran_ecwid_shop_teaser_static_fallback_products',
			static function () {
				return array(
					array(
						'id'        => 9,
						'name'      => 'Fallback',
						'image_url' => 'https://example.com/fallback.jpg',
						'url'       => 'https://example.com/fallback/',
					),
				);
			}
		);
		$repository = new ProductRepository();

		$this->response = $this->response( '{"items":[],"total":0}' );
		$empty          = $repository->refresh_product_cards( self::ATTRIBUTES );
		$this->assertSame( array(), $empty['products'] );

		$this->response = $this->response( '', 503 );
		$failed         = $repository->refresh_product_cards( self::ATTRIBUTES );
		$this->assertSame( 'filter-fallback', $failed['source'] );
		$this->assertSame( array( 'Fallback' ), wp_list_pluck( $failed['products'], 'name' ) );
	}
}
