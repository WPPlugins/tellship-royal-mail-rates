<?php
/**
 * SettingsService.
 *
 * @package Tellship\RoyalMailRates
 */

namespace Tellship\RoyalMailRates\Settings;

use Tellship\RoyalMailRates\Gateway\GatewayClient;
use Tellship\RoyalMailRates\Gateway\GatewayFailure;

/**
 * Reads and saves the store's settings at the gateway, and remembers every answer for checkout's sake.
 */
final class SettingsService {

	/**
	 * A service.
	 *
	 * @param GatewayClient      $gateway    The gateway client.
	 * @param RememberedSettings $remembered Where the last answer is kept.
	 * @param StoreAddress       $address    The store's own address.
	 */
	public function __construct(
		private readonly GatewayClient $gateway,
		private readonly RememberedSettings $remembered,
		private readonly StoreAddress $address,
	) {}

	/**
	 * The settings and the options a settings screen draws. A connected store that has no ship-from postcode is given its own address's,
	 * once the gateway has answered: the gateway prices nothing for a store without one. A store that is not connected is asked nothing and
	 * sent nothing. A fill the gateway does not take leaves the settings as they were read.
	 *
	 * @return array<string, mixed>
	 * @throws GatewayFailure When the gateway gave no answer, or the store is not connected.
	 */
	public function read(): array {
		$answer    = $this->gateway->settings();
		$ship_from = $this->ship_from_to_fill_in( $answer );
		if ( null !== $ship_from ) {
			$answer = $this->saved_with( $ship_from, $answer );
		}
		$this->remembered->remember( $answer );
		return $answer;
	}

	/**
	 * The settings as the gateway answers a save of them with the ship-from postcode in; the settings as read when it does not take it.
	 *
	 * @param array{shipFromCountry: string, shipFromPostcode: string} $ship_from The country and postcode.
	 * @param array<string, mixed>                                     $read      The settings and options as read.
	 * @return array<string, mixed>
	 */
	private function saved_with( array $ship_from, array $read ): array {
		try {
			return $this->gateway->save_settings( $ship_from + $read['settings'] );
		} catch ( GatewayFailure ) {
			// The owner can type a postcode on Services & pricing.
			return $read;
		}
	}

	/**
	 * Saves the whole settings object.
	 *
	 * @param array<string, mixed> $settings The settings.
	 * @return array<string, mixed> The settings as now stored, with the options.
	 * @throws GatewayFailure When the gateway did not save or the store is not connected; INVALID_SETTINGS carries the problems in its body.
	 */
	public function save( array $settings ): array {
		$answer = $this->gateway->save_settings( $settings );
		$this->remembered->remember( $answer );
		return $answer;
	}

	/**
	 * The store's own country and postcode, when the settings just read have no ship-from postcode and the store's address has a postcode
	 * the gateway takes; null otherwise.
	 *
	 * @param array<string, mixed> $answer The settings and options as read.
	 * @return array{shipFromCountry: string, shipFromPostcode: string}|null
	 */
	private function ship_from_to_fill_in( array $answer ): ?array {
		$settings = $answer['settings'] ?? null;
		if ( ! is_array( $settings ) || null !== ( $settings['shipFromPostcode'] ?? null ) ) {
			return null;
		}
		$postcode = UkPostcode::of_store( $this->address );
		return null === $postcode
			? null
			: array(
				'shipFromCountry'  => 'GB',
				'shipFromPostcode' => $postcode,
			);
	}
}
