<?php
/**
 * GatewayQuoteSource.
 *
 * @package Tellship\RoyalMailRates
 */

namespace Tellship\RoyalMailRates\Gateway;

use Tellship\RoyalMailRates\Quoting\Cart;
use Tellship\RoyalMailRates\Quoting\Quote;
use Tellship\RoyalMailRates\Quoting\QuoteFailure;
use Tellship\RoyalMailRates\Quoting\QuoteSource;

/**
 * Prices a cart at the gateway.
 */
final class GatewayQuoteSource implements QuoteSource {

	/**
	 * A source.
	 *
	 * @param GatewayClient $gateway The gateway client.
	 */
	public function __construct( private readonly GatewayClient $gateway ) {}

	/**
	 * The gateway's quote for the cart.
	 *
	 * @param Cart $cart The cart.
	 * @throws QuoteFailure When the gateway gave no quote; the reason is the gateway failure's.
	 */
	public function quote( Cart $cart ): Quote {
		try {
			return Quote::from_gateway_answer( $this->gateway->quote( $cart->to_gateway_request() ) );
		} catch ( GatewayFailure $failure ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- An exception is caught and logged, never printed; a screen that shows its message escapes it there.
			throw new QuoteFailure( $failure->reason, $failure->getMessage() );
		}
	}
}
