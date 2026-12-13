import { Button, Notice } from '@wordpress/components';
import { useEffect, useRef, useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';
import { config, findProducts, getPackaging, getUnsizedFormat, savePackaging, saveUnsizedFormat } from '../api';
import { productSummary } from '../find-product';
import { sidesText } from '../format';
import { boxInUse, formFromPackaging, movedRule, newBox, newLine, newRule, packagingFromForm, royalMailSizeOf, ruleDroppedAt, ruleSummary, typedSides, withoutBox } from '../packaging-form';
import { Card, Failure, Loading } from '../parts';
import { formatChoices, formatToSave, noSizeFormatSentences, noSizeWarning, productsWithoutSizeLine } from '../unsized-format';

const DOMAIN = 'tellship-royal-mail-rates';

/** Royal Mail's size for a box as typed: the format and its sides, or "—" while the sides are not numbers or no format holds them. */
function RoyalMailSize( { box } ) {
	const sides = typedSides( box );
	const format = sides ? royalMailSizeOf( sides, config().formats ) : null;
	if ( ! format ) {
		return (
			<>
				<span aria-hidden="true">—</span>
				<span className="screen-reader-text">{ __( 'No Royal Mail size', DOMAIN ) }</span>
			</>
		);
	}
	return (
		<>
			<strong>{ format.label }</strong>
			<div className="trm-muted trm-mono trm-small">{ sidesText( format.sidesCm ) }</div>
		</>
	);
}

/**
 * Product sizes: where sizes and weights come from, how many products have none, and the format a product with no size is sent as while
 * no box is in use. The choice stays enabled with a box in use: the card says it is not read then.
 */
function ProductSizes( { without, inUse, unsized, format, onFormat } ) {
	const line = productsWithoutSizeLine( without, inUse );
	const sentences = noSizeFormatSentences( inUse );
	const warning = noSizeWarning( inUse, without );
	return (
		<Card id="trm-sizes-h" title={ __( 'Product sizes', DOMAIN ) }>
			<p>{ __( 'Sizes and weights come from each product’s Shipping tab in WooCommerce.', DOMAIN ) }</p>
			{ line && <p className="trm-muted">{ line }</p> }
			{ warning && <p className="trm-hint">{ warning }</p> }
			<p>
				<a href={ config().productsUrl }>{ __( 'See products', DOMAIN ) }</a>
			</p>
			<label className="trm-label" htmlFor="trm-nosize">
				{ __( 'Products with no size are sent as', DOMAIN ) }
			</label>
			<select id="trm-nosize" className="trm-in trm-in--wide" value={ format } aria-describedby="trm-nosize-h1 trm-nosize-h2" onChange={ ( event ) => onFormat( event.target.value ) }>
				{ formatChoices( unsized ).map( ( choice ) => (
					<option key={ choice.value } value={ choice.value }>
						{ choice.label }
					</option>
				) ) }
			</select>
			<p className="trm-hint" id="trm-nosize-h1">
				{ sentences.use }
			</p>
			{ sentences.advice ? (
				<p className="trm-hint" id="trm-nosize-h2">
					{ sentences.advice }
				</p>
			) : (
				<span className="screen-reader-text" id="trm-nosize-h2">
					{ sentences.spoken }
				</span>
			) }
		</Card>
	);
}

function BoxRow( { box, place, flagged, onChange, onRemove } ) {
	/* translators: %d: a box's place in the list */
	const called = box.name.trim() || sprintf( __( 'box %d', DOMAIN ), place );
	const invalid = ( field ) => ( flagged.includes( field ) ? { 'aria-invalid': 'true', className: 'trm-in trm-in--side trm-in--invalid' } : { className: 'trm-in trm-in--side' } );
	const side = ( field, label ) => <input { ...invalid( field ) } value={ box[ field ] } aria-label={ label } onChange={ ( event ) => onChange( { [ field ]: event.target.value } ) } />;
	return (
		<tr>
			<td>
				{ /* translators: %d: a box's place in the list */ }
				<input
					{ ...( flagged.includes( 'name' ) ? { 'aria-invalid': 'true', className: 'trm-in trm-in--invalid' } : { className: 'trm-in' } ) }
					value={ box.name }
					aria-label={ sprintf( __( 'Name of box %d', DOMAIN ), place ) }
					onChange={ ( event ) => onChange( { name: event.target.value } ) }
				/>
			</td>
			<td className="trm-nowrap">
				{ /* translators: %s: a box's name */ }
				{ side( 'lengthCm', sprintf( __( 'Length of %s', DOMAIN ), called ) ) } × { side( 'widthCm', sprintf( __( 'Width of %s', DOMAIN ), called ) ) } ×{ ' ' }
				{ side( 'heightCm', sprintf( __( 'Height of %s', DOMAIN ), called ) ) }
			</td>
			<td>
				<RoyalMailSize box={ box } />
			</td>
			<td className="trm-nowrap">
				{ /* translators: %s: a box's name */ }
				{ side( 'maxWeightKg', sprintf( __( '%s holds up to', DOMAIN ), called ) ) } kg
			</td>
			<td>
				{ /* translators: %s: a box's name */ }
				<input type="checkbox" checked={ box.enabled } aria-label={ sprintf( __( '%s in use', DOMAIN ), called ) } onChange={ ( event ) => onChange( { enabled: event.target.checked } ) } />
			</td>
			<td>
				{ /* translators: %s: a box's name */ }
				<button type="button" className="trm-link" aria-label={ sprintf( __( 'Remove %s', DOMAIN ), called ) } onClick={ onRemove }>
					{ __( 'Remove', DOMAIN ) }
				</button>
			</td>
		</tr>
	);
}

/** What a line matched by product matches: the chosen product, or a search of the site's products to choose one. Nothing is sent to TellShip. */
function ProductMatch( { line, at, onChoose } ) {
	const [ search, setSearch ] = useState( '' );
	const [ found, setFound ] = useState( null );
	const [ busy, setBusy ] = useState( false );
	const [ failure, setFailure ] = useState( null );
	if ( line.value !== '' ) {
		return (
			<div className="trm-chosen">
				<span>{ line.label }</span>
				{ /* translators: %s: which rule and line */ }
				<button type="button" className="trm-link trm-link--row" aria-label={ sprintf( __( 'Change the product of %s', DOMAIN ), at ) } onClick={ () => onChoose( { value: '', label: '' } ) }>
					{ __( 'Change', DOMAIN ) }
				</button>
			</div>
		);
	}
	const find = () => {
		if ( search.trim() === '' ) {
			return;
		}
		setBusy( true );
		setFailure( null );
		findProducts( search.trim() )
			.then( ( answer ) => setFound( answer.products ), setFailure )
			.finally( () => setBusy( false ) );
	};
	return (
		<div>
			<div className="trm-find">
				{ /* translators: %s: which rule and line */ }
				<input className="trm-in trm-find__box" placeholder={ __( 'Name or SKU', DOMAIN ) } aria-label={ sprintf( __( 'Find the product of %s', DOMAIN ), at ) } value={ search } onChange={ ( event ) => setSearch( event.target.value ) } onKeyDown={ ( event ) => event.key === 'Enter' && find() } />
				<Button variant="secondary" isBusy={ busy } disabled={ busy } onClick={ find }>
					{ __( 'Find', DOMAIN ) }
				</Button>
			</div>
			<Failure failure={ failure } />
			<div aria-live="polite">
				{ found && found.length === 0 && <p className="trm-muted">{ __( 'No product that ships matches.', DOMAIN ) }</p> }
				{ found && found.length > 0 && (
					<ul className="trm-found" aria-label={ __( 'Products found', DOMAIN ) }>
						{ found.map( ( product ) => (
							<li key={ product.id }>
								<button type="button" className="trm-link" onClick={ () => onChoose( { value: String( product.id ), label: product.name } ) }>
									{ productSummary( product ) }
								</button>
							</li>
						) ) }
					</ul>
				) }
			</div>
		</div>
	);
}

function RuleLines( { rule, place, onChange } ) {
	const setLine = ( index, fields ) => onChange( { lines: rule.lines.map( ( line, at ) => ( at === index ? { ...line, ...fields } : line ) ) } );
	return (
		<>
			{ rule.lines.map( ( line, index ) => {
				/* translators: 1: a rule's place in the list, 2: a line's place in the rule */
				const at = sprintf( __( 'rule %1$d, product %2$d', DOMAIN ), place, index + 1 );
				return (
					<div className="trm-rule__line" key={ index }>
						<label>
							<span className="trm-small-label">{ __( 'Qty', DOMAIN ) }</span>
							{ /* translators: %s: which rule and line */ }
							<input className="trm-in trm-in--side" value={ line.quantity } aria-label={ sprintf( __( 'Quantity of %s', DOMAIN ), at ) } onChange={ ( event ) => setLine( index, { quantity: event.target.value } ) } />
						</label>
						<label>
							<span className="trm-small-label">{ __( 'Match by', DOMAIN ) }</span>
							{ /* translators: %s: which rule and line */ }
							<select className="trm-in" value={ line.kind } aria-label={ sprintf( __( 'Match by of %s', DOMAIN ), at ) } onChange={ ( event ) => setLine( index, { kind: event.target.value, value: '', label: '' } ) }>
								<option value="name">{ __( 'Name starts with', DOMAIN ) }</option>
								<option value="sku">{ __( 'SKU starts with', DOMAIN ) }</option>
								<option value="product">{ __( 'Product', DOMAIN ) }</option>
							</select>
						</label>
						<div className="trm-grow">
							<span className="trm-small-label">{ __( 'Matches', DOMAIN ) }</span>
							{ line.kind === 'product' ? (
								<ProductMatch line={ line } at={ at } onChoose={ ( chosen ) => setLine( index, chosen ) } />
							) : (
								/* translators: %s: which rule and line */
								<input className="trm-in trm-in--wide" value={ line.value } aria-label={ sprintf( __( 'Matches of %s', DOMAIN ), at ) } onChange={ ( event ) => setLine( index, { value: event.target.value } ) } />
							) }
						</div>
						{ rule.lines.length > 1 && (
							/* translators: %s: which rule and line */
							<button type="button" className="trm-link trm-link--row" aria-label={ sprintf( __( 'Delete %s', DOMAIN ), at ) } onClick={ () => onChange( { lines: rule.lines.filter( ( _, at2 ) => at2 !== index ) } ) }>
								{ __( 'Delete', DOMAIN ) }
							</button>
						) }
					</div>
				);
			} ) }
			<p>
				<button type="button" className="trm-link trm-link--row" onClick={ () => onChange( { lines: [ ...rule.lines, newLine() ] } ) }>
					{ __( 'Add another product', DOMAIN ) }
				</button>
			</p>
		</>
	);
}

/** Where the green line goes while a rule is dragged: above the rule under the gap, below the last rule for the last gap, nowhere for a gap that would move nothing. */
function dropMark( drag, index, count ) {
	if ( ! drag || drag.gap === drag.from || drag.gap === drag.from + 1 ) {
		return null;
	}
	if ( drag.gap === index ) {
		return 'before';
	}
	return drag.gap === count && index === count - 1 ? 'after' : null;
}

/** The arrow for moving a rule: drawn, and silent to a screen reader, which reads the button's own name. */
function Chevron( { path } ) {
	return (
		<svg aria-hidden="true" width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
			<path d={ path } />
		</svg>
	);
}

/**
 * A rule. It is dragged by its handle only, so that text in its boxes can still be selected; the arrows do the same for the keyboard
 * and for touch, where a browser drags nothing. `drop` marks where a dragged rule would land: above this one, below it, or neither.
 */
function Rule( { rule, place, last, boxes, onChange, onMove, onDelete, drop, dragged, onDragStart, onDragOver, onDrop, onDragEnd } ) {
	const startDrag = ( event ) => {
		event.dataTransfer.effectAllowed = 'move';
		// Firefox starts no drag without data; what moves is known by the list, not read from here.
		event.dataTransfer.setData( 'text/plain', rule.id );
		const whole = event.currentTarget.closest( '.trm-rule' );
		if ( whole ) {
			event.dataTransfer.setDragImage( whole, 16, 16 );
		}
		onDragStart();
	};
	const classes = [ 'trm-rule', drop && `trm-rule--drop-${ drop }`, dragged && 'is-dragged' ].filter( Boolean ).join( ' ' );
	return (
		<div className={ classes } onDragOver={ onDragOver } onDrop={ onDrop }>
			<div className="trm-rule__head">
				{ /* translators: %d: a rule's place in the list */ }
				<span className="trm-grip" draggable role="img" aria-label={ sprintf( __( 'Drag to move rule %d', DOMAIN ), place ) } title={ __( 'Drag to move', DOMAIN ) } onDragStart={ startDrag } onDragEnd={ onDragEnd }>
					⋮⋮
				</span>
				<span className="trm-rule__num">{ place }</span>
				<span className="trm-rule__summary">{ ruleSummary( rule, boxes ) }</span>
				{ /* translators: %d: a rule's place in the list */ }
				<button type="button" className="trm-icon" aria-label={ sprintf( __( 'Move rule %d up', DOMAIN ), place ) } disabled={ place === 1 } onClick={ () => onMove( -1 ) }>
					<Chevron path="M4 10l4-4 4 4" />
				</button>
				{ /* translators: %d: a rule's place in the list */ }
				<button type="button" className="trm-icon" aria-label={ sprintf( __( 'Move rule %d down', DOMAIN ), place ) } disabled={ last } onClick={ () => onMove( 1 ) }>
					<Chevron path="M4 6l4 4 4-4" />
				</button>
				{ /* translators: %d: a rule's place in the list */ }
				<button type="button" className="trm-link trm-link--row" aria-expanded={ rule.open } aria-label={ rule.open ? sprintf( __( 'Close rule %d', DOMAIN ), place ) : sprintf( __( 'Edit rule %d', DOMAIN ), place ) } onClick={ () => onChange( { open: ! rule.open } ) }>
					{ rule.open ? __( 'Close', DOMAIN ) : __( 'Edit', DOMAIN ) }
				</button>
			</div>
			{ rule.open && (
				<div className="trm-rule__body">
					<RuleLines rule={ rule } place={ place } onChange={ onChange } />
					<div className="trm-rule__line">
						<label>
							<span className="trm-small-label">{ __( 'These go in', DOMAIN ) }</span>
							{ /* translators: %d: a rule's place in the list */ }
							<input className="trm-in trm-in--side" value={ rule.count } aria-label={ sprintf( __( 'How many boxes for rule %d', DOMAIN ), place ) } onChange={ ( event ) => onChange( { count: event.target.value } ) } /> ×
						</label>
						<label>
							<span className="trm-small-label">{ __( 'Box', DOMAIN ) }</span>
							{ /* translators: %d: a rule's place in the list */ }
							<select className="trm-in" value={ rule.boxId } aria-label={ sprintf( __( 'Box for rule %d', DOMAIN ), place ) } onChange={ ( event ) => onChange( { boxId: event.target.value } ) }>
								<option value="">{ __( 'Choose a box', DOMAIN ) }</option>
								{ boxes.map( ( box, index ) => (
									<option key={ box.id } value={ box.id }>
										{ /* translators: %d: a box's place in the list */ }
										{ box.name.trim() || sprintf( __( 'Box %d', DOMAIN ), index + 1 ) }
									</option>
								) ) }
							</select>
						</label>
						{ /* translators: %d: a rule's place in the list */ }
						<button type="button" className="trm-link trm-link--row trm-link--danger" aria-label={ sprintf( __( 'Delete rule %d', DOMAIN ), place ) } onClick={ onDelete }>
							{ __( 'Delete rule', DOMAIN ) }
						</button>
					</div>
				</div>
			) }
		</div>
	);
}

/** Your boxes, Packing rules and the Save row. A cart too heavy for one box is split over them; each is priced as the Royal Mail size of the box it is in. */
export default function Packaging() {
	const [ form, setForm ] = useState( null );
	// How many products have no size, and the store's format for them: the route's answer, and the choice as it stands on the screen.
	const [ without, setWithout ] = useState( null );
	const [ unsized, setUnsized ] = useState( null );
	const [ format, setFormat ] = useState( '' );
	const [ failure, setFailure ] = useState( null );
	// The boxes and fields the last refused save was about, marked until anything is edited.
	const [ flagged, setFlagged ] = useState( {} );
	const [ saving, setSaving ] = useState( false );
	const [ saved, setSaved ] = useState( false );
	// True when the last press kept the boxes and not the format: the screen says so above the format route's own failure.
	const [ boxesKept, setBoxesKept ] = useState( false );
	// The rule being dragged and the gap it is over: gap 0 is above the first rule, the last gap below the last one. Null when nothing is dragged.
	const [ drag, setDrag ] = useState( null );
	const alertRef = useRef( null );

	useEffect( () => {
		Promise.all( [ getPackaging(), getUnsizedFormat() ] ).then( ( [ loaded, loadedFormat ] ) => {
			setForm( formFromPackaging( loaded ) );
			setWithout( loaded.productsWithoutSize );
			setUnsized( loadedFormat );
			setFormat( loadedFormat.format );
		}, setFailure );
	}, [] );
	// A refusal is announced at once, so the focus goes to it.
	useEffect( () => {
		if ( failure ) {
			alertRef.current?.focus();
		}
	}, [ failure ] );

	if ( ! form ) {
		return failure ? <Failure failure={ failure } /> : <Loading />;
	}
	const change = ( next ) => {
		setSaved( false );
		setFlagged( {} );
		setForm( next );
	};
	const setBox = ( id, fields ) => change( { ...form, boxes: form.boxes.map( ( box ) => ( box.id === id ? { ...box, ...fields } : box ) ) } );
	const setRule = ( id, fields ) => change( { ...form, rules: form.rules.map( ( rule ) => ( rule.id === id ? { ...rule, ...fields } : rule ) ) } );

	/**
	 * One press saves the boxes and, when it was changed, the format: two routes. The boxes go first, so that a refusal of them leaves
	 * nothing half saved. If they are kept and the format is not, the boxes show as kept, the format stays as chosen and the failure
	 * is the format route's own, under a sentence that says the boxes were saved; "Saved." is shown only when both are.
	 */
	const save = async () => {
		setBoxesKept( false );
		const result = packagingFromForm( form, { formats: config().formats, maxParcelKg: config().maxParcelKg } );
		if ( result.problems ) {
			setFlagged( result.flagged );
			setFailure( { message: __( 'The packaging was not saved', DOMAIN ), problems: result.problems } );
			return;
		}
		setSaving( true );
		setFailure( null );
		let kept;
		try {
			kept = await savePackaging( result.packaging );
		} catch ( problem ) {
			setFailure( problem );
			setSaving( false );
			return;
		}
		setForm( formFromPackaging( kept ) );
		setWithout( kept.productsWithoutSize );
		try {
			const body = formatToSave( format, unsized );
			const savedFormat = body ? await saveUnsizedFormat( body ) : unsized;
			setUnsized( savedFormat );
			setFormat( savedFormat.format );
			setSaved( true );
		} catch ( problem ) {
			setBoxesKept( true );
			setFailure( problem );
		} finally {
			setSaving( false );
		}
	};

	return (
		<div className="trm-columns">
			<div className="trm-columns__main">
				<Card id="trm-boxes-h" title={ __( 'Your boxes', DOMAIN ) }>
					<p className="trm-muted">{ __( 'A parcel goes in the smallest box that can take its weight. A cart too heavy for one box is split over several. Switch off a box to stop it being used.', DOMAIN ) }</p>
					<div className="trm-scroll" tabIndex={ 0 } role="region" aria-label={ __( 'Your boxes, scrolls sideways on a narrow screen', DOMAIN ) }>
						<table className="trm-table trm-table--boxes">
							<thead>
								<tr>
									<th scope="col">{ __( 'Box', DOMAIN ) }</th>
									<th scope="col">{ __( 'Size (cm)', DOMAIN ) }</th>
									<th scope="col">{ __( 'Royal Mail size', DOMAIN ) }</th>
									<th scope="col">{ __( 'Holds up to', DOMAIN ) }</th>
									<th scope="col">{ __( 'In use', DOMAIN ) }</th>
									<th scope="col">
										<span className="screen-reader-text">{ __( 'Remove', DOMAIN ) }</span>
									</th>
								</tr>
							</thead>
							<tbody>
								{ form.boxes.map( ( box, index ) => (
									<BoxRow key={ box.id } box={ box } place={ index + 1 } flagged={ flagged[ box.id ] ?? [] } onChange={ ( fields ) => setBox( box.id, fields ) } onRemove={ () => change( withoutBox( form, box.id ) ) } />
								) ) }
							</tbody>
						</table>
					</div>
					<p>
						<Button variant="secondary" onClick={ () => change( { ...form, boxes: [ ...form.boxes, newBox( form.boxes ) ] } ) }>
							{ __( '+ Add a box', DOMAIN ) }
						</Button>
					</p>
					{ form.boxes.length > 0 && <p className="trm-hint">{ __( 'Royal Mail size is the smallest format that holds the box, turned any way, and it sets the price. A parcel heavier than its size allows is priced as the next size up: a Small Parcel goes to 2 kg, and the rates service decides for each service.', DOMAIN ) }</p> }
					<p className="trm-hint">{ __( 'With no box in use, a cart is priced as one parcel: its weight, and the three sides of its products stacked together.', DOMAIN ) }</p>
				</Card>
				<Card id="trm-rules-h" title={ __( 'Packing rules', DOMAIN ) }>
					<p className="trm-muted">
						{ __(
							'Exceptions to your usual box: name what’s in an order and the box it goes in. Rules apply when together they cover everything in the cart, even if a box ends up over its max weight. When one rule matches the whole cart exactly, it applies; if several do, the one with the most lines wins, then the higher one.',
							DOMAIN
						) }{ ' ' }
						{ /* translators: %s: a weight in kg */ }
						{ sprintf( __( 'A rule that puts more than %s kg in one box gets no Royal Mail price.', DOMAIN ), config().maxParcelKg ) }
					</p>
					{ form.rules.map( ( rule, index ) => (
						<Rule
							key={ rule.id }
							rule={ rule }
							place={ index + 1 }
							last={ index === form.rules.length - 1 }
							boxes={ form.boxes }
							onChange={ ( fields ) => setRule( rule.id, fields ) }
							onMove={ ( by ) => change( { ...form, rules: movedRule( form.rules, index, by ) } ) }
							dragged={ drag?.from === index }
							drop={ dropMark( drag, index, form.rules.length ) }
							onDragStart={ () => setDrag( { from: index, gap: index } ) }
							onDragOver={ ( event ) => {
								if ( ! drag ) {
									return;
								}
								event.preventDefault(); // without this the browser refuses the drop
								const box = event.currentTarget.getBoundingClientRect();
								const gap = index + ( event.clientY > box.top + box.height / 2 ? 1 : 0 );
								if ( gap !== drag.gap ) {
									setDrag( { ...drag, gap } );
								}
							} }
							onDrop={ ( event ) => {
								if ( ! drag ) {
									return;
								}
								event.preventDefault();
								change( { ...form, rules: ruleDroppedAt( form.rules, drag.from, drag.gap ) } );
								setDrag( null );
							} }
							onDragEnd={ () => setDrag( null ) }
							onDelete={ () => change( { ...form, rules: form.rules.filter( ( one ) => one.id !== rule.id ) } ) }
						/>
					) ) }
					<p>
						<Button variant="secondary" onClick={ () => change( { ...form, rules: [ ...form.rules, newRule( form.rules ) ] } ) }>
							{ __( '+ Add a rule', DOMAIN ) }
						</Button>
					</p>
				</Card>
				{ failure && (
					<div className="trm-alert-focus" tabIndex={ -1 } ref={ alertRef }>
						{ boxesKept && (
							<Notice status="warning" isDismissible={ false }>
								{ __( 'Your boxes were saved. "Products with no size are sent as" was not saved.', DOMAIN ) }
							</Notice>
						) }
						<Failure failure={ failure } />
					</div>
				) }
				{ saved && ! failure && (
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
				<Card id="trm-usual-h" title={ __( 'Your usual box', DOMAIN ) }>
					<label className="trm-label" htmlFor="trm-usual-box">
						{ __( 'Box', DOMAIN ) }
					</label>
					<select id="trm-usual-box" className="trm-in trm-in--wide" value={ form.usualBoxId } onChange={ ( event ) => change( { ...form, usualBoxId: event.target.value } ) }>
						<option value="">{ __( 'None', DOMAIN ) }</option>
						{ form.boxes.map( ( box, index ) => (
							<option key={ box.id } value={ box.id }>
								{ /* translators: %d: a box's place in the list */ }
								{ box.name.trim() || sprintf( __( 'Box %d', DOMAIN ), index + 1 ) }
							</option>
						) ) }
					</select>
					<p className="trm-hint">{ __( 'Used when every item has a size, when there are no products, or when weight alone can’t place the items.', DOMAIN ) }</p>
				</Card>
				<Card id="trm-spare-h" title={ __( 'Spare room in each box', DOMAIN ) }>
					<label className="trm-label" htmlFor="trm-spare-room">
						{ __( 'Spare room', DOMAIN ) }
					</label>
					<input id="trm-spare-room" className="trm-in trm-in--num" value={ form.spareRoom } onChange={ ( event ) => change( { ...form, spareRoom: event.target.value } ) } />
					<p className="trm-hint">{ __( 'How much roomier than its items a box needs to be. 1.3 means items fill at most 77% of a box; 1 means no spare room. Used only when every item in a cart has a size.', DOMAIN ) }</p>
				</Card>
				<ProductSizes
					without={ without }
					inUse={ boxInUse( form ) }
					unsized={ unsized }
					format={ format }
					onFormat={ ( chosen ) => {
						setSaved( false );
						setFormat( chosen );
					} }
				/>
			</div>
		</div>
	);
}
