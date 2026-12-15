/* @jsxRuntime classic */
import * as React from '@wordpress/element';
import { InspectorControls } from '@wordpress/block-editor';
import { Button, Notice, PanelBody } from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import JotformLogo from './jotform-logo';
import accountStatus from '../assets/account-status.svg';

function ConnectButton( { connection } ) {
	return (
		<>
			<Button
				isPrimary
				className="jotform-block-connect__button"
				disabled={ connection.busy || ! connection.canConnect }
				isBusy={ connection.busy }
				onClick={ connection.connect }
			>
				{ connection.busy
					? __( 'Connecting…', 'embed-form' )
					: __( 'Connect Jotform account', 'embed-form' ) }
			</Button>
			{ ! connection.canConnect && (
				<p className="jotform-block-connect__hint">
					{ __(
						'Ask a site administrator to connect a Jotform account.',
						'embed-form'
					) }
				</p>
			) }
			{ connection.message && (
				<Notice
					status={ connection.isError ? 'error' : 'info' }
					isDismissible={ false }
				>
					{ connection.message }
				</Notice>
			) }
		</>
	);
}

export default function ConnectAccount( { connection } ) {
	const steps = [
		{
			title: __( 'Connect your Jotform account', 'embed-form' ),
			description: __(
				'Sign in or create a free Jotform account.',
				'embed-form'
			),
		},
		{
			title: __( 'Choose or create a form', 'embed-form' ),
			description: __(
				'Pick one of your forms, or start a new one from a template.',
				'embed-form'
			),
		},
		{
			title: __( 'Publish', 'embed-form' ),
			description: __(
				'Changes you make in Jotform show up here automatically.',
				'embed-form'
			),
		},
	];
	return (
		<div className="jotform-block-setup jotform-block-connect">
			<div className="jotform-block-setup__heading">
				<JotformLogo />
				<span>{ __( 'Jotform', 'embed-form' ) }</span>
			</div>
			<p className="jotform-block-setup__description">
				{ __(
					'Connect your Jotform account to add your forms to this page. You’ll sign in to Jotform in a popup window, then come right back here.',
					'embed-form'
				) }
			</p>
			<div className="jotform-block-connect__actions">
				<ConnectButton connection={ connection } />
				<p className="jotform-block-connect__hint">
					{ __(
						'Takes about a minute. No credit card needed for a free account.',
						'embed-form'
					) }
				</p>
			</div>
			<div className="jotform-block-connect__guide">
				<p className="jotform-block-connect__guide-title">
					{ __( 'How it works', 'embed-form' ) }
				</p>
				<ol>
					{ steps.map( ( step ) => (
						<li key={ step.title }>
							<strong>{ step.title }</strong>
							<p>{ step.description }</p>
						</li>
					) ) }
				</ol>
			</div>
		</div>
	);
}

export function ConnectAccountInspector( { connection } ) {
	return (
		<InspectorControls>
			<PanelBody
				className="jotform-block-account-panel"
				title={ __( 'Jotform account', 'embed-form' ) }
				initialOpen
			>
				<div className="jotform-block-connect jotform-block-connect--inspector">
					<p className="jotform-block-connect__status">
						<img
							src={ accountStatus }
							alt=""
							width="8"
							height="8"
						/>
						{ __( 'Not connected', 'embed-form' ) }
					</p>
					<p className="jotform-block-connect__summary">
						{ __(
							'Connect your Jotform account to add your forms to this page.',
							'embed-form'
						) }
					</p>
					<ConnectButton connection={ connection } />
				</div>
			</PanelBody>
		</InspectorControls>
	);
}
