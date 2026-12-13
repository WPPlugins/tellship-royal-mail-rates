<?php
/**
 * Readiness.
 *
 * @package Tellship\RoyalMailRates
 */

namespace Tellship\RoyalMailRates\Quoting;

/**
 * What this site knows, without asking the gateway, about whether the store's setup lets a cart be priced.
 */
interface Readiness {

	public const CURRENCY_MISMATCH = 'CURRENCY_MISMATCH';

	/**
	 * Why no Royal Mail price may be offered yet, as a code; null when nothing known here stands in the way.
	 */
	public function not_ready_reason(): ?string;
}
