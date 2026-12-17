/* @jsxRuntime classic */
import * as React from '@wordpress/element';
import { InspectorControls } from '@wordpress/block-editor';
import {
	Button,
	ButtonGroup,
	PanelBody,
	SelectControl,
	TextControl,
	ToggleControl,
} from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import ThemeStylesSetting from './theme-styles-setting';
import alignLeft from '../assets/align-left.svg';
import alignCenter from '../assets/align-center.svg';
import alignRight from '../assets/align-right.svg';
import formIcon from '../assets/form-builder.svg';

function SettingsSection( { title, collapsible = false, children } ) {
	const controls = (
		<div className="jotform-block-settings__controls">{ children }</div>
	);
	if ( collapsible ) {
		return (
			<PanelBody
				className="jotform-block-settings__panel"
				title={ title }
				initialOpen
			>
				{ controls }
			</PanelBody>
		);
	}
	return (
		<section
			className="jotform-block-settings__section"
			aria-label={ title }
		>
			<div className="jotform-block-settings__heading">
				<h2>{ title }</h2>
			</div>
			{ controls }
		</section>
	);
}

function PixelControl( {
	label,
	value,
	min,
	max,
	onChange,
	disabled = false,
} ) {
	const [ input, setInput ] = React.useState( String( value ) );
	React.useEffect( () => setInput( String( value ) ), [ value ] );

	const commit = () => {
		const number = input === '' ? value : Number( input );
		const next = Number.isFinite( number )
			? Math.max( min, Math.min( max, Math.round( number ) ) )
			: value;
		setInput( String( next ) );
		if ( next !== value ) {
			onChange( next );
		}
	};

	return (
		<div className="jotform-block-settings__unit">
			<TextControl
				label={ label }
				type="number"
				min={ min }
				max={ max }
				value={ input }
				disabled={ disabled }
				onChange={ setInput }
				onBlur={ commit }
				onKeyDown={ ( event ) => {
					if ( event.key === 'Enter' ) {
						commit();
					}
				} }
			/>
			<span aria-hidden="true">px</span>
		</div>
	);
}

export default function BlockSettings( {
	attributes,
	setAttributes,
	onOpenPicker,
	form,
	formHeight,
	onThemeApplied,
} ) {
	if ( ! form ) {
		return (
			<InspectorControls>
				<PanelBody title={ __( 'Settings', 'embed-form' ) } initialOpen>
					<p className="jotform-block-settings__help">
						{ __(
							'Select a form to see display and behaviour settings.',
							'embed-form'
						) }
					</p>
				</PanelBody>
			</InspectorControls>
		);
	}

	const {
		formId,
		showBackground,
		align,
		customWidth,
		height,
		alignment,
		verticalMargin,
	} = attributes;
	const isCustom = align === 'full';
	const fitToForm = ! align;
	const alignments = [
		{
			value: 'left',
			label: __( 'Align left', 'embed-form' ),
			icon: alignLeft,
		},
		{
			value: 'center',
			label: __( 'Align center', 'embed-form' ),
			icon: alignCenter,
		},
		{
			value: 'right',
			label: __( 'Align right', 'embed-form' ),
			icon: alignRight,
		},
	];

	return (
		<InspectorControls>
			<div className="jotform-block-settings">
				<SettingsSection title={ __( 'Form', 'embed-form' ) }>
					<div className="jotform-block-settings__form-row">
						<div className="jotform-block-settings__form-name">
							<img
								src={ formIcon }
								alt=""
								width="24"
								height="24"
							/>
							<span title={ form.title || attributes.formTitle }>
								{ form.title || attributes.formTitle }
							</span>
						</div>
						<a
							href={ form.editUrl }
							target="_blank"
							rel="noopener noreferrer"
						>
							{ __( 'Edit form ↗', 'embed-form' ) }
						</a>
					</div>
					<Button
						isSecondary
						className="jotform-block-settings__change-form"
						onClick={ onOpenPicker }
					>
						{ __( 'Change form', 'embed-form' ) }
					</Button>
				</SettingsSection>
				<SettingsSection
					title={ __( 'Display', 'embed-form' ) }
					collapsible
				>
					<ThemeStylesSetting
						key={ formId }
						formId={ formId }
						applied={ attributes.themeStylesFormId === formId }
						onApplied={ onThemeApplied }
					/>
					<ToggleControl
						label={ __( 'Transparent background', 'embed-form' ) }
						checked={ ! showBackground }
						onChange={ ( value ) =>
							setAttributes( { showBackground: ! value } )
						}
					/>
				</SettingsSection>
				<SettingsSection
					title={ __( 'Dimensions', 'embed-form' ) }
					collapsible
				>
					<SelectControl
						label={ __( 'Size', 'embed-form' ) }
						value={ align || '' }
						options={ [
							{
								label: __( 'Default width', 'embed-form' ),
								value: '',
							},
							{
								label: __( 'Wide width', 'embed-form' ),
								value: 'wide',
							},
							{
								label: __( 'Custom', 'embed-form' ),
								value: 'full',
							},
						] }
						onChange={ ( value ) =>
							setAttributes( { align: value } )
						}
					/>
					{ isCustom && customWidth !== undefined && (
						<PixelControl
							label={ __( 'Width', 'embed-form' ) }
							min={ 1 }
							max={ 10000 }
							value={ customWidth }
							onChange={ ( value ) =>
								setAttributes( { customWidth: value } )
							}
						/>
					) }
					<PixelControl
						label={ __( 'Height', 'embed-form' ) }
						min={ 200 }
						max={ 3000 }
						value={
							fitToForm ? formHeight : ( height ?? formHeight )
						}
						disabled={ fitToForm }
						onChange={ ( value ) =>
							setAttributes( { height: value } )
						}
					/>
					{ isCustom && (
						<fieldset className="jotform-block-settings__group">
							<legend>{ __( 'Alignment', 'embed-form' ) }</legend>
							<ButtonGroup
								className="jotform-block-settings__segments"
								aria-label={ __( 'Alignment', 'embed-form' ) }
							>
								{ alignments.map( ( item ) => (
									<Button
										key={ item.value }
										label={ item.label }
										isPressed={ alignment === item.value }
										onClick={ () =>
											setAttributes( {
												alignment: item.value,
											} )
										}
									>
										<img src={ item.icon } alt="" />
									</Button>
								) ) }
							</ButtonGroup>
						</fieldset>
					) }
					<PixelControl
						label={ __( 'Margin (top & bottom)', 'embed-form' ) }
						min={ 0 }
						max={ 300 }
						value={ verticalMargin }
						onChange={ ( value ) =>
							setAttributes( { verticalMargin: value } )
						}
					/>
				</SettingsSection>
			</div>
		</InspectorControls>
	);
}
