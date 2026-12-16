import domReady from '@wordpress/dom-ready';

// Jotform's sign-in window sends "login:<API key>" when the admin allows access and false when they deny it.
const LOGIN_MESSAGE = /^login:([A-Za-z0-9_-]{16,256})$/;
const API_KEY = /^[A-Za-z0-9_-]{16,256}$/;
const WINDOW_FEATURES = 'popup,width=600,height=720';

domReady( () => {
	const config = window.jotformEmbedConnect;
	const button = document.getElementById( 'jotform-embed-connect-button' );
	if ( ! config || ! button ) {
		return;
	}

	const status = document.getElementById( 'jotform-embed-connect-status' );

	let attempt = null;

	const showStatus = ( message, isError ) => {
		status.classList.toggle( 'notice-error', isError );
		status.classList.toggle( 'notice-info', ! isError );
		status.querySelector( 'p' ).textContent = message;
		status.hidden = false;
	};

	const setBusy = ( isBusy ) => {
		button.disabled = isBusy;
	};

	// fullscreen must stay the last parameter of enterpriseLoginQuery.
	const connectURL = () => {
		const authorizeQuery = new URLSearchParams( {
			...config.authorizeQuery,
			ref: window.location.origin,
		} );
		const enterpriseLoginQuery = new URLSearchParams( {
			client_id: config.authorizeQuery.client_id,
			access_type: config.authorizeQuery.access_type,
			popup: '1',
			newEnterpriseStarter: '1',
			fullscreen: '1',
		} );
		const query = new URLSearchParams( authorizeQuery );
		query.set(
			'enterpriseLoginEndpoint',
			`${ config.enterpriseLoginPath }?${ enterpriseLoginQuery }`
		);
		return `https://${ config.entryHost }/api/oauth.php?${ query }`;
	};

	const complete = async ( data ) => {
		const response = await window.fetch( config.completeURL, {
			method: 'POST',
			credentials: 'same-origin',
			headers: {
				'Content-Type': 'application/json',
				'X-WP-Nonce': config.nonce,
			},
			body: JSON.stringify( data ),
		} );
		const body = await response.json().catch( () => null );
		if ( ! response.ok ) {
			throw new Error( body?.message || config.i18n.failed );
		}
		return body;
	};

	const connect = async ( data ) => {
		setBusy( true );
		showStatus( config.i18n.connecting, false );
		try {
			await complete( data );
			window.location.assign( config.connectedURL );
		} catch ( error ) {
			setBusy( false );
			showStatus( error.message, true );
		}
	};

	const endAttempt = () => {
		if ( ! attempt ) {
			return;
		}
		window.removeEventListener( 'message', receive );
		window.clearInterval( attempt.closedTimer );
		if ( ! attempt.popup.closed ) {
			attempt.popup.close();
		}
		attempt = null;
		setBusy( false );
	};

	const receivedKey = ( data ) => {
		if ( typeof data === 'string' ) {
			return data.match( LOGIN_MESSAGE )?.[ 1 ] ?? null;
		}
		const accessToken =
			data?.type === 'allowAuth' ? data.data?.accessToken : null;
		return typeof accessToken === 'string' && API_KEY.test( accessToken )
			? accessToken
			: null;
	};

	// Only the window this page opened may answer.
	function receive( event ) {
		if (
			! attempt ||
			event.source !== attempt.popup ||
			! event.origin.startsWith( 'https://' )
		) {
			return;
		}

		if ( event.data === false || event.data?.type === 'denyAuth' ) {
			endAttempt();
			showStatus( config.i18n.denied, true );
			return;
		}
		const key = receivedKey( event.data );
		if ( ! key ) {
			return;
		}

		endAttempt();
		connect( { key, origin: event.origin } );
	}

	button.addEventListener( 'click', () => {
		if ( attempt ) {
			attempt.popup.focus();
			return;
		}
		status.hidden = true;

		const popup = window.open( connectURL(), '_blank', WINDOW_FEATURES );
		if ( ! popup ) {
			showStatus( config.i18n.popupBlocked, true );
			return;
		}

		attempt = {
			popup,
			closedTimer: window.setInterval( () => {
				if ( popup.closed ) {
					endAttempt();
				}
			}, 500 ),
		};
		setBusy( true );
		window.addEventListener( 'message', receive );
	} );
} );
