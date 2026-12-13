import { __, _n, sprintf } from '@wordpress/i18n';
import { sidesText } from './format';

const DOMAIN = 'tellship-royal-mail-rates';

/** "LS1 4AP → M1 1AE · 1.2 kg · 30 x 20 x 10 cm · 1 parcel · GBP": what was sent. Every cart is one parcel within the United Kingdom. */
export function sentLine( fromPostcode, cart ) {
	const to = fromPostcode ? `${ fromPostcode } → ${ cart.destinationPostcode }` : cart.destinationPostcode;
	// No sides when a box is in use and none were typed: the gateway then puts the cart in a box by its weight.
	return [ to, `${ cart.weightKg } kg`, cart.dimensionsCm ? sidesText( cart.dimensionsCm ) : null, __( '1 parcel', DOMAIN ), 'GBP' ].filter( Boolean ).join( ' · ' );
}

/** The pill on the card: how many rates and how long, or that the flat rate or nothing is what checkout shows. */
export function pillOf( quote, tookMs ) {
	if ( quote.outcome === 'FALLBACK' ) {
		return { tone: 'warn', text: __( 'Fallback shown', DOMAIN ) };
	}
	if ( quote.outcome === 'NONE' ) {
		return { tone: 'bad', text: __( 'No rate', DOMAIN ) };
	}
	const count = quote.rates.length;
	/* translators: 1: how many rates, 2: milliseconds */
	return { tone: 'ok', text: sprintf( _n( '%1$d rate · %2$d ms', '%1$d rates · %2$d ms', count, DOMAIN ), count, tookMs ) };
}

/**
 * Why there are no Royal Mail prices, for a merchant: one fixed sentence per code, the same on Test rates, in the Rate log and on
 * Overview. A code this version does not know is shown as it is.
 *
 * @param {string} reason The reason's code.
 * @return {string} The sentence.
 */
export function reasonSentence( reason ) {
	const sentences = {
		NO_SERVICE_QUOTED: __( 'Royal Mail has no service for this parcel and postcode.', DOMAIN ),
		LANE_NOT_PRICED: __( 'Royal Mail Rates does not price this route yet.', DOMAIN ),
		GATEWAY_UNREACHABLE: __( 'The TellShip rates service could not be reached.', DOMAIN ),
		UPSTREAM_TIMEOUT: __( 'The rates service was too slow to answer.', DOMAIN ),
		UPSTREAM_UNAVAILABLE: __( 'The rates service was not available.', DOMAIN ),
		UPSTREAM_ERROR: __( 'The rates service failed.', DOMAIN ),
		UPSTREAM_MISCONFIGURED: __( 'No Royal Mail price list is in effect.', DOMAIN ),
		QUOTA_EXCEEDED: __( 'The quote limit for this period was reached.', DOMAIN ),
		SHIP_FROM_NOT_SET: __( 'The store has no ship-from postcode.', DOMAIN ),
		CURRENCY_MISMATCH: __( 'The store’s currency is not the one Royal Mail’s prices for its country are in, so Royal Mail was not asked.', DOMAIN ),
		MALFORMED_ANSWER: __( 'The rates service answered something this plugin version cannot read.', DOMAIN ),
	};
	return sentences[ reason ] ?? reason;
}

/** What checkout shows when there is no flat rate either. */
export function nothingSentence() {
	return __( 'Nothing from Royal Mail Rates.', DOMAIN );
}

/** The reasons a merchant can undo on the Services screen: the service switched off, and the setting that shows only the cheapest rate. */
const CHANGED_IN_SERVICES = [ 'DISABLED_BY_MERCHANT', 'NOT_THE_CHEAPEST' ];

/**
 * Why a service was not shown. The gateway's own sentence is used unless the plugin has a fixed one.
 *
 * @param {{code: string, message: string}} entry One of the answer's notShown entries.
 * @return {string} The sentence.
 */
export function notShownSentence( entry ) {
	const sentences = {
		DISABLED_BY_MERCHANT: __( 'You switched this service off in Services.', DOMAIN ),
		NOT_THE_CHEAPEST: __( 'Only the cheapest rate is shown.', DOMAIN ),
		DOMESTIC_WEIGHT_LIMIT: __( 'The parcel is too heavy for this service.', DOMAIN ),
	};
	return sentences[ entry.code ] ?? entry.message;
}

/**
 * The services not shown as lines: those left out for the same reason share one, in the order the reasons first came.
 * changedInServices marks a reason the merchant can undo on the Services screen, as PostNord's does.
 *
 * @param {{id: string, code: string, message: string}[]} notShown     The answer's notShown entries.
 * @param {Object<string, string>}                        serviceNames The name the Services screen gives each service code.
 * @return {{key: string, names: string, sentence: string, changedInServices: boolean}[]} The lines.
 */
export function groupNotShown( notShown, serviceNames = {} ) {
	const lines = new Map();
	for ( const entry of notShown ) {
		const sentence = notShownSentence( entry );
		const key = `${ entry.code } ${ sentence }`;
		const line = lines.get( key ) ?? { key, names: [], sentence, changedInServices: CHANGED_IN_SERVICES.includes( entry.code ) };
		line.names.push( serviceNames[ entry.id ] ?? entry.id );
		lines.set( key, line );
	}
	return [ ...lines.values() ].map( ( line ) => ( { ...line, names: line.names.join( ', ' ) } ) );
}
