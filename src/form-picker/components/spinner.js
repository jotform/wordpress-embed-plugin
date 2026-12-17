import { element } from '../dom';

/**
 * Loading indicator. Screen readers announce the label; sighted users see a spinning ring.
 *
 * @param {Object}            options
 * @param {string}            options.label
 * @param {'large' | 'small'} [options.size]
 * @return {HTMLSpanElement} The spinner.
 */
export const createSpinner = ( { label, size = 'large' } ) => {
	const spinner = element(
		'span',
		`jotform-embed-spinner jotform-embed-spinner--${ size }`
	);
	spinner.setAttribute( 'role', 'status' );
	spinner.append(
		element( 'span', 'jotform-embed-spinner__ring' ),
		element( 'span', 'jotform-embed-visually-hidden', label )
	);
	return spinner;
};
