import { element, button, focusableIn } from '../dom';
import { closeIcon } from '../icons';

let instances = 0;

/**
 * Dialog shell: header with icon, title, subtitle and close button; a body; and a footer. Traps focus while open
 * and asks to close on Escape, the close button or a click on the backdrop.
 */
export class Modal {
	/**
	 * @param {Object}     options
	 * @param {SVGElement} options.icon
	 * @param {string}     options.title
	 * @param {string}     options.subtitle
	 * @param {string}     options.closeLabel
	 * @param {() => void} options.onRequestClose
	 */
	constructor( { icon, title, subtitle, closeLabel, onRequestClose } ) {
		instances += 1;
		const titleID = `jotform-embed-modal-title-${ instances }`;
		const subtitleID = `jotform-embed-modal-subtitle-${ instances }`;

		this.backdrop = element( 'div', 'jotform-embed-modal-backdrop' );
		this.backdrop.addEventListener( 'mousedown', ( event ) => {
			if ( event.target === this.backdrop ) {
				onRequestClose();
			}
		} );

		this.dialog = element( 'div', 'jotform-embed-modal' );
		this.dialog.setAttribute( 'role', 'dialog' );
		this.dialog.setAttribute( 'aria-modal', 'true' );
		this.dialog.setAttribute( 'aria-labelledby', titleID );
		this.dialog.setAttribute( 'aria-describedby', subtitleID );
		this.dialog.addEventListener( 'keydown', ( event ) => {
			if ( event.key === 'Escape' ) {
				event.stopPropagation();
				onRequestClose();
			} else if ( event.key === 'Tab' ) {
				this.trapFocus( event );
			}
		} );

		const header = element( 'div', 'jotform-embed-modal__header' );
		const iconWrapper = element( 'span', 'jotform-embed-modal__icon' );
		iconWrapper.append( icon );
		const heading = element( 'div', 'jotform-embed-modal__heading' );
		const titleNode = element( 'h2', 'jotform-embed-modal__title', title );
		titleNode.id = titleID;
		const subtitleNode = element(
			'p',
			'jotform-embed-modal__subtitle',
			subtitle
		);
		subtitleNode.id = subtitleID;
		heading.append( titleNode, subtitleNode );
		this.closeButton = button(
			'',
			'jotform-embed-modal__close',
			onRequestClose
		);
		this.closeButton.setAttribute( 'aria-label', closeLabel );
		this.closeButton.append( closeIcon() );
		header.append( iconWrapper, heading, this.closeButton );

		this.body = element( 'div', 'jotform-embed-modal__body' );
		this.footer = element( 'div', 'jotform-embed-modal__footer' );

		this.dialog.append( header, this.body, this.footer );
		this.backdrop.append( this.dialog );
	}

	open() {
		document.body.append( this.backdrop );
		this.closeButton.focus();
	}

	close() {
		this.backdrop.remove();
	}

	/**
	 * Moves focus to the first control in the body, or to the close button when the body has none.
	 */
	focusBody() {
		const [ first ] = focusableIn( this.body );
		( first || this.closeButton ).focus();
	}

	trapFocus( event ) {
		const focusable = focusableIn( this.dialog );
		if ( focusable.length === 0 ) {
			return;
		}
		const first = focusable[ 0 ];
		const last = focusable[ focusable.length - 1 ];
		const active = this.dialog.ownerDocument.activeElement;
		if ( event.shiftKey && active === first ) {
			event.preventDefault();
			last.focus();
		} else if ( ! event.shiftKey && active === last ) {
			event.preventDefault();
			first.focus();
		}
	}
}
