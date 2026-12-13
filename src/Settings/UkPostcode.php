<?php
/**
 * UkPostcode.
 *
 * @package Tellship\RoyalMailRates
 */

namespace Tellship\RoyalMailRates\Settings;

/**
 * The shape of a UK postcode as the gateway checks a ship-from postcode (rates-gateway, src/products/seed/royal-mail.ts): an outward
 * code, an optional space, an inward code. A copy, so that an address the gateway would refuse is not sent to it.
 */
final class UkPostcode {

	private const SHAPE = '/^[A-Za-z]{1,2}\d[A-Za-z\d]? ?\d[A-Za-z]{2}$/D';

	/**
	 * Whether the text is the shape of a UK postcode.
	 *
	 * @param string $text The postcode as typed.
	 */
	public static function is_valid( string $text ): bool {
		return 1 === preg_match( self::SHAPE, $text );
	}

	/**
	 * The store's own postcode when the gateway would take it as a ship-from postcode: the address is in the United Kingdom and its
	 * postcode has a UK postcode's shape. Null otherwise.
	 *
	 * @param StoreAddress $address The store's address.
	 */
	public static function of_store( StoreAddress $address ): ?string {
		$postcode = trim( $address->postcode() );
		return 'GB' === $address->country() && self::is_valid( $postcode ) ? $postcode : null;
	}
}
