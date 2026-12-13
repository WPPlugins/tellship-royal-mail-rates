import { Button } from '@wordpress/components';
import { useEffect, useRef, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { getPackaging, getSettings, getUnsizedFormat, testRates } from '../api';
import { productFill, noSizeNote } from '../find-product';
import { Card, CopyButton, Failure, NotShownLines, PackedInRows, Pill, RateLines } from '../parts';
import { nothingSentence, pillOf, reasonSentence, sentLine } from '../quote-wording';
import { stepsLine } from '../rate-log-wording';
import { cartFrom } from '../test-rates-form';
import { noSizeHint } from '../unsized-format';
import FindProduct from './FindProduct';

const DOMAIN = 'tellship-royal-mail-rates';

const EMPTY_FORM = { postcode: '', weight: '2.0', length: '', width: '', height: '', orderValue: '' };

/** The answer: what checkout would show, with the steps behind each price under its name, and what was sent. */
function Answer( { result, serviceNames } ) {
	const { quote, tookMs } = result;
	const pill = pillOf( quote, tookMs );
	const stepped = quote.rates.some( ( rate ) => stepsLine( rate.steps ) !== '' );
	return (
		<Card id="trm-answer-h" title={ __( 'Checkout would show', DOMAIN ) } aside={ <Pill tone={ pill.tone }>{ pill.text }</Pill> }>
			{ quote.reason && <p className="trm-reason">{ reasonSentence( quote.reason ) }</p> }
			{ quote.rates.length === 0 && <p className="trm-muted">{ nothingSentence() }</p> }
			<RateLines rates={ quote.rates } />
			{ quote.notShown.length > 0 && (
				<>
					<h3 className="trm-subhead">{ __( 'Not shown, and why', DOMAIN ) }</h3>
					<NotShownLines notShown={ quote.notShown } serviceNames={ serviceNames } withChange />
				</>
			) }
			<dl className="trm-kv">
				<dt>{ __( 'Sent', DOMAIN ) }</dt>
				<dd>{ sentLine( quote.fromPostcode, quote.cart ) }</dd>
				<PackedInRows packed={ quote.packed } />
				<dt>{ __( 'Quote reference', DOMAIN ) }</dt>
				<dd>
					{ quote.quoteRef ? (
						<>
							{ quote.quoteRef } <CopyButton className="trm-link" text={ quote.quoteRef } label={ __( 'Copy', DOMAIN ) } />
						</>
					) : (
						'—'
					) }
				</dd>
			</dl>
			{ stepped && <p className="trm-hint">{ __( 'Tracked prices include VAT. Other prices do not include VAT.', DOMAIN ) }</p> }
		</Card>
	);
}

export default function TestRates() {
	const [ form, setForm ] = useState( EMPTY_FORM );
	const [ format, setFormat ] = useState( null );
	// Whether a box is in use decides what the sentences about a missing size say; null until it is known.
	const [ boxInUse, setBoxInUse ] = useState( null );
	// The product the form was last filled from; it decides whether the sentence for a product with no size is shown.
	const [ chosen, setChosen ] = useState( null );
	const [ serviceNames, setServiceNames ] = useState( {} );
	const [ result, setResult ] = useState( null );
	const [ failure, setFailure ] = useState( null );
	const [ busy, setBusy ] = useState( false );
	// Set at once on a press, so that two presses in the same moment send one request.
	const pressed = useRef( false );
	const set = ( change ) => setForm( ( before ) => ( { ...before, ...change } ) );

	useEffect( () => {
		// Only for the hint under Size and the names of the services not shown; the form works without them.
		getUnsizedFormat().then( setFormat, () => {} );
		// A failed read leaves it unknown: no sentence about the size is better than one that may be false.
		getPackaging().then( ( answer ) => setBoxInUse( answer.boxes.some( ( box ) => box.enabled ) ), () => {} );
		getSettings().then( ( answer ) => {
			setServiceNames( Object.fromEntries( ( answer.options?.services ?? [] ).map( ( service ) => [ service.code, service.name ] ) ) );
		}, () => {} );
	}, [] );

	const submit = ( event ) => {
		event.preventDefault();
		if ( pressed.current ) {
			return;
		}
		const { cart, problems } = cartFrom( form );
		if ( problems ) {
			setFailure( { message: __( 'The cart could not be read', DOMAIN ), problems } );
			return;
		}
		pressed.current = true;
		setBusy( true );
		setFailure( null );
		const started = Date.now();
		testRates( cart )
			.then( ( quote ) => setResult( { quote, tookMs: Date.now() - started } ), setFailure )
			.finally( () => {
				pressed.current = false;
				setBusy( false );
			} );
	};

	const choose = ( product ) => {
		set( productFill( product ) );
		setChosen( product );
	};

	const hint = boxInUse === null ? null : noSizeHint( format, boxInUse );
	const noSize = boxInUse === null ? null : noSizeNote( chosen, form, format, boxInUse );
	return (
		<div className="trm-columns">
			<form className="trm-columns__side" onSubmit={ submit }>
				<Card id="trm-try-h" title={ __( 'Try a cart', DOMAIN ) }>
					<p className="trm-muted">{ __( 'Asks the rates service exactly as checkout does, with your saved settings.', DOMAIN ) }</p>
					<FindProduct onChoose={ choose } />
					<div className="trm-row">
						<div>
							<label className="trm-label" htmlFor="trm-test-postcode">
								{ __( 'Deliver to postcode', DOMAIN ) }
							</label>
							<input id="trm-test-postcode" className="trm-in trm-in--num" autoComplete="postal-code" value={ form.postcode } onChange={ ( event ) => set( { postcode: event.target.value } ) } /> <span className="trm-muted">{ __( 'United Kingdom', DOMAIN ) }</span>
						</div>
						<div>
							<label className="trm-label" htmlFor="trm-test-weight">
								{ __( 'Weight', DOMAIN ) }
							</label>
							<input id="trm-test-weight" className="trm-in trm-in--num" value={ form.weight } onChange={ ( event ) => set( { weight: event.target.value } ) } /> kg
						</div>
					</div>
					<fieldset className="trm-fieldset">
						<legend className="trm-label">
							{ __( 'Size in cm', DOMAIN ) } <span className="trm-muted">{ __( '(optional)', DOMAIN ) }</span>
						</legend>
						<input className="trm-in trm-in--num" aria-label={ __( 'Length in cm', DOMAIN ) } placeholder="L" value={ form.length } onChange={ ( event ) => set( { length: event.target.value } ) } />{ ' ' }
						<input className="trm-in trm-in--num" aria-label={ __( 'Width in cm', DOMAIN ) } placeholder="W" value={ form.width } onChange={ ( event ) => set( { width: event.target.value } ) } />{ ' ' }
						<input className="trm-in trm-in--num" aria-label={ __( 'Height in cm', DOMAIN ) } placeholder="H" value={ form.height } onChange={ ( event ) => set( { height: event.target.value } ) } />
					</fieldset>
					<div aria-live="polite">{ noSize && <p className="trm-hint">{ noSize }</p> }</div>
					{ hint && <p className="trm-hint">{ hint }</p> }
					<div>
						<label className="trm-label" htmlFor="trm-test-value">
							{ __( 'Order value', DOMAIN ) }
						</label>
						£ <input id="trm-test-value" className="trm-in trm-in--num" value={ form.orderValue } onChange={ ( event ) => set( { orderValue: event.target.value } ) } />
						<p className="trm-hint">{ __( 'Decides whether free shipping applies.', DOMAIN ) }</p>
					</div>
					<div className="trm-actions">
						<Button type="submit" variant="primary" isBusy={ busy } disabled={ busy }>
							{ __( 'Get rates', DOMAIN ) }
						</Button>
						<span className="trm-muted">{ __( 'Saved in the rate log as a test.', DOMAIN ) }</span>
					</div>
				</Card>
			</form>
			<div className="trm-columns__main" aria-live="polite">
				<Failure failure={ failure } />
				{ result && <Answer result={ result } serviceNames={ serviceNames } /> }
			</div>
		</div>
	);
}
