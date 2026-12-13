import { Button } from '@wordpress/components';
import { useRef, useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';
import { findProducts } from '../api';
import { productSummary } from '../find-product';
import { Failure } from '../parts';

const DOMAIN = 'tellship-royal-mail-rates';

/** Finds a product by name or SKU on the site; choosing one hands it to onChoose, which fills the form. Nothing is sent to TellShip. */
export default function FindProduct( { onChoose } ) {
	const [ search, setSearch ] = useState( '' );
	const [ found, setFound ] = useState( null );
	const [ chosen, setChosen ] = useState( null );
	const [ failure, setFailure ] = useState( null );
	const [ busy, setBusy ] = useState( false );
	// Set at once on a press, so that two presses in the same moment ask once.
	const pressed = useRef( false );
	const find = () => {
		if ( pressed.current || search.trim() === '' ) {
			return;
		}
		pressed.current = true;
		setBusy( true );
		setFailure( null );
		setChosen( null );
		findProducts( search.trim() )
			.then( ( answer ) => setFound( answer.products ), setFailure )
			.finally( () => {
				pressed.current = false;
				setBusy( false );
			} );
	};
	const choose = ( product ) => {
		onChoose( product );
		setChosen( product );
		setFound( null );
	};
	// Enter in this box finds; it must not send the cart form the box sits in.
	const findOnEnter = ( event ) => {
		if ( event.key === 'Enter' ) {
			event.preventDefault();
			find();
		}
	};
	return (
		<div>
			<label className="trm-label" htmlFor="trm-test-find">
				{ __( 'Find a product', DOMAIN ) }
			</label>
			<div className="trm-find">
				<input id="trm-test-find" className="trm-in trm-find__box" placeholder={ __( 'Name or SKU', DOMAIN ) } value={ search } onChange={ ( event ) => setSearch( event.target.value ) } onKeyDown={ findOnEnter } />
				<Button variant="secondary" isBusy={ busy } disabled={ busy } onClick={ find }>
					{ __( 'Find', DOMAIN ) }
				</Button>
			</div>
			<p className="trm-hint">{ __( 'Fills the weight and size below. Optional.', DOMAIN ) }</p>
			<Failure failure={ failure } />
			<div aria-live="polite">
				{ found && found.length === 0 && <p className="trm-muted">{ __( 'No product that ships matches.', DOMAIN ) }</p> }
				{ found && found.length > 0 && (
					<ul className="trm-found" aria-label={ __( 'Products found', DOMAIN ) }>
						{ found.map( ( product ) => (
							<li key={ product.id }>
								<button type="button" className="trm-link" onClick={ () => choose( product ) }>
									{ productSummary( product ) }
								</button>
							</li>
						) ) }
					</ul>
				) }
				{ chosen && (
					<p className="trm-muted">
						{ /* translators: %s: a product's name */ }
						{ sprintf( __( 'Filled from %s.', DOMAIN ), chosen.name ) }
					</p>
				) }
			</div>
		</div>
	);
}
