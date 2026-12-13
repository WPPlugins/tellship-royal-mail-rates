import { __ } from '@wordpress/i18n';
import { sidesText } from './format';
import { noSizeOnProduct } from './unsized-format';

const DOMAIN = 'tellship-royal-mail-rates';

/**
 * What choosing a found product types into the Test rates form. A product with no size empties the three sides, so nothing is left
 * from the product before. A product with no weight counts as 0 kg at checkout, so it does here.
 */
export function productFill( product ) {
	const { length = '', width = '', height = '' } = product.dimensionsCm ?? {};
	return { weight: String( product.weightKg ?? 0 ), length: String( length ), width: String( width ), height: String( height ) };
}

/** A found product in one line: "Mug (MUG-1) · 0.4 kg · no size" or "Box · 2 kg · 40 x 30 x 20 cm". */
export function productSummary( product ) {
	return [
		product.sku ? `${ product.name } (${ product.sku })` : product.name,
		product.weightKg === null ? __( 'no weight', DOMAIN ) : `${ product.weightKg } kg`,
		product.dimensionsCm ? sidesText( product.dimensionsCm ) : __( 'no size', DOMAIN ),
	].join( ' · ' );
}

/**
 * The sentence for the chosen product when it has no size and the three sides are still empty, so the cart goes as the saved format.
 * Null when no product was chosen, it has a size, a side was typed since, or the saved format is not known.
 *
 * @param {Object|null} chosen The product chosen, as the products route gives it.
 * @param {Object}      form   The form's length, width and height as typed.
 * @param {Object|null} answer The unsized-format route's answer.
 * @param {boolean}     boxInUse Whether a box is in use: the product then goes in a box by its weight.
 */
export function noSizeNote( chosen, form, answer, boxInUse = false ) {
	const sidesTyped = [ form.length, form.width, form.height ].some( ( side ) => side.trim() !== '' );
	return chosen && ! chosen.dimensionsCm && ! sidesTyped ? noSizeOnProduct( answer, boxInUse ) : null;
}
