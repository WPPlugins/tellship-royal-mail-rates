<?php
/**
 * SetupController.
 *
 * @package Tellship\RoyalMailRates
 */

namespace Tellship\RoyalMailRates\Admin;

use Tellship\RoyalMailRates\Diagnostics\Versions;
use Tellship\RoyalMailRates\Gateway\CredentialStore;
use Tellship\RoyalMailRates\RateLog\RateLogEntry;
use Tellship\RoyalMailRates\RateLog\RateLogFilter;
use Tellship\RoyalMailRates\RateLog\RateLogReader;
use Tellship\RoyalMailRates\Settings\RememberedSettings;
use Tellship\RoyalMailRates\Setup\Check;
use Tellship\RoyalMailRates\Setup\SetupChecks;

/**
 * The route behind the Overview: the setup list, from what the site knows, and how checkout is doing, from the rate log. The gateway is not asked.
 */
final class SetupController {

	private const PROBLEMS_FROM_THE_LAST_SECONDS = 30 * 86400;

	/**
	 * The time in unix seconds.
	 *
	 * @var \Closure(): int
	 */
	private readonly \Closure $now;

	/**
	 * When today began on the site's clock, in unix seconds.
	 *
	 * @var \Closure(): int
	 */
	private readonly \Closure $today_began;

	/**
	 * A controller.
	 *
	 * @param SetupChecks        $checks      The checks.
	 * @param RememberedSettings $remembered  The settings as last read.
	 * @param CredentialStore    $credentials Where the site keeps its gateway credentials; only the store id is read.
	 * @param Versions           $versions    The versions in play; the plugin's is shown on the Overview.
	 * @param RateLogReader      $log         The rate log.
	 * @param callable(): int    $now         The time in unix seconds.
	 * @param callable(): int    $today_began When today began on the site's clock, in unix seconds.
	 */
	public function __construct(
		private readonly SetupChecks $checks,
		private readonly RememberedSettings $remembered,
		private readonly CredentialStore $credentials,
		private readonly Versions $versions,
		private readonly RateLogReader $log,
		callable $now,
		callable $today_began,
	) {
		$this->now         = $now( ... );
		$this->today_began = $today_began( ... );
	}

	/**
	 * The checks, whether checkout is live, the store's id, the versions in play, today's quotes, the last quote and the last problem.
	 */
	public function read(): RestAnswer {
		$settings = $this->remembered->last_answer()['settings'] ?? null;
		$checks   = $this->checks->run( is_array( $settings ) ? $settings : null );
		try {
			$today   = $this->log->counts( ( $this->today_began )(), '' );
			$since   = ( $this->now )() - self::PROBLEMS_FROM_THE_LAST_SECONDS;
			$latest  = $this->newest( RateLogFilter::All, $since );
			$problem = self::newer( $this->newest( RateLogFilter::Fallback, $since ), $this->newest( RateLogFilter::NoRate, $since ) );
		} catch ( \RuntimeException $unreadable ) {
			return RestAnswer::refusal( 500, 'RATE_LOG_UNREADABLE', $unreadable->getMessage() );
		}
		return new RestAnswer(
			200,
			array(
				'setup'       => array_map( static fn( Check $check ): array => $check->to_array(), $checks ),
				'live'        => SetupChecks::live( $checks ),
				'storeId'     => $this->credentials->credentials()?->store_id,
				'versions'    => $this->versions->versions(),
				'today'       => array(
					'quotes'            => $today[ RateLogFilter::All->value ] - $today[ RateLogFilter::Test->value ],
					'pricedByRoyalMail' => $today[ RateLogFilter::RoyalMail->value ],
					'fallbackOrNoRate'  => $today[ RateLogFilter::Fallback->value ] + $today[ RateLogFilter::NoRate->value ],
				),
				'lastQuote'   => null === $latest ? null : array(
					'createdAt' => $latest->created_at,
					'tookMs'    => $latest->took_ms,
				),
				'lastProblem' => $problem?->to_array(),
			)
		);
	}

	/**
	 * The newest entry of a group since a time; null when there is none.
	 *
	 * @param RateLogFilter $filter The group.
	 * @param int           $since  Unix seconds.
	 * @throws \RuntimeException When the log could not be read.
	 */
	private function newest( RateLogFilter $filter, int $since ): ?RateLogEntry {
		return $this->log->newest( $filter, $since, '', 1, 0 )[0] ?? null;
	}

	/**
	 * The newer of two entries; null when there is neither.
	 *
	 * @param RateLogEntry|null $one   An entry.
	 * @param RateLogEntry|null $other Another.
	 */
	private static function newer( ?RateLogEntry $one, ?RateLogEntry $other ): ?RateLogEntry {
		if ( null === $one || null === $other ) {
			return $one ?? $other;
		}
		return $one->id > $other->id ? $one : $other;
	}
}
