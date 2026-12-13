import { __, _n, sprintf } from '@wordpress/i18n';

const DOMAIN = 'tellship-royal-mail-rates';

/** A format's sides as the choice shows them: "45 x 35 x 16 cm". */
export function sidesText( sides ) {
	return `${ sides.length } x ${ sides.width } x ${ sides.height } cm`;
}

/** The formats to choose from, smallest first as the store gives them, each with its sides: "Small Parcel · 45 x 35 x 16 cm". */
export function formatChoices( answer ) {
	return answer.formats.map( ( format ) => ( { value: format.value, label: `${ format.label } · ${ sidesText( format.sidesCm ) }` } ) );
}

/** The body for the route that keeps the choice; null when there is nothing to save: no choice, or the one the store already has. */
export function formatToSave( chosen, answer ) {
	return chosen && chosen !== answer.format ? { format: chosen } : null;
}

/** The format the store has saved for a product with no size, from the route's answer; undefined when the answer is not there or does not list it. */
function savedFormat( answer ) {
	return answer?.formats?.find( ( choice ) => choice.value === answer.format );
}

/**
 * The hint under Size on Test rates: what a cart typed without sides is sent as, which follows the saved format. Null when the answer
 * is not there or names no format it lists. With a box in use it says the cart goes in a box by its weight.
 */
export function noSizeHint( answer, boxInUse = false ) {
	if ( boxInUse ) {
		// A box in use: the cart is packed by its weight, so the saved format is not read.
		return __( 'Left empty, the cart goes in a box by its weight.', DOMAIN );
	}
	const format = savedFormat( answer );
	if ( ! format ) {
		return null;
	}
	/* translators: 1: a format such as Small Parcel, 2: its sides such as 45 x 35 x 16 cm */
	return sprintf( __( 'Left empty, the cart is sent as a %1$s, %2$s: your choice for products with no size.', DOMAIN ), format.label, sidesText( format.sidesCm ) );
}

/** What Test rates says of a product that has no size: the saved format it is sent as. Null when the answer is not there or names no format it lists. */
export function noSizeOnProduct( answer, boxInUse = false ) {
	if ( boxInUse ) {
		return __( 'No size on this product: goes in a box by its weight.', DOMAIN );
	}
	const format = savedFormat( answer );
	/* translators: %s: a format such as Small Parcel */
	return format ? sprintf( __( 'No size on this product: sent as a %s.', DOMAIN ), format.label ) : null;
}

/**
 * What the Product sizes card says of the products that have no size, and what becomes of them: with no box in use they are sent as the
 * store's format, with a box in use they are packed by weight alone. Null when they could not be counted.
 *
 * @param {number|null|undefined} count    How many products have no size.
 * @param {boolean}               boxInUse Whether a box is switched on.
 */
export function productsWithoutSizeLine( count, boxInUse ) {
	if ( count === null || count === undefined ) {
		return null;
	}
	if ( count === 0 ) {
		return __( 'Every product has a size.', DOMAIN );
	}
	if ( boxInUse ) {
		/* translators: %d: how many products */
		return sprintf( _n( '%d product has no size. It is packed by weight alone.', '%d products have no size. They are packed by weight alone.', count, DOMAIN ), count );
	}
	/* translators: %d: how many products */
	return sprintf( _n( '%d product has no size.', '%d products have no size.', count, DOMAIN ), count );
}

/**
 * The sentences under the choice for products with no size. The choice is used only while no box is in use, and the card says so: with a
 * box in use it says what happens instead, and the advice on which format to pick is left out, as it would be advice about a choice that is not read.
 * `spoken` is the short form a screen reader gets with a box in use.
 *
 * @param {boolean} boxInUse Whether a box is switched on.
 */
export function noSizeFormatSentences( boxInUse ) {
	if ( boxInUse ) {
		return {
			use: __( 'Not used while a box is in use. A product with no size goes in a box by its weight, and is priced at that box’s Royal Mail size.', DOMAIN ),
			advice: null,
			spoken: __( 'Not used while a box is in use.', DOMAIN ),
		};
	}
	return {
		use: __( 'Used while no box is in use, for a product that has no length, width and height in WooCommerce. A product with a size is always priced by its own.', DOMAIN ),
		advice: __( 'Pick the format most of those products fit. Too small, and you pay Royal Mail more than the shopper paid you. Too big, and the shopper pays more, and a cart of several such products may be too big to price at all.', DOMAIN ),
	};
}

/**
 * The warning on the Product sizes card: with a box in use a cart that holds any product with no size is packed by weight alone, and the
 * price can come out too low. Null while no box is in use (the format for such a product is then read, and nothing is packed), and null
 * when every product has a size. A count that is not known still warns: it is not known that every product has one.
 *
 * @param {boolean}               boxInUse Whether a box is switched on.
 * @param {number|null|undefined} count    How many products have no size.
 */
export function noSizeWarning( boxInUse, count ) {
	return boxInUse && count !== 0 ? __( 'If any product in a cart has no size, the whole cart is packed by weight alone. The Royal Mail price can then be too low. Add a size to every product.', DOMAIN ) : null;
}
