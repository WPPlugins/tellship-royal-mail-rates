import { Notice, Spinner } from '@wordpress/components';
import { useCallback, useEffect, useRef, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { pounds } from './format';
import { packedLines } from './packaging-form';
import { groupNotShown } from './quote-wording';
import { stepsLine } from './rate-log-wording';

const DOMAIN = 'tellship-royal-mail-rates';

/** Loads once on mount and again on reload(). An answer that comes after a newer request was made is dropped. */
export function useLoaded( load ) {
	const [ state, setState ] = useState( { loading: true, data: null, failure: null } );
	const latest = useRef( 0 );
	const reload = useCallback( () => {
		const mine = ++latest.current;
		setState( ( before ) => ( { ...before, loading: true, failure: null } ) );
		return load().then(
			( data ) => mine === latest.current && setState( { loading: false, data, failure: null } ),
			( failure ) => mine === latest.current && setState( ( before ) => ( { loading: false, data: before.data, failure } ) )
		);
	}, [ load ] );
	useEffect( () => {
		reload();
	}, [ reload ] );
	// The answer of a save or a removal replaces what was loaded, and an older load still on its way is dropped.
	const setData = useCallback( ( data ) => {
		latest.current++;
		setState( { loading: false, data, failure: null } );
	}, [] );
	return { ...state, reload, setData };
}

export function Pill( { tone, children } ) {
	return <span className={ `trm-pill trm-pill--${ tone }` }>{ children }</span>;
}

export function Card( { title, children, aside, id, wide = false } ) {
	return (
		<section className={ wide ? 'trm-card trm-card--wide' : 'trm-card' } aria-labelledby={ id }>
			<div className="trm-card__head">
				<h2 id={ id }>{ title }</h2>
				{ aside }
			</div>
			{ children }
		</section>
	);
}

/** A failure of one of the plugin's routes, with the list of problems when the route gave one. */
export function Failure( { failure } ) {
	if ( ! failure ) {
		return null;
	}
	return (
		<Notice status="error" isDismissible={ false }>
			<p>{ failure.message }</p>
			{ failure.problems.length > 0 && (
				<ul>
					{ failure.problems.map( ( problem ) => (
						<li key={ problem }>{ problem }</li>
					) ) }
				</ul>
			) }
		</Notice>
	);
}

/** WordPress's spinner and the words beside it, as PostNord's screens show a load. */
export function Loading() {
	return (
		<p className="trm-loading">
			<Spinner /> { __( 'Loading…', DOMAIN ) }
		</p>
	);
}

/** Puts text on the clipboard: the clipboard API where the page may use it, a hidden text box and the old copy command where not. */
function copyText( text ) {
	if ( navigator.clipboard?.writeText ) {
		return navigator.clipboard.writeText( text );
	}
	const box = document.createElement( 'textarea' );
	box.value = text;
	box.setAttribute( 'readonly', '' );
	box.style.position = 'fixed';
	box.style.opacity = '0';
	document.body.appendChild( box );
	box.select();
	const copied = document.execCommand( 'copy' );
	document.body.removeChild( box );
	return copied ? Promise.resolve() : Promise.reject( new Error( 'copy refused' ) );
}

/** Copies text when pressed and says so. */
export function CopyButton( { text, label, className } ) {
	const [ copied, setCopied ] = useState( false );
	useEffect( () => setCopied( false ), [ text ] );
	return (
		<button type="button" className={ className } onClick={ () => copyText( text ).then( () => setCopied( true ), () => setCopied( false ) ) }>
			{ copied ? __( 'Copied', DOMAIN ) : label }
		</button>
	);
}

/** The rates a shopper sees, as PostNord shows them: a bold name with the one-line steps behind its price under it, and the price, bold, at the right. */
export function RateLines( { rates } ) {
	return rates.map( ( rate ) => {
		const steps = stepsLine( rate.steps );
		return (
			<div className="trm-rate" key={ rate.id }>
				<div className="trm-rate__text">
					<div className="trm-rate__name">
						{ rate.label }
						{ rate.id === 'FALLBACK' && <span className="trm-muted"> · { __( 'your flat rate', DOMAIN ) }</span> }
					</div>
					{ steps && <div className="trm-steps">{ steps }</div> }
				</div>
				<div className="trm-rate__price">{ pounds( rate.priceOre ) }</div>
			</div>
		);
	} );
}

/**
 * The services not shown and why, one line per reason: the names in bold, the sentence under them. With withChange, a reason the merchant
 * can undo in Services (changedInServices) gets a "Change" link to that tab, as on PostNord's Test rates.
 */
export function NotShownLines( { notShown, serviceNames = {}, withChange = false } ) {
	return groupNotShown( notShown, serviceNames ).map( ( line ) => (
		<div className="trm-not-shown" key={ line.key }>
			<div>
				<div className="trm-rate__name">{ line.names }</div>
				<div className="trm-muted">{ line.sentence }</div>
			</div>
			{ withChange && line.changedInServices && (
				<a className="trm-link" href="#/services">
					{ __( 'Change', DOMAIN ) }
				</a>
			) }
		</div>
	) );
}

/**
 * The "Packed in" row of a list of facts (a dt and a dd), or nothing when the cart was packed in nothing: a store with no box in use, or
 * a row written before the parcels were kept. Identical parcels are counted together. Test rates and the Rate log's Details both use it.
 */
export function PackedInRows( { packed } ) {
	const lines = packedLines( packed ?? [] );
	if ( lines.length === 0 ) {
		return null;
	}
	return (
		<>
			<dt>{ __( 'Packed in', DOMAIN ) }</dt>
			<dd>
				{ lines.map( ( line, at ) => (
					<div key={ at }>
						<strong>{ line.title }</strong>
						<div className="trm-muted">{ line.detail }</div>
					</div>
				) ) }
			</dd>
		</>
	);
}
