<?php
/**
 * RestRoutes.
 *
 * @package Tellship\RoyalMailRates
 */

namespace Tellship\RoyalMailRates\Admin;

/**
 * Registers the plugin's routes with WordPress. What the routes do is in the controllers.
 */
final class RestRoutes {

	public const ROUTE_NAMESPACE = 'tellship-royal-mail-rates/v1';

	/**
	 * Routes.
	 *
	 * @param ConnectionController    $connection The connection routes.
	 * @param SettingsController      $settings   The settings routes.
	 * @param UnsizedFormatController $unsized    The routes for the format of a product that has no size.
	 * @param PackagingController     $packaging  The routes for the shop owner's boxes.
	 * @param SetupController         $setup      The route for the Overview's setup list.
	 * @param TestRatesController     $test_rates The route that prices a typed-in cart.
	 * @param RateLogController       $rate_log   The route that reads the rate log.
	 * @param DiagnosticsController   $diagnostics The routes of the health check, the logging settings, the log lines and the file for support.
	 * @param ProductsController      $products   The product search route.
	 * @param LicenceController       $licence    The Licence card's routes.
	 */
	public function __construct(
		private readonly ConnectionController $connection,
		private readonly SettingsController $settings,
		private readonly UnsizedFormatController $unsized,
		private readonly PackagingController $packaging,
		private readonly SetupController $setup,
		private readonly TestRatesController $test_rates,
		private readonly RateLogController $rate_log,
		private readonly DiagnosticsController $diagnostics,
		private readonly ProductsController $products,
		private readonly LicenceController $licence,
	) {}

	/**
	 * Registers every route. Call on rest_api_init.
	 */
	public function register(): void {
		$this->route( '/connection', 'GET', fn() => $this->connection->read() );
		$this->route( '/connect', 'POST', fn() => $this->connection->connect() );
		$this->route( '/settings', 'GET', fn() => $this->settings->read() );
		$this->route( '/settings', 'PUT', fn( \WP_REST_Request $request ) => $this->settings->save( $request->get_json_params() ) );
		$this->route( '/unsized-format', 'GET', fn() => $this->unsized->read() );
		$this->route( '/unsized-format', 'PUT', fn( \WP_REST_Request $request ) => $this->unsized->save( $request->get_json_params() ) );
		$this->route( '/packaging', 'GET', fn() => $this->packaging->read() );
		$this->route( '/packaging', 'PUT', fn( \WP_REST_Request $request ) => $this->packaging->save( $request->get_json_params() ) );
		$this->route( '/setup', 'GET', fn() => $this->setup->read() );
		$this->route( '/test-rates', 'POST', fn( \WP_REST_Request $request ) => $this->test_rates->quote( $request->get_json_params() ) );
		$this->route( '/rate-log', 'GET', fn( \WP_REST_Request $request ) => $this->rate_log->page( $request->get_query_params() ) );
		$this->route( '/diagnostics/health', 'POST', fn() => $this->diagnostics->health() );
		$this->route( '/diagnostics/logging', 'GET', fn() => $this->diagnostics->logging() );
		$this->route( '/diagnostics/logging', 'PUT', fn( \WP_REST_Request $request ) => $this->diagnostics->save_logging( $request->get_json_params() ) );
		$this->route( '/diagnostics/log-lines', 'GET', fn() => $this->diagnostics->log_lines() );
		$this->route( '/diagnostics/support-file', 'GET', fn() => $this->diagnostics->support_file() );
		$this->route( '/products', 'GET', fn( \WP_REST_Request $request ) => $this->products->find( $request->get_query_params() ) );
		$this->route( '/licence', 'GET', fn() => $this->licence->read() );
		$this->route( '/licence', 'PUT', fn( \WP_REST_Request $request ) => $this->licence->activate( $request->get_json_params() ) );
		$this->route( '/licence', 'DELETE', fn() => $this->licence->remove() );
	}

	/**
	 * One route, open only to who may manage the shop.
	 *
	 * @param string   $path   The route under the namespace.
	 * @param string   $method The HTTP method.
	 * @param \Closure $answer What answers it: takes the WP_REST_Request, returns a RestAnswer.
	 */
	private function route( string $path, string $method, \Closure $answer ): void {
		register_rest_route(
			self::ROUTE_NAMESPACE,
			$path,
			array(
				'methods'             => $method,
				'permission_callback' => static fn(): bool => current_user_can( 'manage_woocommerce' ),
				'callback'            => static function ( \WP_REST_Request $request ) use ( $answer ): \WP_REST_Response {
					$answered = $answer( $request );
					return new \WP_REST_Response( $answered->body, $answered->status );
				},
			)
		);
	}
}
