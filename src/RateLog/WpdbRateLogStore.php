<?php
/**
 * WpdbRateLogStore.
 *
 * @package Tellship\RoyalMailRates
 */

namespace Tellship\RoyalMailRates\RateLog;

use Tellship\RoyalMailRates\Quoting\Outcome;
use Tellship\RoyalMailRates\Quoting\Size;

/**
 * The rate log in the site's database. Thin: the SQL and the mapping of an entry to a row.
 */
final class WpdbRateLogStore implements RateLogStore, RateLogReader {

	/**
	 * The table's name on this site.
	 *
	 * @var string
	 */
	private readonly string $table;

	/**
	 * A store.
	 *
	 * @param \wpdb $db WordPress's database object.
	 */
	public function __construct( private readonly \wpdb $db ) {
		$this->table = RateLogSchema::table_name( $db->prefix );
	}

	/**
	 * Adds an entry.
	 *
	 * @param RateLogEntry $entry The entry.
	 * @throws \RuntimeException When the insert failed.
	 */
	public function add( RateLogEntry $entry ): void {
		$row    = self::row( $entry );
		$legacy = self::version_1_row( $row );

		$this->quietly(
			function () use ( $row, $legacy ): void {
				if ( false !== $this->insert( $row ) ) {
					return;
				}
				// A table still at version 1 (its upgrade failed) lacks the new columns and cannot hold an empty side: the quote is logged as that version logged it.
				if ( $legacy !== $row && false !== $this->insert( $legacy ) ) {
					return;
				}
				// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- An exception is caught and logged, never printed; a screen that shows its message escapes it there.
				throw new \RuntimeException( 'rate log insert failed: ' . $this->db->last_error );
			}
		);
	}

	/**
	 * The row for an entry. What the entry lacks is left out, not passed as null, so the column's own NULL default is what is stored.
	 *
	 * @param RateLogEntry $entry The entry.
	 * @return array<string, mixed>
	 */
	private static function row( RateLogEntry $entry ): array {
		$row = array(
			'created_at' => $entry->created_at,
			'source'     => $entry->source->value,
			'postcode'   => substr( $entry->postcode, 0, RateLogSchema::POSTCODE_MAX ),
			'weight_kg'  => $entry->weight_kg,
		);
		if ( null !== $entry->size ) {
			$row['length_cm'] = $entry->size->length_cm;
			$row['width_cm']  = $entry->size->width_cm;
			$row['height_cm'] = $entry->size->height_cm;
		}
		$row     += array(
			'item_count'           => $entry->item_count,
			'lines_without_weight' => $entry->lines_without_weight,
			'outcome'              => $entry->outcome->value,
			'rates'                => wp_json_encode( $entry->rates ),
			'not_shown'            => wp_json_encode( $entry->not_shown ),
		);
		$optional = array(
			'order_value_pence' => $entry->order_value_pence,
			'reason'            => $entry->reason,
			'quote_ref'         => $entry->quote_ref,
			'took_ms'           => $entry->took_ms,
			'from_postcode'     => null === $entry->from_postcode ? null : substr( $entry->from_postcode, 0, RateLogSchema::POSTCODE_MAX ),
			'price_list'        => $entry->price_list,
			'packed'            => array() === $entry->packed ? null : wp_json_encode( $entry->packed ),
			'parcel_count'      => $entry->parcels,
		);
		return $row + array_filter( $optional, static fn( mixed $value ): bool => null !== $value );
	}

	/**
	 * The row as a version 1 table takes it: without the two columns it lacks, and with 0 for a side the entry was not sent (a side is
	 * never 0, and a row of 0s reads back as no sides).
	 *
	 * @param array<string, mixed> $row The row.
	 * @return array<string, mixed>
	 */
	private static function version_1_row( array $row ): array {
		return array_diff_key( $row, array_flip( array( 'packed', 'parcel_count' ) ) ) + array(
			'length_cm' => 0.0,
			'width_cm'  => 0.0,
			'height_cm' => 0.0,
		);
	}

	/**
	 * Inserts a row.
	 *
	 * @param array<string, mixed> $row The row.
	 * @return int|false What wpdb answers: the rows inserted, or false.
	 */
	private function insert( array $row ): int|false {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- The plugin's own table; there is no WordPress API over it.
		return $this->db->insert( $this->table, $row );
	}

	/**
	 * Drops every entry older than a moment.
	 *
	 * @param int $created_before Unix seconds; entries created before it go.
	 * @throws \RuntimeException When the delete failed.
	 */
	public function prune_before( int $created_before ): void {
		$this->quietly(
			function () use ( $created_before ): void {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- The plugin's own table, and a delete has nothing to cache.
				if ( false === $this->db->query( $this->db->prepare( 'DELETE FROM %i WHERE created_at < %d', $this->table, $created_before ) ) ) {
					// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- An exception is caught and logged, never printed; a screen that shows its message escapes it there.
					throw new \RuntimeException( 'rate log prune failed: ' . $this->db->last_error );
				}
			}
		);
	}

	/**
	 * The newest entries of a group, newest first.
	 *
	 * @param RateLogFilter $filter          The group.
	 * @param int           $created_since   Unix seconds; older entries are left out.
	 * @param string        $postcode_prefix Only postcodes starting with this; '' for all.
	 * @param int           $limit           How many at most.
	 * @param int           $offset          How many to skip.
	 * @return RateLogEntry[]
	 * @throws \RuntimeException When the read failed.
	 */
	public function newest( RateLogFilter $filter, int $created_since, string $postcode_prefix, int $limit, int $offset ): array {
		// The group's condition is one of five fixed texts with nothing of the caller's in it.
		$group = match ( $filter ) {
			RateLogFilter::All       => '1 = 1',
			RateLogFilter::Test      => "source = 'test'",
			RateLogFilter::Fallback  => "source = 'checkout' AND outcome = 'FALLBACK'",
			RateLogFilter::NoRate    => "source = 'checkout' AND outcome = 'NONE'",
			RateLogFilter::RoyalMail => "source = 'checkout' AND outcome IN ('PRICED', 'FREE')",
		};
		// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- The plugin's own table, read fresh; $group is fixed text (above).
		$rows = $this->db->get_results(
			$this->db->prepare(
				"SELECT * FROM %i WHERE created_at >= %d AND postcode LIKE %s AND $group ORDER BY id DESC LIMIT %d OFFSET %d",
				$this->table,
				$created_since,
				$this->db->esc_like( $postcode_prefix ) . '%',
				$limit,
				$offset
			),
			ARRAY_A
		);
		// phpcs:enable
		if ( null === $rows ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- An exception is caught and logged, never printed; a screen that shows its message escapes it there.
			throw new \RuntimeException( 'rate log read failed: ' . $this->db->last_error );
		}
		return array_map( self::entry( ... ), $rows );
	}

	/**
	 * How many entries each group holds.
	 *
	 * @param int    $created_since   Unix seconds; older entries are left out.
	 * @param string $postcode_prefix Only postcodes starting with this; '' for all.
	 * @return array<string, int> Keyed by RateLogFilter value, every group present.
	 * @throws \RuntimeException When the read failed.
	 */
	public function counts( int $created_since, string $postcode_prefix ): array {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- The plugin's own table, read fresh.
		$rows = $this->db->get_results(
			$this->db->prepare(
				'SELECT source, outcome, COUNT(*) AS entries FROM %i WHERE created_at >= %d AND postcode LIKE %s GROUP BY source, outcome',
				$this->table,
				$created_since,
				$this->db->esc_like( $postcode_prefix ) . '%'
			),
			ARRAY_A
		);
		if ( null === $rows ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- An exception is caught and logged, never printed; a screen that shows its message escapes it there.
			throw new \RuntimeException( 'rate log count failed: ' . $this->db->last_error );
		}
		$counts = array_fill_keys( array_map( static fn( RateLogFilter $filter ): string => $filter->value, RateLogFilter::cases() ), 0 );
		foreach ( $rows as $row ) {
			$counts[ RateLogFilter::of( $row['source'], $row['outcome'] )->value ] += (int) $row['entries'];
			$counts[ RateLogFilter::All->value ]                                   += (int) $row['entries'];
		}
		return $counts;
	}

	/**
	 * The entry in a row. wpdb answers every column as text or null.
	 *
	 * @param array<string, string|null> $row The row.
	 * @throws \RuntimeException When the row holds something this version cannot read.
	 */
	private static function entry( array $row ): RateLogEntry {
		$source  = RateSource::tryFrom( (string) $row['source'] );
		$outcome = Outcome::tryFrom( (string) $row['outcome'] );
		$rates   = json_decode( (string) $row['rates'], true );
		$hidden  = json_decode( (string) $row['not_shown'], true );
		$size    = self::sent_size( $row );
		if ( null === $source || null === $outcome || false === $size || ! is_array( $rates ) || ! is_array( $hidden ) ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- An exception is caught and logged, never printed; a screen that shows its message escapes it there.
			throw new \RuntimeException( "rate log entry {$row['id']} cannot be read" );
		}
		return new RateLogEntry(
			(int) $row['created_at'],
			$source,
			(string) $row['postcode'],
			(float) $row['weight_kg'],
			$size,
			(int) $row['item_count'],
			(int) $row['lines_without_weight'],
			null === $row['order_value_pence'] ? null : (int) $row['order_value_pence'],
			$outcome,
			$row['reason'],
			$row['quote_ref'],
			null === $row['took_ms'] ? null : (int) $row['took_ms'],
			$rates,
			$hidden,
			$row['from_postcode'],
			$row['price_list'],
			(int) $row['id'],
			self::packed( $row['packed'] ?? null ),
			isset( $row['parcel_count'] ) ? (int) $row['parcel_count'] : null
		);
	}

	/**
	 * The sides a row was sent: null when it was sent none (empty, or 0 on a table that cannot hold an empty side), false when it holds some
	 * but not three real ones.
	 *
	 * @param array<string, string|null> $row The row.
	 */
	private static function sent_size( array $row ): Size|null|false {
		$sides = array( (float) $row['length_cm'], (float) $row['width_cm'], (float) $row['height_cm'] );
		if ( array( 0.0, 0.0, 0.0 ) === $sides ) {
			return null;
		}
		return Size::known( ...$sides ) ?? false;
	}

	/**
	 * The packed parcels in a row; none for a row written before the column existed, or holding something that is not a list.
	 *
	 * @param string|null $stored The column.
	 * @return array<int, array<string, mixed>>
	 */
	private static function packed( ?string $stored ): array {
		$packed = null === $stored ? null : json_decode( $stored, true );
		return is_array( $packed ) && array_is_list( $packed ) ? $packed : array();
	}

	/**
	 * Runs a statement with wpdb's own printing of errors off: it prints on the page when WP_DEBUG_DISPLAY is on, which would corrupt a
	 * checkout response. The failure is thrown instead.
	 *
	 * @param \Closure $statement What to run: takes no arguments and returns nothing.
	 */
	private function quietly( \Closure $statement ): void {
		$printed = $this->db->suppress_errors( true );
		try {
			$statement();
		} finally {
			$this->db->suppress_errors( $printed );
		}
	}
}
