/**
 * HTML sanitizing helper.
 */

import DOMPurify from 'dompurify';

/**
 * Sanitizes feed HTML with the tags allowed by get_allowed_html() in PHP, or
 * strips all tags if they weren't localized.
 *
 * @param {string} html HTML string.
 *
 * @return {string} Sanitized HTML.
 */
export function sanitizeHTML( html ) {
	const { tags = [], attributes = [] } = window.feedBlock?.allowedHTML ?? {};

	return DOMPurify.sanitize( String( html ?? '' ), {
		ALLOWED_TAGS: tags,
		ALLOWED_ATTR: attributes,
		ALLOW_DATA_ATTR: false,
		ALLOW_ARIA_ATTR: false,
	} );
}
