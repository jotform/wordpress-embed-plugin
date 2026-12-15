import { registerBlockType } from '@wordpress/blocks';
import { __ } from '@wordpress/i18n';
import metadata from './block.json';
import JotformBlock from './index';

// The name/settings signature also works in WordPress 5.3.
registerBlockType( metadata.name, {
	...metadata,
	title: __( 'Jotform', 'embed-form' ),
	description: __( 'Add a Jotform form to your page.', 'embed-form' ),
	edit: JotformBlock,
	save: () => null,
} );
