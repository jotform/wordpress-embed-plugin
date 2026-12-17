import { __, _n, sprintf } from './i18n';

const DEFAULT_HOST = 'www.jotform.com';

const locale = () => document.documentElement.lang || undefined;

const attributeValue = ( value ) =>
	String( value )
		.replace( /["[\]]/g, '' )
		.replace( /&/g, '&amp;' )
		.replace( /</g, '&lt;' )
		.replace( />/g, '&gt;' )
		.replace( /\s+/g, ' ' )
		.trim();

/**
 * The shortcode the plugin renders. Forms of an Enterprise account also carry their host.
 *
 * @param {{id: string, title: string, host?: string}} form
 */
export const shortcodeFor = ( form ) => {
	const host =
		form.host && form.host !== DEFAULT_HOST
			? ` host="${ attributeValue( form.host ) }"`
			: '';
	const title = attributeValue( form.title );
	return `[jotform id="${ attributeValue(
		form.id
	) }" title="${ title }"${ host }]`;
};

const formatNumber = ( value ) => {
	try {
		return new Intl.NumberFormat( locale() ).format( value );
	} catch {
		return String( value );
	}
};

/**
 * @param {string} day YYYY-MM-DD.
 */
const formatDay = ( day ) => {
	const [ year, month, date ] = day.split( '-' ).map( Number );
	if ( ! year || ! month || ! date ) {
		return '';
	}
	const options = {
		year: 'numeric',
		month: 'short',
		day: 'numeric',
		timeZone: 'UTC',
	};
	const value = new Date( Date.UTC( year, month - 1, date ) );
	try {
		return new Intl.DateTimeFormat( locale(), options ).format( value );
	} catch {
		return new Intl.DateTimeFormat( undefined, options ).format( value );
	}
};

/**
 * The line under a form's title, such as "3 Submissions. Modified on Dec 15, 2026."
 *
 * @param {{submissions?: number, updatedAt?: string}} form
 */
export const formDetails = ( form ) => {
	const count = Number( form.submissions ) || 0;
	const parts = [
		sprintf(
			/* translators: %s: number of form submissions. */
			_n( '%s Submission.', '%s Submissions.', count, 'embed-form' ),
			formatNumber( count )
		),
	];
	const modified = form.updatedAt ? formatDay( form.updatedAt ) : '';
	if ( modified ) {
		parts.push(
			sprintf(
				/* translators: %s: the date the form was last modified, for example Dec 15, 2026. */
				__( 'Modified on %s.', 'embed-form' ),
				modified
			)
		);
	}
	return parts.join( ' ' );
};
