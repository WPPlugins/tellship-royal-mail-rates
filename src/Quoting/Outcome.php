<?php
/**
 * Outcome.
 *
 * @package Tellship\RoyalMailRates
 */

namespace Tellship\RoyalMailRates\Quoting;

/**
 * What a quote offers the shopper.
 */
enum Outcome: string {
	case Priced   = 'PRICED';
	case Free     = 'FREE';
	case Fallback = 'FALLBACK';
	case None     = 'NONE';
}
