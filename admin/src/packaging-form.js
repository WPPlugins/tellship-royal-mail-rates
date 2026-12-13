import { __, sprintf } from '@wordpress/i18n';

const DOMAIN = 'tellship-royal-mail-rates';
const MEASURES = [
	[ 'lengthCm', __( 'length', DOMAIN ) ],
	[ 'widthCm', __( 'width', DOMAIN ) ],
	[ 'heightCm', __( 'height', DOMAIN ) ],
	[ 'maxWeightKg', __( 'holds up to', DOMAIN ) ],
];
const SIDES = [ 'lengthCm', 'widthCm', 'heightCm' ];

/** The spare room a store that set none is on: the gateway's own, which is what the box shows. */
export const DEFAULT_SPARE_ROOM = 1.3;

/** The id of the usual box if it is a box of the list, switched on or off, else none (an empty choice): the gateway refuses an id that is not one of the boxes. */
const listedUsualBoxId = ( boxes, id ) => ( boxes.some( ( box ) => box.id === id ) ? id : '' );

/** The packaging as the form holds it: every number as the text in its box, so that a half-typed "2." is not lost. */
export function formFromPackaging( packaging ) {
	const boxes = packaging.boxes.map( ( box ) => ( {
		id: box.id,
		name: box.name,
		lengthCm: String( box.lengthCm ),
		widthCm: String( box.widthCm ),
		heightCm: String( box.heightCm ),
		maxWeightKg: String( box.maxWeightKg ),
		enabled: box.enabled,
	} ) );
	return {
		boxes,
		// A usual box that is switched off stays the usual box, as at PostNord; one that is no longer in the list is none.
		usualBoxId: listedUsualBoxId( boxes, packaging.usualBoxId ?? '' ),
		spareRoom: String( packaging.spareRoom ?? DEFAULT_SPARE_ROOM ),
		// Every rule starts closed, as a row that says what it does. Packaging kept before rules existed holds none.
		rules: ( packaging.rules ?? [] ).map( ( rule ) => ( {
			id: rule.id,
			open: false,
			lines: rule.lines.map( ( line ) => ( { kind: line.kind, value: line.value, label: line.label, quantity: String( line.quantity ) } ) ),
			boxId: rule.boxId,
			count: String( rule.count ),
		} ) ),
	};
}

/** An empty line of a rule: one product whose name starts with what is typed next. */
export const newLine = () => ( { kind: 'name', value: '', label: '', quantity: '1' } );

/** An empty rule, open for typing, under an id no rule of the form has: r1, r2, … */
export function newRule( rules ) {
	const taken = new Set( rules.map( ( rule ) => rule.id ) );
	let number = rules.length + 1;
	while ( taken.has( `r${ number }` ) ) {
		number++;
	}
	return { id: `r${ number }`, open: true, lines: [ newLine() ], boxId: '', count: '1' };
}

/** The rules with the one at a place moved up (-1) or down (+1). The order is the order they are tried in. */
export function movedRule( rules, from, by ) {
	const to = from + by;
	if ( to < 0 || to >= rules.length ) {
		return rules;
	}
	const moved = [ ...rules ];
	[ moved[ from ], moved[ to ] ] = [ moved[ to ], moved[ from ] ];
	return moved;
}

/**
 * The rules with the one at `from` dropped into a gap: gap 0 is above the first rule, gap 1 between the first and the second, and
 * the last gap is below the last rule. Dropping a rule into a gap beside itself leaves the order as it was.
 */
export function ruleDroppedAt( rules, from, gap ) {
	if ( from < 0 || from >= rules.length || gap < 0 || gap > rules.length || gap === from || gap === from + 1 ) {
		return rules;
	}
	const moved = [ ...rules ];
	const [ rule ] = moved.splice( from, 1 );
	moved.splice( gap > from ? gap - 1 : gap, 0, rule );
	return moved;
}

/** A rule in a line: "6 × Wine + 2 × MUG- → 1 × Wine carton". What is not filled in yet reads as "…". */
export function ruleSummary( rule, boxes ) {
	const lines = rule.lines.map( ( line ) => `${ line.quantity.trim() || '…' } × ${ ( line.kind === 'product' ? line.label : line.value ).trim() || '…' }` );
	const box = boxes.find( ( one ) => one.id === rule.boxId );
	return `${ lines.join( ' + ' ) } → ${ rule.count.trim() || '…' } × ${ box?.name.trim() || '…' }`;
}

/** An empty box under an id no box of the form has: b1, b2, … */
export function newBox( boxes ) {
	const taken = new Set( boxes.map( ( box ) => box.id ) );
	let number = boxes.length + 1;
	while ( taken.has( `b${ number }` ) ) {
		number++;
	}
	return { id: `b${ number }`, name: '', lengthCm: '', widthCm: '', heightCm: '', maxWeightKg: '', enabled: true };
}

/** Whether a box of the form is switched on: then a cart is packed, and the format for a product with no size is not read. */
export const boxInUse = ( form ) => form.boxes.some( ( box ) => box.enabled );

/** The form without a box. A usual box that is removed is no longer the usual box, and a rule that named it names none and opens to be given one. */
export const withoutBox = ( form, id ) => ( {
	...form,
	boxes: form.boxes.filter( ( box ) => box.id !== id ),
	usualBoxId: form.usualBoxId === id ? '' : form.usualBoxId,
	rules: form.rules.map( ( rule ) => ( rule.boxId === id ? { ...rule, boxId: '', open: true } : rule ) ),
} );

/** A number typed with a comma or a point; undefined for anything else. */
function typedNumber( text ) {
	const tidy = String( text ).trim().replace( ',', '.' );
	return /^\d+(\.\d+)?$/.test( tidy ) ? Number( tidy ) : undefined;
}

/** A number above 0 as typed; undefined for anything else, 0 included. */
function typedPositive( text ) {
	const number = typedNumber( text );
	return number > 0 ? number : undefined;
}

/** A whole number, 1 or more; undefined for anything else. */
function typedCount( text ) {
	const tidy = String( text ).trim();
	return /^[1-9]\d*$/.test( tidy ) ? Number( tidy ) : undefined;
}

/** A rule to save; what stops it is added to the problems, each naming the rule by its place. PostNord's sentences. */
function ruleFromForm( rule, place, problems ) {
	const lines = rule.lines.map( ( line, index ) => {
		/* translators: 1: a rule's place in the list, 2: a line's place in the rule */
		const at = sprintf( __( 'Rule %1$d, product %2$d', DOMAIN ), place, index + 1 );
		const value = line.value.trim();
		const quantity = typedCount( line.quantity );
		if ( quantity === undefined ) {
			/* translators: %s: which rule and line */
			problems.push( sprintf( __( '%s: type how many as a whole number, 1 or more.', DOMAIN ), at ) );
		}
		if ( value === '' ) {
			problems.push(
				line.kind === 'product'
					? /* translators: %s: which rule and line */ sprintf( __( '%s: find and choose a product.', DOMAIN ), at )
					: /* translators: %s: which rule and line */ sprintf( __( '%s: type what it matches.', DOMAIN ), at )
			);
		}
		return { kind: line.kind, value, label: line.kind === 'product' ? line.label : value, quantity };
	} );
	const count = typedCount( rule.count );
	if ( count === undefined ) {
		/* translators: %d: a rule's place in the list */
		problems.push( sprintf( __( 'Rule %d: type how many boxes as a whole number, 1 or more.', DOMAIN ), place ) );
	}
	if ( rule.boxId === '' ) {
		/* translators: %d: a rule's place in the list */
		problems.push( sprintf( __( 'Rule %d: choose the box these go in.', DOMAIN ), place ) );
	}
	return { id: rule.id, lines, boxId: rule.boxId, count };
}

/** A side compared as the rates service does, in thousandths of a centimetre, so that 35.3 is not held up by what float arithmetic leaves of it. */
const thousandths = ( cm ) => Math.round( cm * 1000 );

/** The three sides of a box as typed, in cm; null unless every one is a number above 0. */
export function typedSides( box ) {
	const sides = SIDES.map( ( field ) => typedPositive( box[ field ] ) );
	return sides.includes( undefined ) ? null : sides;
}

/**
 * The format Royal Mail prices a parcel of a box's sides as: the smallest whose sides hold the box turned any way up, or null when
 * no format does. The formats are the page's (the plugin's Format class gives them, smallest first); this file has no list of its own.
 *
 * @param {number[]} sides   The box's three sides in cm.
 * @param {Object[]} formats The formats as the page lists them: { value, label, sidesCm: { length, width, height } }.
 */
export function royalMailSizeOf( sides, formats ) {
	const box = sides.map( thousandths ).sort( ( a, b ) => b - a );
	return (
		( formats ?? [] ).find( ( format ) => {
			const limit = [ format.sidesCm.length, format.sidesCm.width, format.sidesCm.height ].map( thousandths ).sort( ( a, b ) => b - a );
			return box.every( ( side, at ) => side <= limit[ at ] );
		} ) ?? null
	);
}

/**
 * The packaging to save, or the problems that stop the save, each naming the box or the rule, and which fields of which boxes they are about.
 * What the form itself can tell is checked here: a box that does not hold numbers above 0, a box Royal Mail has no price for, a
 * box set to hold more than Royal Mail carries, a rule that is not whole. The route checks the boxes again, and the gateway everything
 * else. The size refusals are about boxes: a rule is not held to them (a rule that overfills a box gets no price at checkout, and the
 * card says so).
 *
 * @param {Object} form                The form.
 * @param {Object} limits              What the page says of Royal Mail.
 * @param {Object[]} limits.formats    The formats, smallest first.
 * @param {number} limits.maxParcelKg  The most a parcel weighs.
 * @return {{packaging: Object}|{problems: string[], flagged: Object}} One or the other.
 */
export function packagingFromForm( form, { formats, maxParcelKg } ) {
	const problems = [];
	const flagged = {};
	const flag = ( box, ...fields ) => {
		flagged[ box.id ] = [ ...( flagged[ box.id ] ?? [] ), ...fields ];
	};
	const boxes = form.boxes.map( ( box, index ) => {
		/* translators: %d: a box's place in the list */
		const called = box.name.trim() || sprintf( __( 'Box %d', DOMAIN ), index + 1 );
		const read = { id: box.id, name: box.name.trim(), enabled: box.enabled };
		if ( read.name === '' ) {
			/* translators: %s: a box's name */
			problems.push( sprintf( __( '%s: type a name for the box.', DOMAIN ), called ) );
			flag( box, 'name' );
		}
		let numbers = true;
		for ( const [ field, what ] of MEASURES ) {
			read[ field ] = typedPositive( box[ field ] );
			if ( read[ field ] === undefined ) {
				numbers = false;
				/* translators: 1: a box's name, 2: which of its numbers */
				problems.push( sprintf( __( '%1$s, %2$s: type a number such as 2.5.', DOMAIN ), called, what ) );
				flag( box, field );
			}
		}
		if ( numbers && royalMailSizeOf( SIDES.map( ( field ) => read[ field ] ), formats ) === null ) {
			/* translators: %s: a box's name */
			problems.push( sprintf( __( '%s: Royal Mail has no price for a parcel this size.', DOMAIN ), called ) );
			flag( box, ...SIDES );
		}
		if ( read.maxWeightKg > maxParcelKg ) {
			/* translators: 1: a box's name, 2: a weight in kg */
			problems.push( sprintf( __( '%1$s: Royal Mail carries at most %2$s kg in a parcel.', DOMAIN ), called, maxParcelKg ) );
			flag( box, 'maxWeightKg' );
		}
		return read;
	} );
	const rules = form.rules.map( ( rule, index ) => ruleFromForm( rule, index + 1, problems ) );
	const spareRoom = typedNumber( form.spareRoom );
	if ( spareRoom === undefined ) {
		problems.push( __( 'Spare room: type a number such as 1.3.', DOMAIN ) );
	} else if ( spareRoom < 1 ) {
		problems.push( __( 'Spare room: enter 1 or more. Less than 1 would pack items into less room than they take.', DOMAIN ) );
	}
	// The spare room is what the box shows, 1.3 included: Save keeps it, as PostNord's does.
	return problems.length > 0 ? { problems, flagged } : { packaging: { boxes, usualBoxId: listedUsualBoxId( boxes, form.usualBoxId ) || null, rules, spareRoom } };
}

const WHY = {
	PACKING_RULE: __( 'packing rule', DOMAIN ),
	YOUR_USUAL_BOX: __( 'your usual box', DOMAIN ),
	BEST_FIT_BY_WEIGHT: __( 'smallest box for the weight', DOMAIN ),
	SMALLEST_BOX_THE_ITEM_FITS: __( 'smallest box the item fits', DOMAIN ),
	SMALLEST_BOX_THE_ITEMS_FIT: __( 'smallest box the items fit', DOMAIN ),
	PACKED_BY_WEIGHT: __( 'packed by weight', DOMAIN ),
	PACKED_BY_SIZE_AND_WEIGHT: __( 'packed by size and weight', DOMAIN ),
	THE_ITEM_ITSELF: __( 'no box is big enough, sent at its own size', DOMAIN ),
	ITS_OWN_PARCEL: __( 'no box is big enough, sent as its own parcel', DOMAIN ),
	HEAVIER_THAN_EVERY_BOX: __( 'heavier than any box is set to hold', DOMAIN ),
	NOTHING_FITS: __( 'no box takes the weight', DOMAIN ),
};

/** The gateway's reason for a parcel, in words. A reason this version does not know is shown as the gateway named it, in lower case. */
export const whyPacked = ( code ) => WHY[ code ] ?? String( code ).toLowerCase().replaceAll( '_', ' ' );

const sameParcel = ( a, b ) => a.box === b.box && a.weightKg === b.weightKg && a.why === b.why && JSON.stringify( a.dimensionsCm ) === JSON.stringify( b.dimensionsCm );

/**
 * The parcels a cart was packed into, identical ones next to each other counted together:
 * { title: "2 × Carton", detail: "40 × 30 × 15 cm · 12.5 kg each · packed by weight" }.
 */
export function packedLines( packed ) {
	const groups = [];
	for ( const parcel of packed ) {
		const last = groups[ groups.length - 1 ];
		if ( last && sameParcel( last.parcel, parcel ) ) {
			last.count++;
		} else {
			groups.push( { parcel, count: 1 } );
		}
	}
	return groups.map( ( { parcel, count } ) => {
		const size = parcel.dimensionsCm;
		const weight = count > 1 ? /* translators: %s: a weight in kg */ sprintf( __( '%s kg each', DOMAIN ), parcel.weightKg ) : `${ parcel.weightKg } kg`;
		return {
			title: `${ count } × ${ parcel.box }`,
			detail: [ size ? `${ size.length } × ${ size.width } × ${ size.height } cm` : __( 'no size', DOMAIN ), weight, whyPacked( parcel.why ) ].join( ' · ' ),
		};
	} );
}
