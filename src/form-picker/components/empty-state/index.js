import { __ } from '../../i18n';
import { element } from '../../dom';
import noFormsImage from './images/no-forms.png';
import notFoundImage from './images/not-found.png';
import './empty-state.css';

const NO_FORMS_IMAGE = { src: noFormsImage, width: 192, height: 137 };
const NOT_FOUND_IMAGE = { src: notFoundImage, width: 112, height: 126 };

/**
 * Centered illustration, title, description and an optional action, shown where a list has nothing to show.
 * Screen readers announce the title and description when the state appears.
 *
 * @param {Object}                                       options
 * @param {{src: string, width: number, height: number}} options.image            Decorative illustration and its display size.
 * @param {string}                                       options.title
 * @param {string}                                       options.description
 * @param {Node|null}                                    [options.action]         Such as a "Create form" link.
 * @param {boolean}                                      [options.uppercaseTitle]
 * @return {HTMLDivElement} The empty state.
 */
export const createEmptyState = ( {
	image,
	title,
	description,
	action = null,
	uppercaseTitle = false,
} ) => {
	const state = element( 'div', 'jotform-embed-empty-state' );

	const illustration = element( 'img', 'jotform-embed-empty-state__image' );
	illustration.src = image.src;
	illustration.width = image.width;
	illustration.height = image.height;
	illustration.alt = '';
	illustration.decoding = 'async';

	const message = element( 'div', 'jotform-embed-empty-state__message' );
	message.setAttribute( 'role', 'status' );
	message.append(
		element(
			'p',
			uppercaseTitle
				? 'jotform-embed-empty-state__title jotform-embed-empty-state__title--uppercase'
				: 'jotform-embed-empty-state__title',
			title
		),
		element( 'p', 'jotform-embed-empty-state__description', description )
	);

	state.append( illustration, message );
	if ( action ) {
		const actionWrapper = element(
			'div',
			'jotform-embed-empty-state__action'
		);
		actionWrapper.append( action );
		state.append( actionWrapper );
	}
	return state;
};

/**
 * The connected account has no forms.
 *
 * @param {Object}    [options]
 * @param {Node|null} [options.action]
 * @return {HTMLDivElement} The empty state.
 */
export const createNoFormsState = ( { action = null } = {} ) =>
	createEmptyState( {
		image: NO_FORMS_IMAGE,
		title: __( 'You don’t have any forms yet.', 'embed-form' ),
		description: __( 'Your forms will appear here.', 'embed-form' ),
		action,
		uppercaseTitle: true,
	} );

/**
 * A search matched nothing.
 *
 * @param {Object}    [options]
 * @param {Node|null} [options.action]
 * @return {HTMLDivElement} The empty state.
 */
export const createNotFoundState = ( { action = null } = {} ) =>
	createEmptyState( {
		image: NOT_FOUND_IMAGE,
		title: __( 'No results found.', 'embed-form' ),
		description: __( 'We couldn’t find any matching items.', 'embed-form' ),
		action,
	} );
