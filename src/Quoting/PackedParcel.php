<?php
/**
 * PackedParcel.
 *
 * @package Tellship\RoyalMailRates
 */

namespace Tellship\RoyalMailRates\Quoting;

/**
 * One parcel the gateway packed a cart into: the box, its sides, the weight in it and why it went there. The reason is the gateway's code.
 */
final class PackedParcel {

	/**
	 * A parcel.
	 *
	 * @param string    $box       The box's name.
	 * @param Size|null $size      The box's sides; null when the parcel has none.
	 * @param float     $weight_kg What is in it.
	 * @param string    $why       The gateway's code for why it went in this box.
	 */
	public function __construct(
		public readonly string $box,
		public readonly ?Size $size,
		public readonly float $weight_kg,
		public readonly string $why,
	) {}

	/**
	 * The parcel in the gateway's own field names, for the admin screens.
	 *
	 * @return array{box: string, dimensionsCm: array{length: float, width: float, height: float}|null, weightKg: float, why: string}
	 */
	public function to_array(): array {
		return array(
			'box'          => $this->box,
			'dimensionsCm' => $this->size?->to_array(),
			'weightKg'     => $this->weight_kg,
			'why'          => $this->why,
		);
	}
}
