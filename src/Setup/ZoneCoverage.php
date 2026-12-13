<?php
/**
 * ZoneCoverage.
 *
 * @package Tellship\RoyalMailRates
 */

namespace Tellship\RoyalMailRates\Setup;

/**
 * Whether a shipping zone covers the United Kingdom, from the locations it lists.
 */
final class ZoneCoverage {

	/**
	 * A zone with no location is WooCommerce's "locations not covered by your other zones"; it covers everywhere. Otherwise the zone
	 * must name the United Kingdom, a state of it or its continent. A postcode range narrows a country the zone names; alone it names none.
	 *
	 * @param array<int, array{type: string, code: string}> $locations         The zone's locations: a type (country, state, continent, postcode) and its code.
	 * @param string                                        $uk_continent_code The continent WooCommerce puts the United Kingdom in.
	 */
	public static function covers_the_united_kingdom( array $locations, string $uk_continent_code ): bool {
		if ( array() === $locations ) {
			return true;
		}
		foreach ( $locations as $location ) {
			$covers = match ( $location['type'] ) {
				'country'   => 'GB' === $location['code'],
				'state'     => str_starts_with( $location['code'], 'GB:' ),
				'continent' => $uk_continent_code === $location['code'],
				default     => false,
			};
			if ( $covers ) {
				return true;
			}
		}
		return false;
	}
}
