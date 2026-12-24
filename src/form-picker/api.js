import { restFetch } from '../connect/rest';
import { __ } from './i18n';

export const PAGE_SIZE = 20;

const NEXT_OFFSET_HEADER = 'X-Jotform-Next-Offset';

/**
 * Loads one page of the connected account's forms from jotform/v1/forms.
 *
 * @param {{formsURL: string, nonce: string, nonceURL?: string}} endpoint
 * @param {Object}                                               query
 * @param {number}                                               query.offset
 * @param {string}                                               [query.search] Matches form titles and IDs.
 * @return {Promise<{forms: Array<Object>, nextOffset: number|null}>} nextOffset is null on the last page. Rejects
 *                                                                     with an Error whose code is the REST error code.
 */
export const fetchForms = async ( endpoint, { offset, search } ) => {
	const url = new URL( endpoint.formsURL, window.location.href );
	url.searchParams.set( 'offset', String( offset ) );
	url.searchParams.set( 'limit', String( PAGE_SIZE ) );
	if ( search ) {
		url.searchParams.set( 'search', search );
	}

	const { response, body } = await restFetch(
		url.toString(),
		{},
		endpoint,
		__(
			'Jotform couldn’t load your forms. Please try again.',
			'embed-form'
		)
	);

	const nextOffset = parseInt(
		response.headers.get( NEXT_OFFSET_HEADER ) || '',
		10
	);
	return {
		forms: Array.isArray( body ) ? body : [],
		nextOffset: nextOffset > offset ? nextOffset : null,
	};
};

/**
 * The site's current Jotform connection. The status printed with the editor goes stale when the connection changes
 * in another tab or block.
 *
 * @param {{statusURL: string, nonce: string, nonceURL?: string}} endpoint
 * @return {Promise<{connected: boolean, needsReconnect: boolean, createFormURL: string}>} Rejects when the site
 *                                                                                         can't be reached.
 */
export const fetchConnectionStatus = async ( endpoint ) => {
	const { body } = await restFetch(
		endpoint.statusURL,
		{},
		endpoint,
		__(
			'Jotform couldn’t load your forms. Please try again.',
			'embed-form'
		)
	);
	return body;
};
