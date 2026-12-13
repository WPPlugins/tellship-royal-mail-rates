<?php
/**
 * ProductFinder.
 *
 * @package Tellship\RoyalMailRates
 */

namespace Tellship\RoyalMailRates\Admin;

/**
 * Finds the store's products by name or SKU.
 */
interface ProductFinder {

	/**
	 * The products that ship and match, best match first.
	 *
	 * @param string $search A name or SKU, or part of one.
	 * @param int    $limit  How many at most.
	 * @return FoundProduct[]
	 */
	public function find( string $search, int $limit ): array;
}
