<?php
/**
 * Runs when the plugin is deleted from the Plugins screen: removes what it kept on the site.
 *
 * @package Tellship\RoyalMailRates
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

// The plugin is not loaded during an uninstall, so its classes are found the way the plugin file finds them.
spl_autoload_register(
	static function ( string $class_name ): void {
		$prefix = 'Tellship\\RoyalMailRates\\';
		if ( str_starts_with( $class_name, $prefix ) ) {
			require __DIR__ . '/src/' . str_replace( '\\', '/', substr( $class_name, strlen( $prefix ) ) ) . '.php';
		}
	}
);

global $wpdb;

Tellship\RoyalMailRates\Uninstaller::run(
	'delete_option',
	static function ( string $table ) use ( $wpdb ): void {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- The plugin's own table, removed with the plugin.
		$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $table ) );
	},
	$wpdb->prefix
);
