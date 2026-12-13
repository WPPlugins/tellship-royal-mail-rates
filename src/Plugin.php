<?php
/**
 * Plugin.
 *
 * @package Tellship\RoyalMailRates
 */

namespace Tellship\RoyalMailRates;

use Tellship\RoyalMailRates\Admin\AdminPage;
use Tellship\RoyalMailRates\Admin\ConnectionController;
use Tellship\RoyalMailRates\Admin\DiagnosticsController;
use Tellship\RoyalMailRates\Admin\LicenceController;
use Tellship\RoyalMailRates\Admin\PackagingController;
use Tellship\RoyalMailRates\Admin\ProductsController;
use Tellship\RoyalMailRates\Admin\RateLogController;
use Tellship\RoyalMailRates\Admin\RestRoutes;
use Tellship\RoyalMailRates\Admin\SettingsController;
use Tellship\RoyalMailRates\Admin\SetupController;
use Tellship\RoyalMailRates\Admin\TestRatesController;
use Tellship\RoyalMailRates\Admin\UnsizedFormatController;
use Tellship\RoyalMailRates\Admin\WcProductFinder;
use Tellship\RoyalMailRates\Checkout\ShippingMethod;
use Tellship\RoyalMailRates\Checkout\ShippingTax;
use Tellship\RoyalMailRates\Diagnostics\HealthCheck;
use Tellship\RoyalMailRates\Diagnostics\LoggingQuoter;
use Tellship\RoyalMailRates\Diagnostics\LoggingSettings;
use Tellship\RoyalMailRates\Diagnostics\RecentLogLines;
use Tellship\RoyalMailRates\Diagnostics\WpVersions;
use Tellship\RoyalMailRates\Gateway\GatewayClient;
use Tellship\RoyalMailRates\Gateway\GatewayQuoteSource;
use Tellship\RoyalMailRates\Gateway\OptionCredentialStore;
use Tellship\RoyalMailRates\Gateway\WpHttpTransport;
use Tellship\RoyalMailRates\Licence\OptionLicenceKeyStore;
use Tellship\RoyalMailRates\Packaging\OptionPackagingStore;
use Tellship\RoyalMailRates\Quoting\CartQuoter;
use Tellship\RoyalMailRates\Quoting\Quoter;
use Tellship\RoyalMailRates\RateLog\KeptDays;
use Tellship\RoyalMailRates\RateLog\RateLogInstaller;
use Tellship\RoyalMailRates\RateLog\RateLogSchema;
use Tellship\RoyalMailRates\RateLog\RateSource;
use Tellship\RoyalMailRates\RateLog\RecordingQuoter;
use Tellship\RoyalMailRates\RateLog\WpdbRateLogStore;
use Tellship\RoyalMailRates\Settings\OptionUnsizedFormatStore;
use Tellship\RoyalMailRates\Settings\RememberedSettings;
use Tellship\RoyalMailRates\Settings\SettingsService;
use Tellship\RoyalMailRates\Settings\SetupReadiness;
use Tellship\RoyalMailRates\Settings\WpStore;
use Tellship\RoyalMailRates\Setup\SetupChecks;
use Tellship\RoyalMailRates\Setup\WpStoreFacts;

/**
 * The one place the plugin's parts are wired to WordPress.
 */
final class Plugin {

	/**
	 * The source of the plugin's lines in WooCommerce's log (WooCommerce > Status > Logs).
	 */
	public const LOG_SOURCE = 'royal-mail-rates';

	/**
	 * Hooks the plugin into WordPress and WooCommerce. Called once, after every plugin is loaded, on a site that has WooCommerce (Startup).
	 * Nothing here asks the gateway anything: that waits for a checkout or for the shop's owner.
	 */
	public static function hook(): void {
		// The plugin never reads or writes an order, and its rates reach the block checkout as any shipping method's do, so it says so:
		// without this WooCommerce lists it as untested with its order tables (HPOS) and with the cart and checkout blocks.
		add_action(
			'before_woocommerce_init',
			static function (): void {
				if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
					\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', TELLSHIP_ROYAL_MAIL_RATES_FILE, true );
					\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', TELLSHIP_ROYAL_MAIL_RATES_FILE, true );
				}
			}
		);
		// Only the class name is registered here: WooCommerce builds the method objects, so the class is not loaded before WooCommerce's own are.
		add_filter(
			'woocommerce_shipping_methods',
			static function ( array $methods ): array {
				$methods[ ShippingMethod::ID ] = ShippingMethod::class;
				return $methods;
			}
		);
		// WooCommerce fires this when its shipping classes are loaded and before it builds any method.
		add_action(
			'woocommerce_shipping_init',
			static function (): void {
				ShippingMethod::quote_with(
					self::quoter( RateSource::Checkout ),
					static fn( float $weight ): float => (float) wc_get_weight( $weight, 'kg' ),
					static fn( float $length ): float => (float) wc_get_dimension( $length, 'cm' ),
					new OptionUnsizedFormatStore(),
					new OptionPackagingStore(),
					// The VAT inside a price that includes it, by tax rate, for the shopper WooCommerce is serving (see ShippingTax).
					ShippingTax::within( ... )
				);
			}
		);
		// The rate log's table is made when the site starts and has none. Nothing is sent and nothing runs on activation.
		add_action( 'init', array( self::class, 'ensure_rate_log_table' ) );
		// The routes the shop's owner connects the store and keeps its settings through. Each one is open only to who may manage the shop.
		add_action( 'rest_api_init', array( self::class, 'register_rest_routes' ) );
		// The plugin's own page and what leads to it. Its style and script are loaded on that page alone (AdminPage::enqueue).
		add_action( 'admin_menu', array( AdminPage::class, 'add_to_menu' ) );
		add_action(
			'admin_enqueue_scripts',
			static function ( string $hook_suffix ): void {
				AdminPage::enqueue( $hook_suffix, new WpStore() );
			}
		);
		add_filter( 'plugin_action_links_' . plugin_basename( TELLSHIP_ROYAL_MAIL_RATES_FILE ), array( AdminPage::class, 'with_settings_link' ) );
	}

	/**
	 * The gateway client as this site. It asks the gateway nothing until the shop's owner has connected the store.
	 */
	public static function gateway(): GatewayClient {
		return new GatewayClient( new WpHttpTransport( TELLSHIP_ROYAL_MAIL_RATES_VERSION ), TELLSHIP_ROYAL_MAIL_RATES_GATEWAY_URL, new OptionCredentialStore(), new OptionLicenceKeyStore() );
	}

	/**
	 * What prices a cart, writes a line about the quote to WooCommerce's log as much as the shop owner asked for, and writes the quote to
	 * the rate log, which keeps the days the shop owner chose.
	 *
	 * @param RateSource $source Who is asking: checkout, or a test from the admin screen.
	 */
	public static function quoter( RateSource $source = RateSource::Checkout ): CartQuoter {
		global $wpdb;
		$logging    = new LoggingSettings();
		$remembered = new RememberedSettings();
		return new RecordingQuoter(
			new LoggingQuoter(
				new Quoter( new GatewayQuoteSource( self::gateway() ), $remembered, new SetupReadiness( $remembered, new WpStore() ) ),
				$logging->level( time() ),
				self::log( ... )
			),
			new WpdbRateLogStore( $wpdb ),
			$source,
			( new KeptDays( $logging ) )->days(),
			static fn(): float => microtime( true ),
			self::report( ... )
		);
	}

	/**
	 * Brings the rate log's table to the current version. For init.
	 */
	public static function ensure_rate_log_table(): void {
		global $wpdb;
		( new RateLogInstaller(
			new RateLogSchema( $wpdb->prefix, $wpdb->get_charset_collate() ),
			$wpdb,
			static function ( string $sql ): void {
				if ( ! function_exists( 'dbDelta' ) ) {
					require_once ABSPATH . 'wp-admin/includes/upgrade.php';
				}
				dbDelta( $sql );
			}
		) )->ensure();
	}

	/**
	 * Writes a line to WooCommerce's log (WooCommerce > Status > Logs, source royal-mail-rates) and keeps it for the Diagnostics screen.
	 *
	 * @param string $severity error, warning, info or debug.
	 * @param string $line     The line.
	 */
	public static function log( string $severity, string $line ): void {
		wc_get_logger()->log( $severity, $line, array( 'source' => self::LOG_SOURCE ) );
		( new RecentLogLines() )->add( time(), $severity, $line );
	}

	/**
	 * Logs a problem.
	 *
	 * @param string $problem What went wrong.
	 */
	public static function report( string $problem ): void {
		self::log( 'error', $problem );
	}

	/**
	 * The store's settings at the gateway.
	 */
	public static function settings(): SettingsService {
		return new SettingsService( self::gateway(), new RememberedSettings(), new WpStore() );
	}

	/**
	 * Registers the REST routes. For rest_api_init.
	 */
	public static function register_rest_routes(): void {
		global $wpdb;
		( new RestRoutes(
			new ConnectionController( self::gateway(), new OptionCredentialStore(), self::settings(), new RememberedSettings(), TELLSHIP_ROYAL_MAIL_RATES_GATEWAY_URL ),
			new SettingsController( self::settings() ),
			new UnsizedFormatController( new OptionUnsizedFormatStore() ),
			new PackagingController( self::gateway(), new OptionPackagingStore(), new WpStoreFacts() ),
			new SetupController(
				new SetupChecks( new WpStoreFacts() ),
				new RememberedSettings(),
				new OptionCredentialStore(),
				new WpVersions(),
				new WpdbRateLogStore( $wpdb ),
				static fn(): int => time(),
				static fn(): int => ( new \DateTimeImmutable( 'today', wp_timezone() ) )->getTimestamp()
			),
			new TestRatesController( self::quoter( RateSource::Test ), new OptionUnsizedFormatStore(), new OptionCredentialStore(), new OptionPackagingStore() ),
			new RateLogController(
				new WpdbRateLogStore( $wpdb ),
				static fn(): int => time(),
				static fn(): int => ( new \DateTimeImmutable( 'today', wp_timezone() ) )->getTimestamp()
			),
			new DiagnosticsController(
				new HealthCheck( self::settings(), self::quoter( RateSource::Test ), new SetupChecks( new WpStoreFacts() ), new OptionUnsizedFormatStore(), new WpVersions() ),
				new LoggingSettings(),
				new RecentLogLines(),
				new RememberedSettings(),
				new OptionPackagingStore(),
				new WpdbRateLogStore( $wpdb ),
				static fn(): int => time()
			),
			new ProductsController( new WcProductFinder() ),
			new LicenceController(
				self::gateway(),
				new OptionLicenceKeyStore(),
				new WpdbRateLogStore( $wpdb ),
				static fn(): int => time()
			)
		) )->register();
	}
}
