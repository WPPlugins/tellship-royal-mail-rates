<?php
/**
 * WpHttpTransport.
 *
 * @package Tellship\RoyalMailRates
 */

namespace Tellship\RoyalMailRates\Gateway;

/**
 * HttpTransport over WordPress's HTTP API.
 */
final class WpHttpTransport implements HttpTransport {

	/**
	 * What every request names as its sender: the plugin and its version. WordPress's own user agent holds the site's address and
	 * the WordPress version, and neither is sent.
	 *
	 * @var string
	 */
	private readonly string $user_agent;

	/**
	 * A transport.
	 *
	 * @param string $plugin_version The plugin's version, such as 0.1.0.
	 */
	public function __construct( string $plugin_version ) {
		$this->user_agent = self::user_agent_of( $plugin_version );
	}

	/**
	 * What a request names as its sender, for a plugin of this version: the one place the user agent's form is written.
	 *
	 * @param string $plugin_version The plugin's version, such as 0.1.0.
	 */
	public static function user_agent_of( string $plugin_version ): string {
		return "TellShipRoyalMailRates/$plugin_version";
	}

	/**
	 * Sends one request.
	 *
	 * @param string                $method     GET, POST or PUT.
	 * @param string                $url        The full URL.
	 * @param array<string, string> $headers    The request headers.
	 * @param string|null           $body       The body; null for none.
	 * @param int                   $timeout_ms How long to wait for the response.
	 * @throws TransportFailure When no HTTP response was obtained.
	 */
	public function send( string $method, string $url, array $headers, ?string $body, int $timeout_ms ): HttpResponse {
		$response = wp_remote_request(
			$url,
			array(
				'method'     => $method,
				'headers'    => $headers,
				'body'       => $body,
				'timeout'    => $timeout_ms / 1000,
				// The argument WordPress takes its User-Agent header from; given here, its default is not used.
				'user-agent' => $this->user_agent,
			)
		);
		if ( is_wp_error( $response ) ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- An exception is caught and logged, never printed; a screen that shows its message escapes it there.
			throw new TransportFailure( $response->get_error_message() );
		}
		return new HttpResponse( (int) wp_remote_retrieve_response_code( $response ), wp_remote_retrieve_body( $response ) );
	}
}
