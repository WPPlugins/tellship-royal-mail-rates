<?php
/**
 * ShippingMethod.
 *
 * @package Tellship\RoyalMailRates
 */

namespace Tellship\RoyalMailRates\Checkout;

use Tellship\RoyalMailRates\Packaging\PackagingStore;
use Tellship\RoyalMailRates\Quoting\CartQuoter;
use Tellship\RoyalMailRates\Quoting\Money;
use Tellship\RoyalMailRates\Quoting\Rate;
use Tellship\RoyalMailRates\Settings\UnsizedFormatStore;

/**
 * The WooCommerce shipping method: glue between a checkout package and the Quoter. WooCommerce only asks an instance that is
 * switched on in a zone, so this class checks no switch of its own. It is loaded only once WooCommerce's own classes are.
 */
final class ShippingMethod extends \WC_Shipping_Method {

	public const ID = 'tellship_royal_mail_rates';

	/**
	 * What prices a cart.
	 *
	 * @var CartQuoter
	 */
	private static CartQuoter $quoter;

	/**
	 * Converts a weight in the store's unit to kg.
	 *
	 * @var \Closure(float): float
	 */
	private static \Closure $to_kg;

	/**
	 * Converts a length in the store's unit to cm.
	 *
	 * @var \Closure(float): float
	 */
	private static \Closure $to_cm;

	/**
	 * Where the store keeps its format for a product that has no size.
	 *
	 * @var UnsizedFormatStore
	 */
	private static UnsizedFormatStore $unsized;

	/**
	 * Where the store keeps its boxes.
	 *
	 * @var PackagingStore
	 */
	private static PackagingStore $packaging;

	/**
	 * The VAT inside a price in pence that includes it, in pence by tax rate id; none where there is none to take out. Null: every price goes to WooCommerce whole.
	 *
	 * @var \Closure(int): array<int|string, float>|null
	 */
	private static ?\Closure $tax_within = null;

	/**
	 * WooCommerce builds the method objects itself and passes only the instance id, so what they work with is handed over here, once, by Plugin.
	 *
	 * @param CartQuoter                                     $quoter  What prices a cart.
	 * @param callable(float): float                         $to_kg   Converts a weight in the store's unit to kg.
	 * @param callable(float): float                         $to_cm   Converts a length in the store's unit to cm.
	 * @param UnsizedFormatStore                             $unsized   Where the store keeps its format for a product that has no size.
	 * @param PackagingStore                                 $packaging Where the store keeps its boxes: with one in use a cart is sent as its products and the boxes.
	 * @param (callable(int): array<int|string, float>)|null $tax_within The VAT inside a price in pence that includes it, in pence by tax rate id; none where there is none to take out. Null: every price goes to WooCommerce whole.
	 */
	public static function quote_with( CartQuoter $quoter, callable $to_kg, callable $to_cm, UnsizedFormatStore $unsized, PackagingStore $packaging, ?callable $tax_within = null ): void {
		self::$quoter     = $quoter;
		self::$to_kg      = $to_kg( ... );
		self::$to_cm      = $to_cm( ... );
		self::$unsized    = $unsized;
		self::$packaging  = $packaging;
		self::$tax_within = null === $tax_within ? null : $tax_within( ... );
	}

	/**
	 * A method instance.
	 *
	 * @param int $instance_id The zone method instance; 0 outside a zone.
	 */
	public function __construct( $instance_id = 0 ) {
		parent::__construct( $instance_id );
		$this->id                 = self::ID;
		$this->method_title       = __( 'TellShip Rates for Royal Mail', 'tellship-royal-mail-rates' );
		$this->method_description = __( "Royal Mail prices at checkout for parcels and letters sent within the United Kingdom, calculated from Royal Mail's published price lists.", 'tellship-royal-mail-rates' );
		$this->supports           = array( 'shipping-zones' );
		$this->title              = $this->method_title;
		// Taxable, so that WooCommerce adds the store's shipping tax to a price with no VAT in it. A price that has VAT in it is handed over split: see rate_arguments().
		$this->tax_status = 'taxable';
	}

	/**
	 * Offers the rates for a package.
	 *
	 * @param array<string, mixed> $package A WooCommerce shipping package.
	 */
	public function calculate_shipping( $package = array() ) {
		$destination = $package['destination'] ?? array();
		// WooCommerce asks before the shopper has typed an address. Which destinations and which parcels can be priced is the gateway's
		// answer, not decided here: for one it does not price, the shopper gets the store's flat rate or nothing.
		if ( '' === trim( (string) ( $destination['country'] ?? '' ) ) || '' === trim( (string) ( $destination['postcode'] ?? '' ) ) ) {
			return;
		}
		$quote = self::$quoter->quote( PackageCart::from_package( $package, self::$to_kg, self::$to_cm, self::$unsized->format(), self::$packaging->packaging() ) );
		foreach ( $quote->rates as $rate ) {
			$this->add_rate( $this->rate_arguments( $rate, $package ) );
		}
	}

	/**
	 * What WooCommerce is told of a rate. WooCommerce takes a cost before tax and adds the store's shipping tax to it. A price that
	 * already has VAT in it is therefore handed over as the cost and the VAT that add up to it, and WooCommerce adds nothing. Where there
	 * is no VAT to take out (tax is off, the shopper is exempt, no shipping tax rate applies, or the price is nothing) it goes whole.
	 *
	 * @param Rate                 $rate    The rate.
	 * @param array<string, mixed> $package The package it is for.
	 * @return array<string, mixed>
	 */
	private function rate_arguments( Rate $rate, array $package ): array {
		$arguments = array(
			// One stable id per service (or FREE, FALLBACK), so the shopper's choice survives a recalculation.
			'id'      => $this->get_rate_id( $rate->id ),
			'label'   => $rate->label,
			'cost'    => Money::pounds_from_pence( $rate->price_pence ),
			'package' => $package,
		);
		if ( ! $rate->includes_tax() || 0 === $rate->price_pence || null === self::$tax_within ) {
			return $arguments;
		}
		// Each tax rate's share is rounded to the penny and the cost is what is left, so the two always add up to Royal Mail's price.
		$taxes = array_map( static fn( float $pence ): int => (int) round( $pence ), ( self::$tax_within )( $rate->price_pence ) );
		if ( array() === $taxes ) {
			return $arguments;
		}
		$arguments['cost']  = Money::pounds_from_pence( $rate->price_pence - array_sum( $taxes ) );
		$arguments['taxes'] = array_map( Money::pounds_from_pence( ... ), $taxes );
		return $arguments;
	}
}
