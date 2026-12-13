import { useEffect, useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';
import { testRates } from '../api';
import { Loading, RateLines } from '../parts';

const DOMAIN = 'tellship-royal-mail-rates';

/** The sample parcel's weight, in kg. */
const SAMPLE_KG = 2;

/**
 * What checkout shows for 2 kg sent to the store's own postcode, with the settings as saved: one test quote, asked for when the screen
 * opens and again after each save. It is the Test rates route, so the quote is written to the rate log as a test. No sides are sent: the
 * route gives the parcel those of the saved format for a product with no size, as checkout does. A quote with no rate, or one that
 * could not be asked for, leaves the list empty, as PostNord's does.
 *
 * @param {Object}      props
 * @param {string|null} props.shipFrom The saved ship-from postcode; null when there is none.
 * @param {number|null} props.savedAt  When the settings were last saved; a new value asks again.
 */
export default function AtCheckout( { shipFrom, savedAt } ) {
	const [ quote, setQuote ] = useState( null );
	useEffect( () => {
		setQuote( null );
		if ( ! shipFrom ) {
			return undefined;
		}
		// An answer that comes after a newer ask was made is dropped.
		let current = true;
		testRates( { destinationPostcode: shipFrom, weightKg: SAMPLE_KG } ).then(
			( answer ) => current && setQuote( answer ),
			() => current && setQuote( { rates: [] } )
		);
		return () => {
			current = false;
		};
	}, [ shipFrom, savedAt ] );
	return (
		<aside className="trm-card trm-card--dark" aria-labelledby="trm-at-checkout-h">
			<h2 id="trm-at-checkout-h">{ __( 'At checkout', DOMAIN ) }</h2>
			{ shipFrom ? (
				<>
					{ /* translators: %s: a postcode */ }
					<p>{ sprintf( __( '2 kg from %1$s to %1$s, with your saved settings.', DOMAIN ), shipFrom ) }</p>
					<div className="trm-card__inset">
						{ ! quote && <Loading /> }
						{ quote && <RateLines rates={ quote.rates } /> }
					</div>
					<p className="trm-small">{ __( 'Tracked prices include VAT; the others do not. Calculated from Royal Mail’s published price lists.', DOMAIN ) }</p>
				</>
			) : (
				<p>{ __( 'Save a ship-from postcode to see your checkout prices here.', DOMAIN ) }</p>
			) }
		</aside>
	);
}
