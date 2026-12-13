/**
 * Where the plugin's page stands with the store's connection, as a plain reducer so that it is tested without a browser.
 * Phases: reading (asking the site, not the service, whether the store is connected), not-connected (the Connect card),
 * connecting (the button is pressed and cannot be pressed again), failed (the card, with the failure above it), connected (the tabs).
 */
export const initialConnection = { phase: 'reading', failure: null, storeId: null, justConnected: false };

/** Whether the Connect button takes a press now. */
export const canPress = ( state ) => state.phase === 'not-connected' || state.phase === 'failed';

export function connectionReducer( state, action ) {
	switch ( action.type ) {
		case 'read':
			return action.connection.connected
				? { ...state, phase: 'connected', failure: null, storeId: action.connection.storeId ?? null }
				: { ...state, phase: 'not-connected', failure: null };
		case 'read-failed':
			return { ...state, phase: 'failed', failure: action.failure };
		case 'press':
			return canPress( state ) ? { ...state, phase: 'connecting', failure: null } : state;
		case 'failed':
			return { ...state, phase: 'failed', failure: action.failure };
		case 'connected':
			return { ...state, phase: 'connected', failure: null, storeId: action.connection.storeId ?? null, justConnected: true };
		case 'welcomed':
			return { ...state, justConnected: false };
		default:
			return state;
	}
}
