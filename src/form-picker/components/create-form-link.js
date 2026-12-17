import { element } from '../dom';
import { plusIcon } from '../icons';

/**
 * "Create new form" link that opens Jotform's form builder in a new tab.
 *
 * @param {Object}     options
 * @param {string}     options.href    Jotform's create form page on the connected account's domain.
 * @param {string}     options.label
 * @param {() => void} options.onClick
 * @return {HTMLAnchorElement} The link.
 */
export const createFormLink = ( { href, label, onClick } ) => {
	const link = element( 'a', 'jotform-embed-create-form' );
	link.href = href;
	link.target = '_blank';
	link.rel = 'noopener noreferrer';
	link.addEventListener( 'click', onClick );

	const icon = element( 'span', 'jotform-embed-create-form__icon' );
	icon.append( plusIcon() );
	link.append( icon, element( 'span', '', label ) );
	return link;
};
