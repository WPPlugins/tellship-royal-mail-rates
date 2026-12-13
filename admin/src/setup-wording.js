import { __, _n, sprintf } from '@wordpress/i18n';
import { reasonSentence } from './quote-wording';

const DOMAIN = 'tellship-royal-mail-rates';

/**
 * What a check is called and what it found: the one place a check is worded, for Overview's Setup and Diagnostics' health check alike.
 * The words are the Australia Post plugin's, with Royal Mail, the United Kingdom and pounds sterling put in.
 *
 * @param {{id: string, status: string}} check One of the answers' checks.
 * @return {{title: string, detail: string}} The words.
 */
export function checkWording( check ) {
	const ok = check.status === 'ok';
	switch ( check.id ) {
		case 'ship_from':
			return { title: __( 'Ship-from postcode is a UK postcode', DOMAIN ), detail: shipFromDetail( ok, check.postcode ) };
		case 'zone':
			return { title: __( 'Shipping zone', DOMAIN ), detail: zoneDetail( ok, check.zones ?? [] ) };
		case 'currency':
			return { title: __( 'Store currency is pounds sterling', DOMAIN ), detail: currencyDetail( ok, check.currency ) };
		case 'product_weights':
			return { title: __( 'Product weights', DOMAIN ), detail: weightsDetail( ok, check.products ) };
		case 'gateway':
			return { title: __( 'Rates service', DOMAIN ), detail: ok ? __( 'Answered.', DOMAIN ) : gatewayReason( check.reason ) };
		case 'price_list':
			return { title: __( 'Royal Mail price list', DOMAIN ), detail: priceListDetail( ok, check.reason ) };
		case 'versions':
			return { title: __( 'Versions', DOMAIN ), detail: versionsDetail( check ) };
		default:
			return { title: check.id, detail: '' };
	}
}

function shipFromDetail( ok, postcode ) {
	if ( ok ) {
		/* translators: %s: a postcode */
		return sprintf( __( '%s.', DOMAIN ), postcode );
	}
	if ( ! postcode ) {
		return __( 'Not set. Royal Mail cannot price a parcel without it.', DOMAIN );
	}
	/* translators: %s: a postcode that is not a UK one */
	return sprintf( __( '%s. Royal Mail Rates prices parcels sent from the United Kingdom only. Checkout shows no Royal Mail rates; nothing else in your store changes.', DOMAIN ), postcode );
}

function zoneDetail( ok, zones ) {
	if ( ok ) {
		/* translators: %s: one or more shipping zone names */
		return sprintf( __( 'Royal Mail Rates is switched on in: %s.', DOMAIN ), zones.join( ', ' ) );
	}
	return __( 'Royal Mail Rates is not switched on in any shipping zone, so checkout never asks it.', DOMAIN );
}

function currencyDetail( ok, currency ) {
	if ( ok ) {
		/* translators: %s: a currency code such as GBP */
		return sprintf( __( '%s.', DOMAIN ), currency );
	}
	/* translators: %s: the store's currency code, such as EUR */
	return sprintf( __( '%s. Royal Mail’s prices are in pounds sterling (GBP). Set the store’s currency to GBP.', DOMAIN ), currency );
}

function weightsDetail( ok, products ) {
	if ( ok ) {
		return __( 'Every product has a weight.', DOMAIN );
	}
	if ( products === null || products === undefined ) {
		return __( 'The products could not be counted.', DOMAIN );
	}
	/* translators: %d: how many products */
	return sprintf( _n( '%d product has no weight and is counted as 0 kg.', '%d products have no weight and are counted as 0 kg.', products, DOMAIN ), products );
}

/** Why the rates service did not answer: a sentence for the codes the plugin knows, else the code, so support can read it. */
function gatewayReason( reason ) {
	if ( reason === 'NOT_CONNECTED' ) {
		return __( 'The store is not connected to TellShip yet, so nothing was sent.', DOMAIN );
	}
	const sentence = reasonSentence( reason );
	/* translators: %s: an error code such as HTTP_503 */
	return sentence === reason ? sprintf( __( 'The TellShip rates service did not answer as expected (%s).', DOMAIN ), reason ) : sentence;
}

function priceListDetail( ok, reason ) {
	if ( ok ) {
		return __( 'In effect.', DOMAIN );
	}
	if ( reason === 'NOT_TESTED' ) {
		return __( 'Not tested: there is no ship-from postcode to price from.', DOMAIN );
	}
	return reasonSentence( reason );
}

function versionsDetail( { woocommerce, wordpress, php, plugin } ) {
	return `WooCommerce ${ woocommerce }, WordPress ${ wordpress }, PHP ${ php }, Royal Mail Rates ${ plugin }`;
}

/** How far setup is, and whether checkout is live. */
export function setupCaption( done, total, live ) {
	/* translators: 1: how many checks are done, 2: how many there are */
	const progress = sprintf( __( '%1$d of %2$d done.', DOMAIN ), done, total );
	return `${ progress } ${ live ? __( 'Royal Mail prices are at checkout.', DOMAIN ) : __( 'Checkout shows no Royal Mail prices until what needs you is done.', DOMAIN ) }`;
}
