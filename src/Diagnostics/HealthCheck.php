<?php
/**
 * HealthCheck.
 *
 * @package Tellship\RoyalMailRates
 */

namespace Tellship\RoyalMailRates\Diagnostics;

use Tellship\RoyalMailRates\Gateway\GatewayFailure;
use Tellship\RoyalMailRates\Quoting\Cart;
use Tellship\RoyalMailRates\Quoting\CartQuoter;
use Tellship\RoyalMailRates\Quoting\Outcome;
use Tellship\RoyalMailRates\Settings\SettingsService;
use Tellship\RoyalMailRates\Settings\UnsizedFormatStore;
use Tellship\RoyalMailRates\Setup\Check;
use Tellship\RoyalMailRates\Setup\SetupChecks;

/**
 * The Diagnostics screen's health check: asks the gateway for the store's settings, prices one test parcel, and lists Overview's four
 * setup checks (ship-from, zone, currency, product weights: the very ones, made in SetupChecks), then the versions. Seven checks.
 */
final class HealthCheck {

	/**
	 * The reason that means no Royal Mail price list is in effect at the rates service.
	 */
	private const NO_PRICE_LIST = 'UPSTREAM_MISCONFIGURED';

	/**
	 * The reason of a quote the rates service did answer, with no service for the parcel. Any other reason is a failure on the way.
	 */
	private const NO_SERVICE_QUOTED = 'NO_SERVICE_QUOTED';

	/**
	 * The test parcel's weight.
	 */
	private const TEST_PARCEL_KG = 1.0;

	/**
	 * A health check.
	 *
	 * @param SettingsService    $settings The store's settings at the gateway.
	 * @param CartQuoter         $quoter   What prices the test parcel; it records the quote as a test.
	 * @param SetupChecks        $setup    Overview's checks, all four of which are listed here.
	 * @param UnsizedFormatStore $unsized  The format whose sides the test parcel has, as every Royal Mail cart has three.
	 * @param Versions           $versions The versions in play.
	 */
	public function __construct(
		private readonly SettingsService $settings,
		private readonly CartQuoter $quoter,
		private readonly SetupChecks $setup,
		private readonly UnsizedFormatStore $unsized,
		private readonly Versions $versions,
	) {}

	/**
	 * Runs every check, in the order the screen lists them.
	 *
	 * @return Check[]
	 */
	public function run(): array {
		try {
			$answer    = $this->settings->read();
			$settings  = is_array( $answer['settings'] ?? null ) ? $answer['settings'] : null;
			$gateway   = new Check( 'gateway', Check::OK );
			$ship_from = $settings['shipFromPostcode'] ?? null;
		} catch ( GatewayFailure $failure ) {
			// No answer, no settings known: the ship-from check reads as none saved, as PostNord's health check does.
			$settings  = null;
			$ship_from = null;
			$gateway   = new Check( 'gateway', Check::FAIL, array( 'reason' => $failure->reason ) );
		}
		return array(
			$gateway,
			is_string( $ship_from ) ? $this->price_list( $ship_from ) : new Check( 'price_list', Check::CHECK, array( 'reason' => 'NOT_TESTED' ) ),
			$this->setup->ship_from( is_array( $settings ) ? $settings : null ),
			$this->setup->zone(),
			$this->setup->currency(),
			$this->setup->product_weights(),
			new Check( 'versions', Check::OK, $this->versions->versions() ),
		);
	}

	/**
	 * Prices 1 kg from the store to its own postcode, with the sides of the format the store gives a product that has none. Only the rates
	 * service saying it has no price list, or not answering, fails this.
	 *
	 * @param string $ship_from The store's ship-from postcode.
	 */
	private function price_list( string $ship_from ): Check {
		$quote = $this->quoter->quote( Cart::for_test( $ship_from, self::TEST_PARCEL_KG, null, $this->unsized->format(), null ) );
		if ( in_array( $quote->outcome, array( Outcome::Priced, Outcome::Free ), true ) || self::NO_SERVICE_QUOTED === $quote->reason ) {
			return new Check( 'price_list', Check::OK, array( 'quoteRef' => $quote->quote_ref ) );
		}
		return new Check(
			'price_list',
			Check::FAIL,
			array(
				'reason'      => $quote->reason,
				'noPriceList' => self::NO_PRICE_LIST === $quote->reason,
			)
		);
	}
}
