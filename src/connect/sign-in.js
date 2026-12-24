import { restFetch } from './rest';

const LOGIN_MESSAGE = /^login:([A-Za-z0-9_-]{16,256})$/;
const API_KEY = /^[A-Za-z0-9_-]{16,256}$/;
const WINDOW_FEATURES = 'popup,width=600,height=720';

// fullscreen must stay the last parameter of enterpriseLoginQuery.
const signInURL = ( config ) => {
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

/**
 * Opens Jotform's sign-in window. Exactly one handler runs: onKey with { key, origin } when the admin allows
 * access, onDenied when they deny it, or onClosed when they close the window.
 *
 * @param {Object}                                        config            Connection settings printed by PHP.
 * @param {Object}                                        handlers
 * @param {(data: {key: string, origin: string}) => void} handlers.onKey
 * @param {() => void}                                    handlers.onDenied
 * @param {() => void}                                    handlers.onClosed
 * @return {{focus: () => void, close: () => void}|null} Null when the browser blocks the window.
 */
export const openSignIn = ( config, { onKey, onDenied, onClosed } ) => {
	const popup = window.open( signInURL( config ), '_blank', WINDOW_FEATURES );
	if ( ! popup ) {
		return null;
	}

	let closedTimer = null;

	function receive( event ) {
		if (
			event.source !== popup ||
			! event.origin.startsWith( 'https://' )
		) {
			return;
		}

		if ( event.data === false || event.data?.type === 'denyAuth' ) {
			end();
			onDenied();
			return;
		}
		const key = receivedKey( event.data );
		if ( ! key ) {
			return;
		}

		end();
		onKey( { key, origin: event.origin } );
	}

	function end() {
		window.removeEventListener( 'message', receive );
		window.clearInterval( closedTimer );
		if ( ! popup.closed ) {
			popup.close();
		}
	}

	closedTimer = window.setInterval( () => {
		if ( popup.closed ) {
			end();
			onClosed();
		}
	}, 500 );
	window.addEventListener( 'message', receive );

	return {
		focus: () => popup.focus(),
		close: end,
	};
};

// The Classic picker and Gutenberg blocks are separate scripts on one page, each holding the site's connection.
export const CONNECTION_CHANGE_EVENT = 'jotform-embed-connection-change';

export const announceConnectionChange = () =>
	window.dispatchEvent( new window.CustomEvent( CONNECTION_CHANGE_EVENT ) );

/**
 * Saves the connection on the site.
 *
 * @param {Object}                      config    Connection settings printed by PHP.
 * @param {Object}                      data      { key, origin } from openSignIn.
 * @param {'settings'|'picker'|'block'} placement Where the sign-in started.
 * @return {Promise<Object>} The response body; rejects with a message to show.
 */
export const completeConnection = async ( config, data, placement ) => {
	const { body } = await restFetch(
		config.completeURL,
		{
			method: 'POST',
			headers: { 'Content-Type': 'application/json' },
			body: JSON.stringify( { ...data, placement } ),
		},
		config,
		config.i18n.failed
	);
	announceConnectionChange();
	return body;
};
