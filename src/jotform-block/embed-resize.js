export function connectFormResize( frame, onResize = () => {} ) {
	const iframe = frame.querySelector( 'iframe' );
	if ( ! iframe ) {
		return () => {};
	}
	const ownerWindow = frame.ownerDocument.defaultView;
	const source = new URL( iframe.src );
	const formId = source.pathname.split( '/' ).pop();
	let resizeRequest;
	const requestHeight = () => {
		// Ask Jotform to measure again if its initial message was missed.
		ownerWindow.cancelAnimationFrame( resizeRequest );
		iframe.style.height = `${ Math.max( 1, frame.clientHeight - 1 ) }px`;
		resizeRequest = ownerWindow.requestAnimationFrame( () => {
			iframe.style.height = '100%';
		} );
	};
	const receiveHeight = ( event ) => {
		if (
			event.origin !== source.origin ||
			event.source !== iframe.contentWindow ||
			typeof event.data !== 'string'
		) {
			return;
		}
		const match = /^setHeight:(\d+(?:\.\d+)?):(\d+)$/.exec( event.data );
		if ( ! match || match[ 2 ] !== formId ) {
			return;
		}
		const height = Math.ceil( Number( match[ 1 ] ) );
		if ( height < 1 || height > 50000 ) {
			return;
		}
		// Jotform can round fractional element heights down in its message.
		frame.style.height = `${ height + 1 }px`;
		onResize( height + 1 );
	};
	ownerWindow.addEventListener( 'message', receiveHeight );
	iframe.addEventListener( 'load', requestHeight );
	requestHeight();
	return () => {
		ownerWindow.removeEventListener( 'message', receiveHeight );
		iframe.removeEventListener( 'load', requestHeight );
		ownerWindow.cancelAnimationFrame( resizeRequest );
		iframe.style.height = '100%';
	};
}
