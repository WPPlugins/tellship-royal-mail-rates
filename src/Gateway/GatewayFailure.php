<?php
/**
 * GatewayFailure.
 *
 * @package Tellship\RoyalMailRates
 */

namespace Tellship\RoyalMailRates\Gateway;

/**
 * A gateway call that did not end in a usable answer.
 */
final class GatewayFailure extends \RuntimeException {

	public const UNREACHABLE      = 'GATEWAY_UNREACHABLE';
	public const MALFORMED_ANSWER = 'MALFORMED_ANSWER';
	// The call was not made: the shop's owner has not connected the store, and nothing is sent before that.
	public const NOT_CONNECTED = 'NOT_CONNECTED';

	/**
	 * A failure.
	 *
	 * @param string               $reason  The gateway's error code, HTTP_<status> when the answer names none, or one of this class's.
	 * @param string               $message What happened.
	 * @param int|null             $status  The HTTP status; null when there was no response.
	 * @param array<string, mixed> $body    The decoded error body; empty when there was none.
	 */
	public function __construct(
		public readonly string $reason,
		string $message,
		public readonly ?int $status = null,
		public readonly array $body = array(),
	) {
		parent::__construct( $message );
	}
}
