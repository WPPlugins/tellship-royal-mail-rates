<?php
/**
 * LoggingQuoter.
 *
 * @package Tellship\RoyalMailRates
 */

namespace Tellship\RoyalMailRates\Diagnostics;

use Tellship\RoyalMailRates\Quoting\Cart;
use Tellship\RoyalMailRates\Quoting\CartQuoter;
use Tellship\RoyalMailRates\Quoting\Outcome;
use Tellship\RoyalMailRates\Quoting\Quote;

/**
 * Prices a cart and writes a line about it to the diagnostic log, as much as the shop owner asked for; when that is everything, also the
 * request sent to the gateway and the answer as read, in full. A line holds a postcode, a weight and prices, never a name, an email or
 * an address: the cart does not know any. A line that cannot be written is dropped, and the shopper still gets the quote.
 */
final class LoggingQuoter implements CartQuoter {

	/**
	 * The reasons of an answer: no service carries the parcel, and the shopper is outside the United Kingdom. Any other reason means
	 * Royal Mail's prices never arrived.
	 */
	private const ANSWERS = array( 'NO_SERVICE_QUOTED', 'LANE_NOT_PRICED' );

	/**
	 * Writes a line at a level (error, warning, info or debug).
	 *
	 * @var \Closure(string, string): void
	 */
	private readonly \Closure $write;

	/**
	 * A logging quoter.
	 *
	 * @param CartQuoter                     $quoter What prices the cart.
	 * @param string                         $level  How much to record: errors, problems or everything.
	 * @param callable(string, string): void $write  Writes a line at a level: error, warning, info or debug.
	 */
	public function __construct(
		private readonly CartQuoter $quoter,
		private readonly string $level,
		callable $write,
	) {
		$this->write = $write( ... );
	}

	/**
	 * The quote for a cart.
	 *
	 * @param Cart $cart The cart.
	 */
	public function quote( Cart $cart ): Quote {
		$quote = $this->quoter->quote( $cart );
		try {
			$this->record( $cart, $quote );
		} catch ( \Throwable $unwritten ) {
			// The log is where problems are reported, so there is nowhere to report this one. The shopper's quote does not depend on it.
			unset( $unwritten );
		}
		return $quote;
	}

	/**
	 * Writes what the level asks for.
	 *
	 * @param Cart  $cart  The cart.
	 * @param Quote $quote The quote.
	 */
	private function record( Cart $cart, Quote $quote ): void {
		$severity = self::severity( $cart, $quote );
		$wanted   = match ( $this->level ) {
			LoggingSettings::ERRORS   => array( 'error' ),
			LoggingSettings::PROBLEMS => array( 'error', 'warning' ),
			default                   => array( 'error', 'warning', 'info' ),
		};
		if ( in_array( $severity, $wanted, true ) ) {
			( $this->write )( $severity, self::line( $cart, $quote ) );
		}
		if ( LoggingSettings::EVERYTHING === $this->level ) {
			$ref = $quote->quote_ref ?? '-';
			( $this->write )( 'debug', "request $ref " . self::json( $cart->to_gateway_request() ) );
			( $this->write )( 'debug', "answer $ref " . self::json( $quote->to_array() ) );
		}
	}

	/**
	 * How bad a quote is: an error when Royal Mail's prices never arrived, a warning when the shopper got the flat rate or nothing, or the
	 * cart had a product without a weight, else info.
	 *
	 * @param Cart  $cart  The cart.
	 * @param Quote $quote The quote.
	 */
	private static function severity( Cart $cart, Quote $quote ): string {
		$without_prices = in_array( $quote->outcome, array( Outcome::Fallback, Outcome::None ), true );
		if ( $without_prices && ! in_array( $quote->reason, self::ANSWERS, true ) ) {
			return 'error';
		}
		return $without_prices || $cart->lines_without_weight > 0 ? 'warning' : 'info';
	}

	/**
	 * A request or an answer as one line of JSON, readable as it stands: names and slashes unescaped, 2.0 kept apart from 2.
	 *
	 * @param array<string, mixed> $body The request or the answer.
	 */
	private static function json( array $body ): string {
		return (string) wp_json_encode( $body, JSON_PRESERVE_ZERO_FRACTION | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
	}

	/**
	 * The line for a quote.
	 *
	 * @param Cart  $cart  The cart.
	 * @param Quote $quote The quote.
	 */
	private static function line( Cart $cart, Quote $quote ): string {
		$parts = array(
			'quote',
			$quote->quote_ref ?? '-',
			'to=' . $cart->destination_postcode,
			sprintf( '%.3Fkg', $cart->parcel->weight_kg ),
			'outcome=' . $quote->outcome->value,
		);
		if ( null !== $quote->reason ) {
			$parts[] = 'reason=' . $quote->reason;
		}
		$parts[] = 'shown=' . count( $quote->rates );
		if ( $cart->lines_without_weight > 0 ) {
			$parts[] = 'lines-without-weight=' . $cart->lines_without_weight;
		}
		return implode( ' ', $parts );
	}
}
