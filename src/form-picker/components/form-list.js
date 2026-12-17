import { __ } from '../i18n';
import { element } from '../dom';
import { formKindIcon } from '../icons';
import { formDetails } from '../format';

/**
 * Selectable, scrollable list of forms. Clicking a form selects it; double-clicking also confirms it.
 *
 * @param {Object}                      options
 * @param {() => Node}                  options.emptyState        Builds what's shown when the list has no forms.
 * @param {(form: Object|null) => void} options.onSelectionChange
 * @param {(form: Object) => void}      options.onConfirm
 */
export const createFormList = ( {
	emptyState,
	onSelectionChange,
	onConfirm,
} ) => {
	const list = element( 'ul', 'jotform-embed-form-list' );
	list.setAttribute( 'aria-label', __( 'Your forms', 'embed-form' ) );
	let selected = null;
	let tail = null;

	const select = ( form ) => {
		selected = form;
		list.querySelectorAll( '.jotform-embed-form-list__option' ).forEach(
			( option ) => {
				const isSelected =
					selected !== null && option.dataset.formId === selected.id;
				option.setAttribute( 'aria-pressed', String( isSelected ) );
			}
		);
		onSelectionChange( selected );
	};

	const item = ( form ) => {
		const option = element( 'button', 'jotform-embed-form-list__option' );
		option.type = 'button';
		option.dataset.formId = form.id;
		option.setAttribute(
			'aria-pressed',
			String( selected !== null && selected.id === form.id )
		);
		option.addEventListener( 'click', () => select( form ) );
		option.addEventListener( 'dblclick', () => onConfirm( form ) );

		const icon = element( 'span', 'jotform-embed-form-list__icon' );
		icon.append( formKindIcon( form.kind ) );
		const text = element( 'span', 'jotform-embed-form-list__text' );
		text.append(
			element(
				'span',
				'jotform-embed-form-list__title',
				form.title || __( 'Untitled form', 'embed-form' )
			),
			element(
				'span',
				'jotform-embed-form-list__details',
				formDetails( form )
			)
		);
		option.append( icon, text );

		const listItem = element( 'li', 'jotform-embed-form-list__item' );
		listItem.append( option );
		return listItem;
	};

	const placeholder = ( nodes, { fill = false } = {} ) => {
		const listItem = element(
			'li',
			fill
				? 'jotform-embed-form-list__placeholder jotform-embed-form-list__placeholder--fill'
				: 'jotform-embed-form-list__placeholder'
		);
		listItem.append( ...nodes );
		return listItem;
	};

	const removeTail = () => {
		if ( tail ) {
			tail.remove();
			tail = null;
		}
	};

	const keepSelectionIfListed = ( forms ) => {
		const stillListed =
			selected === null
				? null
				: forms.find( ( form ) => form.id === selected.id ) || null;
		if ( stillListed !== selected ) {
			selected = stillListed;
			onSelectionChange( selected );
		}
	};

	return {
		element: list,

		/**
		 * Replaces the list. The selection survives when the selected form is still listed.
		 *
		 * @param {Array<Object>} forms
		 */
		setForms( forms ) {
			tail = null;
			keepSelectionIfListed( forms );
			list.replaceChildren(
				...( forms.length > 0
					? forms.map( item )
					: [ placeholder( [ emptyState() ], { fill: true } ) ] )
			);
		},

		/**
		 * Adds forms after the listed ones without re-rendering them, so focus and scroll position stay put.
		 *
		 * @param {Array<Object>} forms
		 */
		appendForms( forms ) {
			removeTail();
			if ( forms.length === 0 ) {
				return;
			}
			list.querySelector(
				'.jotform-embed-form-list__placeholder'
			)?.remove();
			list.append( ...forms.map( item ) );
		},

		/**
		 * Shows the nodes centered in place of the forms, such as a spinner or an error.
		 *
		 * @param {...Node} nodes
		 */
		showPlaceholder( ...nodes ) {
			tail = null;
			list.replaceChildren( placeholder( nodes ) );
			list.scrollTop = 0;
		},

		/**
		 * Shows a node after the last form, such as a spinner while the next page loads.
		 *
		 * @param {Node|null} node Null removes it.
		 */
		setTail( node ) {
			removeTail();
			if ( node ) {
				tail = element( 'li', 'jotform-embed-form-list__tail' );
				tail.append( node );
				list.append( tail );
			}
		},

		selected: () => selected,
	};
};
