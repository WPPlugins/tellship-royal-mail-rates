<?php
/**
 * Startup.
 *
 * @package Tellship\RoyalMailRates
 */

namespace Tellship\RoyalMailRates;

/**
 * Starts the plugin once every plugin is loaded, or says why it cannot. Read by whatever PHP the site runs, so it keeps to what PHP 7.0 reads;
 * Plugin and everything behind it is loaded only on a site that has what the plugin needs.
 */
final class Startup {

	/**
	 * For plugins_loaded: checks the site and starts.
	 */
	public static function run() {
		self::start( Requirements::problems( PHP_VERSION, (string) get_bloginfo( 'version' ), class_exists( 'WooCommerce' ) ) );
	}

	/**
	 * Hooks the plugin into WooCommerce when the site lacks nothing; otherwise hooks a notice that says what it lacks, and nothing else.
	 *
	 * @param string[] $problems What the site lacks, in plain text.
	 */
	public static function start( array $problems ) {
		if ( array() === $problems ) {
			Plugin::hook();
			return;
		}
		add_action(
			'admin_notices',
			static function () use ( $problems ) {
				self::notice( $problems );
			}
		);
	}

	/**
	 * Prints the problems, each in an error box of WordPress's own, to who can do something about them.
	 *
	 * @param string[] $problems What the site lacks, in plain text.
	 */
	private static function notice( array $problems ) {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		foreach ( $problems as $problem ) {
			printf( '<div class="notice notice-error"><p>%s</p></div>', esc_html( $problem ) );
		}
	}
}
