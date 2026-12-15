import { connectFormResize } from './embed-resize';

document
	.querySelectorAll( '.jotform-block-frame[data-fit-to-form="true"]' )
	.forEach( ( frame ) => connectFormResize( frame ) );
