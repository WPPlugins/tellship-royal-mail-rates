import { __, sprintf } from '@wordpress/i18n';
import { bpsFromPercent, penceFromPounds, percentFromBps, poundsInput } from './format';

const DOMAIN = 'tellship-royal-mail-rates';

/**
 * The settings as the form holds them: every number as the text in its box, so that a half-typed "12." is not lost, and free shipping
 * and the flat rate as a switch plus their fields, so that switching one off does not empty them. There is no fuel surcharge and no
 * country in it: Royal Mail's prices carry none, and the store ships within the United Kingdom.
 */
export function formFromSettings( settings ) {
	return {
		shipFromPostcode: settings.shipFromPostcode ?? '',
		services: settings.services.map( ( service ) => ( {
			code: service.code,
			enabled: service.enabled,
			label: service.label,
			adjustment: percentFromBps( service.adjustmentBps ),
		} ) ),
		ratesShown: settings.ratesShown,
		rounding: settings.rounding,
		freeShippingOn: settings.freeShipping !== null,
		freeShippingFrom: settings.freeShipping ? poundsInput( settings.freeShipping.minOrderValueOre ) : '',
		freeShippingLabel: settings.freeShipping ? settings.freeShipping.label : __( 'Free shipping', DOMAIN ),
		fallbackOn: settings.fallback !== null,
		fallbackPrice: settings.fallback ? poundsInput( settings.fallback.priceOre ) : '',
		fallbackLabel: settings.fallback ? settings.fallback.label : __( 'Delivery', DOMAIN ),
	};
}

/**
 * The settings to save, or the problems that stop the save. Only what the form itself can tell is checked here (a box that does not
 * hold a number); the gateway decides everything else and its problems are shown the same way. What the form does not show (the
 * country and the fuel surcharges) goes back as the gateway gave it.
 *
 * @param {Object} form         The form.
 * @param {Object} loaded       The settings as the gateway last gave them.
 * @param {Object} serviceNames Each service's code and Royal Mail's name for it, for the messages.
 * @return {{settings: Object}|{problems: string[]}} One or the other.
 */
export function settingsFromForm( form, loaded, serviceNames = {} ) {
	const problems = [];
	const percent = ( text, what ) => {
		const bps = bpsFromPercent( text === '' ? '0' : text );
		if ( bps === undefined || bps === null ) {
			/* translators: %s: which percentage box */
			problems.push( sprintf( __( '%s: type a percentage such as 12.5.', DOMAIN ), what ) );
			return 0;
		}
		return bps;
	};
	const money = ( text, what ) => {
		const pence = penceFromPounds( text );
		if ( pence === undefined ) {
			/* translators: %s: which amount box */
			problems.push( sprintf( __( '%s: type an amount in pounds such as 4.95.', DOMAIN ), what ) );
			return 0;
		}
		return pence;
	};
	const kept = Object.fromEntries( loaded.services.map( ( service ) => [ service.code, service ] ) );

	const settings = {
		shipFromCountry: loaded.shipFromCountry,
		shipFromPostcode: form.shipFromPostcode.trim() === '' ? null : form.shipFromPostcode.trim(),
		services: form.services.map( ( service ) => {
			const name = serviceNames[ service.code ] ?? service.code;
			return {
				code: service.code,
				enabled: service.enabled,
				label: service.label,
				/* translators: %s: a Royal Mail service */
				adjustmentBps: percent( service.adjustment, sprintf( __( 'Price adjustment for %s', DOMAIN ), name ) ),
				fuelBps: kept[ service.code ]?.fuelBps ?? null,
			};
		} ),
		fuelBps: loaded.fuelBps ?? null,
		ratesShown: form.ratesShown,
		rounding: form.rounding,
		freeShipping: form.freeShippingOn ? { minOrderValueOre: money( form.freeShippingFrom, __( 'Free shipping threshold', DOMAIN ) ), label: form.freeShippingLabel } : null,
		fallback: form.fallbackOn ? { priceOre: money( form.fallbackPrice, __( 'Fallback price', DOMAIN ) ), label: form.fallbackLabel } : null,
	};
	return problems.length > 0 ? { problems } : { settings };
}
