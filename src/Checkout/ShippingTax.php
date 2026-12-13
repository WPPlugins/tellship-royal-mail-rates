<?php
/**
 * ShippingTax.
 *
 * @package Tellship\RoyalMailRates
 */

namespace Tellship\RoyalMailRates\Checkout;

/**
 * What WooCommerce knows of the tax on shipping for the shopper it is serving. It is loaded only once WooCommerce's own classes are.
 */
final class ShippingTax {

	/**
	 * The VAT inside a price that includes it, by tax rate id, in pence and not yet rounded. None where the store charges no tax, the
	 * shopper is exempt or no shipping tax rate applies to the address: the price is then handed to WooCommerce whole.
	 *
	 * @param int $pence A price in pence that includes the VAT.
	 * @return array<int|string, float>
	 */
	public static function within( int $pence ): array {
		$exempt = null !== WC()->customer && WC()->customer->get_is_vat_exempt();
		if ( ! wc_tax_enabled() || $exempt ) {
			return array();
		}
		return array_map( static fn( $tax ): float => (float) $tax * 100, \WC_Tax::calc_tax( $pence / 100, \WC_Tax::get_shipping_tax_rates(), true ) );
	}
}
