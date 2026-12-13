import { __, _n, sprintf } from '@wordpress/i18n';
import { pounds, sidesText } from './format';

const DOMAIN = 'tellship-royal-mail-rates';

export const twoDigits = ( number ) => String( number ).padStart( 2, '0' );

/** A clock time today, or the date and the clock time for another day. */
export function dated( at, clock, now ) {
	return at.toDateString() === now.toDateString() ? clock : `${ at.getDate() } ${ at.toLocaleString( 'en', { month: 'short' } ) } ${ clock }`;
}

/** A unix time on the visitor's clock: "12:41" today, "19 Nov 12:41" otherwise. */
export function timeOf( unixSeconds, now = new Date() ) {
	const at = new Date( unixSeconds * 1000 );
	return dated( at, `${ twoDigits( at.getHours() ) }:${ twoDigits( at.getMinutes() ) }`, now );
}

/** The group a rate log entry is shown under, and the pill it gets. A test is a test whatever came of it. */
export function outcomeOf( entry ) {
	if ( entry.source === 'test' ) {
		return { label: __( 'Test', DOMAIN ), tone: 'neutral' };
	}
	switch ( entry.outcome ) {
		case 'PRICED':
			return { label: __( 'Royal Mail', DOMAIN ), tone: 'ok' };
		case 'FREE':
			return { label: __( 'Free', DOMAIN ), tone: 'ok' };
		case 'FALLBACK':
			return { label: __( 'Fallback', DOMAIN ), tone: 'warn' };
		default:
			return { label: __( 'No rate', DOMAIN ), tone: 'bad' };
	}
}

/** What the shopper was shown, in a few words. */
export function shownSummary( rates ) {
	if ( rates.length === 0 ) {
		return __( 'Nothing from Royal Mail Rates', DOMAIN );
	}
	if ( rates.length === 1 ) {
		return `${ rates[ 0 ].label }, ${ pounds( rates[ 0 ].priceOre ) }`;
	}
	const cheapest = Math.min( ...rates.map( ( rate ) => rate.priceOre ) );
	/* translators: 1: how many rates, 2: the lowest price */
	return sprintf( __( '%1$d rates, from %2$s', DOMAIN ), rates.length, pounds( cheapest ) );
}

/** Whether the cart went in more than one box. A row written before the parcels were kept has no count: it was one parcel. */
const inSeveralBoxes = ( entry ) => ( entry.parcels ?? 1 ) > 1;

/**
 * The sides of a quote's parcel for reading, or null. A row has none when the cart was sent without (a box in use: the gateway packs
 * by weight), and a cart in several boxes has no one set of sides, so a stored set is not shown either.
 */
const sidesOf = ( entry ) => ( entry.dimensionsCm && ! inSeveralBoxes( entry ) ? sidesText( entry.dimensionsCm ) : null );

/** The cart in a few words: "3 items · 1.2 kg · 30 x 20 x 10 cm", or "Test" for the items of a typed-in cart. Items and weight when it was sent no sides, as PostNord's. */
export function cartSummary( entry ) {
	const weight = `${ Number( entry.weightKg ).toFixed( 1 ) } kg`;
	const what = entry.source === 'test' ? __( 'Test', DOMAIN ) : /* translators: %d: how many items are in the cart */ sprintf( _n( '%d item', '%d items', entry.itemCount, DOMAIN ), entry.itemCount );
	return [ what, weight, sidesOf( entry ) ].filter( Boolean ).join( ' · ' );
}

/** The parcel of a rate log entry: "1.2 kg, 30 x 20 x 10 cm", "1.2 kg" when no sides were sent, "25 kg, 2 parcels" for a cart in more than one box. */
export function parcelText( entry ) {
	/* translators: %d: how many parcels the cart was sent as */
	const parcels = inSeveralBoxes( entry ) ? sprintf( __( '%d parcels', DOMAIN ), entry.parcels ) : null;
	return [ `${ entry.weightKg } kg`, parcels, sidesOf( entry ) ].filter( Boolean ).join( ', ' );
}

/**
 * The steps from Royal Mail's price to the price at checkout, as one line: "Royal Mail £3.75 → your +5% £3.94 → rounded £4.00".
 * A step this plugin has no words for (the gateway may send a fuel step; Royal Mail's price has none) is left out.
 */
export function stepsLine( steps ) {
	const name = ( step ) => {
		switch ( step.kind ) {
			case 'POSTNORD':
				return __( 'Royal Mail', DOMAIN );
			case 'ADJUSTMENT':
				/* translators: %s: a signed percentage such as +5% */
				return step.label ? sprintf( __( 'your %s', DOMAIN ), step.label ) : __( 'your adjustment', DOMAIN );
			case 'ROUNDING':
				return __( 'rounded', DOMAIN );
			default:
				return null;
		}
	};
	return steps
		.filter( ( step ) => name( step ) !== null )
		.map( ( step ) => `${ name( step ) } ${ pounds( step.totalOre ) }` )
		.join( ' → ' );
}

/** What stands in the table when no quote matches the filters. */
export function emptyText() {
	return __( 'No quotes match.', DOMAIN );
}

/** "1–20 of 43" under the table; nothing for an empty log. */
export function pagerText( page, perPage, shown, total ) {
	if ( total === 0 ) {
		return '';
	}
	const first = ( page - 1 ) * perPage + 1;
	/* translators: 1: first row shown, 2: last row shown, 3: how many rows there are */
	return sprintf( __( '%1$d–%2$d of %3$d', DOMAIN ), first, first + shown - 1, total );
}

/** The "Packed in" line of the text for support, or nothing: each parcel as box, weight and reason code, never grouped, as a person who works from codes reads it. */
const packedLine = ( packed ) => ( packed.length === 0 ? [] : [ `Packed in: ${ packed.map( ( parcel ) => `${ parcel.box } ${ parcel.weightKg } kg ${ parcel.why }` ).join( '; ' ) }` ] );

/**
 * A rate log entry as text to paste to support. It is read away from the screen and by someone who works from the codes, so it is
 * English, carries codes where the screen has sentences, and gives the time in UTC.
 */
export function supportText( entry ) {
	const or = ( value, text ) => ( value === null || value === undefined ? '-' : text( value ) );
	const parcel = [ `${ entry.weightKg } kg`, inSeveralBoxes( entry ) ? `${ entry.parcels } parcels` : null, sidesOf( entry ), `${ entry.itemCount } ${ entry.itemCount === 1 ? 'item' : 'items' }` ].filter( Boolean );
	if ( entry.linesWithoutWeight > 0 ) {
		parcel.push( `${ entry.linesWithoutWeight } ${ entry.linesWithoutWeight === 1 ? 'line' : 'lines' } without a weight` );
	}
	return [
		`Royal Mail Rates quote ${ entry.quoteRef ?? '-' }`,
		`Time: ${ new Date( entry.createdAt * 1000 ).toISOString().replace( '.000Z', 'Z' ) }`,
		`Asked by: ${ entry.source }`,
		`Outcome: ${ entry.outcome }${ entry.reason ? ` (${ entry.reason })` : '' }`,
		`From: ${ entry.fromPostcode ?? '-' }`,
		`To: ${ entry.postcode }`,
		`Parcel: ${ parcel.join( ', ' ) }`,
		...packedLine( entry.packed ?? [] ),
		`Order value: ${ or( entry.orderValueOre, pounds ) }`,
		`Answered in: ${ or( entry.tookMs, ( ms ) => `${ ms } ms` ) }`,
		`Price list: ${ entry.priceList ?? '-' }`,
		`Shown: ${ entry.rates.map( ( rate ) => `${ rate.label } ${ pounds( rate.priceOre ) }` ).join( '; ' ) || '-' }`,
		`Not shown: ${ entry.notShown.map( ( hidden ) => `${ hidden.id } ${ hidden.code }` ).join( '; ' ) || '-' }`,
	].join( '\n' );
}
