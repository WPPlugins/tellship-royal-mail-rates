<?php
/**
 * StoreFacts.
 *
 * @package Tellship\RoyalMailRates
 */

namespace Tellship\RoyalMailRates\Setup;

/**
 * What the setup checks need to know of the store, which only WordPress and WooCommerce can say.
 */
interface StoreFacts {

	/**
	 * The store's currency code.
	 */
	public function currency(): string;

	/**
	 * The names of the shipping zones that cover the United Kingdom and have Royal Mail Rates switched on.
	 *
	 * @return string[]
	 */
	public function uk_zones_offering_the_method(): array;

	/**
	 * How many products that need shipping have no weight; null when that could not be counted.
	 */
	public function products_without_weight(): ?int;

	/**
	 * How many products that need shipping lack a length, a width or a height; null when that could not be counted. The Packaging screen
	 * says how many are priced as the store's format for a product with no size.
	 */
	public function products_without_size(): ?int;
}
