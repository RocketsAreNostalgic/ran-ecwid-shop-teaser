<?php
/**
 * Ecwid category list for the block editor.
 *
 * @package RAN_Ecwid_Shop_Teaser
 */

namespace RAN\EcwidShopTeaser\Commerce\Ecwid;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Lists a store's categories, including hidden ones, with their full path as the label.
 */
final class CategoryRepository {
	const PAGE_SIZE       = 100;
	const MAX_PAGES       = 10;
	const RESPONSE_FIELDS = 'items(id,parentId,name,enabled),total,count,offset,limit';

	/**
	 * Direct REST client.
	 *
	 * @var Client
	 */
	private $client;

	/**
	 * Constructor.
	 *
	 * @param Client|null $client Direct REST client.
	 */
	public function __construct( $client = null ) {
		$this->client = $client instanceof Client ? $client : new Client();
	}

	/**
	 * Get categories sorted by path, such as "Clothing → T-shirts".
	 *
	 * Hidden categories are included because shops use them to pick products for
	 * a page without listing the category in the shop itself.
	 *
	 * @return array<int,array{id:int,label:string}>|\WP_Error
	 */
	public function get_categories() {
		$categories = array();

		for ( $page = 0; $page < self::MAX_PAGES; $page++ ) {
			$result = $this->client->get_categories(
				array(
					'hidden_categories' => 'true',
					'limit'             => self::PAGE_SIZE,
					'offset'            => $page * self::PAGE_SIZE,
					'responseFields'    => self::RESPONSE_FIELDS,
				)
			);

			if ( is_wp_error( $result ) ) {
				return $result;
			}

			foreach ( $result->items as $item ) {
				$id = absint( $item->id ?? 0 );

				if ( 0 < $id ) {
					$categories[ $id ] = array(
						'name'    => sanitize_text_field( (string) ( $item->name ?? '' ) ),
						// phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Ecwid API response field.
						'parent'  => absint( $item->parentId ?? 0 ),
						'enabled' => ! isset( $item->enabled ) || (bool) $item->enabled,
					);
				}
			}

			if ( count( $result->items ) < self::PAGE_SIZE ) {
				break;
			}
		}

		$list = array();

		foreach ( array_keys( $categories ) as $id ) {
			$list[] = array(
				'id'    => $id,
				'label' => $this->label( $id, $categories ),
			);
		}

		usort(
			$list,
			static function ( $a, $b ) {
				return strnatcasecmp( $a['label'], $b['label'] );
			}
		);

		return $list;
	}

	/**
	 * Build a category's label from its parents, its name and whether it is hidden.
	 *
	 * @param int                                                            $id Category ID.
	 * @param array<int,array{name:string,parent:int,enabled:bool}> $categories Categories by ID.
	 * @return string
	 */
	private function label( $id, $categories ) {
		$names   = array();
		$current = $id;

		while ( isset( $categories[ $current ] ) && ! isset( $names[ $current ] ) ) {
			$name = $categories[ $current ]['name'];
			// translators: %d: Ecwid category ID.
			$names[ $current ] = '' !== $name ? $name : sprintf( __( 'Category %d', 'ran-shop-teaser-for-ecwid' ), $current );
			$current           = $categories[ $current ]['parent'];
		}

		$path = implode( ' → ', array_reverse( $names ) );

		return $categories[ $id ]['enabled']
			? $path
			/* translators: %s: category name. */
			: sprintf( __( '%s (hidden in your shop)', 'ran-shop-teaser-for-ecwid' ), $path );
	}
}
