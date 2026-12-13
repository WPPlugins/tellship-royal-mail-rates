import { Button, Notice } from '@wordpress/components';
import { useCallback, useEffect, useRef, useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';
import { config, getLogLines, getLogging, getSupportFile, runHealthCheck, saveLogging } from '../api';
import { everythingHint, healthState, logLineText } from '../diagnostics-wording';
import { Card, Failure, Loading, Pill, useLoaded } from '../parts';
import { timeOf } from '../rate-log-wording';
import { checkWording } from '../setup-wording';

const DOMAIN = 'tellship-royal-mail-rates';

/** The log's source in WooCommerce's log (Plugin::LOG_SOURCE). */
const LOG_SOURCE = 'royal-mail-rates';

/** The file's name, so support can tell it from the other plugins' files. */
const FILE_NAME = 'royal-mail-rates-diagnostics.json';

/** Runs one asynchronous action at a time: a press while one is on its way does nothing. onDone is called when one has succeeded. */
function useOneAtATime( action, onDone ) {
	const [ state, setState ] = useState( { busy: false, data: null, failure: null } );
	// Set at once on a press, so two presses in the same moment send one request; state alone updates a render later.
	const busy = useRef( false );
	const run = () => {
		if ( busy.current ) {
			return;
		}
		busy.current = true;
		setState( ( before ) => ( { ...before, busy: true, failure: null } ) );
		action().then(
			( data ) => {
				setState( { busy: false, data, failure: null } );
				onDone?.();
			},
			( failure ) => setState( ( before ) => ( { ...before, busy: false, failure } ) )
		).finally( () => {
			busy.current = false;
		} );
	};
	return { ...state, run };
}

/** One check: what it is called, what it found and its state. */
function CheckRow( { check } ) {
	const { title, detail } = checkWording( check );
	const { tone, label } = healthState( check.status );
	return (
		<li>
			<div>
				<span className="trm-name">{ title }</span> <span className="trm-muted">{ detail }</span>
			</div>
			<Pill tone={ tone }>{ label }</Pill>
		</li>
	);
}

/** The health check. It runs when the tab opens and again when the shop's owner asks; each run sends one test quote. */
function HealthCheck( { onTested } ) {
	const { busy, data, failure, run } = useOneAtATime( runHealthCheck, onTested );
	useEffect( run, [] ); // eslint-disable-line react-hooks/exhaustive-deps
	return (
		<Card
			id="trm-health-h"
			title={ __( 'Health check', DOMAIN ) }
			aside={
				<Button variant="secondary" isBusy={ busy } disabled={ busy } onClick={ run }>
					{ __( 'Run again', DOMAIN ) }
				</Button>
			}
		>
			<p className="trm-muted">
				{ data &&
					/* translators: %s: a time */
					`${ sprintf( __( 'Last run %s.', DOMAIN ), timeOf( data.ranAt ) ) } ` }
				{ __( 'Makes one test request; nothing is charged to a shopper.', DOMAIN ) }
			</p>
			<Failure failure={ failure } />
			{ busy && ! data && <Loading /> }
			{ data && (
				<ul className="trm-checks">
					{ data.checks.map( ( check ) => (
						<CheckRow key={ check.id } check={ check } />
					) ) }
				</ul>
			) }
		</Card>
	);
}

/** Hands the browser a file to save. */
function download( file ) {
	const url = URL.createObjectURL( new Blob( [ JSON.stringify( file, null, 2 ) ], { type: 'application/json' } ) );
	const link = document.createElement( 'a' );
	link.href = url;
	link.download = FILE_NAME;
	link.click();
	URL.revokeObjectURL( url );
}

/** The file for support: made fresh on each press, with one test quote of its own. */
function SupportFile( { onTested } ) {
	const { busy, failure, run } = useOneAtATime( () => getSupportFile().then( ( file ) => ( download( file ), file ) ), onTested );
	return (
		<Card id="trm-support-h" title={ __( 'Send to support', DOMAIN ) }>
			<p className="trm-muted">{ __( 'One file with your settings, the health check, versions, the last 50 quotes and the recent log lines.', DOMAIN ) }</p>
			<Failure failure={ failure } />
			<Button variant="secondary" isBusy={ busy } disabled={ busy } onClick={ run }>
				{ __( 'Download diagnostics', DOMAIN ) }
			</Button>
		</Card>
	);
}

/** The settings as the form holds them: the days as typed. */
const formOf = ( logging ) => ( { level: logging.level, keepDays: String( logging.keepDays ), everythingUntil: logging.everythingUntil } );

/** Whole days as a number; anything else as it was typed, for the route to refuse. */
const daysOf = ( typed ) => ( /^\d+$/.test( typed.trim() ) ? Number( typed.trim() ) : typed );

/** How much the plugin records and for how long the rate log is kept. Both are this site's own. */
function Logging() {
	const [ form, setForm ] = useState( null );
	const [ failure, setFailure ] = useState( null );
	const [ saved, setSaved ] = useState( false );
	const [ saving, setSaving ] = useState( false );
	useEffect( () => {
		getLogging().then( ( logging ) => setForm( formOf( logging ) ), setFailure );
	}, [] );
	const change = ( changes ) => {
		setSaved( false );
		setForm( { ...form, ...changes } );
	};
	const save = () => {
		if ( saving ) {
			return;
		}
		setSaving( true );
		setSaved( false );
		setFailure( null );
		saveLogging( { level: form.level, keepDays: daysOf( form.keepDays ) } )
			.then( ( logging ) => {
				setForm( formOf( logging ) );
				setSaved( true );
			}, setFailure )
			.finally( () => setSaving( false ) );
	};
	return (
		<Card id="trm-logging-h" title={ __( 'Logging', DOMAIN ) }>
			{ ! form && ( failure ? <Failure failure={ failure } /> : <Loading /> ) }
			{ form && (
				<>
					<label className="trm-label" htmlFor="trm-log-level">
						{ __( 'How much to record', DOMAIN ) }
					</label>
					<select id="trm-log-level" className="trm-in trm-in--wide" value={ form.level } onChange={ ( event ) => change( { level: event.target.value } ) }>
						<option value="problems">{ __( 'Problems and fallbacks', DOMAIN ) }</option>
						<option value="errors">{ __( 'Errors only', DOMAIN ) }</option>
						<option value="everything">{ __( 'Everything, for debugging', DOMAIN ) }</option>
					</select>
					<p className="trm-hint">{ everythingHint( form.everythingUntil ) }</p>
					<label className="trm-label" htmlFor="trm-keep-days">
						{ __( 'Keep the rate log for', DOMAIN ) }
					</label>
					<input id="trm-keep-days" className="trm-in trm-in--num" inputMode="numeric" value={ form.keepDays } onChange={ ( event ) => change( { keepDays: event.target.value } ) } /> { __( 'days', DOMAIN ) }
					<p className="trm-hint">{ __( 'Logs hold postcodes, weights and prices. Never names, emails or street addresses.', DOMAIN ) }</p>
					<Failure failure={ failure } />
					{ saved && (
						<Notice status="success" isDismissible={ false }>
							{ __( 'Saved.', DOMAIN ) }
						</Notice>
					) }
					<div className="trm-actions">
						<Button variant="primary" isBusy={ saving } disabled={ saving } onClick={ save }>
							{ __( 'Save', DOMAIN ) }
						</Button>
					</div>
				</>
			) }
		</Card>
	);
}

/** The plugin's newest log lines, read again whenever a test quote has been made: it may have logged one. */
function LogLines( { after } ) {
	// "after" is the reason to load again, not something the load reads.
	const load = useCallback( () => getLogLines(), [ after ] ); // eslint-disable-line react-hooks/exhaustive-deps
	const { loading, data, failure } = useLoaded( load );
	return (
		<Card id="trm-log-lines-h" title={ __( 'Recent log lines', DOMAIN ) }>
			<p className="trm-muted">
				{ __( 'The same lines are in', DOMAIN ) } <a href={ config().logsUrl ?? '#' }>{ __( 'WooCommerce › Status › Logs', DOMAIN ) }</a>, { __( 'source', DOMAIN ) } <code>{ LOG_SOURCE }</code>.
			</p>
			<Failure failure={ failure } />
			{ loading && ! data && <Loading /> }
			{ data && data.lines.length === 0 && <p className="trm-muted">{ __( 'Nothing has been logged yet.', DOMAIN ) }</p> }
			{ data && data.lines.length > 0 && (
				<div className="trm-scroll">
					{ /* A scrolling region has to take focus to be scrolled from the keyboard. */ }
					<pre className="trm-log" tabIndex="0" aria-label={ __( 'Recent log lines', DOMAIN ) }>
						{ data.lines.map( ( line ) => logLineText( line ) ).join( '\n' ) }
					</pre>
				</div>
			) }
		</Card>
	);
}

export default function Diagnostics() {
	// Counts the test quotes made from this screen; the log lines are read again after each.
	const [ tested, setTested ] = useState( 0 );
	const onTested = useCallback( () => setTested( ( count ) => count + 1 ), [] );
	return (
		<div className="trm-columns">
			<div className="trm-columns__main">
				<HealthCheck onTested={ onTested } />
				<LogLines after={ tested } />
			</div>
			<div className="trm-columns__side">
				<Logging />
				<SupportFile onTested={ onTested } />
			</div>
		</div>
	);
}
