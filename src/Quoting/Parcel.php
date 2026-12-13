<?php
/**
 * Parcel.
 *
 * @package Tellship\RoyalMailRates
 */

namespace Tellship\RoyalMailRates\Quoting;

/**
 * The one parcel a cart is priced as (spec PL-2, D9). Royal Mail prices by size, so the parcel always has three sides:
 * one item is its own size; several are stacked. A stack that no format holds is still a parcel here: whether Royal Mail carries
 * it is the rate service's answer, and the shopper then gets the store's flat rate or nothing.
 */
final class Parcel {

	/**
	 * Use of() or typed().
	 *
	 * @param float $weight_kg The weight.
	 * @param Size  $size      The three sides.
	 */
	private function __construct(
		public readonly float $weight_kg,
		public readonly Size $size,
	) {}

	/**
	 * The parcel for a cart's lines.
	 *
	 * @param CartLine[] $lines   The products.
	 * @param Format     $unsized The format whose sides stand in for a product that has no size in the store.
	 */
	public static function of( array $lines, Format $unsized ): self {
		return new self( self::weight_of( $lines ), self::size_of( array_values( $lines ), $unsized->size() ) );
	}

	/**
	 * A parcel typed in as it is, on the Test rates screen: a weight and the three sides it is to be priced as.
	 *
	 * @param float $weight_kg The weight.
	 * @param Size  $size      The three sides.
	 */
	public static function typed( float $weight_kg, Size $size ): self {
		return new self( round( $weight_kg, 3 ), $size );
	}

	/**
	 * Every unit's weight added up. A product with no weight in the store adds nothing.
	 *
	 * @param CartLine[] $lines The products.
	 */
	private static function weight_of( array $lines ): float {
		$weight_kg = 0.0;
		foreach ( $lines as $line ) {
			$weight_kg += ( $line->unit_weight_kg ?? 0.0 ) * $line->quantity;
		}
		// Grams are as fine as a weight gets; rounding to them drops the noise float addition leaves (0.1 * 3).
		return round( $weight_kg, 3 );
	}

	/**
	 * One unit keeps its own sides. Several are laid flat on one another: the longest of their longest sides, by the longest of their
	 * second-longest, by the sum of their shortest. Such a stack can always be built, so it never asks for a smaller format than the
	 * cart needs. The quantity is multiplied, never listed out: it has no upper limit.
	 *
	 * @param array<int, CartLine> $lines   The products.
	 * @param Size                 $unsized The size of a unit that has none.
	 */
	private static function size_of( array $lines, Size $unsized ): Size {
		if ( 1 === count( $lines ) && 1 === $lines[0]->quantity ) {
			return $lines[0]->size ?? $unsized;
		}
		$longest = 0.0;
		$second  = 0.0;
		$stacked = 0.0;
		foreach ( $lines as $line ) {
			$sides    = ( $line->size ?? $unsized )->largest_first();
			$longest  = max( $longest, $sides[0] );
			$second   = max( $second, $sides[1] );
			$stacked += $sides[2] * $line->quantity;
		}
		// A cart with nothing in it stacks to nothing; it is sent as the unsized unit, since a parcel has no side of 0.
		return Size::known( $longest, $second, $stacked ) ?? $unsized;
	}
}
