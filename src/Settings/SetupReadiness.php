<?php
/**
 * SetupReadiness.
 *
 * @package Tellship\RoyalMailRates
 */

namespace Tellship\RoyalMailRates\Settings;

use Tellship\RoyalMailRates\Quoting\Readiness;

/**
 * Whether the store's setup lets a cart be priced, from what only this site can see: the currency it sells in. Royal Mail's prices
 * are amounts in the currency the gateway names for the store's country, and WooCommerce would show them as amounts in the store's.
 */
final class SetupReadiness implements Readiness {

	/**
	 * A readiness check.
	 *
	 * @param RememberedSettings $remembered The settings as last read from the gateway.
	 * @param StoreCurrency      $store      The store.
	 */
	public function __construct(
		private readonly RememberedSettings $remembered,
		private readonly StoreCurrency $store,
	) {}

	/**
	 * CURRENCY_MISMATCH when the store sells in another currency than the prices for its country are in; null otherwise, and when
	 * no settings were read yet or the gateway names no currency.
	 */
	public function not_ready_reason(): ?string {
		$currency = $this->remembered->currency();
		return null === $currency || $this->store->currency() === $currency ? null : Readiness::CURRENCY_MISMATCH;
	}
}
