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
	/**
	 * Categories to ask for in one request.
	 *
	 * @var int
	 */
	const PAGE_SIZE = 100;

	/**
	 * Requests to make before giving up on a very large shop.
	 *
	 * @var int
	 */
	const MAX_PAGES = 10;

	/**
	 * Fields to ask for, which keeps the response small.
	 *
	 * @var string
	 */
	const RESPONSE_FIELDS = 'items(id,parentId,name,enabled),total,count,offset,limit';

	/**
	 * Ecwid API client.
	 *
	 * @var Client
	 */
	private Client $client;

	/**
	 * Set up the list, using a new API client unless one is given.
	 *
	 * @param Client|null $client Ecwid API client.
	 */
	public function __construct( $client = null ) {
		$this->client = $client instanceof Client ? $client : new Client();
	}

	/**
	 * Get categories sorted by path, such as "Clothing → T-shirts".
	 *
	 * Hidden categories are included because shops use them to pick products for
	 * a page without listing the category in the shop itself. A shop with as many
	 * categories as the limit gets an error rather than a list that may be incomplete.
	 *
	 * @return list<array{id:int,label:string}>|\WP_Error Categories, or the reason they can't be listed.
	 */
	public function get_categories(): array|\WP_Error {
		$categories = array();

		for ( $page = 0; ; $page++ ) {
			if ( self::MAX_PAGES <= $page ) {
				return new \WP_Error( 'ran_ecwid_shop_teaser_too_many_categories', __( 'This shop has too many categories to list.', 'ran-shop-teaser-for-ecwid' ) );
			}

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

		$labels = array();

		foreach ( array_keys( $categories ) as $id ) {
			$labels[ $id ] = $this->label( $id, $categories );
		}

		$uses = array_count_values( $labels );
		$list = array();

		foreach ( $labels as $id => $label ) {
			$list[] = array(
				'id'    => $id,
				'label' => 1 < $uses[ $label ] ? $label . ' #' . $id : $label,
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
	 * Build a category's label from its parents, its name and whether it's hidden.
	 *
	 * Stops if a category turns out to be its own ancestor.
	 *
	 * @param int                                                   $id         Category ID.
	 * @param array<int,array{name:string,parent:int,enabled:bool}> $categories Categories by ID.
	 * @return string
	 */
	private function label( int $id, array $categories ): string {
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
