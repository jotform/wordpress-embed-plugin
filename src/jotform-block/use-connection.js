import { useEffect, useState } from '@wordpress/element';
import apiFetch from '@wordpress/api-fetch';
import { getBlockType } from '@wordpress/blocks';
import { __ } from '@wordpress/i18n';
import { createConnectionPopup } from '../connect/popup';
import { CONNECTION_CHANGE_EVENT } from '../connect/sign-in';
import onEditorReturn from './on-editor-return';

const settings = window.jotformBlockSettings || {};
const isConnected = ( status ) =>
	Boolean( status?.connected && ! status.needsReconnect );
let state = {
	connected: isConnected( settings.connection ),
	account: settings.connection?.account || null,
	workspaceURL: settings.connection?.workspaceURL || '',
	createFormURL: settings.connection?.createFormURL || '',
	// The status printed with the editor can be stale by the time the first block mounts.
	checking: Boolean( settings.statusURL ),
	busy: false,
	disconnecting: false,
	message: '',
	isError: false,
};
const listeners = new Set();
let popup;
let statusVersion = 0;
let stopRefreshing;
let legacyAccount;

export function getBlockDescription() {
	return state.connected
		? __(
				'Embed a form from your Jotform account. Edits in Jotform update here automatically.',
				'embed-form'
			)
		: __( 'Embed a form from your Jotform account.', 'embed-form' );
}

function update( changes ) {
	const wasConnected = state.connected;
	state = { ...state, ...changes };
	if ( state.connected !== wasConnected ) {
		const blockType = getBlockType( 'jotform/form' );
		if ( blockType ) {
			// Refresh the native inspector description without unregistering blocks.
			window.wp.data
				.dispatch( 'core/blocks' )
				.addBlockTypes( [
					{ ...blockType, description: getBlockDescription() },
				] );
		}
	}
	listeners.forEach( ( listener ) => listener( state ) );
}

async function getAccount( status ) {
	const { account, workspaceURL } = status;
	if ( ! account || account.email !== null || ! settings.connectionPath ) {
		legacyAccount = undefined;
		return account || null;
	}

	// Older connections have no saved email. Share the lookup across editor blocks and refreshes.
	const key = `${ workspaceURL }/${ account.username }`;
	if ( legacyAccount?.key !== key ) {
		const email = apiFetch( { path: settings.connectionPath } )
			.then( ( result ) =>
				result.account?.username === account.username
					? result.account.email
					: ''
			)
			.catch( () => '' );
		legacyAccount = { key, email };
	}
	return { ...account, email: await legacyAccount.email };
}

async function refresh( force = false ) {
	if (
		state.disconnecting ||
		( state.busy && force !== true ) ||
		! settings.statusURL
	) {
		return;
	}
	const version = ++statusVersion;
	try {
		const status = await apiFetch( { url: settings.statusURL } );
		if ( version === statusVersion && listeners.size ) {
			const account = await getAccount( status );
			if ( version !== statusVersion || ! listeners.size ) {
				return;
			}
			update( {
				connected: isConnected( status ),
				account,
				workspaceURL: status.workspaceURL || '',
				createFormURL: status.createFormURL || '',
				checking: false,
			} );
		}
	} catch ( error ) {
		if ( version === statusVersion && listeners.size ) {
			update( {
				message: error.message,
				isError: true,
				checking: false,
			} );
		}
	}
}

function connect() {
	if ( state.disconnecting || ! settings.canConnect || ! settings.connect ) {
		return;
	}
	if ( ! popup ) {
		popup = createConnectionPopup( settings.connect, {
			placement: 'block',
			onBusy: ( busy ) => update( { busy } ),
			onStatus: ( message, isError ) => update( { message, isError } ),
			onConnected: () => {
				// Ignore a status read started before the popup saved the connection.
				++statusVersion;
				update( {
					connected: true,
					account: null,
					workspaceURL: '',
					message: '',
					isError: false,
					checking: false,
				} );
				refresh( true );
			},
		} );
	}
	popup.open();
}

async function disconnect() {
	if (
		! state.connected ||
		state.busy ||
		state.disconnecting ||
		! settings.canConnect ||
		! settings.connectionPath
	) {
		return;
	}
	// Ignore a status read started before the disconnect request.
	++statusVersion;
	update( { disconnecting: true, message: '', isError: false } );
	try {
		await apiFetch( { path: settings.connectionPath, method: 'DELETE' } );
		legacyAccount = undefined;
		update( {
			connected: false,
			account: null,
			workspaceURL: '',
			createFormURL: '',
		} );
	} finally {
		update( { disconnecting: false, checking: false } );
	}
}

// All Jotform blocks in the editor share the site's connection and one popup.
export default function useConnection() {
	const [ connection, setConnection ] = useState( state );
	useEffect( () => {
		listeners.add( setConnection );
		setConnection( state );
		if ( listeners.size === 1 ) {
			const stopReturnRefresh = onEditorReturn( refresh );
			const refreshOnChange = () => refresh();
			window.addEventListener( CONNECTION_CHANGE_EVENT, refreshOnChange );
			stopRefreshing = () => {
				stopReturnRefresh();
				window.removeEventListener(
					CONNECTION_CHANGE_EVENT,
					refreshOnChange
				);
			};
			refresh();
		} else if ( ! state.checking ) {
			// The Classic editor can connect or disconnect the site while blocks are open.
			refresh();
		}
		return () => {
			listeners.delete( setConnection );
			if ( ! listeners.size ) {
				++statusVersion;
				stopRefreshing();
				popup?.destroy();
				popup = undefined;
				state = {
					...state,
					busy: false,
					checking: Boolean( settings.statusURL ),
				};
			}
		};
	}, [] );
	return {
		...connection,
		canConnect: settings.canConnect,
		connect,
		disconnect,
		refresh,
	};
}
