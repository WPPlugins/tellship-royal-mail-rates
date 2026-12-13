<?php
/**
 * HttpResponse.
 *
 * @package Tellship\RoyalMailRates
 */

namespace Tellship\RoyalMailRates\Gateway;

/**
 * What came back over HTTP.
 */
final class HttpResponse {

	/**
	 * A response.
	 *
	 * @param int    $status The HTTP status.
	 * @param string $body   The body as received.
	 */
	public function __construct(
		public readonly int $status,
		public readonly string $body,
	) {}
}
