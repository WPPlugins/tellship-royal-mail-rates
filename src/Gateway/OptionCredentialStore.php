<?php
/**
 * OptionCredentialStore.
 *
 * @package Tellship\RoyalMailRates
 */

namespace Tellship\RoyalMailRates\Gateway;

/**
 * The credentials in a WordPress option that is not autoloaded: only requests that call the gateway read it.
 */
final class OptionCredentialStore implements CredentialStore {

	public const OPTION = 'tellship_royal_mail_rates_credentials';

	/**
	 * The credentials; null when the store is not connected or the option is not credentials.
	 */
	public function credentials(): ?Credentials {
		$stored   = get_option( self::OPTION );
		$store_id = is_array( $stored ) ? ( $stored['store_id'] ?? null ) : null;
		$secret   = is_array( $stored ) ? ( $stored['secret'] ?? null ) : null;
		if ( ! is_string( $store_id ) || '' === $store_id || ! is_string( $secret ) || '' === $secret ) {
			return null;
		}
		return new Credentials( $store_id, $secret );
	}

	/**
	 * Keeps new credentials in place of any earlier ones.
	 *
	 * @param Credentials $credentials What the gateway issued.
	 */
	public function save( Credentials $credentials ): void {
		update_option(
			self::OPTION,
			array(
				'store_id' => $credentials->store_id,
				'secret'   => $credentials->secret,
			),
			false
		);
	}
}
