<?php
/**
 * Size.
 *
 * @package Tellship\RoyalMailRates
 */

namespace Tellship\RoyalMailRates\Quoting;

/**
 * Three sides in cm, each more than nothing: a product's, a format's, or a parcel's. The rate service refuses a parcel with a side of 0.
 */
final class Size {

	/**
	 * The rate service compares sides in thousandths of a centimetre, so nothing finer is kept: rounding here cannot change the
	 * format it picks, and drops the noise float addition leaves (0.1 * 3).
	 */
	private const DECIMALS = 3;

	/**
	 * The length, in cm.
	 *
	 * @var float
	 */
	public readonly float $length_cm;

	/**
	 * The width, in cm.
	 *
	 * @var float
	 */
	public readonly float $width_cm;

	/**
	 * The height, in cm.
	 *
	 * @var float
	 */
	public readonly float $height_cm;

	/**
	 * A size.
	 *
	 * @param float $length_cm The length.
	 * @param float $width_cm  The width.
	 * @param float $height_cm The height.
	 * @throws \InvalidArgumentException When a side is not a number above 0 once rounded.
	 */
	public function __construct( float $length_cm, float $width_cm, float $height_cm ) {
		if ( ! self::are_real( $length_cm, $width_cm, $height_cm ) ) {
			throw new \InvalidArgumentException( 'Every side of a size is more than nothing.' );
		}
		$this->length_cm = round( $length_cm, self::DECIMALS );
		$this->width_cm  = round( $width_cm, self::DECIMALS );
		$this->height_cm = round( $height_cm, self::DECIMALS );
	}

	/**
	 * The size of something whose sides may be missing: null unless all three are more than nothing.
	 *
	 * @param float $length_cm The length; 0 when not known.
	 * @param float $width_cm  The width; 0 when not known.
	 * @param float $height_cm The height; 0 when not known.
	 */
	public static function known( float $length_cm, float $width_cm, float $height_cm ): ?self {
		return self::are_real( $length_cm, $width_cm, $height_cm ) ? new self( $length_cm, $width_cm, $height_cm ) : null;
	}

	/**
	 * The sides, largest first: how sizes are compared whatever way up a thing lies.
	 *
	 * @return array{0: float, 1: float, 2: float}
	 */
	public function largest_first(): array {
		$sides = array( $this->length_cm, $this->width_cm, $this->height_cm );
		rsort( $sides );
		return $sides;
	}

	/**
	 * The size as the gateway's dimensionsCm.
	 *
	 * @return array{length: float, width: float, height: float}
	 */
	public function to_array(): array {
		return array(
			'length' => $this->length_cm,
			'width'  => $this->width_cm,
			'height' => $this->height_cm,
		);
	}

	/**
	 * Whether every side is a number that is still above 0 when rounded.
	 *
	 * @param float ...$sides The sides.
	 */
	private static function are_real( float ...$sides ): bool {
		foreach ( $sides as $side ) {
			if ( ! is_finite( $side ) || round( $side, self::DECIMALS ) <= 0 ) {
				return false;
			}
		}
		return true;
	}
}
