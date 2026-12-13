<?php
/**
 * UnsizedFormatController.
 *
 * @package Tellship\RoyalMailRates
 */

namespace Tellship\RoyalMailRates\Admin;

use Tellship\RoyalMailRates\Quoting\Format;
use Tellship\RoyalMailRates\Settings\UnsizedFormatStore;

/**
 * The routes for the store's format for a product that has no size. The setting is kept on the site; the gateway is not asked.
 */
final class UnsizedFormatController {

	private const INVALID_FORMAT = 'INVALID_FORMAT';

	/**
	 * A controller.
	 *
	 * @param UnsizedFormatStore $unsized Where the site keeps the store's choice.
	 */
	public function __construct( private readonly UnsizedFormatStore $unsized ) {}

	/**
	 * The store's format, and the formats to choose from with their sides.
	 */
	public function read(): RestAnswer {
		return new RestAnswer(
			200,
			array(
				'format'  => $this->unsized->format()->value,
				'formats' => array_map(
					static fn( Format $format ): array => array(
						'value'   => $format->value,
						'label'   => $format->label(),
						'sidesCm' => $format->size()->to_array(),
					),
					Format::cases()
				),
			)
		);
	}

	/**
	 * Keeps the store's choice.
	 *
	 * @param mixed $body The request's decoded JSON body: an object with the format's code under "format".
	 */
	public function save( mixed $body ): RestAnswer {
		$code   = is_array( $body ) ? ( $body['format'] ?? null ) : null;
		$format = is_string( $code ) ? Format::tryFrom( $code ) : null;
		if ( null === $format ) {
			$allowed = implode( ', ', array_column( Format::cases(), 'value' ) );
			return RestAnswer::refusal( 400, self::INVALID_FORMAT, 'The format was not saved', array( 'problems' => array( "format: must be one of $allowed" ) ) );
		}
		$this->unsized->save( $format );
		return $this->read();
	}
}
