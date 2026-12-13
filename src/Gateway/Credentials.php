<?php
/**
 * Credentials.
 *
 * @package Tellship\RoyalMailRates
 */

namespace Tellship\RoyalMailRates\Gateway;

/**
 * What the gateway gave this site when its owner connected the store.
 */
final class Credentials {

	/**
	 * Credentials.
	 *
	 * @param string $store_id The store's id at the gateway.
	 * @param string $secret   The secret that proves it.
	 */
	public function __construct(
		public readonly string $store_id,
		public readonly string $secret,
	) {}

	/**
	 * The Authorization header that carries them.
	 */
	public function authorization(): string {
		return "Bearer {$this->store_id}.{$this->secret}";
	}
}
