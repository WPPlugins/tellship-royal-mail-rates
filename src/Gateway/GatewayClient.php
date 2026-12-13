<?php
/**
 * GatewayClient.
 *
 * @package Tellship\RoyalMailRates
 */

namespace Tellship\RoyalMailRates\Gateway;

use Tellship\RoyalMailRates\Licence\LicenceKeyStore;

/**
 * Calls the TellShip gateway as this store. Nothing is sent before the shop's owner connects the store (spec PL-6): connect() is
 * the only call a store without credentials makes, and every other one fails here, without the network.
 */
final class GatewayClient {

	/**
	 * How long the plugin waits for the gateway. It must exceed the gateway's own wait for the rates service (RATES_TIMEOUT_MS, 4000 by default).
	 */
	public const TIMEOUT_MS = 5000;

	private const STORE_UNKNOWN = 'STORE_UNKNOWN';

	/**
	 * The gateway's address without a trailing slash.
	 *
	 * @var string
	 */
	private readonly string $gateway_url;

	/**
	 * A client.
	 *
	 * @param HttpTransport   $transport   The door to the network.
	 * @param string          $gateway_url The gateway's address.
	 * @param CredentialStore $credentials Where this site keeps its credentials.
	 * @param LicenceKeyStore $licence     Where this site keeps its licence key.
	 */
	public function __construct(
		private readonly HttpTransport $transport,
		string $gateway_url,
		private readonly CredentialStore $credentials,
		private readonly LicenceKeyStore $licence,
	) {
		$this->gateway_url = rtrim( $gateway_url, '/' );
	}

	/**
	 * Registers this store with the gateway unless it already has credentials, so asking twice registers once.
	 * Only the shop's owner asking for it calls this.
	 *
	 * @throws GatewayFailure When the gateway did not issue credentials.
	 */
	public function connect(): void {
		$this->credentials->credentials() ?? $this->register();
	}

	/**
	 * Prices a cart.
	 *
	 * @param array<string, mixed> $cart The body of POST /v1/royal-mail/quotes.
	 * @return array<string, mixed> The answer.
	 * @throws GatewayFailure When there is no 200 answer, or the store is not connected.
	 */
	public function quote( array $cart ): array {
		return $this->call( 'POST', '/v1/royal-mail/quotes', $cart );
	}

	/**
	 * Asks whether the packaging settings are ones a quote can read. The gateway keeps nothing.
	 *
	 * @param array<string, mixed> $packaging The settings: boxes, usualBoxId and rules.
	 * @return array<string, mixed> The answer.
	 * @throws GatewayFailure When there is no 200 answer or the store is not connected; INVALID_PACKAGING carries the problems in its body.
	 */
	public function check_packaging( array $packaging ): array {
		return $this->call( 'POST', '/v1/royal-mail/packaging/check', $packaging );
	}

	/**
	 * Reads what the site's licence key is worth: its status, the plan, the quote limit in force and where the plans are.
	 *
	 * @return array<string, mixed> The answer.
	 * @throws GatewayFailure When there is no 200 answer, or the store is not connected.
	 */
	public function licence(): array {
		return $this->call( 'GET', '/v1/royal-mail/licence', null );
	}

	/**
	 * Reads the store's settings and the options a settings screen draws.
	 *
	 * @return array<string, mixed> The answer.
	 * @throws GatewayFailure When there is no 200 answer, or the store is not connected.
	 */
	public function settings(): array {
		return $this->call( 'GET', '/v1/royal-mail/settings', null );
	}

	/**
	 * Saves the store's settings.
	 *
	 * @param array<string, mixed> $settings The whole settings object.
	 * @return array<string, mixed> The answer: the settings as now stored.
	 * @throws GatewayFailure When there is no 200 answer or the store is not connected; INVALID_SETTINGS carries the problems in its body.
	 */
	public function save_settings( array $settings ): array {
		return $this->call( 'PUT', '/v1/royal-mail/settings', $settings );
	}

	/**
	 * One call as this store. A connected store the gateway no longer knows registers again and asks once more: its owner has
	 * connected it, so that is not a first contact. Until that registration succeeds the store keeps the credentials it has, and
	 * so tries again on its next call.
	 *
	 * @param string                    $method GET, POST or PUT.
	 * @param string                    $path   The route.
	 * @param array<string, mixed>|null $body   The JSON body; null for none.
	 * @return array<string, mixed>
	 * @throws GatewayFailure When there is no 200 answer; with reason NOT_CONNECTED, and nothing sent, when the store has no credentials.
	 */
	private function call( string $method, string $path, ?array $body ): array {
		$credentials = $this->credentials->credentials();
		if ( null === $credentials ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- An exception is caught and logged, never printed; a screen that shows its message escapes it there.
			throw new GatewayFailure( GatewayFailure::NOT_CONNECTED, 'The store is not connected to TellShip yet, so nothing was sent.' );
		}
		try {
			return $this->call_as( $credentials, $method, $path, $body );
		} catch ( GatewayFailure $failure ) {
			if ( self::STORE_UNKNOWN !== $failure->reason ) {
				throw $failure;
			}
		}
		return $this->call_as( $this->register(), $method, $path, $body );
	}

	/**
	 * One call with the given credentials.
	 *
	 * @param Credentials               $credentials Who is calling.
	 * @param string                    $method      GET, POST or PUT.
	 * @param string                    $path        The route.
	 * @param array<string, mixed>|null $body        The JSON body; null for none.
	 * @return array<string, mixed>
	 * @throws GatewayFailure When there is no 200 answer.
	 */
	private function call_as( Credentials $credentials, string $method, string $path, ?array $body ): array {
		$headers = array(
			'Authorization'      => $credentials->authorization(),
			// Always sent, empty for a site without a key: the gateway decides what the key is worth, on every call.
			'X-Tellship-Licence' => $this->licence->key(),
		);
		return $this->answer_of( $this->send( $method, $path, $headers, $body ), 200 );
	}

	/**
	 * Registers this store and keeps the credentials, in place of any it had. Nothing about the store is sent.
	 *
	 * @throws GatewayFailure When the gateway did not issue credentials.
	 */
	private function register(): Credentials {
		$issued   = $this->answer_of( $this->send( 'POST', '/v1/royal-mail/stores', array(), null ), 201 );
		$store_id = $issued['storeId'] ?? null;
		$secret   = $issued['secret'] ?? null;
		if ( ! is_string( $store_id ) || '' === $store_id || ! is_string( $secret ) || '' === $secret ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- An exception is caught and logged, never printed; a screen that shows its message escapes it there.
			throw new GatewayFailure( GatewayFailure::MALFORMED_ANSWER, 'The gateway registered the store without usable credentials.', 201 );
		}
		$credentials = new Credentials( $store_id, $secret );
		$this->credentials->save( $credentials );
		return $credentials;
	}

	/**
	 * Sends a request.
	 *
	 * @param string                    $method  GET, POST or PUT.
	 * @param string                    $path    The route.
	 * @param array<string, string>     $headers The headers besides Content-Type.
	 * @param array<string, mixed>|null $body    The JSON body; null for none.
	 * @throws GatewayFailure With reason GATEWAY_UNREACHABLE when no response came.
	 */
	private function send( string $method, string $path, array $headers, ?array $body ): HttpResponse {
		$encoded = null;
		if ( null !== $body ) {
			$headers['Content-Type'] = 'application/json';
			$encoded                 = wp_json_encode( $body );
		}
		try {
			return $this->transport->send( $method, $this->gateway_url . $path, $headers, $encoded, self::TIMEOUT_MS );
		} catch ( TransportFailure $failure ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- An exception is caught and logged, never printed; a screen that shows its message escapes it there.
			throw new GatewayFailure( GatewayFailure::UNREACHABLE, 'The gateway could not be reached: ' . $failure->getMessage() );
		}
	}

	/**
	 * The JSON object of a response with the expected status.
	 *
	 * @param HttpResponse $response What came back.
	 * @param int          $expected The status of success.
	 * @return array<string, mixed>
	 * @throws GatewayFailure When the status is another one or the body is not a JSON object.
	 */
	private function answer_of( HttpResponse $response, int $expected ): array {
		$decoded = json_decode( $response->body, true );
		$object  = is_array( $decoded ) && ! array_is_list( $decoded ) ? $decoded : null;
		if ( $response->status !== $expected ) {
			$code = $object['error'] ?? null;
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- An exception is caught and logged, never printed; a screen that shows its message escapes it there.
			throw new GatewayFailure( is_string( $code ) ? $code : "HTTP_{$response->status}", "The gateway answered HTTP {$response->status}.", $response->status, $object ?? array() );
		}
		if ( null === $object ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- An exception is caught and logged, never printed; a screen that shows its message escapes it there.
			throw new GatewayFailure( GatewayFailure::MALFORMED_ANSWER, "The gateway answered HTTP {$response->status} with a body that is not a JSON object.", $response->status );
		}
		return $object;
	}
}
