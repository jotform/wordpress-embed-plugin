/* @jsxRuntime classic */
import * as React from '@wordpress/element';
import apiFetch from '@wordpress/api-fetch';
import { ToggleControl } from '@wordpress/components';
import { __, sprintf } from '@wordpress/i18n';

let themeStylesRequest;

function loadThemeStyles() {
	// Inspector controls remount when selecting blocks. Theme properties are
	// shared by every form in this editor, so reuse their result and request.
	if ( ! themeStylesRequest ) {
		themeStylesRequest = apiFetch( {
			path: '/jotform-embed/v1/theme-styles',
		} ).catch( ( error ) => {
			themeStylesRequest = undefined;
			throw error;
		} );
	}
	return themeStylesRequest;
}

function describeProperties( properties ) {
	const labels = {
		/* translators: %s: font family. */
		font: __( 'Body font %s', 'embed-form' ),
		/* translators: %s: font family. */
		headerFont: __( 'Heading font %s', 'embed-form' ),
		/* translators: %s: font size in pixels. */
		fontsize: __( 'Body font size %s px', 'embed-form' ),
		/* translators: %s: hex color. */
		fontcolor: __( 'Text color %s', 'embed-form' ),
		/* translators: %s: hex color. */
		headerColor: __( 'Heading color %s', 'embed-form' ),
		/* translators: %s: hex color. */
		pageColor: __( 'Page background %s', 'embed-form' ),
		/* translators: %s: hex color. */
		background: __( 'Form background %s', 'embed-form' ),
		/* translators: %s: hex color. */
		buttonBg: __( 'Button background %s', 'embed-form' ),
		/* translators: %s: hex color. */
		buttonText: __( 'Button text %s', 'embed-form' ),
	};

	return Object.entries( labels )
		.filter( ( [ property ] ) => properties[ property ] )
		.map( ( [ property, label ] ) =>
			sprintf( label, properties[ property ] )
		)
		.join( ' · ' );
}

export default function ThemeStylesSetting( { formId, applied, onApplied } ) {
	const [ properties, setProperties ] = React.useState( null );
	const [ applying, setApplying ] = React.useState( false );
	const canApply =
		window.jotformBlockSettings?.canApplyThemeStyles === '1' ||
		window.jotformBlockSettings?.canApplyThemeStyles === true;

	React.useEffect( () => {
		let active = true;
		loadThemeStyles().then(
			( result ) => {
				if ( active ) {
					setProperties( result.properties ?? {} );
				}
			},
			() => {
				if ( active ) {
					setProperties( false );
				}
			}
		);

		return () => {
			active = false;
		};
	}, [] );

	async function updateStyles( apply ) {
		const path = `/jotform-embed/v1/forms/${ formId }/theme-styles`;
		setApplying( true );
		try {
			const result = await apiFetch( {
				path: `${ path }/${ apply ? 'apply' : 'restore' }`,
				method: 'POST',
			} );
			onApplied( formId, result );
		} catch {
			// Keep the current toggle state when the request fails.
		} finally {
			setApplying( false );
		}
	}

	const description = properties && describeProperties( properties );

	return (
		<ToggleControl
			label={ __( 'Use theme styles', 'embed-form' ) }
			checked={ applied }
			disabled={
				applying || ! canApply || ( ! applied && ! description )
			}
			onChange={ updateStyles }
		/>
	);
}
