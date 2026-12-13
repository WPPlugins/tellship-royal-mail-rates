import { useCallback, useEffect, useRef, useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';
import { getRateLog, getSettings } from '../api';
import { pounds } from '../format';
import { Card, CopyButton, Failure, Loading, NotShownLines, PackedInRows, Pill, RateLines, useLoaded } from '../parts';
import { nothingSentence, reasonSentence } from '../quote-wording';
import { cartSummary, emptyText, outcomeOf, pagerText, parcelText, shownSummary, supportText, timeOf } from '../rate-log-wording';

const DOMAIN = 'tellship-royal-mail-rates';

/**
 * The details open below the table, which on a long log is below the fold: without a move the click looks like it did nothing.
 * So the card is brought into view and given the focus, for each quote opened.
 */
function useBroughtIntoView( key ) {
	const ref = useRef( null );
	useEffect( () => {
		const card = ref.current;
		if ( ! card ) {
			return;
		}
		const calm = window.matchMedia?.( '(prefers-reduced-motion: reduce)' ).matches;
		card.focus( { preventScroll: true } );
		card.scrollIntoView?.( { behavior: calm ? 'auto' : 'smooth', block: 'start' } );
	}, [ key ] );
	return ref;
}

const tookText = ( entry ) => ( entry.tookMs === null ? '—' : `${ entry.tookMs } ms` );

function Details( { entry, serviceNames } ) {
	const { label, tone } = outcomeOf( entry );
	const card = useBroughtIntoView( entry.id );
	return (
		<section className="trm-card trm-card--wide trm-card--open" ref={ card } tabIndex={ -1 } aria-labelledby="trm-details-h">
			<div className="trm-card__head">
				<div>
					<h2 id="trm-details-h">
						{ /* translators: 1: a time, 2: a postcode */ }
						{ sprintf( __( '%1$s · to %2$s', DOMAIN ), timeOf( entry.createdAt ), entry.postcode ) }
					</h2>
					<p>
						<Pill tone={ tone }>{ label }</Pill> { entry.reason && <span className="trm-muted">{ reasonSentence( entry.reason ) }</span> }
					</p>
				</div>
				<CopyButton className="trm-filter" text={ supportText( entry ) } label={ __( 'Copy for support', DOMAIN ) } />
			</div>
			<div className="trm-row">
				<div className="trm-grow">
					<h3 className="trm-subhead">{ __( 'Shown to the shopper', DOMAIN ) }</h3>
					{ entry.rates.length > 0 ? <RateLines rates={ entry.rates } /> : <p className="trm-muted">{ nothingSentence() }</p> }
				</div>
				<div className="trm-grow">
					<h3 className="trm-subhead">{ __( 'Not shown, and why', DOMAIN ) }</h3>
					{ entry.notShown.length > 0 ? <NotShownLines notShown={ entry.notShown } serviceNames={ serviceNames } /> : <p className="trm-muted">{ __( 'Nothing was left out.', DOMAIN ) }</p> }
				</div>
				<div className="trm-grow">
					<h3 className="trm-subhead">{ __( 'Request', DOMAIN ) }</h3>
					<dl className="trm-kv">
						<dt>{ __( 'From', DOMAIN ) }</dt>
						<dd>{ entry.fromPostcode ?? '—' }</dd>
						<dt>{ __( 'To', DOMAIN ) }</dt>
						<dd>{ entry.postcode }</dd>
						<dt>{ __( 'Parcel', DOMAIN ) }</dt>
						<dd>{ parcelText( entry ) }</dd>
						<PackedInRows packed={ entry.packed } />
						<dt>{ __( 'Order value', DOMAIN ) }</dt>
						<dd>{ entry.orderValueOre === null ? '—' : pounds( entry.orderValueOre ) }</dd>
						<dt>{ __( 'Reference', DOMAIN ) }</dt>
						<dd>{ entry.quoteRef ?? '—' }</dd>
						<dt>{ __( 'Answered', DOMAIN ) }</dt>
						<dd>{ tookText( entry ) }</dd>
					</dl>
				</div>
			</div>
		</section>
	);
}

/** The filters, in the order they are shown: the value the route takes, and the button's words. */
const filters = () => [
	[ 'all', __( 'All', DOMAIN ) ],
	[ 'royalmail', __( 'Royal Mail', DOMAIN ) ],
	[ 'fallback', __( 'Fallback', DOMAIN ) ],
	[ 'none', __( 'No rate', DOMAIN ) ],
	[ 'test', __( 'Test', DOMAIN ) ],
];

/**
 * params (from the address, "#/rate-log?filter=fallback&period=30d&open=412") can name the group, the period and the entry to open:
 * the Overview's "Open this quote in the rate log" sends all three. The entry must be on the first page of that group and period.
 */
export default function RateLog( { params = {} } ) {
	const [ query, setQuery ] = useState( { filter: params.filter ?? 'all', period: params.period ?? '7d', postcode: '', page: 1 } );
	const [ open, setOpen ] = useState( params.open ? Number( params.open ) : null );
	const load = useCallback( () => getRateLog( query ), [ query ] );
	const { loading, data, failure } = useLoaded( load );
	// Only for the names of the services not shown; the log reads without them.
	const loadNames = useCallback( () => getSettings().then( ( answer ) => Object.fromEntries( ( answer.options?.services ?? [] ).map( ( service ) => [ service.code, service.name ] ) ) ), [] );
	const names = useLoaded( loadNames );
	const ask = ( change ) => {
		setOpen( null );
		setQuery( ( before ) => ( { ...before, page: 1, ...change } ) );
	};
	const turn = ( step ) => setQuery( ( before ) => ( { ...before, page: before.page + step } ) );
	const opened = data?.entries.find( ( entry ) => entry.id === open );
	const shownTo = data ? ( data.page - 1 ) * data.perPage + data.entries.length : 0;

	return (
		<>
			<Card id="trm-log-h" title={ __( 'Rate log', DOMAIN ) } wide>
				<div className="trm-toolbar">
					<div role="group" aria-label={ __( 'Filter by outcome', DOMAIN ) } className="trm-filters">
						{ filters().map( ( [ value, label ] ) => (
							<button key={ value } type="button" className={ `trm-filter${ query.filter === value ? ' is-current' : '' }` } aria-pressed={ query.filter === value } onClick={ () => ask( { filter: value } ) }>
								{ label } { data ? data.counts[ value ] : '' }
							</button>
						) ) }
					</div>
					<div>
						<input className="trm-in trm-in--num" placeholder={ __( 'Postcode', DOMAIN ) } aria-label={ __( 'Filter by postcode', DOMAIN ) } value={ query.postcode } onChange={ ( event ) => ask( { postcode: event.target.value } ) } />{ ' ' }
						<select className="trm-in" aria-label={ __( 'Period', DOMAIN ) } value={ query.period } onChange={ ( event ) => ask( { period: event.target.value } ) }>
							<option value="7d">{ __( 'Last 7 days', DOMAIN ) }</option>
							<option value="today">{ __( 'Today', DOMAIN ) }</option>
							<option value="30d">{ __( 'Last 30 days', DOMAIN ) }</option>
						</select>
					</div>
				</div>
				<Failure failure={ failure } />
				{ loading && ! data && <Loading /> }
				{ data && (
					<>
						<div className="trm-scroll">
							<table className="trm-table">
								<thead>
									<tr>
										<th scope="col">{ __( 'Time', DOMAIN ) }</th>
										<th scope="col">{ __( 'To', DOMAIN ) }</th>
										<th scope="col">{ __( 'Cart', DOMAIN ) }</th>
										<th scope="col">{ __( 'Outcome', DOMAIN ) }</th>
										<th scope="col">{ __( 'Shown to the shopper', DOMAIN ) }</th>
										<th scope="col">{ __( 'Took', DOMAIN ) }</th>
										<th scope="col">
											<span className="screen-reader-text">{ __( 'Details', DOMAIN ) }</span>
										</th>
									</tr>
								</thead>
								<tbody>
									{ data.entries.length === 0 && (
										<tr>
											<td colSpan="7" className="trm-muted">
												{ emptyText() }
											</td>
										</tr>
									) }
									{ data.entries.map( ( entry ) => {
										const { label, tone } = outcomeOf( entry );
										return (
											<tr key={ entry.id } className={ entry.id === open ? 'is-open' : '' }>
												<td>{ timeOf( entry.createdAt ) }</td>
												<td>{ entry.postcode }</td>
												<td>{ cartSummary( entry ) }</td>
												<td>
													<Pill tone={ tone }>{ label }</Pill>
												</td>
												<td>{ shownSummary( entry.rates ) }</td>
												<td>{ tookText( entry ) }</td>
												<td>
													<button type="button" className="trm-link" aria-expanded={ entry.id === open } onClick={ () => setOpen( entry.id === open ? null : entry.id ) }>
														{ entry.id === open ? __( 'Close', DOMAIN ) : __( 'Details', DOMAIN ) }
													</button>
												</td>
											</tr>
										);
									} ) }
								</tbody>
							</table>
						</div>
						<div className="trm-toolbar">
							<span className="trm-muted">{ pagerText( data.page, data.perPage, data.entries.length, data.total ) }</span>
							<div>
								<button type="button" className="trm-filter" disabled={ data.page <= 1 } onClick={ () => turn( -1 ) }>
									{ __( 'Previous', DOMAIN ) }
								</button>{ ' ' }
								<button type="button" className="trm-filter" disabled={ shownTo >= data.total } onClick={ () => turn( 1 ) }>
									{ __( 'Next', DOMAIN ) }
								</button>
							</div>
						</div>
					</>
				) }
			</Card>
			{ opened && <Details entry={ opened } serviceNames={ names.data ?? {} } /> }
		</>
	);
}
