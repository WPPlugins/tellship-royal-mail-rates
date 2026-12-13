<?php
/**
 * Rate.
 *
 * @package Tellship\RoyalMailRates
 */

namespace Tellship\RoyalMailRates\Quoting;

/**
 * One shipping option at checkout.
 */
final class Rate {

	public const FALLBACK = 'FALLBACK';

	/** The services whose price Royal Mail gives with 20% VAT in it; the store's flat rate is what the shopper pays, VAT included. */
	private const PRICED_WITH_VAT = array( 'TRACKED_48', 'TRACKED_24', 'TRACKED_48_SIGNATURE', 'TRACKED_24_SIGNATURE', self::FALLBACK );

	/**
	 * A rate.
	 *
	 * @param string      $id          A Royal Mail service code, or FREE or FALLBACK.
	 * @param string      $label       The name the shopper reads.
	 * @param int         $price_pence The one amount handed to WooCommerce: whole, so that its own shipping tax setting decides what tax goes with it, or split into its cost and the VAT inside it when the price includes VAT.
	 * @param PriceStep[] $steps       How the price came about; empty for a free or flat rate, and for an answer that gave none.
	 */
	public function __construct(
		public readonly string $id,
		public readonly string $label,
		public readonly int $price_pence,
		public readonly array $steps = array(),
	) {}

	/**
	 * Whether VAT is already in the price. Decided by the service, not by the gateway's answer, whose word on tax the plugin does not read.
	 */
	public function includes_tax(): bool {
		return in_array( $this->id, self::PRICED_WITH_VAT, true );
	}

	/**
	 * The rate in the gateway's own field names.
	 *
	 * @return array<string, mixed>
	 */
	public function to_array(): array {
		return array(
			'id'       => $this->id,
			'label'    => $this->label,
			'priceOre' => $this->price_pence,
			'steps'    => array_map( static fn( PriceStep $step ): array => $step->to_array(), $this->steps ),
		);
	}
}
