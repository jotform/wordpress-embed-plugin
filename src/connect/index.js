import domReady from '@wordpress/dom-ready';

import { openSignIn, completeConnection } from './sign-in';

domReady( () => {
	const config = window.jotformEmbedConnect;
	const button = document.getElementById( 'jotform-embed-connect-button' );
	if ( ! config || ! button ) {
		return;
	}

	const status = document.getElementById( 'jotform-embed-connect-status' );

	let signIn = null;

	const showStatus = ( message, isError ) => {
		status.classList.toggle( 'notice-error', isError );
		status.classList.toggle( 'notice-info', ! isError );
		status.querySelector( 'p' ).textContent = message;
		status.hidden = false;
	};

	const setBusy = ( isBusy ) => {
		button.disabled = isBusy;
	};

	const connect = async ( data ) => {
		showStatus( config.i18n.connecting, false );
		try {
			await completeConnection( config, data, 'settings' );
			window.location.assign( config.connectedURL );
		} catch ( error ) {
			setBusy( false );
			showStatus( error.message, true );
		}
	};

	button.addEventListener( 'click', () => {
		if ( signIn ) {
			signIn.focus();
			return;
		}
		status.hidden = true;

		signIn = openSignIn( config, {
			onKey: ( data ) => {
				signIn = null;
				connect( data );
			},
			onDenied: () => {
				signIn = null;
				setBusy( false );
				showStatus( config.i18n.denied, true );
			},
			onClosed: () => {
				signIn = null;
				setBusy( false );
			},
		} );
		if ( ! signIn ) {
			showStatus( config.i18n.popupBlocked, true );
			return;
		}
		setBusy( true );
	} );
} );
