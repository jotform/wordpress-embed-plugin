const INVALID_NONCE = 'rest_cookie_invalid_nonce';

const parseBody = ( response ) => response.json().catch( () => null );

const send = ( url, options, auth ) =>
	window.fetch( url, {
		...options,
		credentials: 'same-origin',
		headers: { ...options.headers, 'X-WP-Nonce': auth.nonce },
	} );

const renewNonce = async ( auth ) => {
	if ( ! auth.nonceURL ) {
		return false;
	}
	try {
		const response = await window.fetch( auth.nonceURL, {
			credentials: 'same-origin',
		} );
		const nonce = response.ok ? ( await response.text() ).trim() : '';
		if ( ! /^[a-f0-9]{10}$/.test( nonce ) ) {
			return false;
		}
		auth.nonce = nonce;
		return true;
	} catch {
		return false;
	}
};

/**
 * Calls a jotform/v1 route as the signed-in WordPress user. An editor left open for a day outlives its REST nonce,
 * so an expired nonce is renewed once and the request repeated.
 *
 * @param {string}                             url
 * @param {Object}                             options     fetch() options.
 * @param {{nonce: string, nonceURL?: string}} auth        Updated with the renewed nonce.
 * @param {string}                             failMessage Shown when the site can't be reached.
 * @return {Promise<{response: Response, body: Object|Array|null}>} Rejects with an Error whose code is the REST
 *                                                                   error code.
 */
export const restFetch = async ( url, options, auth, failMessage ) => {
	let response;
	let body;
	try {
		response = await send( url, options, auth );
		body = await parseBody( response );
		if ( body?.code === INVALID_NONCE && ( await renewNonce( auth ) ) ) {
			response = await send( url, options, auth );
			body = await parseBody( response );
		}
	} catch {
		throw new Error( failMessage );
	}

	if ( ! response.ok ) {
		const error = new Error( body?.message || failMessage );
		error.code = body?.code;
		throw error;
	}
	return { response, body };
};
