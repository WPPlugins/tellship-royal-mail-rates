<?php
/**
 * Boxes.
 *
 * @package Tellship\RoyalMailRates
 */

namespace Tellship\RoyalMailRates\Packaging;

use Tellship\RoyalMailRates\Quoting\Format;
use Tellship\RoyalMailRates\Quoting\Size;

/**
 * What Royal Mail's price list says of a shop owner's boxes. A box sets the size a parcel is priced as, so a box no format holds, or
 * one set to hold more than Royal Mail carries, is a box that never gets a price: it is refused when the settings are saved.
 */
final class Boxes {

	/**
	 * The most Royal Mail carries in a parcel, in kg ("UK size and weight guide", Online Price Guide October 2026). The Packaging
	 * screen is given this number: it is written here and nowhere else.
	 */
	public const MAX_PARCEL_KG = 20.0;

	/**
	 * Whether a box in the settings is switched on: only then is a cart packed, and priced by its box.
	 *
	 * @param array<string, mixed> $packaging The settings, in the gateway's shape.
	 */
	public static function in_use( array $packaging ): bool {
		foreach ( $packaging['boxes'] ?? array() as $box ) {
			if ( is_array( $box ) && true === ( $box['enabled'] ?? false ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * The usual box: the id the settings name when it is the id of a box in the list, switched on or off, else null. Switching a box off
	 * leaves it the usual box, as at PostNord; only a box that is not in the list (removed) is none, and the gateway refuses an id that
	 * is not one of the boxes sent with it.
	 *
	 * @param array<string, mixed> $packaging The settings: the boxes and the usual box named.
	 */
	public static function usual_box_id( array $packaging ): ?string {
		$usual = $packaging['usualBoxId'] ?? null;
		if ( ! is_string( $usual ) || ! is_array( $packaging['boxes'] ?? null ) ) {
			return null;
		}
		foreach ( $packaging['boxes'] as $box ) {
			if ( is_array( $box ) && ( $box['id'] ?? null ) === $usual ) {
				return $usual;
			}
		}
		return null;
	}

	/**
	 * What stops a spare room: PostNord's two sentences. A number of 1 or more is fine; less than 1 would pack items into less room than
	 * they take. The screen checks it too; the gateway reads it as well.
	 *
	 * @param mixed $spare_room The spare room as sent.
	 */
	public static function spare_room_problem( mixed $spare_room ): ?string {
		if ( ! is_int( $spare_room ) && ! is_float( $spare_room ) ) {
			return __( 'Spare room: type a number such as 1.3.', 'tellship-royal-mail-rates' );
		}
		return $spare_room < 1 ? __( 'Spare room: enter 1 or more. Less than 1 would pack items into less room than they take.', 'tellship-royal-mail-rates' ) : null;
	}

	/**
	 * A sentence for each box Royal Mail would not price, naming the box, in the order of the list. A box that does not hold numbers is
	 * not looked at here: that is the gateway's to say, as it reads every box.
	 *
	 * @param array<int, mixed> $boxes The boxes, as the screen sent them.
	 * @return string[]
	 */
	public static function problems( array $boxes ): array {
		$problems = array();
		foreach ( array_values( $boxes ) as $index => $box ) {
			$size = self::size_of( $box );
			if ( null === $size ) {
				continue;
			}
			$name = self::called( $box, $index + 1 );
			if ( null === Format::smallest_holding( $size ) ) {
				/* translators: %s: a box's name */
				$problems[] = sprintf( __( '%s: Royal Mail has no price for a parcel this size.', 'tellship-royal-mail-rates' ), $name );
			}
			$holds = $box['maxWeightKg'] ?? null;
			if ( ( is_int( $holds ) || is_float( $holds ) ) && $holds > self::MAX_PARCEL_KG ) {
				/* translators: 1: a box's name, 2: a weight in kg */
				$problems[] = sprintf( __( '%1$s: Royal Mail carries at most %2$s kg in a parcel.', 'tellship-royal-mail-rates' ), $name, (string) (int) self::MAX_PARCEL_KG );
			}
		}
		return $problems;
	}

	/**
	 * The box's three sides; null when any of them is not a number above 0.
	 *
	 * @param mixed $box A box as sent.
	 */
	private static function size_of( mixed $box ): ?Size {
		if ( ! is_array( $box ) ) {
			return null;
		}
		$sides = array();
		foreach ( array( 'lengthCm', 'widthCm', 'heightCm' ) as $field ) {
			$side = $box[ $field ] ?? null;
			if ( ! is_int( $side ) && ! is_float( $side ) ) {
				return null;
			}
			$sides[] = (float) $side;
		}
		return Size::known( ...$sides );
	}

	/**
	 * What a box is called in a sentence: its name, or its place in the list when it has none.
	 *
	 * @param array<string, mixed> $box   The box.
	 * @param int                  $place Its place in the list, from 1.
	 */
	private static function called( array $box, int $place ): string {
		$name = is_string( $box['name'] ?? null ) ? trim( $box['name'] ) : '';
		/* translators: %d: a box's place in the list */
		return '' !== $name ? $name : sprintf( __( 'Box %d', 'tellship-royal-mail-rates' ), $place );
	}
}
