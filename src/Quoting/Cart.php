<?php
/**
 * Cart.
 *
 * @package Tellship\RoyalMailRates
 */

namespace Tellship\RoyalMailRates\Quoting;

use Tellship\RoyalMailRates\Packaging\Boxes;

/**
 * What is priced: a shopper's cart as one parcel, and where it goes.
 */
final class Cart {

	private const UNITED_KINGDOM = 'GB';

	/**
	 * Use from_lines() or for_test().
	 *
	 * @param string                    $destination_postcode Where the parcel goes.
	 * @param string|null               $destination_country  The shopper's country, two capital letters; null for the store's own country.
	 * @param Parcel                    $parcel               The cart as one parcel.
	 * @param int|null                  $order_value_pence    What decides free shipping; null when not known.
	 * @param int                       $item_count           How many units are in the cart.
	 * @param int                       $lines_without_weight How many lines counted as 0 kg because the product has no weight.
	 * @param array<string, mixed>|null $packaging The boxes to pack into when a box is in use: the cart is then sent as its weight and the boxes, and the gateway packs it. Null: one parcel of weight and sides.
	 * @param bool                      $sides_sent           Whether the parcel's sides go to the gateway. They do not when a box is in use and none were typed: the gateway then puts the cart in a box by its weight.
	 * @param CartLine[]                $lines                The products, when they go to the gateway: only a checkout cart with a box in use sends them.
	 */
	private function __construct(
		public readonly string $destination_postcode,
		public readonly ?string $destination_country,
		public readonly Parcel $parcel,
		public readonly ?int $order_value_pence,
		public readonly int $item_count,
		public readonly int $lines_without_weight,
		public readonly ?array $packaging = null,
		public readonly bool $sides_sent = true,
		public readonly array $lines = array(),
	) {}

	/**
	 * The cart for these lines.
	 *
	 * @param string                    $destination_postcode Where the parcel goes, as the shopper typed it.
	 * @param string|null               $destination_country  The shopper's country, two capital letters; null for the store's own country.
	 * @param CartLine[]                $lines                The products.
	 * @param Format                    $unsized              The format whose sides stand in for a product that has no size in the store.
	 * @param int|null                  $order_value_pence    What decides free shipping; null when not known.
	 * @param array<string, mixed>|null $packaging The saved packaging. With a box in use the cart is sent as its lines and the boxes, and the gateway packs it; with none in use, or none given, as the one parcel the lines stack to. Royal Mail's own: the gateway prices a cart sent as items with no box in use as a parcel with no size, which Royal Mail refuses.
	 */
	public static function from_lines( string $destination_postcode, ?string $destination_country, array $lines, Format $unsized, ?int $order_value_pence, ?array $packaging = null ): self {
		$item_count     = 0;
		$without_weight = 0;
		foreach ( $lines as $line ) {
			$item_count += $line->quantity;
			if ( null === $line->unit_weight_kg ) {
				++$without_weight;
			}
		}
		// A list of items needs one item, so a cart of nothing is sent as it was before boxes.
		$packed = null !== $packaging && array() !== $lines && Boxes::in_use( $packaging );
		return new self( trim( $destination_postcode ), $destination_country, Parcel::of( $lines, $unsized ), $order_value_pence, $item_count, $without_weight, $packed ? $packaging : null, ! $packed, $packed ? array_values( $lines ) : array() );
	}

	/**
	 * A cart typed in on the Test rates screen: one parcel within the United Kingdom, priced as checkout prices one. Sides that were not
	 * typed are those of the format the store gives a product that has no size, as at checkout.
	 *
	 * @param string                    $destination_postcode Where the parcel goes.
	 * @param float                     $weight_kg            The parcel's weight.
	 * @param Size|null                 $size                 The parcel's sides; null when none were typed.
	 * @param Format                    $unsized              The format whose sides stand in for sides that were not typed.
	 * @param int|null                  $order_value_pence    What decides free shipping; null when not given.
	 * @param array<string, mixed>|null $packaging The saved packaging when a box is in use, else null. With it the typed weight and the typed sides (none when none were typed) are sent with the boxes.
	 */
	public static function for_test( string $destination_postcode, float $weight_kg, ?Size $size, Format $unsized, ?int $order_value_pence, ?array $packaging = null ): self {
		// What the log keeps is still a weight and three sides, those of the format when none were typed; what is sent is decided in to_gateway_request().
		return new self( trim( $destination_postcode ), self::UNITED_KINGDOM, Parcel::typed( $weight_kg, $size ?? $unsized->size() ), $order_value_pence, 1, 0, $packaging, null !== $size || null === $packaging );
	}

	/**
	 * The body of POST /v1/royal-mail/quotes. With no box in use: one weight and three sides, and never the products or any boxes (sent
	 * items the gateway drops the sides, and sent boxes it packs into them: Royal Mail's format would be lost, and with no box in use it
	 * would price a parcel with no size). With a box in use: the total weight, the products and the boxes, and no sides; the gateway packs.
	 * A test cart with a box in use sends its typed weight and sides, if any, with the boxes, and no products.
	 *
	 * @return array<string, mixed>
	 */
	public function to_gateway_request(): array {
		$request = array( 'destinationPostcode' => $this->destination_postcode );
		if ( null !== $this->destination_country ) {
			$request['destinationCountry'] = $this->destination_country;
		}
		$request['weightKg'] = $this->parcel->weight_kg;
		if ( array() !== $this->lines ) {
			$request['items'] = array_map( static fn( CartLine $line ): array => $line->to_gateway_item(), $this->lines );
		} elseif ( $this->sides_sent ) {
			$request['dimensionsCm'] = $this->parcel->size->to_array();
		}
		if ( null !== $this->order_value_pence ) {
			// The gateway's name for it, whatever the currency: hundredths of the store's country's currency.
			$request['orderValueOre'] = $this->order_value_pence;
		}
		if ( null !== $this->packaging ) {
			$request['packaging'] = $this->packaging;
		}
		return $request;
	}
}
