import { useCallback, useEffect, useReducer, useRef, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { screenAt } from './address';
import { connect, getConnection } from './api';
import { canPress, connectionReducer, initialConnection } from './connection';
import { byline } from './format';
import { Failure, Loading, Pill } from './parts';
import ConnectCard from './screens/ConnectCard';
import Diagnostics from './screens/Diagnostics';
import Overview from './screens/Overview';
import Packaging from './screens/Packaging';
import RateLog from './screens/RateLog';
import Services from './screens/Services';
import TestRates from './screens/TestRates';

const DOMAIN = 'tellship-royal-mail-rates';

const SCREENS = { overview: Overview, services: Services, packaging: Packaging, 'test-rates': TestRates, 'rate-log': RateLog, diagnostics: Diagnostics };

/** The screen named in the address after #, so a reload or a shared link opens the same one. */
const screenInAddress = () => screenAt( window.location.hash, Object.keys( SCREENS ) );

export default function App() {
	const [ connection, dispatch ] = useReducer( connectionReducer, initialConnection );
	const [ { screen, params }, setScreen ] = useState( screenInAddress );
	const [ live, setLive ] = useState( null );
	const heading = useRef( null );
	// Set at once on a press, so that two presses in the same moment send one request; state alone updates a render later.
	const pressed = useRef( false );

	useEffect( () => {
		getConnection().then( ( answer ) => dispatch( { type: 'read', connection: answer } ), ( failure ) => dispatch( { type: 'read-failed', failure } ) );
	}, [] );
	useEffect( () => {
		const follow = () => {
			setScreen( screenInAddress() );
			dispatch( { type: 'welcomed' } );
		};
		window.addEventListener( 'hashchange', follow );
		return () => window.removeEventListener( 'hashchange', follow );
	}, [] );
	// After connecting, the focus is on the page heading.
	useEffect( () => {
		if ( connection.justConnected ) {
			heading.current?.focus();
		}
	}, [ connection.justConnected ] );

	const press = () => {
		if ( pressed.current || ! canPress( connection ) ) {
			return;
		}
		pressed.current = true;
		dispatch( { type: 'press' } );
		connect().then(
			( answer ) => dispatch( { type: 'connected', connection: answer } ),
			( failure ) => {
				pressed.current = false;
				dispatch( { type: 'failed', failure } );
			}
		);
	};
	const onLive = useCallback( ( isLive ) => setLive( isLive ), [] );

	const connected = connection.phase === 'connected';
	const reading = connection.phase === 'reading';
	const tabs = [
		[ 'overview', __( 'Overview', DOMAIN ) ],
		[ 'services', __( 'Services & pricing', DOMAIN ) ],
		[ 'packaging', __( 'Packaging', DOMAIN ) ],
		[ 'test-rates', __( 'Test rates', DOMAIN ) ],
		[ 'rate-log', __( 'Rate log', DOMAIN ) ],
		[ 'diagnostics', __( 'Diagnostics', DOMAIN ) ],
	];
	const Screen = SCREENS[ screen ];
	return (
		<div className="trm">
			<div className="trm-header">
				<div className="trm-header__title">
					<h1 tabIndex={ -1 } ref={ heading }>
						{ __( 'TellShip Royal Mail Rates', DOMAIN ) }
					</h1>
					{ ! connected && ! reading && <Pill tone="neutral">{ __( 'Not connected', DOMAIN ) }</Pill> }
					{ connected && live === true && <Pill tone="ok">{ __( 'Live at checkout', DOMAIN ) }</Pill> }
					{ connected && live === false && <Pill tone="bad">{ __( 'Not live: finish setup', DOMAIN ) }</Pill> }
				</div>
				<span className="trm-muted">{ byline() }</span>
			</div>
			{ /* The tabs stay while the page reads whether the store is connected, as PostNord's stay while a screen loads. */ }
			{ ( reading || connected ) && (
				<nav className="trm-tabs" aria-label={ __( 'Royal Mail Rates sections', DOMAIN ) }>
					{ tabs.map( ( [ name, label ] ) => (
						<a key={ name } href={ `#/${ name }` } className={ name === screen ? 'is-current' : '' } aria-current={ name === screen ? 'page' : undefined }>
							{ label }
						</a>
					) ) }
				</nav>
			) }
			{ reading && <Loading /> }
			{ ( connection.phase === 'not-connected' || connection.phase === 'connecting' || connection.phase === 'failed' ) && <ConnectCard phase={ connection.phase } onConnect={ press } /> }
			{ connected && <Screen welcome={ connection.justConnected } onLive={ onLive } params={ params } /> }
		</div>
	);
}
