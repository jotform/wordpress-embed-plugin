/* @jsxRuntime classic */
import * as React from '@wordpress/element';
import { Placeholder } from '@wordpress/components';
import { __ } from '@wordpress/i18n';

export default function JotformBlock( { className } ) {
	return (
		<div className={ className }>
			<Placeholder
				icon="feedback"
				label={ __( 'Jotform', 'embed-form' ) }
			/>
		</div>
	);
}
