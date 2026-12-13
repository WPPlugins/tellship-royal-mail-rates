<?php
/**
 * UnsizedFormatStore.
 *
 * @package Tellship\RoyalMailRates
 */

namespace Tellship\RoyalMailRates\Settings;

use Tellship\RoyalMailRates\Quoting\Format;

/**
 * Where the site keeps the store's choice of format for a product that has no size: its sides stand in for the product's.
 * It is this plugin's own setting, kept on the site; the gateway has none like it.
 */
interface UnsizedFormatStore {

	/**
	 * The format; the default when the store has chosen none.
	 */
	public function format(): Format;

	/**
	 * Keeps the store's choice.
	 *
	 * @param Format $format The format.
	 */
	public function save( Format $format ): void;
}
