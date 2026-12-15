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
	const [ feedback, setFeedback ] = React.useState( '' );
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
		setFeedback( '' );
		try {
			const result = await apiFetch( {
				path: `${ path }/${ apply ? 'apply' : 'restore' }`,
				method: 'POST',
			} );
			onApplied( formId, result );
			if ( result.needsGoLive ) {
				setFeedback(
					__(
						'Styles saved to the form draft. Go live in Jotform to show them here.',
						'embed-form'
					)
				);
			} else if ( result.isDraft ) {
				setFeedback(
					__(
						'Styles saved to the form draft. Publish in Jotform to update the preview.',
						'embed-form'
					)
				);
			} else if ( ! apply ) {
				setFeedback(
					__(
						'Previous form styles were restored in Jotform.',
						'embed-form'
					)
				);
			} else if ( result.preservedPalette || result.skippedFont ) {
				const messages = [];
				if ( result.preservedPalette ) {
					messages.push(
						__(
							'The original form text and background colors were kept for readability.',
							'embed-form'
						)
					);
				}
				if ( result.skippedFont ) {
					messages.push(
						__(
							'The theme font is unavailable in Jotform.',
							'embed-form'
						)
					);
				}
				setFeedback( messages.join( ' ' ) );
			}
		} catch ( error ) {
			setFeedback(
				error?.message ||
					__( 'Theme styles could not be applied.', 'embed-form' )
			);
		} finally {
			setApplying( false );
		}
	}

	let help;
	const description = properties && describeProperties( properties );
	if ( applying ) {
		help = applied
			? __( 'Restoring previous form styles…', 'embed-form' )
			: __( 'Applying theme styles…', 'embed-form' );
	} else if ( feedback ) {
		help = feedback;
	}

	return (
		<ToggleControl
			label={ __( 'Use theme styles', 'embed-form' ) }
			checked={ applied }
			disabled={
				applying || ! canApply || ( ! applied && ! description )
			}
			onChange={ updateStyles }
			help={ help }
		/>
	);
}
