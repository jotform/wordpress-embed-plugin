import { __ } from './i18n';
import { element, button } from './dom';
import { jotformIcon } from './icons';
import { fetchForms } from './api';
import { track } from './track';
import { Modal } from './components/modal';
import { createSearchField } from './components/search-field';
import { createFormList } from './components/form-list';
import { createFormLink } from './components/create-form-link';
import { createSpinner } from './components/spinner';
import {
	createNoFormsState,
	createNotFoundState,
} from './components/empty-state';

const NOT_CONNECTED = 'jotform_not_connected';
const NEEDS_RECONNECT = 'jotform_needs_reconnect';
const SEARCH_DELAY = 300;
const SEARCH_MAX_LENGTH = 100;
const MAX_EMPTY_PAGES = 5;
// Distance from the bottom of the list, in pixels, at which the next page starts loading.
const LOAD_MORE_THRESHOLD = 200;

/**
 * "Select a Form" dialog listing the connected Jotform account's forms.
 *
 * The picker only lists forms. Signing in belongs to the caller: when the first load finds the site disconnected,
 * the picker closes and calls onConnect; later it shows a connect prompt whose button calls onConnect.
 */
export class FormPicker {
	/**
	 * @param {Object}                                               options
	 * @param {{formsURL: string, eventURL?: string, nonce: string}} options.endpoint       The jotform/v1 forms and event routes.
	 * @param {(form: Object) => void}                               options.onSelect       Runs after the picker closes with a form.
	 * @param {() => void}                                           options.onCancel       Runs after the picker closes without one.
	 * @param {(() => void)|null}                                    options.onConnect      Starts sign-in; null when the user can't connect.
	 * @param {() => void}                                           options.onDisconnected The site's connection is missing or rejected.
	 * @param {() => string}                                         options.createFormURL  Jotform's create form page; empty hides the link.
	 */
	constructor( {
		endpoint,
		onSelect,
		onCancel,
		onConnect,
		onDisconnected,
		createFormURL,
	} ) {
		this.endpoint = endpoint;
		this.onSelect = onSelect;
		this.onCancel = onCancel;
		this.onConnect = onConnect;
		this.onDisconnected = onDisconnected;
		this.createFormURL = createFormURL;
		this.isOpen = false;
		// Only the load right after the click that opened the picker may open Jotform's sign-in window.
		this.signInIfDisconnected = false;
		this.forms = [];
		this.nextOffset = 0;
		this.query = '';
		this.searchTimer = null;
		this.loading = false;
		this.loadMoreFailed = false;
		this.reloadOnReturn = false;
		this.handleReturn = () => {
			if ( this.reloadOnReturn ) {
				this.reloadOnReturn = false;
				this.reload();
			}
		};

		this.modal = new Modal( {
			icon: jotformIcon(),
			title: __( 'Select a Form', 'embed-form' ),
			subtitle: __(
				'Select the form you want to embed on this page',
				'embed-form'
			),
			closeLabel: __( 'Close', 'embed-form' ),
			onRequestClose: () => this.cancel(),
		} );

		this.status = element( 'p', 'jotform-embed-picker__status' );
		this.status.setAttribute( 'role', 'status' );
		this.status.setAttribute( 'aria-live', 'polite' );
		this.content = element( 'div', 'jotform-embed-picker__content' );
		this.modal.body.append( this.status, this.content );

		this.search = createSearchField( {
			placeholder: __( 'Search in your forms', 'embed-form' ),
			maxLength: SEARCH_MAX_LENGTH,
			onInput: ( query ) => this.scheduleSearch( query ),
		} );
		this.list = createFormList( {
			emptyState: () =>
				createNotFoundState( {
					action: this.createLink( 'not_found' ),
				} ),
			onSelectionChange: ( form ) => {
				this.continueButton.disabled = form === null;
			},
			onConfirm: ( form ) => this.confirm( form ),
		} );
		this.list.element.addEventListener( 'scroll', () =>
			this.loadMoreIfNearEnd()
		);
		this.create = element( 'div', 'jotform-embed-picker__create' );
		const toolbar = element( 'div', 'jotform-embed-picker__toolbar' );
		toolbar.append( this.search.element, this.create );
		this.listView = element( 'div', 'jotform-embed-picker__list-view' );
		this.listView.append( toolbar, this.list.element );

		this.continueButton = button(
			__( 'Continue', 'embed-form' ),
			'jotform-embed-button jotform-embed-button--continue',
			() => {
				const form = this.list.selected();
				if ( form ) {
					this.confirm( form );
				}
			}
		);
		this.continueButton.disabled = true;
		this.modal.footer.append(
			button(
				__( 'Cancel', 'embed-form' ),
				'jotform-embed-button jotform-embed-button--secondary',
				() => this.cancel()
			),
			this.continueButton
		);
	}

	open() {
		this.isOpen = true;
		this.signInIfDisconnected = true;
		window.addEventListener( 'focus', this.handleReturn );
		this.modal.open();
		track( this.endpoint, 'picker_opened' );
	}

	cancel() {
		if ( this.finish() ) {
			this.onCancel();
		}
	}

	confirm( form ) {
		if ( this.finish() ) {
			track( this.endpoint, 'form_inserted', { formID: form.id } );
			this.onSelect( form );
		}
	}

	/**
	 * @return {boolean} False when the picker was already closed.
	 */
	finish() {
		if ( ! this.isOpen ) {
			return false;
		}
		this.isOpen = false;
		this.loading = false;
		this.reloadOnReturn = false;
		window.clearTimeout( this.searchTimer );
		window.removeEventListener( 'focus', this.handleReturn );
		this.modal.close();
		return true;
	}

	/**
	 * A form created in the new tab shows up in the list when the user comes back.
	 *
	 * @param {'toolbar'|'no_forms'|'not_found'} placement Where the link is shown.
	 * @return {HTMLAnchorElement|null} Null when the connected account's domain isn't known.
	 */
	createLink( placement ) {
		const href = this.createFormURL();
		if ( ! href ) {
			return null;
		}
		return createFormLink( {
			href,
			label: __( 'Create form', 'embed-form' ),
			onClick: () => {
				this.reloadOnReturn = true;
				track( this.endpoint, 'create_form_clicked', { placement } );
			},
		} );
	}

	setStatus( message, isError = false ) {
		this.status.textContent = message || '';
		this.status.classList.toggle( 'is-error', isError );
	}

	/**
	 * @param {Array<Node>} nodes
	 * @param {Object}      [options]
	 * @param {boolean}     [options.listHeight] Sizes the content to the list view, for the list and empty states.
	 */
	showContent( nodes, { listHeight = false } = {} ) {
		this.content.classList.toggle(
			'jotform-embed-picker__content--list-height',
			listHeight
		);
		this.content.replaceChildren( ...nodes );
		this.continueButton.disabled = this.list.selected() === null;
		this.modal.focusBody();
	}

	/**
	 * A spinner in place of the list, the same size as while the forms load.
	 *
	 * @param {string} label What is loading, for screen readers.
	 */
	showLoading( label ) {
		this.setStatus( '' );
		const loading = element( 'div', 'jotform-embed-picker__loading' );
		loading.append( createSpinner( { label } ) );
		this.showContent( [ loading ], { listHeight: true } );
		this.continueButton.disabled = true;
	}

	/**
	 * @param {Object}  [options]
	 * @param {boolean} [options.reconnect] Jotform rejected the saved connection.
	 * @param {string}  [options.error]     Why the last attempt failed.
	 */
	showConnect( { reconnect = false, error = '' } = {} ) {
		const nodes = [];
		if ( this.onConnect ) {
			nodes.push(
				element(
					'p',
					'jotform-embed-picker__message',
					reconnect
						? __(
								'Jotform no longer accepts this site’s connection. Reconnect to choose from your forms.',
								'embed-form'
							)
						: __(
								'Connect your Jotform account to choose from your forms. EU, HIPAA and Jotform Enterprise accounts are supported.',
								'embed-form'
							)
				),
				button(
					reconnect
						? __( 'Reconnect', 'embed-form' )
						: __( 'Connect to Jotform', 'embed-form' ),
					'jotform-embed-button jotform-embed-button--primary',
					() => this.onConnect()
				)
			);
		} else {
			nodes.push(
				element(
					'p',
					'jotform-embed-picker__message',
					__(
						'A site administrator can connect a Jotform account on the Jotform settings page.',
						'embed-form'
					)
				)
			);
		}
		this.setStatus( error, error !== '' );
		this.continueButton.disabled = true;
		this.showContent( nodes );
	}

	isShowingList() {
		return this.listView.parentNode === this.content;
	}

	/**
	 * Lists the account's newest forms and clears the search.
	 */
	loadForms() {
		window.clearTimeout( this.searchTimer );
		this.query = '';
		this.search.input.value = '';
		return this.reload();
	}

	/**
	 * Loads the first page again for the current search, with a spinner in place of the forms.
	 */
	reload() {
		this.forms = [];
		this.nextOffset = 0;
		this.loadMoreFailed = false;
		this.setStatus( '' );
		this.continueButton.disabled = true;
		const listHadFocus = this.list.element.contains(
			this.list.element.ownerDocument.activeElement
		);
		this.list.showPlaceholder(
			createSpinner( {
				label: __( 'Loading your forms…', 'embed-form' ),
			} )
		);
		if ( ! this.isShowingList() ) {
			this.create.replaceChildren(
				...[ this.createLink( 'toolbar' ) ].filter( Boolean )
			);
			this.showContent( [ this.listView ], { listHeight: true } );
		} else if ( listHadFocus ) {
			this.search.input.focus();
		}
		return this.loadPage();
	}

	/**
	 * Loads the next page when the list is scrolled close to its end, or when the forms don't fill the list.
	 */
	loadMoreIfNearEnd() {
		if (
			this.loading ||
			this.loadMoreFailed ||
			this.nextOffset === null ||
			! this.isShowingList()
		) {
			return;
		}
		const list = this.list.element;
		const remaining =
			list.scrollHeight - list.scrollTop - list.clientHeight;
		if ( remaining <= LOAD_MORE_THRESHOLD ) {
			this.loadMore();
		}
	}

	loadMore() {
		this.loadMoreFailed = false;
		const list = this.list.element;
		const tail = list.querySelector( '.jotform-embed-form-list__tail' );
		if ( tail && tail.contains( list.ownerDocument.activeElement ) ) {
			const options = list.querySelectorAll(
				'.jotform-embed-form-list__option'
			);
			options[ options.length - 1 ]?.focus();
		}
		const atEnd =
			list.scrollHeight - list.scrollTop - list.clientHeight <= 1;
		this.list.setTail(
			createSpinner( {
				label: __( 'Loading more forms…', 'embed-form' ),
				size: 'small',
			} )
		);
		if ( atEnd ) {
			list.scrollTop = list.scrollHeight;
		}
		return this.loadPage();
	}

	scheduleSearch( value ) {
		window.clearTimeout( this.searchTimer );
		this.searchTimer = window.setTimeout( () => {
			const query = value.trim();
			if ( query !== this.query ) {
				this.query = query;
				this.reload();
			}
		}, SEARCH_DELAY );
	}

	/**
	 * Fetches the page at nextOffset. A page can come back empty when none of its forms can be embedded, so a few
	 * more pages are tried before giving up on this attempt. While nothing is listed yet, the spinner stays and
	 * loading continues until a form or the end of the list turns up.
	 */
	async loadPage() {
		this.request = ( this.request || 0 ) + 1;
		const request = this.request;
		const isCurrent = () => this.isOpen && request === this.request;
		const query = this.query;
		const isFirstPage = this.forms.length === 0;
		let offset = this.nextOffset;
		let page;
		this.loading = true;
		try {
			for ( let attempt = 0; attempt < MAX_EMPTY_PAGES; attempt++ ) {
				page = await fetchForms( this.endpoint, {
					offset,
					search: query,
				} );
				if (
					page.forms.length > 0 ||
					page.nextOffset === null ||
					! isCurrent()
				) {
					break;
				}
				offset = page.nextOffset;
			}
		} catch ( error ) {
			if ( isCurrent() ) {
				this.loading = false;
				this.handleLoadError( error, isFirstPage );
			}
			return;
		}
		if ( ! isCurrent() ) {
			return;
		}
		this.loading = false;
		this.signInIfDisconnected = false;

		this.forms = this.forms.concat( page.forms );
		this.nextOffset = page.nextOffset;
		if ( this.forms.length === 0 && page.nextOffset !== null ) {
			await this.loadPage();
			return;
		}
		if ( this.forms.length === 0 && query === '' ) {
			this.showEmptyAccount();
			return;
		}

		if ( isFirstPage ) {
			this.list.setForms( this.forms );
		} else {
			this.list.appendForms( page.forms );
		}
		this.continueButton.disabled = this.list.selected() === null;
		this.loadMoreIfNearEnd();
	}

	showEmptyAccount() {
		this.continueButton.disabled = true;
		this.showContent(
			[ createNoFormsState( { action: this.createLink( 'no_forms' ) } ) ],
			{ listHeight: true }
		);
	}

	/**
	 * @param {Error & {code?: string}} error
	 * @param {boolean}                 isFirstPage False when the next page of an existing list failed.
	 */
	handleLoadError( error, isFirstPage ) {
		const signIn = this.signInIfDisconnected && this.onConnect;
		this.signInIfDisconnected = false;
		if ( error.code === NOT_CONNECTED || error.code === NEEDS_RECONNECT ) {
			this.onDisconnected();
			if ( signIn ) {
				this.cancel();
				this.onConnect();
				return;
			}
			this.showConnect( { reconnect: error.code === NEEDS_RECONNECT } );
			return;
		}

		const retry = ( label, onRetry ) =>
			button(
				label,
				'jotform-embed-button jotform-embed-button--secondary',
				onRetry
			);
		const message = element(
			'p',
			'jotform-embed-form-list__error',
			error.message
		);
		if ( isFirstPage ) {
			this.list.showPlaceholder(
				message,
				retry( __( 'Try again', 'embed-form' ), () => this.reload() )
			);
			return;
		}

		// Scrolling doesn't retry a failed page; the button does.
		this.loadMoreFailed = true;
		const tail = element( 'div', 'jotform-embed-form-list__retry' );
		tail.append(
			message,
			retry( __( 'Try again', 'embed-form' ), () => this.loadMore() )
		);
		this.list.setTail( tail );
	}
}
