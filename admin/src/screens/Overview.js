import { Notice } from '@wordpress/components';
import { useEffect } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';
import { problemAddress } from '../address';
import { config, getSetup } from '../api';
import { Card, Failure, Loading, Pill, useLoaded } from '../parts';
import { shownSummary, timeOf } from '../rate-log-wording';
import { reasonSentence } from '../quote-wording';
import { checkWording, setupCaption } from '../setup-wording';
import LicenceCard from './LicenceCard';

const DOMAIN = 'tellship-royal-mail-rates';

/** The link beside a setup item: where it is put right. One that is done can still be changed where that makes sense. */
function fixFor( check ) {
	const done = check.status === 'ok';
	const { zonesUrl, productsUrl } = config();
	const fixes = {
		ship_from: [ __( 'Change', DOMAIN ), '#/services' ],
		zone: [ __( 'Manage zones', DOMAIN ), zonesUrl ],
		product_weights: done ? null : [ __( 'See products', DOMAIN ), productsUrl ],
	};
	const fix = fixes[ check.id ];
	return fix ? <a href={ fix[ 1 ] }>{ fix[ 0 ] }</a> : null;
}

function SetupPill( { status } ) {
	if ( status === 'ok' ) {
		return <Pill tone="ok">{ __( 'Done', DOMAIN ) }</Pill>;
	}
	return <Pill tone={ status === 'fail' ? 'bad' : 'warn' }>{ __( 'Needs you', DOMAIN ) }</Pill>;
}

/** How checkout is doing today: how many quotes, how many Royal Mail priced, how many fell back or showed nothing, and how long the last took. */
function CheckoutRightNow( { today, lastQuote } ) {
	const tookMs = lastQuote?.tookMs;
	return (
		<Card id="trm-checkout-h" title={ __( 'Checkout right now', DOMAIN ) }>
			<p className="trm-muted">{ __( 'What your shoppers got from Royal Mail Rates today.', DOMAIN ) }</p>
			<div className="trm-figures">
				<div>
					<div className="trm-muted">{ __( 'Quotes today', DOMAIN ) }</div>
					<div className="trm-figure">{ today.quotes }</div>
					{ /* translators: %d: how many quotes */ }
					<div className="trm-muted">{ sprintf( __( '%d priced by Royal Mail', DOMAIN ), today.pricedByRoyalMail ) }</div>
				</div>
				<div>
					<div className="trm-muted">{ __( 'Fallback or no rate', DOMAIN ) }</div>
					<div className="trm-figure">{ today.fallbackOrNoRate }</div>
					<a href="#/rate-log">{ __( 'See why', DOMAIN ) }</a>
				</div>
				<div>
					<div className="trm-muted">{ __( 'Rates service', DOMAIN ) }</div>
					<div className="trm-figure">{ tookMs === null || tookMs === undefined ? '—' : `${ tookMs } ms` }</div>
					<div className="trm-muted">
						{ lastQuote
							? /* translators: %s: a time */
							  sprintf( __( 'Last answer %s', DOMAIN ), timeOf( lastQuote.createdAt ) )
							: __( 'No quote yet', DOMAIN ) }
					</div>
				</div>
			</div>
		</Card>
	);
}

/** The newest quote of the last 30 days that fell back or had no rate, with why and the way to its row in the Rate log. */
function LastProblem( { problem } ) {
	const fallback = problem?.outcome === 'FALLBACK';
	return (
		<Card id="trm-problem-h" title={ __( 'Last problem', DOMAIN ) }>
			{ problem ? (
				<>
					<p>
						<Pill tone={ fallback ? 'warn' : 'bad' }>{ fallback ? __( 'Fallback shown', DOMAIN ) : __( 'No rate', DOMAIN ) }</Pill> <span className="trm-muted">{ timeOf( problem.createdAt ) }</span>
					</p>
					<p>
						{ /* translators: %s: a postcode */ }
						{ sprintf( __( 'To %s.', DOMAIN ), problem.postcode ) } { reasonSentence( problem.reason ) } { shownSummary( problem.rates ) }.
					</p>
					<a href={ problemAddress( problem ) }>{ __( 'Open this quote in the rate log', DOMAIN ) }</a>
				</>
			) : (
				<p className="trm-muted">{ __( 'None in the last 30 days.', DOMAIN ) }</p>
			) }
		</Card>
	);
}

export default function Overview( { welcome, onLive } ) {
	const { loading, data, failure } = useLoaded( getSetup );
	useEffect( () => {
		if ( data ) {
			onLive( data.live );
		}
	}, [ data, onLive ] );
	const { serviceHost } = config();
	const done = data ? data.setup.filter( ( check ) => check.status === 'ok' ).length : 0;
	return (
		<div>
			{ welcome && (
				<Notice status="success" isDismissible={ false }>
					{ __( 'Connected. Royal Mail rates are not at checkout yet: choose your services, then add Royal Mail Rates to a shipping zone.', DOMAIN ) } <a href="#/services">{ __( 'Choose services', DOMAIN ) }</a>
				</Notice>
			) }
			{ loading && ! data && <Loading /> }
			{ ! data && <Failure failure={ failure } /> }
			{ data && (
				<div className="trm-columns">
					<div className="trm-columns__main">
						<Failure failure={ failure } />
						<CheckoutRightNow today={ data.today } lastQuote={ data.lastQuote } />
						<Card id="trm-setup-h" title={ __( 'Setup', DOMAIN ) }>
							<p className="trm-muted">{ setupCaption( done, data.setup.length, data.live ) }</p>
							<ul className="trm-checks">
								{ data.setup.map( ( check ) => {
									const { title, detail } = checkWording( check );
									return (
										<li key={ check.id }>
											<div>
												<div className="trm-name">{ title }</div>
												<div className="trm-muted">{ detail }</div>
											</div>
											<div className="trm-checks__right">
												<SetupPill status={ check.status } />
												{ fixFor( check ) }
											</div>
										</li>
									);
								} ) }
							</ul>
						</Card>
					</div>
					<div className="trm-columns__side">
						<LicenceCard />
						<LastProblem problem={ data.lastProblem } />
						<Card id="trm-improves-h" title={ __( 'Improves without an update', DOMAIN ) }>
							<p className="trm-muted">{ __( 'Prices, the service list and the options on these screens come from the TellShip rates service. Changes reach your checkout without installing a new plugin version.', DOMAIN ) }</p>
							<dl className="trm-kv">
								<dt>{ __( 'Plugin', DOMAIN ) }</dt>
								<dd>{ data.versions.plugin }</dd>
								<dt>{ __( 'Price list', DOMAIN ) }</dt>
								<dd>{ __( 'Royal Mail online prices, October 2026', DOMAIN ) }</dd>
								<dt>{ __( 'Store', DOMAIN ) }</dt>
								<dd className="trm-break">{ data.storeId }</dd>
								<dt>{ __( 'Rates service', DOMAIN ) }</dt>
								<dd className="trm-break">{ serviceHost }</dd>
							</dl>
						</Card>
					</div>
				</div>
			) }
		</div>
	);
}
