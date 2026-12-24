import './picker.css';

import {
	openSignIn,
	completeConnection,
	announceConnectionChange,
} from '../connect/sign-in';
import { __ } from './i18n';
import { FormPicker } from './form-picker';
import { fetchConnectionStatus } from './api';
import { shortcodeFor } from './format';

const config = window.jotformEmbedFormPickerConfig;

let picker = null;
let signIn = null;
let opening = false;
// The editor whose button was clicked last; the sign-in window reports to it.
let current = null;

/**
 * Opens Jotform's sign-in window and saves the key it returns. Must run inside a click handler so the browser
 * allows the window.
 *
 * @param {Object}                    handlers
 * @param {() => void}                handlers.onAuthorizing The key arrived and is being checked.
 * @param {() => void}                handlers.onConnected
 * @param {(message: string) => void} handlers.onFailed      Blocked window, denied access or a rejected key.
 * @param {() => void}                handlers.onClosed      The window was closed without a choice.
 */
const connect = ( { onAuthorizing, onConnected, onFailed, onClosed } ) => {
	if ( signIn ) {
		signIn.focus();
		return;
	}
	signIn = openSignIn( config.connect, {
		onKey: async ( data ) => {
			signIn = null;
			onAuthorizing();
			let result;
			try {
				result = await completeConnection(
					config.connect,
					data,
					'picker'
				);
			} catch ( error ) {
				onFailed( error.message );
				return;
			}
			config.connected = true;
			config.createFormURL = result?.createFormURL || '';
			onConnected();
		},
		onDenied: () => {
			signIn = null;
			onFailed( config.connect.i18n.denied );
		},
		onClosed: () => {
			signIn = null;
			onClosed();
		},
	} );
	if ( ! signIn ) {
		onFailed( config.connect.i18n.popupBlocked );
	}
};

const showPicker = () => {
	if ( picker ) {
		return picker;
	}
	const handlers = current;
	picker = new FormPicker( {
		endpoint: config,
		onSelect: ( form ) => {
			picker = null;
			handlers.onSelect( shortcodeFor( form ) );
		},
		onCancel: () => {
			picker = null;
			if ( signIn ) {
				signIn.close();
				signIn = null;
			}
			handlers.onCancel();
		},
		onConnect: config.canConnect ? startSignIn : null,
		onDisconnected: () => {
			config.connected = false;
			announceConnectionChange();
		},
		createFormURL: () => config.createFormURL,
	} );
	picker.open();
	return picker;
};

function startSignIn() {
	connect( {
		onAuthorizing: () =>
			showPicker().showLoading(
				__( 'Connecting your Jotform account…', 'embed-form' )
			),
		onConnected: () => {
			if ( picker ) {
				picker.loadForms();
			}
		},
		onFailed: ( message ) => showPicker().showConnect( { error: message } ),
		onClosed: () => {
			if ( ! picker ) {
				current.onCancel();
			}
		},
	} );
}

window.jotformEmbedFormPicker = {
	// Gutenberg owns its selection lifecycle but uses this same picker implementation and CSS.
	create: ( options ) => new FormPicker( options ),

	/**
	 * Lists the connected account's forms. When the site isn't connected, admins go straight to Jotform's
	 * sign-in window and the list opens once they allow access.
	 *
	 * @param {Object}                      handlers
	 * @param {(shortcode: string) => void} handlers.onSelect Receives the shortcode of the chosen form.
	 * @param {() => void}                  handlers.onCancel Runs when the user leaves without a form.
	 */
	async open( handlers ) {
		if ( ! config || picker || opening ) {
			return;
		}
		current = handlers;
		opening = true;
		try {
			const status = await fetchConnectionStatus( config );
			config.connected = status.connected && ! status.needsReconnect;
			config.createFormURL = status.createFormURL || '';
		} catch {
			// Fall back to the status printed with the editor.
		}
		opening = false;
		if ( config.connected ) {
			showPicker().loadForms();
		} else if ( config.canConnect ) {
			startSignIn();
		} else {
			showPicker().showConnect();
		}
	},
};
