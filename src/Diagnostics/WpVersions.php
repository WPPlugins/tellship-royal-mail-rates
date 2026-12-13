<?php
/**
 * WpVersions.
 *
 * @package Tellship\RoyalMailRates
 */

namespace Tellship\RoyalMailRates\Diagnostics;

/**
 * The versions in play, read from WordPress and WooCommerce. It only runs on a site with WooCommerce.
 */
final class WpVersions implements Versions {

	/**
	 * The versions in play.
	 *
	 * @return array{plugin: string, php: string, WordPress: string, woocommerce: string}
	 */
	public function versions(): array {
		return array(
			'plugin'      => TELLSHIP_ROYAL_MAIL_RATES_VERSION,
			'php'         => PHP_VERSION,
			'wordpress'   => (string) get_bloginfo( 'version' ),
			'woocommerce' => (string) WC_VERSION,
		);
	}
}
