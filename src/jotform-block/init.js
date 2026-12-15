/* @jsxRuntime classic */
import { registerBlockType } from '@wordpress/blocks';
import { __ } from '@wordpress/i18n';
import metadata from './block.json';
import * as React from '@wordpress/element';
import JotformLogo from './components/jotform-logo';
import JotformBlock from './index';
import { getBlockDescription } from './use-connection';

// The name/settings signature also works in WordPress 5.3.
registerBlockType( metadata.name, {
	...metadata,
	title: __( 'Jotform Form', 'embed-form' ),
	description: getBlockDescription(),
	icon: <JotformLogo />,
	edit: JotformBlock,
	save: () => null,
} );
