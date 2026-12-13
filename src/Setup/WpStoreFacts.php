<?php
/**
 * WpStoreFacts.
 *
 * @package Tellship\RoyalMailRates
 */

namespace Tellship\RoyalMailRates\Setup;

use Tellship\RoyalMailRates\Checkout\ShippingMethod;

/**
 * The store's facts from WordPress and WooCommerce. It only runs inside WordPress with WooCommerce; what it decides lives in
 * ZoneCoverage and SetupChecks, and WpStoreFactsTest says what its product counts ask WordPress.
 */
final class WpStoreFacts implements StoreFacts {

	/**
	 * The count never goes past this, so the query's work is bounded however large the catalogue is.
	 */
	public const WEIGHT_COUNT_CAP = 1000;

	/**
	 * The store's currency code.
	 */
	public function currency(): string {
		return (string) get_woocommerce_currency();
	}

	/**
	 * The names of the zones that cover the United Kingdom and have Royal Mail Rates switched on, "locations not covered by your other zones" included.
	 *
	 * @return string[]
	 */
	public function uk_zones_offering_the_method(): array {
		$continent = (string) WC()->countries->get_continent_code_for_country( 'GB' );
		$zones     = array();
		foreach ( \WC_Shipping_Zones::get_zones() as $zone ) {
			$zones[] = new \WC_Shipping_Zone( $zone['id'] );
		}
		// get_zones() leaves out zone 0, which covers everywhere the other zones do not.
		$zones[] = new \WC_Shipping_Zone( 0 );

		$offering = array();
		foreach ( $zones as $zone ) {
			$locations = array_map(
				static fn( $location ): array => array(
					'type' => (string) $location->type,
					'code' => (string) $location->code,
				),
				$zone->get_zone_locations()
			);
			if ( $this->offers_the_method( $zone ) && ZoneCoverage::covers_the_united_kingdom( $locations, $continent ) ) {
				$offering[] = (string) $zone->get_zone_name();
			}
		}
		return $offering;
	}

	/**
	 * Whether Royal Mail Rates is one of the zone's methods and switched on.
	 *
	 * @param \WC_Shipping_Zone $zone The zone.
	 */
	private function offers_the_method( \WC_Shipping_Zone $zone ): bool {
		foreach ( $zone->get_shipping_methods() as $method ) {
			if ( ShippingMethod::ID === $method->id && 'yes' === $method->enabled ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * How many published products that need shipping have no weight above nothing, at most WEIGHT_COUNT_CAP. Variations are not counted:
	 * a variable product's own weight is not what its variations weigh. Null when the query failed.
	 */
	public function products_without_weight(): ?int {
		return $this->products_lacking( array( '_weight' ) );
	}

	/**
	 * How many of the same products lack a length, a width or a height, counted the same way: a variation's own size is not asked, so a
	 * variable product's variations that have none are not in the count. Null when the query failed.
	 */
	public function products_without_size(): ?int {
		return $this->products_lacking( array( '_length', '_width', '_height' ) );
	}

	/**
	 * How many published products that need shipping have no value above nothing in at least one of these fields, at most WEIGHT_COUNT_CAP.
	 *
	 * @param string[] $meta_keys The fields, as WooCommerce's meta keys. Constants of this class, never from a request.
	 */
	private function products_lacking( array $meta_keys ): ?int {
		$lacking = array( 'relation' => 'OR' );
		foreach ( $meta_keys as $key ) {
			$lacking[] = array(
				'key'     => $key,
				'compare' => 'NOT EXISTS',
			);
			$lacking[] = array(
				'key'     => $key,
				'value'   => '',
				'compare' => '=',
			);
			$lacking[] = array(
				'key'     => $key,
				'value'   => 0,
				'type'    => 'DECIMAL(20,6)',
				'compare' => '<=',
			);
		}
		$query = new \WP_Query(
			array(
				'post_type'              => 'product',
				'post_status'            => 'publish',
				'fields'                 => 'ids',
				'posts_per_page'         => self::WEIGHT_COUNT_CAP,
				'no_found_rows'          => true,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- One bounded query for the setup list; the products the store ships are what it is about.
				'tax_query'              => array(
					array(
						'taxonomy' => 'product_type',
						'field'    => 'slug',
						'terms'    => array( 'variable', 'grouped', 'external' ),
						'operator' => 'NOT IN',
					),
				),
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- The same query.
				'meta_query'             => array(
					'relation' => 'AND',
					array(
						'relation' => 'OR',
						array(
							'key'     => '_virtual',
							'compare' => 'NOT EXISTS',
						),
						array(
							'key'     => '_virtual',
							'value'   => 'yes',
							'compare' => '!=',
						),
					),
					$lacking,
				),
			)
		);
		return is_array( $query->posts ) ? count( $query->posts ) : null;
	}
}
