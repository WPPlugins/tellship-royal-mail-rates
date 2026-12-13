<?php
/**
 * KeptDays.
 *
 * @package Tellship\RoyalMailRates
 */

namespace Tellship\RoyalMailRates\RateLog;

use Tellship\RoyalMailRates\Diagnostics\LoggingSettings;

/**
 * How many days of the rate log are kept: the one place that says. The shop owner chooses the number on Diagnostics; until he does
 * every site keeps 30 days.
 */
final class KeptDays {

	/**
	 * Kept days.
	 *
	 * @param LoggingSettings $logging Where the shop owner's choice is kept.
	 */
	public function __construct( private readonly LoggingSettings $logging ) {}

	/**
	 * The days to keep.
	 */
	public function days(): int {
		return $this->logging->keep_days();
	}
}
