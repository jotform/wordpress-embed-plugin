import { openSignIn, completeConnection } from './sign-in';

export function createConnectionPopup(
	config,
	{ placement, onStatus, onBusy, onConnected }
) {
	let signIn = null;
	let destroyed = false;
	let completing = false;

	const complete = async ( data ) => {
		completing = true;
		onBusy( true );
		onStatus( config.i18n.connecting, false );
		try {
			await completeConnection( config, data, placement );
			if ( ! destroyed ) {
				onConnected();
			}
		} catch ( error ) {
			if ( ! destroyed ) {
				onStatus( error.message, true );
			}
		} finally {
			completing = false;
			if ( ! destroyed ) {
				onBusy( false );
			}
		}
	};

	return {
		open() {
			if ( destroyed || completing ) {
				return;
			}
			if ( signIn ) {
				signIn.focus();
				return;
			}
			onStatus( '', false );
			signIn = openSignIn( config, {
				onKey: ( data ) => {
					signIn = null;
					complete( data );
				},
				onDenied: () => {
					signIn = null;
					onBusy( false );
					onStatus( config.i18n.denied, true );
				},
				onClosed: () => {
					signIn = null;
					onBusy( false );
				},
			} );
			if ( ! signIn ) {
				onStatus( config.i18n.popupBlocked, true );
				return;
			}
			onBusy( true );
		},
		destroy() {
			destroyed = true;
			signIn?.close();
			signIn = null;
		},
	};
}
