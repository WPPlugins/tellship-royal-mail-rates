import { __ } from '@wordpress/i18n';
import { penceFromPounds } from './format';

const DOMAIN = 'tellship-royal-mail-rates';

/** A number of 0 or more as typed, with a point or a comma for the decimals; undefined for anything else. */
const number = ( text ) => ( /^\d+([.,]\d+)?$/.test( text.trim() ) ? Number( text.trim().replace( ',', '.' ) ) : undefined );

/**
 * The cart to send from what was typed on Test rates, or the problems in it, one sentence for each field that cannot be read.
 * Nothing is sent when there is a problem. A weight may be 0; a side may not. Sides are all three or none: left empty, the cart is
 * sent as the saved format for a product with no size.
 */
export function cartFrom( form ) {
	const problems = [];
	const cart = { destinationPostcode: form.postcode.trim(), weightKg: number( form.weight ) };
	if ( cart.destinationPostcode === '' ) {
		problems.push( __( 'Deliver to postcode: type a postcode.', DOMAIN ) );
	}
	if ( cart.weightKg === undefined ) {
		problems.push( __( 'Weight: type a weight in kg such as 2.0.', DOMAIN ) );
	}
	const typed = [ form.length, form.width, form.height ];
	if ( typed.some( ( side ) => side.trim() !== '' ) ) {
		const [ length, width, height ] = typed.map( number );
		if ( [ length, width, height ].some( ( side ) => side === undefined || side <= 0 ) ) {
			problems.push( __( 'Size: type all three sides in cm, or none.', DOMAIN ) );
		} else {
			cart.dimensionsCm = { length, width, height };
		}
	}
	if ( form.orderValue.trim() !== '' ) {
		// The route's name for it is the gateway's, whatever the currency: hundredths.
		const pence = penceFromPounds( form.orderValue );
		if ( pence === undefined ) {
			problems.push( __( 'Order value: type an amount in pounds such as 24.00.', DOMAIN ) );
		} else {
			cart.orderValueOre = pence;
		}
	}
	return problems.length > 0 ? { problems } : { cart };
}
