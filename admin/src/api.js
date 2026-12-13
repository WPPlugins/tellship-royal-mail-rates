import apiFetch from '@wordpress/api-fetch';

/** What the page was told of the site (AdminPage). Read when asked, never copied, so a test can set it. */
export const config = () => window.tellshipRoyalMailRates ?? {};
const base = () => `/${ config().restNamespace ?? 'tellship-royal-mail-rates/v1' }`;

/**
 * Every route's refusal has the same body: { error, message, problems? }. apiFetch rejects with that body for a JSON error
 * and with its own { code, message } when there was no usable answer; both are turned into one shape here.
 */
async function call( path, options = {} ) {
	try {
		return await apiFetch( { path: base() + path, ...options } );
	} catch ( failure ) {
		throw {
			code: failure?.error ?? failure?.code ?? 'UNKNOWN',
			message: failure?.message ?? String( failure ),
			problems: Array.isArray( failure?.problems ) ? failure.problems : [],
		};
	}
}

// The only route that asks nothing of the TellShip service: it reads what the site keeps.
export const getConnection = () => call( '/connection' );
export const connect = () => call( '/connect', { method: 'POST' } );
export const getSetup = () => call( '/setup' );
export const getSettings = () => call( '/settings' );
export const saveSettings = ( settings ) => call( '/settings', { method: 'PUT', data: settings } );
export const getUnsizedFormat = () => call( '/unsized-format' );
export const saveUnsizedFormat = ( body ) => call( '/unsized-format', { method: 'PUT', data: body } );
// The site's own, and the check the gateway makes of boxes before they are kept.
export const getPackaging = () => call( '/packaging' );
export const savePackaging = ( packaging ) => call( '/packaging', { method: 'PUT', data: packaging } );
export const testRates = ( cart ) => call( '/test-rates', { method: 'POST', data: cart } );
// The site's own: a search of WooCommerce's products by name or SKU. Nothing here is sent to the rates service.
export const findProducts = ( search ) => call( `/products?${ new URLSearchParams( { search } ) }` );
export const getRateLog = ( query ) => call( `/rate-log?${ new URLSearchParams( query ) }` );
// Each of these two makes one test quote at the rates service, and the quote is written to the rate log as a test.
export const runHealthCheck = () => call( '/diagnostics/health', { method: 'POST' } );
export const getSupportFile = () => call( '/diagnostics/support-file' );
// The site's own: nothing here is sent to the rates service.
export const getLogging = () => call( '/diagnostics/logging' );
export const saveLogging = ( logging ) => call( '/diagnostics/logging', { method: 'PUT', data: logging } );
export const getLogLines = () => call( '/diagnostics/log-lines' );
// The Licence card. Reading asks the TellShip service what the saved key is worth; the key itself never comes back, only its last four characters.
export const getLicence = () => call( '/licence' );
export const activateLicence = ( key ) => call( '/licence', { method: 'PUT', data: { key } } );
export const removeLicence = () => call( '/licence', { method: 'DELETE' } );
