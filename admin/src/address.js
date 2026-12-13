/** The screen named after # and what it should open with: "#/services?x=1". An unknown screen is the overview. */
export function screenAt( hash, screens ) {
	const [ name, query = '' ] = hash.replace( /^#\/?/, '' ).split( '?' );
	if ( ! screens.includes( name ) ) {
		return { screen: 'overview', params: {} };
	}
	return { screen: name, params: Object.fromEntries( new URLSearchParams( query ) ) };
}

export function addressOf( screen, params = {} ) {
	const query = new URLSearchParams( params ).toString();
	return `#/${ screen }${ query ? `?${ query }` : '' }`;
}

/** The Overview's last problem as the Rate log opens it: its group, over the 30 days the Overview looks back, with its row's Details open. */
export function problemAddress( problem ) {
	return addressOf( 'rate-log', { filter: problem.outcome === 'FALLBACK' ? 'fallback' : 'none', period: '30d', open: problem.id } );
}
