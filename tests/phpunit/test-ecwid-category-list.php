<?php
/**
 * Category list tests.
 *
 * @package RAN_Ecwid_Shop_Teaser
 */

/**
 * Checks the category list against a stand-in store, without contacting Ecwid.
 */
class RAN_Ecwid_Shop_Teaser_Category_List_Test extends WP_UnitTestCase {
	const ROUTE = '/ran-ecwid-shop-teaser/v1/ecwid-shop-teaser/categories';

	/**
	 * Categories in the stand-in store, or null when Ecwid fails.
	 *
	 * @var array<int,array<string,mixed>>|null
	 */
	private $categories = array();

	/**
	 * Requested Ecwid URLs.
	 *
	 * @var array<int,string>
	 */
	private $urls = array();

	/**
	 * Supply credentials and replace the Ecwid API with a stand-in store.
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
		add_filter( 'pre_http_request', array( $this, 'respond' ), 10, 3 );
	}

	/**
	 * Answer one page of a category request.
	 *
	 * @param mixed               $response Preempted response.
	 * @param array<string,mixed> $request Request arguments.
	 * @param string              $url Request URL.
	 * @return array<string,mixed>
	 */
	public function respond( $response, $request, $url ) {
		$this->urls[] = $url;
		wp_parse_str( (string) wp_parse_url( $url, PHP_URL_QUERY ), $query );

		return array(
			'headers'  => array(),
			'body'     => (string) wp_json_encode(
				array( 'items' => array_slice( (array) $this->categories, absint( $query['offset'] ), absint( $query['limit'] ) ) )
			),
			'response' => array(
				'code'    => null === $this->categories ? 503 : 200,
				'message' => '',
			),
			'cookies'  => array(),
			'filename' => null,
		);
	}

	/**
	 * Request the list as a user with the given role.
	 *
	 * @param string $role User role.
	 * @return WP_REST_Response
	 */
	private function request_as( $role ) {
		wp_set_current_user( self::factory()->user->create( array( 'role' => $role ) ) );

		return rest_do_request( new WP_REST_Request( 'GET', self::ROUTE ) );
	}

	/**
	 * Name categories by path, mark hidden ones and sort them for people.
	 *
	 * @return void
	 */
	public function test_lists_categories_by_path_and_marks_hidden_ones() {
		$this->categories = array(
			array(
				'id'       => 3,
				'parentId' => 2,
				'name'     => 'T-shirts',
				'enabled'  => true,
			),
			array(
				'id'      => 2,
				'name'    => 'Clothing',
				'enabled' => true,
			),
			array(
				'id'      => 4,
				'name'    => 'Banner <b>picks</b>',
				'enabled' => false,
			),
			array(
				'id'       => 5,
				'parentId' => 99,
				'name'     => '',
				'enabled'  => true,
			),
		);

		$response = $this->request_as( 'contributor' );

		$this->assertSame( 200, $response->get_status() );
		$this->assertSame(
			array(
				array(
					'id'    => 4,
					'label' => 'Banner picks (hidden in your shop)',
				),
				array(
					'id'    => 5,
					'label' => 'Category 5',
				),
				array(
					'id'    => 2,
					'label' => 'Clothing',
				),
				array(
					'id'    => 3,
					'label' => 'Clothing → T-shirts',
				),
			),
			$response->get_data()
		);
		$this->assertStringContainsString( '/123/categories?hidden_categories=true', $this->urls[0] );
	}

	/**
	 * Read every page of a large store, and survive categories that contain each other.
	 *
	 * @return void
	 */
	public function test_reads_every_page_and_stops_at_loops() {
		for ( $id = 1; $id <= 150; $id++ ) {
			$this->categories[] = array(
				'id'   => $id,
				'name' => 'Item ' . $id,
			);
		}

		$this->categories[0]['parentId'] = 2;
		$this->categories[1]['parentId'] = 1;

		$data = $this->request_as( 'editor' )->get_data();

		$this->assertCount( 150, $data );
		$this->assertCount( 2, $this->urls );
		$this->assertContains( 'Item 2 → Item 1', wp_list_pluck( $data, 'label' ) );
	}

	/**
	 * Add the ID to categories that would otherwise look the same.
	 *
	 * @return void
	 */
	public function test_tells_categories_with_the_same_name_apart() {
		$this->categories = array(
			array(
				'id'   => 8,
				'name' => 'Banner',
			),
			array(
				'id'   => 9,
				'name' => 'Banner',
			),
		);

		$this->assertSame( array( 'Banner #8', 'Banner #9' ), wp_list_pluck( $this->request_as( 'editor' )->get_data(), 'label' ) );
	}

	/**
	 * Return an error, so the editor offers the ID box, instead of an incomplete list.
	 *
	 * @return void
	 */
	public function test_reports_a_store_with_too_many_categories() {
		$this->categories = array_fill( 0, 1001, array( 'id' => 1 ) );
		$response         = $this->request_as( 'editor' );

		$this->assertSame( 'ran_ecwid_shop_teaser_too_many_categories', $response->get_data()['code'] );
	}

	/**
	 * Return an error without credentials when Ecwid fails.
	 *
	 * @return void
	 */
	public function test_reports_a_failure() {
		$this->categories = null;
		$response         = $this->request_as( 'editor' );

		$this->assertTrue( $response->is_error() );
		$this->assertStringNotContainsString( 'test-token', (string) wp_json_encode( $response->get_data() ) );
	}

	/**
	 * Keep the list away from people who can't edit posts.
	 *
	 * @return void
	 */
	public function test_subscribers_cannot_read_the_list() {
		$this->assertSame( 403, $this->request_as( 'subscriber' )->get_status() );
		$this->assertSame( array(), $this->urls );
	}
}
