<?php
/**
 * WpStore.
 *
 * @package Tellship\RoyalMailRates
 */

namespace Tellship\RoyalMailRates\Settings;

/**
 * The store's address and currency from WooCommerce. It only runs inside WordPress with WooCommerce, so no unit test covers it.
 */
final class WpStore implements StoreAddress, StoreCurrency {

	/**
	 * The store's country as an ISO code.
	 */
	public function country(): string {
		return (string) WC()->countries->get_base_country();
	}

	/**
	 * The store's postcode as typed.
	 */
	public function postcode(): string {
		return (string) WC()->countries->get_base_postcode();
	}

	/**
	 * The store's currency code.
	 */
	public function currency(): string {
		return (string) get_woocommerce_currency();
	}
}
