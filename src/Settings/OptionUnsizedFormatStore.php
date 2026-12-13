<?php
/**
 * OptionUnsizedFormatStore.
 *
 * @package Tellship\RoyalMailRates
 */

namespace Tellship\RoyalMailRates\Settings;

use Tellship\RoyalMailRates\Quoting\Format;

/**
 * Keeps the format in a WordPress option, by its code. Autoloaded: every checkout quote reads it.
 */
final class OptionUnsizedFormatStore implements UnsizedFormatStore {

	public const OPTION = 'tellship_royal_mail_rates_unsized_format';

	/**
	 * The format; the default when the store has chosen none or the option holds something else.
	 */
	public function format(): Format {
		return Format::from_setting( get_option( self::OPTION ) );
	}

	/**
	 * Keeps the store's choice.
	 *
	 * @param Format $format The format.
	 */
	public function save( Format $format ): void {
		update_option( self::OPTION, $format->value, true );
	}
}
