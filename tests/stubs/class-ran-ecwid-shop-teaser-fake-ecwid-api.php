<?php
/**
 * Stand-in for the official Ecwid plugin's API class.
 *
 * @package RAN_Ecwid_Shop_Teaser
 */

/**
 * Returns a controlled result in place of the Ecwid plugin's product search.
 */
class RAN_Ecwid_Shop_Teaser_Fake_Ecwid_Api {
	/**
	 * Result of the next search. The Ecwid plugin returns false when it fails.
	 *
	 * @var object|false
	 */
	public static $result = false;

	/**
	 * Search products, ignoring the search parameters.
	 *
	 * @return object|false
	 */
	public function search_products() {
		return self::$result;
	}
}
