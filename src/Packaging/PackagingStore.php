<?php
/**
 * PackagingStore.
 *
 * @package Tellship\RoyalMailRates
 */

namespace Tellship\RoyalMailRates\Packaging;

/**
 * Where the site keeps its packaging settings: the boxes the shop owner ships in, his usual box, his packing rules in the order he put them
 * and, once he has saved one, the spare room a box must have (spareRoom). They are sent to the gateway when a cart is priced with a box in
 * use; the gateway keeps none. Any box in the list can be the usual box, switched on or off.
 */
interface PackagingStore {

	public const NONE = array(
		'boxes'      => array(),
		'usualBoxId' => null,
		'rules'      => array(),
	);

	/**
	 * The settings in the gateway's shape; NONE when the site has saved none. The spare room is there only when one was saved.
	 *
	 * @return array{boxes: array<int, array<string, mixed>>, usualBoxId: string|null, rules: array<int, array<string, mixed>>, spareRoom?: int|float}
	 */
	public function packaging(): array;

	/**
	 * Keeps settings the gateway has checked, replacing what was kept.
	 *
	 * @param array{boxes: array<int, array<string, mixed>>, usualBoxId: string|null, rules: array<int, array<string, mixed>>, spareRoom?: int|float} $packaging The settings.
	 */
	public function save( array $packaging ): void;
}
