import { element } from '../dom';
import { searchIcon } from '../icons';

/**
 * Search input with a leading icon.
 *
 * @param {Object}                  options
 * @param {string}                  options.placeholder Also the accessible name.
 * @param {number}                  [options.maxLength]
 * @param {(query: string) => void} options.onInput
 */
export const createSearchField = ( { placeholder, maxLength, onInput } ) => {
	const field = element( 'label', 'jotform-embed-search' );
	const icon = element( 'span', 'jotform-embed-search__icon' );
	icon.append( searchIcon() );

	const input = element( 'input', 'jotform-embed-search__input' );
	input.type = 'search';
	input.placeholder = placeholder;
	input.setAttribute( 'aria-label', placeholder );
	input.autocomplete = 'off';
	if ( maxLength ) {
		input.maxLength = maxLength;
	}
	input.addEventListener( 'input', () => onInput( input.value ) );

	field.append( icon, input );
	return { element: field, input };
};
