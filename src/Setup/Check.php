<?php
/**
 * Check.
 *
 * @package Tellship\RoyalMailRates
 */

namespace Tellship\RoyalMailRates\Setup;

/**
 * One line of the Overview's setup list: what was checked, how it came out, and the facts the screen words it with.
 */
final class Check {

	public const OK    = 'ok';
	public const CHECK = 'check';
	public const FAIL  = 'fail';

	/**
	 * A check.
	 *
	 * @param string               $id     Which check.
	 * @param string               $status OK, CHECK (worth a look, checkout works) or FAIL (checkout shows nothing).
	 * @param array<string, mixed> $facts  What the check found.
	 */
	public function __construct(
		public readonly string $id,
		public readonly string $status,
		public readonly array $facts = array(),
	) {}

	/**
	 * The check as the route answers it.
	 *
	 * @return array<string, mixed>
	 */
	public function to_array(): array {
		return array(
			'id'     => $this->id,
			'status' => $this->status,
		) + $this->facts;
	}
}
