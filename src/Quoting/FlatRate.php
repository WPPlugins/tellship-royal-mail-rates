<?php
/**
 * FlatRate.
 *
 * @package Tellship\RoyalMailRates
 */

namespace Tellship\RoyalMailRates\Quoting;

/**
 * The store's own rate for a cart Royal Mail prices could not be had for.
 */
final class FlatRate {

	/**
	 * A flat rate.
	 *
	 * @param int    $price_pence The price.
	 * @param string $label       The name the shopper reads.
	 */
	public function __construct(
		public readonly int $price_pence,
		public readonly string $label,
	) {}
}
