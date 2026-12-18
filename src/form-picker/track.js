import { restFetch } from '../connect/rest';

/**
 * Reports a picker event.
 *
 * @param {{eventURL?: string, nonce: string, nonceURL?: string}} endpoint
 * @param {string}                                                event
 * @param {{formID?: string, placement?: string}}                 [data]
 */
export const track = ( endpoint, event, data = {} ) => {
	if ( ! endpoint?.eventURL ) {
		return;
	}
	restFetch(
		endpoint.eventURL,
		{
			method: 'POST',
			keepalive: true,
			headers: { 'Content-Type': 'application/json' },
			body: JSON.stringify( { ...data, event } ),
		},
		endpoint,
		''
	).catch( () => {} );
};
