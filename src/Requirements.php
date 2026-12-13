<?php
/**
 * Requirements.
 *
 * @package Tellship\RoyalMailRates
 */

namespace Tellship\RoyalMailRates;

/**
 * What the plugin needs of the site before any other part of it is loaded. Read by whatever PHP the site runs, so it keeps to what PHP 7.0 reads.
 */
final class Requirements {

	// The versions the plugin file's header states.
	const MIN_PHP       = '8.1';
	const MIN_WORDPRESS = '6.5';

	/**
	 * What the site lacks, each as a sentence for the site's administrator in plain text; none when the plugin can start.
	 *
	 * @param string $php_version       The PHP the site runs, as PHP_VERSION gives it.
	 * @param string $wordpress_version The WordPress the site runs.
	 * @param bool   $has_woocommerce   Whether WooCommerce is loaded.
	 * @return string[]
	 */
	public static function problems( $php_version, $wordpress_version, $has_woocommerce ) {
		$problems = array();
		if ( version_compare( $php_version, self::MIN_PHP, '<' ) ) {
			/* translators: 1: the PHP version the plugin needs, 2: the PHP version the site runs. */
			$problems[] = sprintf( __( 'TellShip Rates for Royal Mail needs PHP %1$s or newer. This site runs PHP %2$s. Ask your host to update it.', 'tellship-royal-mail-rates' ), self::MIN_PHP, $php_version );
		}
		if ( version_compare( $wordpress_version, self::MIN_WORDPRESS, '<' ) ) {
			/* translators: 1: the WordPress version the plugin needs, 2: the WordPress version the site runs. */
			$problems[] = sprintf( __( 'TellShip Rates for Royal Mail needs WordPress %1$s or newer and this site runs WordPress %2$s. It does nothing until WordPress is updated.', 'tellship-royal-mail-rates' ), self::MIN_WORDPRESS, $wordpress_version );
		}
		if ( ! $has_woocommerce ) {
			$problems[] = __( 'TellShip Rates for Royal Mail needs WooCommerce. Install and activate WooCommerce, and it will start working.', 'tellship-royal-mail-rates' );
		}
		return $problems;
	}
}
