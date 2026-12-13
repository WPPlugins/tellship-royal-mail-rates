<?php
/**
 * Format.
 *
 * @package Tellship\RoyalMailRates
 */

namespace Tellship\RoyalMailRates\Quoting;

/**
 * Royal Mail's size classes, smallest first, each with the sides it may not exceed ("UK size and weight guide", Online Price Guide
 * October 2026, p3). The plugin does not decide which format a parcel is: that is the rate service's answer. A format is here only
 * as the size a product is taken to have when the store gives it none; a store keeps one for that (UnsizedFormatStore).
 * The values are the rate service's codes for the formats and are what the store's choice is kept as: never renamed.
 */
enum Format: string {

	case Letter       = 'LETTER';
	case LargeLetter  = 'LARGE_LETTER';
	case SmallParcel  = 'SMALL_PARCEL';
	case MediumParcel = 'MEDIUM_PARCEL';

	/**
	 * What a store that has chosen none gets (the owner, 2026-12-01).
	 */
	public const STANDARD = self::SmallParcel;

	/**
	 * The format a store kept; the standard one when it kept none or what is kept is not a format.
	 *
	 * @param mixed $kept The value as kept.
	 */
	public static function from_setting( mixed $kept ): self {
		return ( is_string( $kept ) ? self::tryFrom( $kept ) : null ) ?? self::STANDARD;
	}

	/**
	 * The smallest format whose sides hold a box turned any way up: the format Royal Mail prices a parcel of that box's sides as.
	 * Null when the box is bigger than the largest format; Royal Mail has no price for it.
	 *
	 * @param Size $box The box's three sides.
	 */
	public static function smallest_holding( Size $box ): ?self {
		$box_sides = $box->largest_first();
		foreach ( self::cases() as $format ) {
			// Both lists are largest first, so the longest side is held by the longest, the next by the next: that is every way up.
			$holds = array_map( static fn( float $limit, float $side ): bool => $side <= $limit, $format->size()->largest_first(), $box_sides );
			if ( ! in_array( false, $holds, true ) ) {
				return $format;
			}
		}
		return null;
	}

	/**
	 * The largest box the format holds, in cm.
	 */
	public function size(): Size {
		// phpcs:ignore PHPCompatibility.Variables.ForbiddenThisUseContexts.OutsideObjectContext -- An enum's method has $this; the sniff predates enums (PHP 8.1, which the plugin requires).
		return match ( $this ) {
			self::Letter       => new Size( 24.0, 16.5, 0.5 ),
			self::LargeLetter  => new Size( 35.3, 25.0, 2.5 ),
			self::SmallParcel  => new Size( 45.0, 35.0, 16.0 ),
			self::MediumParcel => new Size( 61.0, 46.0, 46.0 ),
		};
	}

	/**
	 * Royal Mail's name for the format.
	 */
	public function label(): string {
		// phpcs:ignore PHPCompatibility.Variables.ForbiddenThisUseContexts.OutsideObjectContext -- An enum's method has $this; the sniff predates enums (PHP 8.1, which the plugin requires).
		return match ( $this ) {
			self::Letter       => __( 'Letter', 'tellship-royal-mail-rates' ),
			self::LargeLetter  => __( 'Large Letter', 'tellship-royal-mail-rates' ),
			self::SmallParcel  => __( 'Small Parcel', 'tellship-royal-mail-rates' ),
			self::MediumParcel => __( 'Medium Parcel', 'tellship-royal-mail-rates' ),
		};
	}
}
