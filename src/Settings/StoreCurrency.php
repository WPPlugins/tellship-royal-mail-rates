<?php
/**
 * StoreCurrency.
 *
 * @package Tellship\RoyalMailRates
 */

namespace Tellship\RoyalMailRates\Settings;

/**
 * The currency the store sells in.
 */
interface StoreCurrency {

	/**
	 * The store's currency code, such as GBP.
	 */
	public function currency(): string;
}
