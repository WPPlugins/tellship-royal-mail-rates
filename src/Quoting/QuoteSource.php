<?php
/**
 * QuoteSource.
 *
 * @package Tellship\RoyalMailRates
 */

namespace Tellship\RoyalMailRates\Quoting;

/**
 * What prices a cart: the gateway.
 */
interface QuoteSource {

	/**
	 * The gateway's quote for the cart.
	 *
	 * @param Cart $cart The cart.
	 * @throws QuoteFailure When the gateway gave no quote.
	 */
	public function quote( Cart $cart ): Quote;
}
