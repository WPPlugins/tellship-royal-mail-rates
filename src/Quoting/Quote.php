<?php
/**
 * Quote.
 *
 * @package Tellship\RoyalMailRates
 */

namespace Tellship\RoyalMailRates\Quoting;

/**
 * What checkout offers for a cart, and why.
 */
final class Quote {

	/**
	 * Use from_gateway_answer() or without_prices().
	 *
	 * @param Outcome        $outcome       What the shopper is offered.
	 * @param string|null    $reason        Why there are no Royal Mail prices; null when there are.
	 * @param Rate[]         $rates         The options, in the order to show them.
	 * @param NotShown[]     $not_shown     The services left out.
	 * @param string|null    $quote_ref     The gateway's reference for this quote; null when the gateway gave none.
	 * @param string|null    $from_postcode The ship-from postcode the gateway priced from; null when it named none.
	 * @param string|null    $price_list    The edition of Royal Mail's price list the prices came from; null when there are no Royal Mail prices.
	 * @param PackedParcel[] $packed     What the cart was packed in, when the gateway packed it; none otherwise.
	 * @param int|null       $parcels       How many parcels the gateway says it sent to be priced; null when the answer does not say.
	 */
	private function __construct(
		public readonly Outcome $outcome,
		public readonly ?string $reason,
		public readonly array $rates,
		public readonly array $not_shown = array(),
		public readonly ?string $quote_ref = null,
		public readonly ?string $from_postcode = null,
		public readonly ?string $price_list = null,
		public readonly array $packed = array(),
		public readonly ?int $parcels = null,
	) {}

	/**
	 * The quote in a 200 answer of POST /v1/royal-mail/quotes. What checkout needs is the outcome, the reason and each rate's id, name and
	 * price: without one of them the answer is refused. What only explains the quote (each rate's steps, the services not shown, the
	 * reference, the ship-from postcode and the price list) is kept when it is readable and left out when it is not, so that an answer
	 * of contract 1.0.0, which carries none of it, still gives its rates. Every other field is ignored, among them what the answer says
	 * of tax (spec GW-7: whether VAT is in a price is told by its service, Rate::includes_tax).
	 *
	 * @param array<string, mixed> $answer The decoded JSON body.
	 * @throws QuoteFailure With reason MALFORMED_ANSWER when a field checkout needs is missing or of the wrong kind.
	 */
	public static function from_gateway_answer( array $answer ): self {
		$outcome = Outcome::tryFrom( self::text( $answer, 'outcome' ) );
		if ( null === $outcome ) {
			throw self::malformed( 'outcome' );
		}
		$reason = $answer['reason'] ?? null;
		$sent   = $answer['sent'] ?? null;
		return new self(
			$outcome,
			is_string( $reason ) ? $reason : null,
			array_map( self::rate( ... ), self::items( $answer, 'rates' ) ),
			array_values( array_filter( array_map( self::not_shown( ... ), self::readable_entries( $answer, 'notShown' ) ) ) ),
			self::optional_text( $answer, 'quoteRef' ),
			is_array( $sent ) ? self::optional_text( $sent, 'fromPostcode' ) : null,
			self::optional_text( $answer, 'priceList' ),
			array_values( array_filter( array_map( self::packed_parcel( ... ), self::readable_entries( $answer, 'packed' ) ) ) ),
			is_array( $sent ) && is_int( $sent['parcels'] ?? null ) && $sent['parcels'] >= 1 ? $sent['parcels'] : null
		);
	}

	/**
	 * The quote for a cart the gateway gave no quote for: the store's flat rate if it has one, else nothing.
	 *
	 * @param string        $reason    Why there are no Royal Mail prices.
	 * @param FlatRate|null $flat_rate The store's flat rate.
	 */
	public static function without_prices( string $reason, ?FlatRate $flat_rate ): self {
		if ( null === $flat_rate ) {
			return new self( Outcome::None, $reason, array() );
		}
		return new self( Outcome::Fallback, $reason, array( new Rate( Rate::FALLBACK, $flat_rate->label, $flat_rate->price_pence ) ) );
	}

	/**
	 * The quote for the admin screens, in the gateway's own field names.
	 *
	 * @return array<string, mixed>
	 */
	public function to_array(): array {
		return array(
			'quoteRef'     => $this->quote_ref,
			'outcome'      => $this->outcome->value,
			'reason'       => $this->reason,
			'rates'        => array_map( static fn( Rate $rate ): array => $rate->to_array(), $this->rates ),
			'notShown'     => array_map( static fn( NotShown $entry ): array => $entry->to_array(), $this->not_shown ),
			'fromPostcode' => $this->from_postcode,
			'priceList'    => $this->price_list,
		);
	}

	/**
	 * A rate of the answer.
	 *
	 * @param array<string, mixed> $rate The rate as decoded.
	 */
	private static function rate( array $rate ): Rate {
		// The gateway's name for the amount, whatever the currency: hundredths of the store's country's currency.
		return new Rate( self::text( $rate, 'id' ), self::text( $rate, 'label' ), self::pence( $rate, 'priceOre' ), array_values( array_filter( array_map( self::step( ... ), self::readable_entries( $rate, 'steps' ) ) ) ) );
	}

	/**
	 * A step of a rate, or null when it cannot be read: a step explains a price and decides nothing.
	 *
	 * @param array<string, mixed> $step The step as decoded.
	 */
	private static function step( array $step ): ?PriceStep {
		$kind  = self::optional_text( $step, 'kind' );
		$total = $step['totalOre'] ?? null;
		if ( null === $kind || ! is_int( $total ) || $total < 0 ) {
			return null;
		}
		return new PriceStep( $kind, $total, self::optional_text( $step, 'label' ) );
	}

	/**
	 * A parcel the answer says the cart was packed in, or null when the entry cannot be read: like a step, it explains and decides nothing.
	 *
	 * @param array<string, mixed> $entry The entry as decoded.
	 */
	private static function packed_parcel( array $entry ): ?PackedParcel {
		$box    = self::optional_text( $entry, 'box' );
		$weight = $entry['weightKg'] ?? null;
		$why    = self::optional_text( $entry, 'why' );
		$sides  = $entry['dimensionsCm'] ?? null;
		if ( null === $box || null === $why || ( ! is_int( $weight ) && ! is_float( $weight ) ) || $weight < 0 ) {
			return null;
		}
		if ( null === $sides ) {
			return new PackedParcel( $box, null, (float) $weight, $why );
		}
		$size = is_array( $sides ) && is_numeric( $sides['length'] ?? null ) && is_numeric( $sides['width'] ?? null ) && is_numeric( $sides['height'] ?? null )
			? Size::known( (float) $sides['length'], (float) $sides['width'], (float) $sides['height'] )
			: null;
		return null === $size ? null : new PackedParcel( $box, $size, (float) $weight, $why );
	}

	/**
	 * A service the answer says is not shown, or null when the entry cannot be read.
	 *
	 * @param array<string, mixed> $entry The entry as decoded.
	 */
	private static function not_shown( array $entry ): ?NotShown {
		$id      = self::optional_text( $entry, 'id' );
		$code    = self::optional_text( $entry, 'code' );
		$message = self::optional_text( $entry, 'message' );
		return null === $id || null === $code || null === $message ? null : new NotShown( $id, $code, $message );
	}

	/**
	 * The objects of a list that may be missing or damaged: none when the field is not a list, and only the entries that are objects.
	 *
	 * @param array<string, mixed> $from Where to read.
	 * @param string               $name The field.
	 * @return array<int, array<string, mixed>>
	 */
	private static function readable_entries( array $from, string $name ): array {
		$items = $from[ $name ] ?? null;
		return is_array( $items ) && array_is_list( $items ) ? array_values( array_filter( $items, 'is_array' ) ) : array();
	}

	/**
	 * A text that is not empty; null when the field is missing or is anything else.
	 *
	 * @param array<string, mixed> $from Where to read.
	 * @param string               $name The field.
	 */
	private static function optional_text( array $from, string $name ): ?string {
		$value = $from[ $name ] ?? null;
		return is_string( $value ) && '' !== $value ? $value : null;
	}

	/**
	 * A list of objects.
	 *
	 * @param array<string, mixed> $from Where to read.
	 * @param string               $name The field.
	 * @return array<int, array<string, mixed>>
	 * @throws QuoteFailure When the field is not a list of objects.
	 */
	private static function items( array $from, string $name ): array {
		$items = $from[ $name ] ?? null;
		if ( ! is_array( $items ) || ! array_is_list( $items ) ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- An exception is caught and logged, never printed; a screen that shows its message escapes it there.
			throw self::malformed( $name );
		}
		foreach ( $items as $item ) {
			if ( ! is_array( $item ) ) {
				// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- An exception is caught and logged, never printed; a screen that shows its message escapes it there.
				throw self::malformed( $name );
			}
		}
		return $items;
	}

	/**
	 * A text that is not empty.
	 *
	 * @param array<string, mixed> $from Where to read.
	 * @param string               $name The field.
	 * @throws QuoteFailure When the field is not a text or is empty.
	 */
	private static function text( array $from, string $name ): string {
		$value = $from[ $name ] ?? null;
		if ( ! is_string( $value ) || '' === $value ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- An exception is caught and logged, never printed; a screen that shows its message escapes it there.
			throw self::malformed( $name );
		}
		return $value;
	}

	/**
	 * A whole number of pence, 0 or more.
	 *
	 * @param array<string, mixed> $from Where to read.
	 * @param string               $name The field.
	 * @throws QuoteFailure When the field is not a whole number of 0 or more.
	 */
	private static function pence( array $from, string $name ): int {
		$value = $from[ $name ] ?? null;
		if ( ! is_int( $value ) || $value < 0 ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- An exception is caught and logged, never printed; a screen that shows its message escapes it there.
			throw self::malformed( $name );
		}
		return $value;
	}

	/**
	 * The failure for an answer that cannot be read.
	 *
	 * @param string $name The field that is missing or of the wrong kind.
	 */
	private static function malformed( string $name ): QuoteFailure {
		return new QuoteFailure( QuoteFailure::MALFORMED_ANSWER, "The gateway's answer has no usable \"$name\"." );
	}
}
