import { useCallback, useEffect, useState } from '@wordpress/element';
import apiFetch from '@wordpress/api-fetch';
import onEditorReturn from './on-editor-return';

const formsPath = window.jotformBlockSettings?.formsPath;
const previewPath = window.jotformBlockSettings?.previewPath;
const details = new Map();

export function useSelectedForm( formId, connected ) {
	const [ state, setState ] = useState( {
		formId,
		form: null,
		error: null,
		loading: Boolean( connected && formId ),
	} );
	const [ retry, setRetry ] = useState( 0 );
	const refresh = useCallback( () => {
		details.delete( formId );
		setRetry( ( value ) => value + 1 );
	}, [ formId ] );
	useEffect( () => onEditorReturn( refresh ), [ refresh ] );
	useEffect( () => {
		let active = true;
		if ( ! connected ) {
			details.clear();
		}
		if ( ! connected || ! formId ) {
			setState( { formId, form: null, error: null, loading: false } );
			return;
		}
		// Keep the selected preview mounted during background refreshes.
		setState( ( current ) => ( {
			formId,
			form: current.form?.id === formId ? current.form : null,
			error: null,
			loading: true,
		} ) );
		if ( ! details.has( formId ) ) {
			const request = apiFetch( {
				path: `${ formsPath }/${ encodeURIComponent( formId ) }`,
			} );
			details.set( formId, request );
			request.catch( () => {
				if ( details.get( formId ) === request ) {
					details.delete( formId );
				}
			} );
		}
		details.get( formId ).then(
			( form ) =>
				active &&
				setState( { formId, form, loading: false, error: null } ),
			( error ) =>
				active &&
				setState( { formId, form: null, loading: false, error } )
		);
		return () => {
			active = false;
		};
	}, [ formId, connected, retry ] );
	return {
		form: connected && state.form?.id === formId ? state.form : null,
		error: connected && state.formId === formId ? state.error : null,
		loading: Boolean(
			connected && formId && ( state.formId !== formId || state.loading )
		),
		refresh,
	};
}

export function useSavedFormPreview( attributes, enabled ) {
	const {
		formId,
		formHost = '',
		formTitle = '',
		showBackground = true,
	} = attributes;
	const params = new URLSearchParams( {
		formHost,
		formTitle,
		showBackground,
	} );
	const path =
		enabled && formId
			? `${ previewPath }/${ encodeURIComponent( formId ) }?${ params }`
			: '';
	const [ result, setResult ] = useState( null );
	const [ retry, setRetry ] = useState( 0 );
	useEffect( () => {
		if ( ! path ) {
			return;
		}
		let active = true;
		apiFetch( { path } ).then(
			( { markup } ) => active && setResult( { path, retry, markup } ),
			( error ) => active && setResult( { path, retry, error } )
		);
		return () => {
			active = false;
		};
	}, [ path, retry ] );
	const current =
		path && result?.path === path && result.retry === retry ? result : null;
	return {
		markup: current?.markup,
		error: current?.error,
		loading: Boolean( path && ! current ),
		refresh: () => setRetry( ( value ) => value + 1 ),
	};
}
