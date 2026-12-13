<?php
/**
 * TestRatesController.
 *
 * @package Tellship\RoyalMailRates
 */

namespace Tellship\RoyalMailRates\Admin;

use Tellship\RoyalMailRates\Gateway\CredentialStore;
use Tellship\RoyalMailRates\Gateway\GatewayFailure;
use Tellship\RoyalMailRates\Packaging\Boxes;
use Tellship\RoyalMailRates\Packaging\PackagingStore;
use Tellship\RoyalMailRates\Quoting\Cart;
use Tellship\RoyalMailRates\Quoting\PackedParcel;
use Tellship\RoyalMailRates\Quoting\CartQuoter;
use Tellship\RoyalMailRates\Quoting\Size;
use Tellship\RoyalMailRates\Settings\UnsizedFormatStore;

/**
 * The Test rates screen's route: prices a typed-in cart exactly as checkout would, and answers what was sent with the quote.
 */
final class TestRatesController {

	private const INVALID_TEST_CART = 'INVALID_TEST_CART';

	/**
	 * A controller.
	 *
	 * @param CartQuoter         $quoter      What prices the cart; it records the quote as a test.
	 * @param UnsizedFormatStore $unsized     Where the store keeps its format for a product that has no size: its sides are the typed parcel's when none are typed.
	 * @param CredentialStore    $credentials Where the site keeps its gateway credentials: a store that is not connected asks nothing.
	 * @param PackagingStore     $packaging   Where the site keeps its boxes: with one in use the cart is sent with them.
	 */
	public function __construct(
		private readonly CartQuoter $quoter,
		private readonly UnsizedFormatStore $unsized,
		private readonly CredentialStore $credentials,
		private readonly PackagingStore $packaging,
	) {}

	/**
	 * Prices a cart.
	 *
	 * @param mixed $body The request's decoded JSON body: destinationPostcode, weightKg, and optionally orderValueOre (the gateway's name for hundredths of the currency) and dimensionsCm.
	 */
	public function quote( mixed $body ): RestAnswer {
		if ( null === $this->credentials->credentials() ) {
			return RestAnswer::refusal( 409, GatewayFailure::NOT_CONNECTED, 'The store is not connected to TellShip yet, so nothing was sent.' );
		}
		$body     = is_array( $body ) ? $body : array();
		$postcode = $body['destinationPostcode'] ?? null;
		$weight   = $body['weightKg'] ?? null;
		$value    = $body['orderValueOre'] ?? null;
		$sides    = $body['dimensionsCm'] ?? null;

		$problems = array();
		if ( ! is_string( $postcode ) || '' === trim( $postcode ) || strlen( trim( $postcode ) ) > 16 ) {
			$problems[] = 'destinationPostcode: must be 1 to 16 characters';
		}
		if ( ! self::is_number( $weight ) || $weight < 0 ) {
			$problems[] = 'weightKg: must be a number, 0 or more';
		}
		if ( null !== $value && ( ! is_int( $value ) || $value < 0 ) ) {
			$problems[] = 'orderValueOre: must be a whole number of pence, 0 or more';
		}
		$size = null === $sides ? null : self::size_of( $sides );
		if ( null !== $sides && null === $size ) {
			$problems[] = 'dimensionsCm: must have length, width and height, each a number above 0';
		}
		if ( array() !== $problems ) {
			return RestAnswer::refusal( 400, self::INVALID_TEST_CART, 'The cart could not be read', array( 'problems' => $problems ) );
		}

		$saved = $this->packaging->packaging();
		$cart  = Cart::for_test( $postcode, (float) $weight, $size, $this->unsized->format(), $value, Boxes::in_use( $saved ) ? $saved : null );
		$quote = $this->quoter->quote( $cart );
		return new RestAnswer(
			200,
			$quote->to_array() + array(
				'packed' => array_map( static fn( PackedParcel $parcel ): array => $parcel->to_array(), $quote->packed ),
				// The sides that were sent: none when a box is in use and none were typed, as the gateway then picks the box by weight.
				'cart'   => array(
					'destinationPostcode' => $cart->destination_postcode,
					'weightKg'            => $cart->parcel->weight_kg,
					'dimensionsCm'        => $cart->sides_sent ? $cart->parcel->size->to_array() : null,
					'orderValueOre'       => $cart->order_value_pence,
				),
			)
		);
	}

	/**
	 * The three sides in a request, or null when they are not exactly length, width and height, each a number above 0.
	 *
	 * @param mixed $sides The field as decoded.
	 */
	private static function size_of( mixed $sides ): ?Size {
		if ( ! is_array( $sides ) ) {
			return null;
		}
		$sides = array_intersect_key( $sides, array_flip( array( 'length', 'width', 'height' ) ) );
		if ( 3 !== count( $sides ) || count( array_filter( $sides, self::is_number( ... ) ) ) !== 3 ) {
			return null;
		}
		return Size::known( (float) $sides['length'], (float) $sides['width'], (float) $sides['height'] );
	}

	/**
	 * Whether a value is a number.
	 *
	 * @param mixed $value The value.
	 */
	private static function is_number( mixed $value ): bool {
		return is_int( $value ) || ( is_float( $value ) && is_finite( $value ) );
	}
}
