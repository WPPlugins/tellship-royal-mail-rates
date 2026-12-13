<?php
/**
 * AdminPage.
 *
 * @package Tellship\RoyalMailRates
 */

namespace Tellship\RoyalMailRates\Admin;

use Tellship\RoyalMailRates\Gateway\WpHttpTransport;
use Tellship\RoyalMailRates\Packaging\Boxes;
use Tellship\RoyalMailRates\Quoting\Format;
use Tellship\RoyalMailRates\Settings\StoreAddress;
use Tellship\RoyalMailRates\Settings\UkPostcode;

/**
 * WooCommerce > TS Royal Mail Rates: the page the React admin app (admin/src, built to admin/build) is mounted on. Its script and style
 * are loaded on this page only.
 */
final class AdminPage {

	public const SLUG = 'tellship-royal-mail-rates';

	// To confirm with the owner (mockups/README.md): the one place each address is written.
	public const TERMS_URL   = 'https://tellship.com/apps/tellship-royal-mail-rates/terms';
	public const PRIVACY_URL = 'https://tellship.com/apps/tellship-royal-mail-rates/privacy';

	private const HANDLE = 'tellship-royal-mail-rates-admin';

	/**
	 * The page's hook suffix, as add_submenu_page() answered it; null until the menu is built.
	 *
	 * @var string|null
	 */
	private static ?string $hook_suffix = null;

	/**
	 * Adds the page under WooCommerce. For admin_menu. WordPress itself refuses the page to anyone who may not manage the shop.
	 */
	public static function add_to_menu(): void {
		$suffix = add_submenu_page(
			'woocommerce',
			__( 'TellShip Royal Mail Rates', 'tellship-royal-mail-rates' ),
			// The menu entry is short for TellShip: WordPress's sidebar is narrow and the full name wraps.
			__( 'TS Royal Mail Rates', 'tellship-royal-mail-rates' ),
			'manage_woocommerce',
			self::SLUG,
			array( self::class, 'render' )
		);
		self::$hook_suffix = is_string( $suffix ) ? $suffix : null;
	}

	/**
	 * The page's address.
	 */
	public static function url(): string {
		return admin_url( 'admin.php?page=' . self::SLUG );
	}

	/**
	 * The plugin's row on the Plugins screen, with a link to this page ahead of WordPress's own. For plugin_action_links_{plugin}.
	 *
	 * @param array<string, string> $links The row's links.
	 * @return array<string, string>
	 */
	public static function with_settings_link( array $links ): array {
		$settings = sprintf( '<a href="%s">%s</a>', esc_url( self::url() ), esc_html__( 'Settings', 'tellship-royal-mail-rates' ) );
		return array( 'settings' => $settings ) + $links;
	}

	/**
	 * Loads the app on this page only. For admin_enqueue_scripts.
	 *
	 * @param string       $hook_suffix The admin page being loaded.
	 * @param StoreAddress $store       The store's own address, for the postcode the Connect card says will be saved.
	 */
	public static function enqueue( string $hook_suffix, StoreAddress $store ): void {
		$asset_file = self::build_path( 'index.asset.php' );
		if ( null === self::$hook_suffix || $hook_suffix !== self::$hook_suffix || ! is_readable( $asset_file ) ) {
			return;
		}
		$asset = require $asset_file;
		wp_enqueue_script( self::HANDLE, plugins_url( 'admin/build/index.js', TELLSHIP_ROYAL_MAIL_RATES_FILE ), $asset['dependencies'], $asset['version'], true );
		wp_enqueue_style( self::HANDLE, plugins_url( 'admin/build/style-index.css', TELLSHIP_ROYAL_MAIL_RATES_FILE ), array( 'wp-components' ), $asset['version'] );
		wp_style_add_data( self::HANDLE, 'rtl', 'replace' );
		wp_set_script_translations( self::HANDLE, 'tellship-royal-mail-rates', dirname( TELLSHIP_ROYAL_MAIL_RATES_FILE ) . '/languages' );
		wp_add_inline_script( self::HANDLE, 'window.tellshipRoyalMailRates = ' . wp_json_encode( self::config( $store ) ) . ';', 'before' );
	}

	/**
	 * What the app is told of the site. Nothing secret: the store's credentials are not here, and the app learns the store's id from its own route.
	 *
	 * @param StoreAddress $store The store's own address.
	 * @return array<string, mixed>
	 */
	private static function config( StoreAddress $store ): array {
		return array(
			'restNamespace' => RestRoutes::ROUTE_NAMESPACE,
			// The service's address as the plugin file names it: the only place it is written. The screens show the host.
			'serviceHost'   => (string) wp_parse_url( TELLSHIP_ROYAL_MAIL_RATES_GATEWAY_URL, PHP_URL_HOST ),
			'userAgent'     => WpHttpTransport::user_agent_of( TELLSHIP_ROYAL_MAIL_RATES_VERSION ),
			'termsUrl'      => self::TERMS_URL,
			'privacyUrl'    => self::PRIVACY_URL,
			'zonesUrl'      => admin_url( 'admin.php?page=wc-settings&tab=shipping' ),
			'productsUrl'   => admin_url( 'edit.php?post_type=product' ),
			'taxUrl'        => admin_url( 'admin.php?page=wc-settings&tab=tax' ),
			'logsUrl'       => admin_url( 'admin.php?page=wc-status&tab=logs' ),
			// What Connect will save as the ship-from postcode if the service holds none; null when the store's address has no usable one.
			'storePostcode' => UkPostcode::of_store( $store ),
			// Royal Mail's four sizes with their sides, smallest first, and the most a parcel weighs: the Packaging screen works out a box's size from them and keeps no list of its own.
			'formats'       => array_map(
				static fn( Format $format ): array => array(
					'value'   => $format->value,
					'label'   => $format->label(),
					'sidesCm' => $format->size()->to_array(),
				),
				Format::cases()
			),
			'maxParcelKg'   => Boxes::MAX_PARCEL_KG,
		);
	}

	/**
	 * The page: the element the app mounts on, or how to build the app when it has not been.
	 */
	public static function render(): void {
		echo '<div class="wrap">';
		if ( is_readable( self::build_path( 'index.asset.php' ) ) ) {
			echo '<div id="' . esc_attr( self::HANDLE ) . '"></div>';
		} else {
			echo '<h1>' . esc_html__( 'TellShip Royal Mail Rates', 'tellship-royal-mail-rates' ) . '</h1>';
			echo '<p>' . esc_html__( 'The admin screens are not built in this copy of the plugin. Run "npm install" and "npm run build" in its admin folder.', 'tellship-royal-mail-rates' ) . '</p>';
		}
		echo '</div>';
	}

	/**
	 * The path of a file of the built app.
	 *
	 * @param string $file The file's name.
	 */
	private static function build_path( string $file ): string {
		return dirname( TELLSHIP_ROYAL_MAIL_RATES_FILE ) . '/admin/build/' . $file;
	}
}
