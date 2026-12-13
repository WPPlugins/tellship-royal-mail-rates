<?php
/**
 * SetupChecks.
 *
 * @package Tellship\RoyalMailRates
 */

namespace Tellship\RoyalMailRates\Setup;

use Tellship\RoyalMailRates\Settings\UkPostcode;

/**
 * The four things a store needs in place, checked without the network: the Overview's setup list, and four of the Diagnostics health check's seven checks.
 */
final class SetupChecks {

	private const CURRENCY = 'GBP';

	/**
	 * Checks.
	 *
	 * @param StoreFacts $store The store.
	 */
	public function __construct( private readonly StoreFacts $store ) {}

	/**
	 * The checks, in the order the Overview lists them.
	 *
	 * @param array<string, mixed>|null $settings The store's settings as last read from the gateway; null when none were read.
	 * @return Check[]
	 */
	public function run( ?array $settings ): array {
		return array(
			$this->ship_from( $settings ),
			$this->zone(),
			$this->currency(),
			$this->product_weights(),
		);
	}

	/**
	 * Whether the store sells in pounds sterling, as Royal Mail's prices are. The Diagnostics health check lists this same check.
	 */
	public function currency(): Check {
		$currency = $this->store->currency();
		return new Check( 'currency', self::CURRENCY === $currency ? Check::OK : Check::FAIL, array( 'currency' => $currency ) );
	}

	/**
	 * Whether the settings hold a UK ship-from postcode. The Diagnostics health check lists this same check.
	 *
	 * @param array<string, mixed>|null $settings The store's settings as last read from the gateway; null when none were read.
	 */
	public function ship_from( ?array $settings ): Check {
		$ship_from = $settings['shipFromPostcode'] ?? null;
		$postcode  = is_string( $ship_from ) ? $ship_from : null;
		return new Check( 'ship_from', null !== $postcode && UkPostcode::is_valid( $postcode ) ? Check::OK : Check::FAIL, array( 'postcode' => $postcode ) );
	}

	/**
	 * Whether Royal Mail Rates is switched on in a shipping zone that covers the United Kingdom. The Diagnostics health check lists this
	 * same check.
	 */
	public function zone(): Check {
		$zones = $this->store->uk_zones_offering_the_method();
		return new Check( 'zone', array() === $zones ? Check::FAIL : Check::OK, array( 'zones' => $zones ) );
	}

	/**
	 * Whether every product that ships has a weight. The Diagnostics health check lists this same check.
	 */
	public function product_weights(): Check {
		$unweighed = $this->store->products_without_weight();
		return new Check( 'product_weights', 0 === $unweighed ? Check::OK : Check::CHECK, array( 'products' => $unweighed ) );
	}

	/**
	 * Whether checkout can offer Royal Mail prices at all: no check failed. A check that only asks for a look does not stop it.
	 *
	 * @param Check[] $checks What run() answered.
	 */
	public static function live( array $checks ): bool {
		foreach ( $checks as $check ) {
			if ( Check::FAIL === $check->status ) {
				return false;
			}
		}
		return true;
	}
}
