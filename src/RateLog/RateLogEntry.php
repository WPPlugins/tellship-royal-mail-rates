<?php
/**
 * RateLogEntry.
 *
 * @package Tellship\RoyalMailRates
 */

namespace Tellship\RoyalMailRates\RateLog;

use Tellship\RoyalMailRates\Quoting\Outcome;
use Tellship\RoyalMailRates\Quoting\Size;

/**
 * One quote as the rate log keeps it: a postcode, weights, sizes and prices. Never a name, an email or a street address.
 */
final class RateLogEntry {

	/**
	 * An entry.
	 *
	 * @param int                              $created_at           When, in unix seconds.
	 * @param RateSource                       $source               Who asked.
	 * @param string                           $postcode             Where the parcel was going.
	 * @param float                            $weight_kg            The parcel's weight as sent.
	 * @param Size|null                        $size                 The parcel's three sides as sent; null when none were sent (a box in use and none typed).
	 * @param int                              $item_count           How many units were in the cart.
	 * @param int                              $lines_without_weight How many lines counted as 0 kg.
	 * @param int|null                         $order_value_pence    The order value sent; null when none was.
	 * @param Outcome                          $outcome              What the shopper was offered.
	 * @param string|null                      $reason               Why there were no Royal Mail prices; null when there were.
	 * @param string|null                      $quote_ref            The gateway's reference; null when it gave none.
	 * @param int|null                         $took_ms              How long the quote took; null when not measured.
	 * @param array<int, array<string, mixed>> $rates                What was shown: id, label, priceOre, steps.
	 * @param array<int, array<string, mixed>> $not_shown            What was not: id, code, message.
	 * @param string|null                      $from_postcode        Where the parcel was sent from; null when the quote did not say.
	 * @param string|null                      $price_list           The edition of Royal Mail's price list that priced it; null when none did.
	 * @param int|null                         $id                   The entry's number in the log; null until it is stored.
	 * @param array<int, array<string, mixed>> $packed               The parcels the gateway packed the cart into, in its field names; none when it packed nothing.
	 * @param int|null                         $parcels              How many parcels the gateway sent to be priced; null when it did not say.
	 */
	public function __construct(
		public readonly int $created_at,
		public readonly RateSource $source,
		public readonly string $postcode,
		public readonly float $weight_kg,
		public readonly ?Size $size,
		public readonly int $item_count,
		public readonly int $lines_without_weight,
		public readonly ?int $order_value_pence,
		public readonly Outcome $outcome,
		public readonly ?string $reason,
		public readonly ?string $quote_ref,
		public readonly ?int $took_ms,
		public readonly array $rates,
		public readonly array $not_shown,
		public readonly ?string $from_postcode = null,
		public readonly ?string $price_list = null,
		public readonly ?int $id = null,
		public readonly array $packed = array(),
		public readonly ?int $parcels = null,
	) {}

	/**
	 * The entry for the admin screens.
	 *
	 * @return array<string, mixed>
	 */
	public function to_array(): array {
		return array(
			'id'                 => $this->id,
			'createdAt'          => $this->created_at,
			'source'             => $this->source->value,
			'postcode'           => $this->postcode,
			'weightKg'           => $this->weight_kg,
			'dimensionsCm'       => $this->size?->to_array(),
			'itemCount'          => $this->item_count,
			'linesWithoutWeight' => $this->lines_without_weight,
			'orderValueOre'      => $this->order_value_pence,
			'outcome'            => $this->outcome->value,
			'reason'             => $this->reason,
			'quoteRef'           => $this->quote_ref,
			'tookMs'             => $this->took_ms,
			'rates'              => $this->rates,
			'notShown'           => $this->not_shown,
			'fromPostcode'       => $this->from_postcode,
			'priceList'          => $this->price_list,
			'packed'             => $this->packed,
			'parcels'            => $this->parcels,
		);
	}
}
