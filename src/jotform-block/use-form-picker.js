import { useEffect, useRef } from '@wordpress/element';
import { FormPicker } from '../form-picker/form-picker';

// Each block owns its picker so closing or removing one cannot select a form in another block.
export default function useFormPicker( connection, onSelect ) {
	const pickerRef = useRef();
	const current = useRef();
	current.current = { connection, onSelect };

	useEffect( () => () => pickerRef.current?.finish(), [] );
	useEffect( () => {
		const picker = pickerRef.current;
		if ( picker?.isOpen && connection.connected ) {
			picker.loadForms();
		}
	}, [ connection.connected ] );

	return ( event ) => {
		if ( pickerRef.current?.isOpen ) {
			return;
		}
		const trigger = event.currentTarget;
		const restoreFocus = () => {
			pickerRef.current = undefined;
			if ( trigger.isConnected ) {
				trigger.focus();
			}
		};
		const picker = new FormPicker( {
			endpoint: window.jotformBlockSettings.formPicker,
			onSelect: ( form ) => {
				restoreFocus();
				current.current.onSelect( form );
			},
			onCancel: restoreFocus,
			onConnect: connection.canConnect
				? () => current.current.connection.connect()
				: null,
			onDisconnected: () => current.current.connection.refresh(),
			createFormURL: () => current.current.connection.createFormURL,
		} );
		pickerRef.current = picker;
		picker.open();
		picker.loadForms();
	};
}
