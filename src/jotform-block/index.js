/* @jsxRuntime classic */
import * as React from '@wordpress/element';
import { BlockControls, InspectorControls } from '@wordpress/block-editor';
import { Button, Notice, Spinner, Toolbar } from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import { useSavedFormPreview, useSelectedForm } from './use-forms';
import useFormPicker from './use-form-picker';
import FormSetup from './components/form-setup';
import ConnectAccount, { AccountPanel } from './components/connect-account';
import useConnection from './use-connection';
import BlockSettings from './components/block-settings';
import { connectFormResize } from './embed-resize';
import onEditorReturn from './on-editor-return';
import './editor.scss';

function handleLearnMore() {
	// TODO: Open the Jotform blocks documentation once its URL is confirmed.
}

function refreshPreviewMarkup( markup, revision ) {
	const template = document.createElement( 'template' );
	template.innerHTML = markup;
	const iframe = template.content.querySelector( 'iframe[src]' );
	if ( ! iframe ) {
		return markup;
	}
	const url = new URL( iframe.src );
	url.searchParams.set( '_jotformPreview', revision );
	iframe.src = url.href;
	return template.innerHTML;
}

export default function JotformBlock( {
	className,
	attributes,
	setAttributes,
	isSelected,
} ) {
	const connection = useConnection();
	const refreshConnection = connection.refresh;
	const selected = useSelectedForm( attributes.formId, connection.connected );
	const form = selected.form;
	const selectForm = ( selection ) => {
		setAttributes( {
			formId: selection?.id || '',
			formHost: selection?.host || '',
			formTitle: selection?.title || '',
			formWidth: undefined,
		} );
	};
	const openPicker = useFormPicker( connection, selectForm );
	React.useEffect( () => {
		if (
			form &&
			( attributes.formHost !== form.host ||
				attributes.formTitle !== form.title ||
				attributes.formWidth !== ( form.width ?? undefined ) )
		) {
			setAttributes( {
				formHost: form.host,
				formTitle: form.title,
				formWidth: form.width ?? undefined,
			} );
		}
	}, [
		form,
		attributes.formHost,
		attributes.formTitle,
		attributes.formWidth,
		setAttributes,
	] );
	const requestError = selected.error;
	React.useEffect( () => {
		if (
			requestError &&
			[ 'jotform_not_connected', 'jotform_needs_reconnect' ].includes(
				requestError.code
			)
		) {
			refreshConnection();
		}
	}, [ requestError, refreshConnection ] );

	const {
		formId,
		showBackground,
		align,
		customWidth,
		height,
		alignment,
		verticalMargin,
	} = attributes;
	const savedPreview = useSavedFormPreview(
		attributes,
		! connection.connected
	);
	const { loading, error, refresh } = connection.connected
		? selected
		: savedPreview;
	const connectedMarkup = showBackground
		? form?.markup
		: form?.transparentMarkup;
	const markup = connection.connected ? connectedMarkup : savedPreview.markup;
	const checkingConnection = connection.checking && ! formId;
	const showSetup = connection.connected && ! checkingConnection;
	const showConnectSetup =
		! connection.connected && ! formId && ! checkingConnection;
	const formWidth = connection.connected ? form?.width : attributes.formWidth;
	const isCustom = align === 'full';
	const fitToForm = ! align;
	const autoHeight = fitToForm || height === undefined;
	const contentSize = window.jotformBlockSettings?.contentSize || '100%';
	const customSize =
		customWidth === undefined ? contentSize : `${ customWidth }px`;
	const contentWidthRef = React.useRef();
	const frameRef = React.useRef();
	const selectedFormId = React.useRef();
	selectedFormId.current = attributes.formId;
	const [ formHeight, setFormHeight ] = React.useState( height ?? 640 );
	const [ previewUpdate, setPreviewUpdate ] = React.useState( null );
	const draftUpdateFormId = React.useRef( null );
	const refreshPreview = React.useCallback( ( id ) => {
		const now = Date.now();
		setPreviewUpdate( ( current ) => ( {
			formId: id,
			revision: Math.max( now, ( current?.revision ?? 0 ) + 1 ),
		} ) );
	}, [] );
	const previewRevision =
		previewUpdate && previewUpdate.formId === formId
			? previewUpdate.revision
			: 0;
	const previewMarkup = React.useMemo(
		() =>
			markup && previewRevision
				? refreshPreviewMarkup( markup, previewRevision )
				: markup,
		[ markup, previewRevision ]
	);

	React.useEffect(
		() =>
			onEditorReturn( () => {
				// Jotform can publish the draft while the WordPress editor is open.
				if ( formId && draftUpdateFormId.current === formId ) {
					refreshPreview( formId );
				}
			} ),
		[ formId, refreshPreview ]
	);

	React.useEffect( () => {
		if ( autoHeight && frameRef.current ) {
			return connectFormResize( frameRef.current, setFormHeight );
		}
	}, [ previewMarkup, autoHeight ] );

	const onThemeApplied = ( appliedFormId, result ) => {
		if ( appliedFormId !== selectedFormId.current ) {
			return;
		}
		setAttributes( {
			themeStylesFormId: result.applied ? appliedFormId : '',
		} );
		if ( result.isDraft || result.needsGoLive ) {
			draftUpdateFormId.current = appliedFormId;
		} else {
			draftUpdateFormId.current = null;
			refreshPreview( appliedFormId );
		}
	};

	React.useLayoutEffect( () => {
		if (
			! connection.connected ||
			! isCustom ||
			customWidth !== undefined ||
			! contentWidthRef.current
		) {
			return;
		}
		// Let the browser resolve theme lengths such as rem into the pixel input.
		const width = contentWidthRef.current.getBoundingClientRect().width;
		if ( width > 0 ) {
			setAttributes( {
				customWidth: Math.max(
					1,
					Math.min( 10000, Math.round( width ) )
				),
			} );
		}
	}, [
		isCustom,
		customWidth,
		contentSize,
		setAttributes,
		connection.connected,
	] );

	return (
		<>
			{ showSetup && (
				<BlockControls>
					<Toolbar className="jotform-block-toolbar">
						<Button onClick={ openPicker }>
							{ __( 'Change form', 'embed-form' ) }
						</Button>
						<Button
							href={ form?.editUrl }
							target="_blank"
							rel="noopener noreferrer"
							disabled={ ! form?.editUrl }
						>
							{ __( 'Edit form ↗', 'embed-form' ) }
						</Button>
					</Toolbar>
				</BlockControls>
			) }
			<div className={ className }>
				{ connection.connected &&
					isCustom &&
					customWidth === undefined && (
						<div
							ref={ contentWidthRef }
							aria-hidden="true"
							style={ {
								position: 'absolute',
								visibility: 'hidden',
								height: 0,
								width: contentSize,
								maxWidth: 'none',
							} }
						/>
					) }
				{ showConnectSetup && (
					<ConnectAccount connection={ connection } />
				) }
				{ markup && (
					<div
						className={ `jotform-block-preview${ isSelected ? ' is-selected' : '' }` }
						style={ {
							width: isCustom ? customSize : '100%',
							marginTop: `${ verticalMargin }px`,
							marginBottom: `${ verticalMargin }px`,
							marginLeft:
								isCustom && alignment === 'left' ? 0 : 'auto',
							marginRight:
								isCustom && alignment === 'right' ? 0 : 'auto',
						} }
					>
						<div
							ref={ frameRef }
							className="jotform-block-frame"
							style={ {
								width: '100%',
								maxWidth:
									fitToForm && formWidth
										? `${ formWidth }px`
										: '100%',
								height: `${ autoHeight ? formHeight : height }px`,
								marginLeft:
									isCustom && alignment === 'left'
										? 0
										: 'auto',
								marginRight:
									isCustom && alignment === 'right'
										? 0
										: 'auto',
							} }
							// The iframe markup comes from the shared PHP embed renderer.
							dangerouslySetInnerHTML={ {
								__html: previewMarkup,
							} }
						/>
					</div>
				) }
				{ ! markup && ! showConnectSetup && (
					<>
						{ checkingConnection && (
							<p role="status">
								<Spinner />
								<span className="jotform-block-visually-hidden">
									{ __(
										'Checking your Jotform connection…',
										'embed-form'
									) }
								</span>
							</p>
						) }
						{ loading && (
							<p role="status">
								<Spinner />
								{ __( 'Loading form…', 'embed-form' ) }
							</p>
						) }
						{ error && (
							<Notice status="error" isDismissible={ false }>
								{ error.message }{ ' ' }
								<Button isLink onClick={ refresh }>
									{ __( 'Retry', 'embed-form' ) }
								</Button>
							</Notice>
						) }
						{ showSetup && ! loading && (
							<FormSetup
								onSelectForm={ openPicker }
								onLearnMore={ handleLearnMore }
							/>
						) }
					</>
				) }
			</div>
			<InspectorControls>
				{ showSetup && (
					<BlockSettings
						attributes={ attributes }
						setAttributes={ setAttributes }
						onOpenPicker={ openPicker }
						form={ form }
						formHeight={ formHeight }
						onThemeApplied={ onThemeApplied }
					/>
				) }
				<AccountPanel connection={ connection } />
			</InspectorControls>
		</>
	);
}
