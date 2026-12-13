<?php
/**
 * RecordingQuoter.
 *
 * @package Tellship\RoyalMailRates
 */

namespace Tellship\RoyalMailRates\RateLog;

use Tellship\RoyalMailRates\Quoting\Cart;
use Tellship\RoyalMailRates\Quoting\CartQuoter;
use Tellship\RoyalMailRates\Quoting\NotShown;
use Tellship\RoyalMailRates\Quoting\PackedParcel;
use Tellship\RoyalMailRates\Quoting\Quote;
use Tellship\RoyalMailRates\Quoting\Rate;

/**
 * Prices a cart and writes the quote to the rate log. A log that cannot be written is reported and never costs the shopper the quote.
 */
final class RecordingQuoter implements CartQuoter {

	private const SECONDS_PER_DAY = 86400;

	/**
	 * The time in unix seconds, with fractions.
	 *
	 * @var \Closure(): float
	 */
	private readonly \Closure $now;

	/**
	 * Takes a problem for the diagnostic log.
	 *
	 * @var \Closure(string): void
	 */
	private readonly \Closure $report;

	/**
	 * A recording quoter.
	 *
	 * @param CartQuoter             $quoter    What prices the cart.
	 * @param RateLogStore           $store     Where the log is written.
	 * @param RateSource             $source    Who is asking through this quoter.
	 * @param int                    $keep_days How many days of log to keep.
	 * @param callable(): float      $now       The time in unix seconds, with fractions.
	 * @param callable(string): void $report    Takes a problem for the diagnostic log.
	 */
	public function __construct(
		private readonly CartQuoter $quoter,
		private readonly RateLogStore $store,
		private readonly RateSource $source,
		private readonly int $keep_days,
		callable $now,
		callable $report,
	) {
		$this->now    = $now( ... );
		$this->report = $report( ... );
	}

	/**
	 * The quote for a cart.
	 *
	 * @param Cart $cart The cart.
	 */
	public function quote( Cart $cart ): Quote {
		$started = ( $this->now )();
		$quote   = $this->quoter->quote( $cart );
		$took_ms = (int) round( ( ( $this->now )() - $started ) * 1000 );
		try {
			$this->store->add( $this->entry( (int) $started, $cart, $quote, $took_ms ) );
			$this->store->prune_before( (int) $started - $this->keep_days * self::SECONDS_PER_DAY );
		} catch ( \Throwable $problem ) {
			( $this->report )( 'The rate log could not be written: ' . $problem->getMessage() );
		}
		return $quote;
	}

	/**
	 * The log entry for a quote.
	 *
	 * @param int   $created_at When the quote was asked for.
	 * @param Cart  $cart       The cart.
	 * @param Quote $quote      The quote.
	 * @param int   $took_ms    How long it took.
	 */
	private function entry( int $created_at, Cart $cart, Quote $quote, int $took_ms ): RateLogEntry {
		// Sides the gateway was not sent are not logged as if they were: with a box in use it packed by weight.
		return new RateLogEntry(
			$created_at,
			$this->source,
			$cart->destination_postcode,
			$cart->parcel->weight_kg,
			$cart->sides_sent ? $cart->parcel->size : null,
			$cart->item_count,
			$cart->lines_without_weight,
			$cart->order_value_pence,
			$quote->outcome,
			$quote->reason,
			$quote->quote_ref,
			$took_ms,
			array_map( static fn( Rate $rate ): array => $rate->to_array(), $quote->rates ),
			array_map( static fn( NotShown $entry ): array => $entry->to_array(), $quote->not_shown ),
			$quote->from_postcode,
			$quote->price_list,
			null,
			array_map( static fn( PackedParcel $parcel ): array => $parcel->to_array(), $quote->packed ),
			$quote->parcels
		);
	}
}
