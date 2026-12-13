<?php
/**
 * Money.
 *
 * @package Tellship\RoyalMailRates
 */

namespace Tellship\RoyalMailRates\Quoting;

/**
 * The gateway counts money in whole pence; WooCommerce counts it in pounds with decimals.
 */
final class Money {

	/**
	 * A WooCommerce amount as pence.
	 *
	 * @param float $pounds An amount in pounds, 0 or more.
	 * @throws \InvalidArgumentException When the amount is negative.
	 */
	public static function pence_from_pounds( float $pounds ): int {
		if ( $pounds < 0 ) {
			throw new \InvalidArgumentException( 'An amount of money cannot be negative.' );
		}
		// The first rounding removes binary float noise (10.005 is stored a little below itself), the second rounds to the penny.
		return (int) round( round( $pounds * 100, 6 ) );
	}

	/**
	 * Pence as the decimal string WooCommerce takes for a rate's cost.
	 *
	 * @param int $pence An amount in pence, 0 or more.
	 */
	public static function pounds_from_pence( int $pence ): string {
		return sprintf( '%d.%02d', intdiv( $pence, 100 ), $pence % 100 );
	}
}
