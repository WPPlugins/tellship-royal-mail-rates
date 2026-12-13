import { __, sprintf } from '@wordpress/i18n';
import { dated, timeOf, twoDigits } from './rate-log-wording';

const DOMAIN = 'tellship-royal-mail-rates';

/**
 * The pill of a check's state: what it says and the colour it has.
 *
 * @param {string} status ok, check or fail; any other is a check.
 * @return {{tone: string, label: string}} The pill.
 */
export function healthState( status ) {
	const states = {
		ok: { tone: 'ok', label: __( 'OK', DOMAIN ) },
		check: { tone: 'warn', label: __( 'Check', DOMAIN ) },
		fail: { tone: 'bad', label: __( 'Needs you', DOMAIN ) },
	};
	return states[ status ] ?? states.check;
}

/**
 * What the note under "How much to record" says: until when everything is recorded while it is, else what choosing it does.
 *
 * @param {number|null|undefined} everythingUntil When "Everything" switches itself off, in unix seconds; null when it is not on.
 * @param {Date}                  now             The time now.
 * @return {string} The sentence.
 */
export function everythingHint( everythingUntil, now = new Date() ) {
	if ( ! everythingUntil ) {
		return __( '“Everything” records each request and answer in full and switches itself back after 24 hours.', DOMAIN );
	}
	/* translators: %s: a time */
	return sprintf( __( 'Recording everything until %s, then problems and fallbacks again.', DOMAIN ), timeOf( everythingUntil, now ) );
}

/**
 * One line of the plugin's log as the screen shows it: the time to the second, the level, the text.
 *
 * @param {{at: number, severity: string, line: string}} entry One of the recent log lines.
 * @param {Date}                                         now   The time now.
 * @return {string} The line.
 */
export function logLineText( { at, severity, line }, now = new Date() ) {
	const levels = { error: 'ERROR', warning: 'WARN', info: 'INFO', debug: 'DEBUG' };
	const time = new Date( at * 1000 );
	const clock = `${ twoDigits( time.getHours() ) }:${ twoDigits( time.getMinutes() ) }:${ twoDigits( time.getSeconds() ) }`;
	return `${ dated( time, clock, now ) } ${ ( levels[ severity ] ?? severity.toUpperCase() ).padEnd( 5 ) } ${ line }`;
}
