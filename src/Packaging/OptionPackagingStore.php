<?php
/**
 * OptionPackagingStore.
 *
 * @package Tellship\RoyalMailRates
 */

namespace Tellship\RoyalMailRates\Packaging;

/**
 * Keeps the packaging settings in a WordPress option. Autoloaded: every quote with a box in use reads it.
 */
final class OptionPackagingStore implements PackagingStore {

	public const OPTION = 'tellship_royal_mail_rates_packaging';

	/**
	 * The settings; NONE when the site has saved none or the option holds something else. The boxes, the usual box and the rules are read,
	 * the rules in the order saved (none for settings kept before rules existed). A usual box that is not a box of the list reads as none.
	 * The spare room is there only when the store saved one: without it none is sent and the gateway uses its own.
	 */
	public function packaging(): array {
		$stored = get_option( self::OPTION );
		if ( ! is_array( $stored ) || ! is_array( $stored['boxes'] ?? null ) || ! array_is_list( $stored['boxes'] ) ) {
			return self::NONE;
		}
		$packaging  = array(
			'boxes'      => $stored['boxes'],
			'usualBoxId' => Boxes::usual_box_id( $stored ),
			'rules'      => is_array( $stored['rules'] ?? null ) && array_is_list( $stored['rules'] ) ? $stored['rules'] : array(),
		);
		$spare_room = $stored['spareRoom'] ?? null;
		return is_int( $spare_room ) || is_float( $spare_room ) ? $packaging + array( 'spareRoom' => $spare_room ) : $packaging;
	}

	/**
	 * Keeps the settings.
	 *
	 * @param array{boxes: array<int, array<string, mixed>>, usualBoxId: string|null, rules: array<int, array<string, mixed>>, spareRoom?: int|float} $packaging The settings.
	 */
	public function save( array $packaging ): void {
		update_option( self::OPTION, $packaging, true );
	}
}
