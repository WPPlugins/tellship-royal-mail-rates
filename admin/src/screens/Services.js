import { Button, Notice } from '@wordpress/components';
import { useCallback, useEffect, useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';
import { getSettings, saveSettings } from '../api';
import { pounds } from '../format';
import { formFromSettings, settingsFromForm } from '../settings-form';
import { Card, Failure, Loading } from '../parts';
import AtCheckout from './AtCheckout';

const DOMAIN = 'tellship-royal-mail-rates';

export default function Services() {
	const [ answer, setAnswer ] = useState( null );
	const [ form, setForm ] = useState( null );
	const [ failure, setFailure ] = useState( null );
	const [ saving, setSaving ] = useState( false );
	const [ savedAt, setSavedAt ] = useState( null );

	const take = useCallback( ( loaded ) => {
		setAnswer( loaded );
		setForm( formFromSettings( loaded.settings ) );
	}, [] );
	useEffect( () => {
		getSettings().then( take, setFailure );
	}, [ take ] );

	if ( ! form ) {
		return failure ? <Failure failure={ failure } /> : <Loading />;
	}
	const { options } = answer;
	const names = Object.fromEntries( options.services.map( ( service ) => [ service.code, service.name ] ) );
	const limits = Object.fromEntries( options.services.map( ( service ) => [ service.code, service.maxWeightKg ] ) );
	const set = ( change ) => setForm( ( before ) => ( { ...before, ...change } ) );
	const setService = ( code, change ) => setForm( ( before ) => ( { ...before, services: before.services.map( ( service ) => ( service.code === code ? { ...service, ...change } : service ) ) } ) );
	// The table lists the services in the order the options give them, whatever order the settings hold them in.
	const rows = options.services.map( ( option ) => form.services.find( ( service ) => service.code === option.code ) ).filter( Boolean );

	const save = async () => {
		const result = settingsFromForm( form, answer.settings, names );
		if ( result.problems ) {
			setFailure( { message: __( 'The settings were not saved', DOMAIN ), problems: result.problems } );
			return;
		}
		setSaving( true );
		setFailure( null );
		try {
			take( await saveSettings( result.settings ) );
			setSavedAt( Date.now() );
		} catch ( problem ) {
			setFailure( problem );
		} finally {
			setSaving( false );
		}
	};

	return (
		<div className="trm-columns">
			<div className="trm-columns__main">
				<Card id="trm-services-h" title={ __( 'Services', DOMAIN ) }>
					<p className="trm-muted">{ __( 'Switch a service off, rename it for your shoppers, or nudge its price.', DOMAIN ) }</p>
					<div className="trm-scroll">
						<table className="trm-table trm-table--services">
							<thead>
								<tr>
									<th scope="col">{ __( 'Offer', DOMAIN ) }</th>
									<th scope="col">{ __( 'Royal Mail service', DOMAIN ) }</th>
									<th scope="col">{ __( 'Name at checkout', DOMAIN ) }</th>
									<th scope="col">{ __( 'Price adjustment', DOMAIN ) }</th>
								</tr>
							</thead>
							<tbody>
								{ rows.map( ( service ) => {
									const name = names[ service.code ];
									return (
										<tr key={ service.code }>
											<td>
												{ /* translators: %s: a Royal Mail service */ }
												<input type="checkbox" checked={ service.enabled } aria-label={ sprintf( __( 'Offer %s', DOMAIN ), name ) } onChange={ ( event ) => setService( service.code, { enabled: event.target.checked } ) } />
											</td>
											<td>
												<div className="trm-name">{ name }</div>
												{ /* translators: %d: a weight in kg */ }
												<div className="trm-small trm-muted">{ sprintf( __( 'up to %d kg', DOMAIN ), limits[ service.code ] ) }</div>
											</td>
											<td>
												{ /* translators: %s: a Royal Mail service */ }
												<input className="trm-in trm-in--name" value={ service.label } aria-label={ sprintf( __( 'Name at checkout for %s', DOMAIN ), name ) } onChange={ ( event ) => setService( service.code, { label: event.target.value } ) } />
											</td>
											<td className="trm-nowrap">
												{ /* translators: %s: a Royal Mail service */ }
												<input className="trm-in trm-in--num" value={ service.adjustment } aria-label={ sprintf( __( 'Price adjustment for %s', DOMAIN ), name ) } onChange={ ( event ) => setService( service.code, { adjustment: event.target.value } ) } /> %
											</td>
										</tr>
									);
								} ) }
							</tbody>
						</table>
					</div>
				</Card>
				<Card id="trm-shoppers-h" title={ __( 'What shoppers see', DOMAIN ) }>
					<div className="trm-row">
						<fieldset className="trm-fieldset">
							<legend className="trm-label">{ __( 'Rates shown', DOMAIN ) }</legend>
							{ options.ratesShown.map( ( option ) => (
								<label className="trm-check" key={ option.value }>
									<input type="radio" name="trm-rates-shown" checked={ form.ratesShown === option.value } onChange={ () => set( { ratesShown: option.value } ) } /> { option.label }
								</label>
							) ) }
						</fieldset>
						<div>
							<label className="trm-label" htmlFor="trm-rounding">
								{ __( 'Round prices', DOMAIN ) }
							</label>
							<select id="trm-rounding" className="trm-in" value={ form.rounding } onChange={ ( event ) => set( { rounding: event.target.value } ) }>
								{ options.rounding.map( ( option ) => (
									<option key={ option.value } value={ option.value }>
										{ option.label }
									</option>
								) ) }
							</select>
							<p className="trm-hint">{ __( 'Applied last, after the adjustment.', DOMAIN ) }</p>
						</div>
					</div>
					{ /* D8: the accountant has still to confirm this rule. Worded as the Australia Post and PostNord plugins word theirs. */ }
					<p className="trm-hint">{ __( 'Royal Mail’s prices for Tracked 48, Tracked 24 and their Signature versions include VAT. Where your store taxes shipping, that VAT is shown as part of the price, not added on top. The other services’ prices have no VAT, so your store’s shipping tax is added on top. Your flat rate is what the shopper pays, VAT included.', DOMAIN ) }</p>
				</Card>
				<Card id="trm-free-h" title={ __( 'Free shipping', DOMAIN ) }>
					<label className="trm-check">
						<input type="checkbox" checked={ form.freeShippingOn } onChange={ ( event ) => set( { freeShippingOn: event.target.checked } ) } /> { __( 'Ship free when the order is at least', DOMAIN ) }
					</label>{ ' ' }
					£ <input className="trm-in trm-in--num" value={ form.freeShippingFrom } aria-label={ __( 'Free shipping threshold', DOMAIN ) } disabled={ ! form.freeShippingOn } onChange={ ( event ) => set( { freeShippingFrom: event.target.value } ) } />
					<div>
						<label className="trm-label" htmlFor="trm-free-label">
							{ __( 'Name at checkout', DOMAIN ) }
						</label>
						<input id="trm-free-label" className="trm-in" value={ form.freeShippingLabel } disabled={ ! form.freeShippingOn } onChange={ ( event ) => set( { freeShippingLabel: event.target.value } ) } />
					</div>
				</Card>
				<Card id="trm-fallback-h" title={ __( 'When Royal Mail can’t price a cart', DOMAIN ) }>
					<p className="trm-muted">{ __( 'Over 20 kg, too big to go as one parcel (over 61 x 46 x 46 cm), an address Royal Mail’s online prices do not cover, or the rates service is slow.', DOMAIN ) }</p>
					<label className="trm-check">
						<input type="radio" name="trm-fallback" checked={ form.fallbackOn } onChange={ () => set( { fallbackOn: true } ) } /> { __( 'Offer a flat rate of', DOMAIN ) }
					</label>{ ' ' }
					£ <input className="trm-in trm-in--num" value={ form.fallbackPrice } aria-label={ __( 'Fallback price in pounds', DOMAIN ) } disabled={ ! form.fallbackOn } onChange={ ( event ) => set( { fallbackPrice: event.target.value } ) } />, { __( 'called', DOMAIN ) }{ ' ' }
					<input className="trm-in" value={ form.fallbackLabel } aria-label={ __( 'Fallback name', DOMAIN ) } disabled={ ! form.fallbackOn } onChange={ ( event ) => set( { fallbackLabel: event.target.value } ) } />
					<div>
						<label className="trm-check">
							<input type="radio" name="trm-fallback" checked={ ! form.fallbackOn } onChange={ () => set( { fallbackOn: false } ) } /> { __( 'Offer nothing from Royal Mail Rates', DOMAIN ) }
						</label>
					</div>
				</Card>
				<Card id="trm-from-h" title={ __( 'Ship from', DOMAIN ) }>
					<label className="trm-label" htmlFor="trm-ship-from">
						{ __( 'Postcode', DOMAIN ) }
					</label>
					<input id="trm-ship-from" className="trm-in trm-in--num" autoComplete="postal-code" value={ form.shipFromPostcode } onChange={ ( event ) => set( { shipFromPostcode: event.target.value } ) } /> { __( 'United Kingdom', DOMAIN ) }
					<p className="trm-hint">{ __( 'Filled from your store address. Royal Mail’s online prices are for post sent within the UK, so there is no country to choose.', DOMAIN ) }</p>
				</Card>
				<Failure failure={ failure } />
				{ savedAt && ! failure && (
					<Notice status="success" isDismissible={ false }>
						{ __( 'Saved.', DOMAIN ) }
					</Notice>
				) }
				<div className="trm-actions">
					<Button variant="primary" isBusy={ saving } disabled={ saving } onClick={ save }>
						{ __( 'Save changes', DOMAIN ) }
					</Button>
					<span className="trm-muted">{ __( 'Applies from the next checkout. Nothing to publish.', DOMAIN ) }</span>
				</div>
			</div>
			<div className="trm-columns__side">
				<AtCheckout shipFrom={ answer.settings.shipFromPostcode } savedAt={ savedAt } />
			</div>
		</div>
	);
}
