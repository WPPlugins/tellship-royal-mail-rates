import { Button, Notice } from '@wordpress/components';
import { useEffect, useRef } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';
import { config } from '../api';
import { Card } from '../parts';

const DOMAIN = 'tellship-royal-mail-rates';

/** The one card of a store that is not connected: what is sent, and when, and the one button. Nothing is requested from the service until it is pressed. */
export default function ConnectCard( { phase, onConnect } ) {
	const { serviceHost, userAgent, termsUrl, privacyUrl, storePostcode } = config();
	const connecting = phase === 'connecting';
	const alertRef = useRef( null );
	const failed = phase === 'failed';
	useEffect( () => {
		if ( failed ) {
			alertRef.current?.focus();
		}
	}, [ failed ] );
	return (
		<Card id="trm-connect-h" title={ __( 'Connect this store to TellShip', DOMAIN ) }>
			<p>{ __( 'Royal Mail’s prices are worked out by the TellShip rates service, not inside your store. Nothing has been sent to it yet, and nothing is sent until you press “Connect to TellShip”.', DOMAIN ) }</p>
			<h3>{ __( 'Sent when you connect', DOMAIN ) }</h3>
			<ul className="trm-lists">
				<li>{ __( 'A request for a store ID and a key for this store. It carries no settings, products or customers.', DOMAIN ) }</li>
				<li>{ __( 'A read of this store’s settings from the service.', DOMAIN ) }</li>
				<li>
					{ storePostcode
						? /* translators: %s: the store's postcode */
						  sprintf( __( 'Your store’s postcode (%s), saved as your ship-from postcode, so that prices can be worked out at once. This is done only if the service holds no ship-from postcode yet and your store’s address has a UK postcode. You can change it on Services & pricing.', DOMAIN ), storePostcode )
						: __( 'No postcode will be sent: your store’s address has no UK postcode. You can type your ship-from postcode on Services & pricing.', DOMAIN ) }
				</li>
				<li>{ /* translators: %s: the plugin's user agent, such as TellShipRoyalMailRates/0.1.0 */ sprintf( __( 'The plugin’s name and version, as the request’s user agent: %s.', DOMAIN ), userAgent ) }</li>
				<li>{ __( 'Your server’s IP address, which any web request shows to the service it calls.', DOMAIN ) }</li>
				<li>{ __( 'Not sent: your site’s address and your WordPress version.', DOMAIN ) }</li>
			</ul>
			<h3>{ __( 'Sent after that', DOMAIN ) }</h3>
			<ul className="trm-lists">
				<li>{ __( 'The settings you save on these screens: the services you offer, their names and your price adjustments, and your ship-from postcode if you change it.', DOMAIN ) }</li>
				<li>{ __( 'For each cart at checkout: the delivery postcode, the cart’s weight and size, and the order value.', DOMAIN ) }</li>
				<li>{ __( 'If you set up boxes: your packaging settings, and each product’s id, SKU, name, quantity, weight and size.', DOMAIN ) }</li>
			</ul>
			<h3>{ __( 'Never sent', DOMAIN ) }</h3>
			<ul className="trm-lists">
				<li>{ __( 'Shopper names, emails, phone numbers, street addresses or payment details.', DOMAIN ) }</li>
			</ul>
			{ /* translators: %s: the service's host name */ }
			<p>{ sprintf( __( 'It goes to %s, run by TellShip.', DOMAIN ), serviceHost ) }</p>
			<p className="trm-address">
				<a href={ termsUrl }>{ __( 'Terms of service', DOMAIN ) }</a> { termsUrl }
			</p>
			<p className="trm-address">
				<a href={ privacyUrl }>{ __( 'Privacy policy', DOMAIN ) }</a> { privacyUrl }
			</p>
			{ failed && (
				<div className="trm-alert-focus" tabIndex={ -1 } ref={ alertRef }>
					<Notice status="error" isDismissible={ false }>
						{ __( 'The store was not connected. The TellShip service did not answer. Nothing was saved, and your checkout is unchanged. Try again in a minute.', DOMAIN ) }
					</Notice>
				</div>
			) }
			<div className="trm-actions">
				<Button variant="primary" isBusy={ connecting } disabled={ connecting } onClick={ onConnect }>
					{ connecting ? __( 'Connecting…', DOMAIN ) : __( 'Connect to TellShip', DOMAIN ) }
				</Button>
				{ connecting ? (
					<span className="trm-muted" role="status">
						{ __( 'Asking TellShip for a store ID.', DOMAIN ) }
					</span>
				) : (
					<span className="trm-muted">{ __( 'Until then, your checkout shows no Royal Mail rates.', DOMAIN ) }</span>
				) }
			</div>
		</Card>
	);
}
