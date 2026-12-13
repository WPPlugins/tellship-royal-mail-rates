<?php
/**
 * PackageCart.
 *
 * @package Tellship\RoyalMailRates
 */

namespace Tellship\RoyalMailRates\Checkout;

use Tellship\RoyalMailRates\Quoting\Cart;
use Tellship\RoyalMailRates\Quoting\CartLine;
use Tellship\RoyalMailRates\Quoting\Format;
use Tellship\RoyalMailRates\Quoting\Money;
use Tellship\RoyalMailRates\Quoting\Size;

/**
 * Reads a WooCommerce shipping package (WC_Cart::get_shipping_packages()) as a cart to price.
 */
final class PackageCart {

	/**
	 * The cart for a package.
	 *
	 * @param array<string, mixed>      $package A WooCommerce shipping package. Every item in it needs shipping; WooCommerce leaves the rest out.
	 * @param callable(float): float    $to_kg   Converts a weight in the store's unit to kg (wc_get_weight in WordPress).
	 * @param callable(float): float    $to_cm   Converts a length in the store's unit to cm (wc_get_dimension in WordPress).
	 * @param Format                    $unsized The format whose sides stand in for a product that has no size in the store, while no box is in use.
	 * @param array<string, mixed>|null $packaging The store's saved packaging; null when there is none to give.
	 */
	public static function from_package( array $package, callable $to_kg, callable $to_cm, Format $unsized, ?array $packaging = null ): Cart {
		$lines = array();
		foreach ( $package['contents'] ?? array() as $item ) {
			$product = $item['data'];
			// A variation's get_weight(), get_length() and get_sku() are its own or else its parent's, and its get_parent_id() is the product.
			// The ids are read from the product and not from the item's product_id and variation_id: a package another plugin built need not carry those.
			$parent_id = (int) $product->get_parent_id();
			$lines[]   = new CartLine(
				$parent_id > 0 ? $parent_id : (int) $product->get_id(),
				$parent_id > 0 ? (int) $product->get_id() : null,
				(string) $product->get_sku(),
				(string) $product->get_name(),
				(int) $item['quantity'],
				$product->has_weight() ? (float) $to_kg( (float) $product->get_weight() ) : null,
				// A side the product lacks is '' and counts as 0: no size. WooCommerce's own has_dimensions() is true with one side alone.
				Size::known( (float) $to_cm( (float) $product->get_length() ), (float) $to_cm( (float) $product->get_width() ), (float) $to_cm( (float) $product->get_height() ) )
			);
		}
		$country = strtoupper( trim( (string) ( $package['destination']['country'] ?? '' ) ) );
		// The subtotal as the shopper sees it, which is also what WooCommerce's own free shipping compares with its minimum.
		$subtotal = $package['cart_subtotal'] ?? null;
		return Cart::from_lines(
			(string) ( $package['destination']['postcode'] ?? '' ),
			// WooCommerce holds the shopper's country as two capital letters. Anything else is not named, and the gateway takes the store's own.
			1 === preg_match( '/^[A-Z]{2}$/', $country ) ? $country : null,
			$lines,
			$unsized,
			is_numeric( $subtotal ) ? Money::pence_from_pounds( (float) $subtotal ) : null,
			$packaging
		);
	}
}
