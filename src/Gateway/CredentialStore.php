<?php
/**
 * CredentialStore.
 *
 * @package Tellship\RoyalMailRates
 */

namespace Tellship\RoyalMailRates\Gateway;

/**
 * Where this site keeps its gateway credentials. Having them is what "connected" means: the shop's owner has had the store registered.
 */
interface CredentialStore {

	/**
	 * The credentials; null when the store is not connected.
	 */
	public function credentials(): ?Credentials;

	/**
	 * Keeps new credentials in place of any earlier ones.
	 *
	 * @param Credentials $credentials What the gateway issued.
	 */
	public function save( Credentials $credentials ): void;
}
