import { __ } from '@wordpress/i18n';

const DOMAIN = 'tellship-royal-mail-rates';

/** Pence as pounds for reading: the sign first, a point, always two decimals. 375 is "£3.75", 400 is "£4.00". */
export function pounds( pence ) {
	return `£${ poundsInput( pence ) }`;
}

/** The three sides of a parcel for reading: "30 x 20 x 10 cm". */
export function sidesText( { length, width, height } ) {
	return `${ length } x ${ width } x ${ height } cm`;
}

/** Pence as the text of a box: "9.95", "50.00". */
export function poundsInput( pence ) {
	return ( pence / 100 ).toFixed( 2 );
}

/**
 * Pounds typed by the merchant as pence: "4.95" and "4,95" are 495. Undefined for anything that is not a number of 0 or more with at
 * most two decimals, so the caller can say the box cannot be read.
 */
export function penceFromPounds( text ) {
	const trimmed = String( text ).trim().replace( ',', '.' );
	if ( ! /^\d+(\.\d{1,2})?$/.test( trimmed ) ) {
		return undefined;
	}
	return Math.round( Number( trimmed ) * 100 );
}

/** Basis points as the percentage a merchant types: 1250 is "12.5", 0 is "0", unset is "". */
export function percentFromBps( bps ) {
	return bps === null || bps === undefined ? '' : String( bps / 100 );
}

/**
 * A typed percentage as basis points. Empty is null (unset). Undefined for anything that is not a number with at most two decimals,
 * so the caller can tell "unset" from "cannot be read".
 */
export function bpsFromPercent( text ) {
	const trimmed = String( text ).trim().replace( ',', '.' );
	if ( trimmed === '' ) {
		return null;
	}
	if ( ! /^-?\d+(\.\d{1,2})?$/.test( trimmed ) ) {
		return undefined;
	}
	return Math.round( Number( trimmed ) * 100 );
}

/** "by TellShip · United Kingdom · GBP" for the header. */
export function byline() {
	return [ __( 'by TellShip', DOMAIN ), __( 'United Kingdom', DOMAIN ), 'GBP' ].join( ' · ' );
}
