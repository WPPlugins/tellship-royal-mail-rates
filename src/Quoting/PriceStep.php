<?php
/**
 * PriceStep.
 *
 * @package Tellship\RoyalMailRates
 */

namespace Tellship\RoyalMailRates\Quoting;

/**
 * One step from Royal Mail's price to the price at checkout, as the gateway gives it. Only its kind, the price after it and an
 * adjustment's name are kept; the screens word it.
 */
final class PriceStep {

	/**
	 * A step.
	 *
	 * @param string      $kind        POSTNORD (the gateway's name for the carrier's own price, whichever the carrier), ADJUSTMENT or ROUNDING; the gateway may add kinds.
	 * @param int         $total_pence The price after this step.
	 * @param string|null $label       What the gateway calls the step, such as "+5%" for the store's adjustment; null when it gave none.
	 */
	public function __construct(
		public readonly string $kind,
		public readonly int $total_pence,
		public readonly ?string $label = null,
	) {}

	/**
	 * The step in the gateway's own field names.
	 *
	 * @return array<string, mixed>
	 */
	public function to_array(): array {
		$step = array(
			'kind'     => $this->kind,
			'totalOre' => $this->total_pence,
		);
		if ( null !== $this->label ) {
			$step['label'] = $this->label;
		}
		return $step;
	}
}
