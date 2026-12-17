export const element = ( tag, className, text ) => {
	const node = document.createElement( tag );
	if ( className ) {
		node.className = className;
	}
	if ( text !== undefined ) {
		node.textContent = text;
	}
	return node;
};

export const button = ( text, className, onClick ) => {
	const node = element( 'button', className, text );
	node.type = 'button';
	node.addEventListener( 'click', onClick );
	return node;
};

const FOCUSABLE = 'button:not([disabled]), input:not([disabled]), [href]';

export const focusableIn = ( container ) =>
	Array.from( container.querySelectorAll( FOCUSABLE ) ).filter(
		( node ) => node.offsetParent !== null
	);
