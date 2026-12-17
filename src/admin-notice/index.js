import domReady from '@wordpress/dom-ready';
import { ADMIN_NOTICE_ID } from '../../constant';

domReady( () => {
	const config = window.jotformEmbedAdminNotice;
	const notice = document.getElementById( ADMIN_NOTICE_ID );
	if ( ! config || ! notice ) {
		return;
	}

	// WordPress adds the dismiss button after page load, so listen on the notice itself.
	notice.addEventListener( 'click', ( event ) => {
		if ( ! event.target.closest( '.notice-dismiss' ) ) {
			return;
		}

		const body = new window.FormData();
		body.append( 'action', config.action );
		body.append( 'nonce', config.nonce );

		window.fetch( config.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			body,
		} );
	} );
} );
