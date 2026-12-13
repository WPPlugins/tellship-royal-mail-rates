<?php
/**
 * PackagingController.
 *
 * @package Tellship\RoyalMailRates
 */

namespace Tellship\RoyalMailRates\Admin;

use Tellship\RoyalMailRates\Gateway\GatewayClient;
use Tellship\RoyalMailRates\Gateway\GatewayFailure;
use Tellship\RoyalMailRates\Packaging\Boxes;
use Tellship\RoyalMailRates\Packaging\PackagingStore;
use Tellship\RoyalMailRates\Setup\StoreFacts;

/**
 * The Packaging screen's routes. The site keeps the settings. A box Royal Mail would not price is refused here; whether the settings are
 * ones a quote can read is the gateway's answer, asked on every save.
 */
final class PackagingController {

	private const INVALID_PACKAGING = 'INVALID_PACKAGING';
	private const NOT_SAVED         = 'The packaging was not saved';

	/**
	 * A controller.
	 *
	 * @param GatewayClient  $gateway   The gateway as this site.
	 * @param PackagingStore $packaging Where the site keeps its packaging settings.
	 * @param StoreFacts     $store     The store's facts, for how many products have no size.
	 */
	public function __construct(
		private readonly GatewayClient $gateway,
		private readonly PackagingStore $packaging,
		private readonly StoreFacts $store,
	) {}

	/**
	 * The settings as kept, and how many products have no size (null when they could not be counted): the Product sizes card says so.
	 * The count is no setting: it is never kept or sent.
	 */
	public function read(): RestAnswer {
		return new RestAnswer( 200, $this->packaging->packaging() + array( 'productsWithoutSize' => $this->store->products_without_size() ) );
	}

	/**
	 * Keeps the boxes, the usual box, the rules and the spare room once Royal Mail would price each box, the spare room is a number of 1 or
	 * more and the gateway has read it all without a problem. Anything else in the body is left out. A usual box that is not a box of the list
	 * is none, as when it is removed; one switched off is kept. A spare room is kept only when the body has one. The size refusals are about boxes: a rule is not
	 * held to them, and the gateway reads its shape.
	 *
	 * @param mixed $body The request's decoded JSON body.
	 */
	public function save( mixed $body ): RestAnswer {
		if ( ! is_array( $body ) || ! is_array( $body['boxes'] ?? null ) || ! array_is_list( $body['boxes'] ) ) {
			return $this->refusal( array( 'packaging.boxes: must be a list' ) );
		}
		$rules = $body['rules'] ?? array();
		if ( ! is_array( $rules ) || ! array_is_list( $rules ) ) {
			return $this->refusal( array( 'packaging.rules: must be a list' ) );
		}
		$packaging = array(
			'boxes'      => $body['boxes'],
			'usualBoxId' => Boxes::usual_box_id( $body ),
			'rules'      => $rules,
		);
		$problems  = Boxes::problems( $packaging['boxes'] );
		if ( isset( $body['spareRoom'] ) ) {
			$packaging['spareRoom'] = $body['spareRoom'];
			$problem                = Boxes::spare_room_problem( $body['spareRoom'] );
			if ( null !== $problem ) {
				$problems[] = $problem;
			}
		}
		if ( array() !== $problems ) {
			return $this->refusal( $problems );
		}
		try {
			$this->gateway->check_packaging( $packaging );
		} catch ( GatewayFailure $failure ) {
			if ( self::INVALID_PACKAGING !== $failure->reason ) {
				// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Answered as JSON, never printed.
				return RestAnswer::refusal( 502, $failure->reason, $failure->getMessage() );
			}
			$problems = $failure->body['problems'] ?? array();
			return $this->refusal( is_array( $problems ) ? array_values( array_filter( $problems, 'is_string' ) ) : array() );
		}
		$this->packaging->save( $packaging );
		return $this->read();
	}

	/**
	 * The refusal of a save, with what stopped it.
	 *
	 * @param string[] $problems One sentence for each.
	 */
	private function refusal( array $problems ): RestAnswer {
		return RestAnswer::refusal( 400, self::INVALID_PACKAGING, self::NOT_SAVED, array( 'problems' => $problems ) );
	}
}
