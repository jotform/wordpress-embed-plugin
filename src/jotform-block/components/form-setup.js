/* @jsxRuntime classic */
import * as React from '@wordpress/element';
import { Button } from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import JotformLogo from './jotform-logo';

export default function FormSetup( { onSelectForm, onLearnMore } ) {
	return (
		<div className="jotform-block-setup">
			<div className="jotform-block-setup__heading">
				<JotformLogo />
				<span>{ __( 'Jotform', 'embed-form' ) }</span>
			</div>
			<p className="jotform-block-setup__description">
				{ __(
					'Choose a form from your Jotform account, or create a new one. Changes you make in Jotform appear here automatically.',
					'embed-form'
				) }
			</p>
			<Button
				isPrimary
				className="jotform-block-setup__select"
				onClick={ onSelectForm }
			>
				{ __( 'Select form', 'embed-form' ) }
			</Button>
			<Button
				isLink
				className="jotform-block-setup__learn-more"
				onClick={ onLearnMore }
			>
				{ __( 'Learn more about Jotform blocks ↗', 'embed-form' ) }
			</Button>
		</div>
	);
}
