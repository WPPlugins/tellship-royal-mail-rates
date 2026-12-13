<?php
/**
 * RateLogInstaller.
 *
 * @package Tellship\RoyalMailRates
 */

namespace Tellship\RoyalMailRates\RateLog;

/**
 * Creates or updates the rate log's table when the site's is not the current version. The version is noted only once the table has the
 * current columns, so a creation or an upgrade that failed is tried again on the next start.
 */
final class RateLogInstaller {

	/**
	 * Runs a CREATE TABLE statement through dbDelta.
	 *
	 * @var \Closure(string): void
	 */
	private readonly \Closure $db_delta;

	/**
	 * An installer.
	 *
	 * @param RateLogSchema          $schema   The table.
	 * @param \wpdb                  $db       WordPress's database object, asked what columns the table has.
	 * @param callable(string): void $db_delta Runs a CREATE TABLE statement through dbDelta, which also adds a missing column or index to an existing table.
	 */
	public function __construct(
		private readonly RateLogSchema $schema,
		private readonly \wpdb $db,
		callable $db_delta,
	) {
		$this->db_delta = $db_delta( ... );
	}

	/**
	 * Brings the table to the current version. Cheap when it already is: one autoloaded option is read.
	 */
	public function ensure(): void {
		if ( RateLogSchema::VERSION === get_option( RateLogSchema::VERSION_OPTION ) ) {
			return;
		}
		// wpdb prints a failed statement on the page when WP_DEBUG_DISPLAY is on, and a site that fails here must still load.
		$printed = $this->db->suppress_errors( true );
		try {
			$current = $this->upgrade();
		} finally {
			$this->db->suppress_errors( $printed );
		}
		if ( $current ) {
			update_option( RateLogSchema::VERSION_OPTION, RateLogSchema::VERSION );
		}
	}

	/**
	 * Makes the table (dbDelta adds what an older one lacks) and lets its three sides be empty, which dbDelta does not do. The table is
	 * read back each time rather than the statements' answers believed.
	 *
	 * @return bool Whether the table now has the current columns.
	 */
	private function upgrade(): bool {
		( $this->db_delta )( $this->schema->create_sql() );
		$columns = $this->columns();
		if ( array() !== array_diff( RateLogSchema::COLUMNS, array_keys( $columns ) ) ) {
			return false;
		}
		if ( self::sides_may_be_empty( $columns ) ) {
			return true;
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared -- The plugin's own table, changed by a statement of fixed text (RateLogSchema).
		if ( false === $this->db->query( $this->schema->make_sides_optional_sql() ) ) {
			return false;
		}
		return self::sides_may_be_empty( $this->columns() );
	}

	/**
	 * The table's columns and whether each may be empty ("YES" or "NO"); none when the table is not there.
	 *
	 * @return array<string, string>
	 */
	private function columns(): array {
		$table = RateLogSchema::table_name( $this->db->prefix );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- The plugin's own table, asked for by name; there is no WordPress API for it.
		$rows = $this->db->get_results( $this->db->prepare( 'SHOW COLUMNS FROM %i', $table ), ARRAY_A );
		return array_column( $rows ?? array(), 'Null', 'Field' );
	}

	/**
	 * Whether the three sides may be empty.
	 *
	 * @param array<string, string> $columns The table's columns, from columns().
	 */
	private static function sides_may_be_empty( array $columns ): bool {
		return 'YES' === $columns['length_cm'] && 'YES' === $columns['width_cm'] && 'YES' === $columns['height_cm'];
	}
}
