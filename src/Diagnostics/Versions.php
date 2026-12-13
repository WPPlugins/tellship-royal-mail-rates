<?php
/**
 * Versions.
 *
 * @package Tellship\RoyalMailRates
 */

namespace Tellship\RoyalMailRates\Diagnostics;

/**
 * The versions of what the plugin runs on, which only WordPress and WooCommerce can say.
 */
interface Versions {

	/**
	 * The versions in play.
	 *
	 * @return array{plugin: string, php: string, WordPress: string, woocommerce: string}
	 */
	public function versions(): array;
}
