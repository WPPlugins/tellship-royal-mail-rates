<?php
/**
 * RateSource.
 *
 * @package Tellship\RoyalMailRates
 */

namespace Tellship\RoyalMailRates\RateLog;

/**
 * Who asked for a quote.
 */
enum RateSource: string {
	case Checkout = 'checkout';
	case Test     = 'test';
}
