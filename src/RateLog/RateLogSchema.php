<?php
/**
 * RateLogSchema.
 *
 * @package Tellship\RoyalMailRates
 */

namespace Tellship\RoyalMailRates\RateLog;

/**
 * The rate log's table: its name and its CREATE TABLE statement, in the layout dbDelta reads.
 */
final class RateLogSchema {

	/**
	 * Raise it when the statement below changes: a site with an older stored version then runs dbDelta again.
	 */
	public const VERSION = '2';

	public const VERSION_OPTION = 'tellship_royal_mail_rates_rate_log_version';

	public const POSTCODE_MAX = 16;

	/**
	 * The table's name without the site's prefix. Listed in Uninstaller::TABLES.
	 */
	public const TABLE = 'tellship_royal_mail_rate_log';

	public const COLUMNS = array( 'id', 'created_at', 'source', 'postcode', 'weight_kg', 'length_cm', 'width_cm', 'height_cm', 'item_count', 'lines_without_weight', 'order_value_pence', 'outcome', 'reason', 'quote_ref', 'took_ms', 'rates', 'not_shown', 'from_postcode', 'price_list', 'packed', 'parcel_count' );

	/**
	 * A schema for one site.
	 *
	 * @param string $prefix          The site's table prefix.
	 * @param string $charset_collate The site's charset and collation clause, from the database's get_charset_collate().
	 */
	public function __construct(
		private readonly string $prefix,
		private readonly string $charset_collate,
	) {}

	/**
	 * The table's name on a site.
	 *
	 * @param string $prefix The site's table prefix.
	 */
	public static function table_name( string $prefix ): string {
		return $prefix . self::TABLE;
	}

	/**
	 * The statement. dbDelta wants: no semicolon, one field per line, two spaces after PRIMARY KEY, a named KEY line for each index.
	 * created_at is unix seconds, so no time zone is involved in what is stored; it is indexed because the log is read and pruned by age.
	 * The three sides are empty on a row whose cart was not sent any: with a box in use the gateway packs by weight (version 2).
	 * packed is the parcels the gateway packed the cart into, as JSON; parcel_count is how many parcels it sent (version 2).
	 */
	public function create_sql(): string {
		$table    = self::table_name( $this->prefix );
		$postcode = self::POSTCODE_MAX;

		return "CREATE TABLE $table (\n"
			. "  id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,\n"
			. "  created_at BIGINT(20) UNSIGNED NOT NULL,\n"
			. "  source VARCHAR(8) NOT NULL,\n"
			. "  postcode VARCHAR($postcode) NOT NULL,\n"
			. "  weight_kg DECIMAL(10,3) NOT NULL,\n"
			. "  length_cm DECIMAL(10,3) NULL,\n"
			. "  width_cm DECIMAL(10,3) NULL,\n"
			. "  height_cm DECIMAL(10,3) NULL,\n"
			. "  item_count INT(10) UNSIGNED NOT NULL,\n"
			. "  lines_without_weight INT(10) UNSIGNED NOT NULL,\n"
			. "  order_value_pence BIGINT(20) UNSIGNED NULL,\n"
			. "  outcome VARCHAR(8) NOT NULL,\n"
			. "  reason VARCHAR(64) NULL,\n"
			. "  quote_ref VARCHAR(32) NULL,\n"
			. "  took_ms INT(10) UNSIGNED NULL,\n"
			. "  rates TEXT NOT NULL,\n"
			. "  not_shown TEXT NOT NULL,\n"
			. "  from_postcode VARCHAR($postcode) NULL,\n"
			. "  price_list VARCHAR(32) NULL,\n"
			. "  packed TEXT NULL,\n"
			. "  parcel_count INT(10) UNSIGNED NULL,\n"
			. "  PRIMARY KEY  (id),\n"
			. "  KEY created_at (created_at)\n"
			. ") {$this->charset_collate}";
	}

	/**
	 * Lets the three sides of a version 1 table be empty. dbDelta adds a missing column and changes a column's type or default, but never
	 * whether it may be empty, so the upgrade runs this as well. Running it on a table that already allows it changes nothing.
	 */
	public function make_sides_optional_sql(): string {
		return 'ALTER TABLE ' . self::table_name( $this->prefix ) . ' MODIFY length_cm DECIMAL(10,3) NULL, MODIFY width_cm DECIMAL(10,3) NULL, MODIFY height_cm DECIMAL(10,3) NULL';
	}
}
