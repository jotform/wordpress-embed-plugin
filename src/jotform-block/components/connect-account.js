/* @jsxRuntime classic */
import * as React from '@wordpress/element';
import {
	Button,
	Modal,
	Notice,
	PanelBody,
	Spinner,
} from '@wordpress/components';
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

function AccountProfile( { account } ) {
	const { name, username, email } = account || {};
	const displayName = name || username || __( 'Jotform', 'embed-form' );
	const details = email || ( name && name !== username ? username : '' );
	const words = displayName.trim().split( /\s+/ );
	const firstInitial = Array.from( words[ 0 ] )[ 0 ] || '';
	const lastInitial =
		words.length > 1 ? Array.from( words[ words.length - 1 ] )[ 0 ] : '';

	return (
		<div className="jotform-block-account__profile">
			<span className="jotform-block-account__avatar" aria-hidden="true">
				{ ( firstInitial + lastInitial ).toLocaleUpperCase() }
			</span>
			<div className="jotform-block-account__identity">
				<span
					className="jotform-block-account__name"
					title={ displayName }
				>
					{ displayName }
				</span>
				{ details && <span title={ details }>{ details }</span> }
			</div>
		</div>
	);
}

function DisconnectDialog( { connection, onClose } ) {
	const [ error, setError ] = React.useState( '' );
	const { disconnecting } = connection;
	const close = () => {
		if ( ! disconnecting ) {
			onClose();
		}
	};
	const confirm = async () => {
		setError( '' );
		try {
			await connection.disconnect();
		} catch ( requestError ) {
			setError(
				requestError.message ||
					__(
						'Couldn’t disconnect Jotform. Please try again.',
						'embed-form'
					)
			);
		}
	};

	return (
		<Modal
			title={ __( 'Disconnect Jotform?', 'embed-form' ) }
			className="jotform-disconnect-dialog"
			overlayClassName="jotform-disconnect-overlay"
			onRequestClose={ close }
			isDismissible={ ! disconnecting }
			shouldCloseOnEsc={ ! disconnecting }
			shouldCloseOnClickOutside={ ! disconnecting }
		>
			<div className="jotform-disconnect-dialog__body">
				<AccountProfile account={ connection.account } />
				<p>
					{ __(
						'If you disconnect your account, Jotform will be removed from this site for everyone.',
						'embed-form'
					) }
				</p>
				<ul>
					<li>
						{ __(
							'Forms already on your pages keep working and collecting submissions.',
							'embed-form'
						) }
					</li>
					<li>
						{ __(
							'You can’t add or change Jotform blocks until you connect again.',
							'embed-form'
						) }
					</li>
					<li>
						{ __(
							'Your forms and submissions stay in your Jotform account.',
							'embed-form'
						) }
					</li>
				</ul>
				{ error && (
					<Notice status="error" isDismissible={ false }>
						{ error }
					</Notice>
				) }
				<div className="jotform-disconnect-dialog__actions">
					<Button disabled={ disconnecting } onClick={ close }>
						{ __( 'Cancel', 'embed-form' ) }
					</Button>
					<Button
						isPrimary
						isDestructive
						isBusy={ disconnecting }
						disabled={ disconnecting }
						onClick={ confirm }
					>
						{ disconnecting
							? __( 'Disconnecting…', 'embed-form' )
							: __( 'Disconnect', 'embed-form' ) }
					</Button>
				</div>
			</div>
		</Modal>
	);
}

function ConnectedAccount( { connection } ) {
	const [ showDisconnect, setShowDisconnect ] = React.useState( false );

	return (
		<div className="jotform-block-account__content">
			<div className="jotform-block-account__row">
				<AccountProfile account={ connection.account } />
				<Button
					isDestructive
					className="jotform-block-account__disconnect"
					disabled={ connection.busy || connection.disconnecting }
					aria-haspopup="dialog"
					onClick={ () => setShowDisconnect( true ) }
				>
					{ __( 'Disconnect', 'embed-form' ) }
				</Button>
			</div>
			<p className="jotform-block-account__help">
				{ __(
					'Disconnecting removes Jotform’s connection to this site. Forms already on your pages keep working.',
					'embed-form'
				) }
			</p>
			{ connection.isError && connection.message && (
				<Notice status="error" isDismissible={ false }>
					{ connection.message }
				</Notice>
			) }
			{ showDisconnect && (
				<DisconnectDialog
					connection={ connection }
					onClose={ () => setShowDisconnect( false ) }
				/>
			) }
		</div>
	);
}

export function AccountPanel( { connection } ) {
	if ( connection.connected && ! connection.canConnect ) {
		return null;
	}

	return (
		<PanelBody
			className={ `jotform-block-account-panel${ connection.connected ? ' jotform-block-account-panel--connected' : '' }` }
			title={ __( 'Jotform account', 'embed-form' ) }
			initialOpen
		>
			{ connection.checking && (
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
			{ ! connection.checking && connection.connected && (
				<ConnectedAccount connection={ connection } />
			) }
			{ ! connection.checking && ! connection.connected && (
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
			) }
		</PanelBody>
	);
}
