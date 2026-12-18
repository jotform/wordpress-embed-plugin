import { useEffect, useState } from '@wordpress/element';
import apiFetch from '@wordpress/api-fetch';
import { getBlockType } from '@wordpress/blocks';
import { __ } from '@wordpress/i18n';
import { createConnectionPopup } from '../connect/popup';
import onEditorReturn from './on-editor-return';

const settings = window.jotformBlockSettings || {};
const isConnected = ( status ) =>
	Boolean( status?.connected && ! status.needsReconnect );
let state = {
	connected: isConnected( settings.connection ),
	workspaceURL: settings.connection?.workspaceURL || '',
	createFormURL: settings.connection?.createFormURL || '',
	busy: false,
	message: '',
	isError: false,
};
const listeners = new Set();
let popup;
let statusVersion = 0;
let stopRefreshing;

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

async function refresh( force = false ) {
	if ( ( state.busy && force !== true ) || ! settings.statusURL ) {
		return;
	}
	const version = ++statusVersion;
	try {
		const status = await apiFetch( { url: settings.statusURL } );
		if ( version === statusVersion && listeners.size ) {
			update( {
				connected: isConnected( status ),
				workspaceURL: status.workspaceURL || '',
				createFormURL: status.createFormURL || '',
			} );
		}
	} catch ( error ) {
		if ( version === statusVersion && listeners.size ) {
			update( { message: error.message, isError: true } );
		}
	}
}

function connect() {
	if ( ! settings.canConnect || ! settings.connect ) {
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
					workspaceURL: '',
					message: '',
					isError: false,
				} );
				refresh( true );
			},
		} );
	}
	popup.open();
}

// All Jotform blocks in the editor share the site's connection and one popup.
export default function useConnection() {
	const [ connection, setConnection ] = useState( state );
	useEffect( () => {
		listeners.add( setConnection );
		setConnection( state );
		if ( listeners.size === 1 ) {
			stopRefreshing = onEditorReturn( refresh );
			refresh();
		}
		return () => {
			listeners.delete( setConnection );
			if ( ! listeners.size ) {
				++statusVersion;
				stopRefreshing();
				popup?.destroy();
				popup = undefined;
				state = { ...state, busy: false };
			}
		};
	}, [] );
	return { ...connection, canConnect: settings.canConnect, connect, refresh };
}
