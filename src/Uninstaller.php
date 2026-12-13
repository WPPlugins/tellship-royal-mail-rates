<?php
/**
 * What deleting the plugin removes from the site.
 *
 * @package Tellship\RoyalMailRates
 */

namespace Tellship\RoyalMailRates;

use Tellship\RoyalMailRates\Diagnostics\LoggingSettings;
use Tellship\RoyalMailRates\Diagnostics\RecentLogLines;
use Tellship\RoyalMailRates\Gateway\OptionCredentialStore;
use Tellship\RoyalMailRates\Licence\OptionLicenceKeyStore;
use Tellship\RoyalMailRates\Packaging\OptionPackagingStore;
use Tellship\RoyalMailRates\RateLog\RateLogSchema;
use Tellship\RoyalMailRates\Settings\OptionUnsizedFormatStore;
use Tellship\RoyalMailRates\Settings\RememberedSettings;

/**
 * Everything the plugin keeps on a site is in its options and the rate log's table; deleting the plugin removes them (uninstall.php).
 * The store's registration and settings at TellShip's rate service are not on the site and are not touched from here: nothing is sent.
 */
final class Uninstaller {

	/**
	 * Every option the plugin writes. A test fails when a class gains an option that is not listed here.
	 */
	public const OPTIONS = array(
		OptionCredentialStore::OPTION,
		OptionLicenceKeyStore::OPTION,
		RememberedSettings::OPTION,
		OptionUnsizedFormatStore::OPTION,
		OptionPackagingStore::OPTION,
		RateLogSchema::VERSION_OPTION,
		LoggingSettings::OPTION,
		RecentLogLines::OPTION,
	);

	/**
	 * Every table the plugin makes, without the site's prefix. A test fails when a class makes a table that is not listed here.
	 */
	public const TABLES = array(
		RateLogSchema::TABLE,
	);

	/**
	 * Removes the options and the tables.
	 *
	 * @param callable(string): mixed $delete_option Deletes one option, as delete_option() does.
	 * @param callable(string): mixed $drop_table    Drops the table of the given name, prefix included, when it exists.
	 * @param string                  $table_prefix  The site's table prefix.
	 */
	public static function run( callable $delete_option, callable $drop_table, string $table_prefix ): void {
		foreach ( self::OPTIONS as $option ) {
			$delete_option( $option );
		}
		foreach ( self::TABLES as $table ) {
			$drop_table( $table_prefix . $table );
		}
	}
}
