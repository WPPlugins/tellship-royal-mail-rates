<?php
/**
 * ConnectionController.
 *
 * @package Tellship\RoyalMailRates
 */

namespace Tellship\RoyalMailRates\Admin;

use Tellship\RoyalMailRates\Gateway\CredentialStore;
use Tellship\RoyalMailRates\Gateway\GatewayClient;
use Tellship\RoyalMailRates\Gateway\GatewayFailure;
use Tellship\RoyalMailRates\Settings\RememberedSettings;
use Tellship\RoyalMailRates\Settings\SettingsService;

/**
 * The connection routes: whether the store is connected to TellShip's rate service, and the shop's owner connecting it. Connecting
 * is the first time anything is sent to the service, and the only way a store is first registered (spec PL-6).
 */
final class ConnectionController {

	/**
	 * A controller.
	 *
	 * @param GatewayClient      $gateway     The gateway as this site.
	 * @param CredentialStore    $credentials Where the site keeps its gateway credentials; only the store id is read.
	 * @param SettingsService    $settings    The store's settings at the gateway.
	 * @param RememberedSettings $remembered  The settings as last read.
	 * @param string             $gateway_url The gateway this site asks.
	 */
	public function __construct(
		private readonly GatewayClient $gateway,
		private readonly CredentialStore $credentials,
		private readonly SettingsService $settings,
		private readonly RememberedSettings $remembered,
		private readonly string $gateway_url,
	) {}

	/**
	 * Whether the store is connected, from what the site keeps. The gateway is not asked.
	 */
	public function read(): RestAnswer {
		return $this->connection();
	}

	/**
	 * What the Connect card says is sent, in that order: the registration (unless the store is registered, so pressing twice registers
	 * once), a read of the settings, and, for a store the gateway holds no ship-from postcode for, a save of its own address's postcode
	 * (SettingsService::read). The store is connected once registered: a read or a save that fails changes nothing about that, and the
	 * Overview says what is missing.
	 */
	public function connect(): RestAnswer {
		try {
			$this->gateway->connect();
		} catch ( GatewayFailure $failure ) {
			return RestAnswer::refusal( 502, $failure->reason, $failure->getMessage() );
		}
		$this->read_settings();
		return $this->connection();
	}

	/**
	 * Reads the settings, which fills in the postcode where there is none. The store is registered already, so a failure here changes nothing about it.
	 */
	private function read_settings(): void {
		try {
			$this->settings->read();
		} catch ( GatewayFailure ) {
			return;
		}
	}

	/**
	 * The connection as the site knows it. The store's secret is never part of it.
	 */
	private function connection(): RestAnswer {
		$credentials = $this->credentials->credentials();
		return new RestAnswer(
			200,
			array(
				'connected'        => null !== $credentials,
				'storeId'          => $credentials?->store_id,
				'gatewayUrl'       => $this->gateway_url,
				'shipFromPostcode' => $this->remembered->ship_from_postcode(),
			)
		);
	}
}
