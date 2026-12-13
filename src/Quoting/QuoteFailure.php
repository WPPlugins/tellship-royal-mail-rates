<?php
/**
 * QuoteFailure.
 *
 * @package Tellship\RoyalMailRates
 */

namespace Tellship\RoyalMailRates\Quoting;

/**
 * The gateway gave no quote: the store is not connected, it could not be reached, it refused, or it answered something unreadable.
 */
final class QuoteFailure extends \RuntimeException {

	public const MALFORMED_ANSWER = 'MALFORMED_ANSWER';

	/**
	 * A failure.
	 *
	 * @param string $reason  A code: the gateway's own error code, or one of this plugin's.
	 * @param string $message What happened.
	 */
	public function __construct(
		public readonly string $reason,
		string $message,
	) {
		parent::__construct( $message );
	}
}
