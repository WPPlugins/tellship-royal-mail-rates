<?php
/**
 * OptionLicenceKeyStore.
 *
 * @package Tellship\RoyalMailRates
 */

namespace Tellship\RoyalMailRates\Licence;

/**
 * Keeps the licence key in a WordPress option that is not autoloaded: only the plugin's own calls to the gateway read it.
 */
final class OptionLicenceKeyStore implements LicenceKeyStore {

	public const OPTION = 'tellship_royal_mail_rates_licence_key';

	/**
	 * The key; '' when the site has none or the option holds something that is not a key.
	 */
	public function key(): string {
		$stored = get_option( self::OPTION );
		return is_string( $stored ) ? trim( $stored ) : '';
	}

	/**
	 * Keeps a key, replacing the one it had.
	 *
	 * @param string $key The key.
	 */
	public function save( string $key ): void {
		update_option( self::OPTION, trim( $key ), false );
	}

	/**
	 * Forgets the key.
	 */
	public function forget(): void {
		delete_option( self::OPTION );
	}
}
