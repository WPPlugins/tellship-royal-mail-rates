<?php
/**
 * Plugin Name: TellShip Rates for Royal Mail
 * Plugin URI: https://tellship.com/apps/tellship-royal-mail-rates
 * Description: Royal Mail shipping rates at checkout for stores in the United Kingdom sending within the United Kingdom. Calculated from Royal Mail's published online prices.
 * Version: 0.1.0
 * Requires at least: 6.5
 * Requires PHP: 8.1
 * Requires Plugins: woocommerce
 * WC tested up to: 11.2
 * Author: TellShip
 * Author URI: https://tellship.com
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: tellship-royal-mail-rates
 *
 * @package Tellship\RoyalMailRates
 */

defined( 'ABSPATH' ) || exit;

// This file, Startup and Requirements are read by whatever PHP the site runs, before the check for PHP 8.1: they keep to what PHP 7.0 reads.

define( 'TELLSHIP_ROYAL_MAIL_RATES_VERSION', '0.1.0' );
define( 'TELLSHIP_ROYAL_MAIL_RATES_FILE', __FILE__ );

// The plugin has no runtime dependencies, so it carries its own PSR-4 autoloader (Tellship\RoyalMailRates\ -> src/).
spl_autoload_register(
	static function ( $class_name ) {
		$prefix = 'Tellship\\RoyalMailRates\\';
		if ( 0 === strpos( $class_name, $prefix ) ) {
			require __DIR__ . '/src/' . str_replace( '\\', '/', substr( $class_name, strlen( $prefix ) ) ) . '.php';
		}
	}
);

// The production gateway: placeholder, the owner names the host (spec GW-9).
// Another one (staging, or a local stack's) is set in wp-config.php, before plugins load.
defined( 'TELLSHIP_ROYAL_MAIL_RATES_GATEWAY_URL' ) || define( 'TELLSHIP_ROYAL_MAIL_RATES_GATEWAY_URL', 'https://rm-ratecard.tellship.com' );

// Everything else waits until every plugin is loaded, and for the checks of what the plugin needs (Startup).
// Nothing runs on activation: the store is registered with TellShip's rate service only when its owner connects it.
add_action( 'plugins_loaded', array( 'Tellship\\RoyalMailRates\\Startup', 'run' ) );
