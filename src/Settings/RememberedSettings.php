<?php
/**
 * RememberedSettings.
 *
 * @package Tellship\RoyalMailRates
 */

namespace Tellship\RoyalMailRates\Settings;

use Tellship\RoyalMailRates\Quoting\FlatRate;
use Tellship\RoyalMailRates\Quoting\FlatRateSource;

/**
 * The gateway's last answer about this store's settings, kept on the site. The settings live at the gateway; this copy is what
 * checkout falls back on when the gateway cannot be asked. The option is not autoloaded.
 */
final class RememberedSettings implements FlatRateSource {

	public const OPTION = 'tellship_royal_mail_rates_settings';

	/**
	 * Keeps an answer of GET or PUT /v1/royal-mail/settings in place of the earlier one.
	 *
	 * @param array<string, mixed> $answer The answer: settings and options.
	 */
	public function remember( array $answer ): void {
		update_option( self::OPTION, $answer, false );
	}

	/**
	 * The answer last remembered; null when there is none.
	 *
	 * @return array<string, mixed>|null
	 */
	public function last_answer(): ?array {
		$answer = get_option( self::OPTION );
		return is_array( $answer ) ? $answer : null;
	}

	/**
	 * The flat rate in the settings last read; null when the store has none or it cannot be read.
	 */
	public function flat_rate(): ?FlatRate {
		$fallback = $this->setting( 'fallback' );
		// The gateway's name for the amount, whatever the currency: hundredths of the store's country's currency.
		$price_pence = is_array( $fallback ) ? ( $fallback['priceOre'] ?? null ) : null;
		$label       = is_array( $fallback ) ? ( $fallback['label'] ?? null ) : null;
		if ( ! is_int( $price_pence ) || $price_pence < 0 || ! is_string( $label ) || '' === $label ) {
			return null;
		}
		return new FlatRate( $price_pence, $label );
	}

	/**
	 * The postcode the store ships from in the settings last read; null when it has none or no settings were read.
	 */
	public function ship_from_postcode(): ?string {
		$postcode = $this->setting( 'shipFromPostcode' );
		return is_string( $postcode ) ? $postcode : null;
	}

	/**
	 * The currency of Royal Mail's prices for the country the store ships from, as the gateway lists it; null when it lists none.
	 */
	public function currency(): ?string {
		$code      = $this->setting( 'shipFromCountry' );
		$countries = $this->last_answer()['options']['countries'] ?? null;
		foreach ( is_array( $countries ) ? $countries : array() as $country ) {
			if ( is_array( $country ) && null !== $code && ( $country['code'] ?? null ) === $code ) {
				return is_string( $country['currency'] ?? null ) ? $country['currency'] : null;
			}
		}
		return null;
	}

	/**
	 * One of the settings last read; null when it is not there.
	 *
	 * @param string $name The setting, in the gateway's name for it.
	 */
	private function setting( string $name ): mixed {
		$settings = $this->last_answer()['settings'] ?? null;
		return is_array( $settings ) ? ( $settings[ $name ] ?? null ) : null;
	}
}
