/**
 * Plain text helper.
 */

/**
 * Strips tags and decodes entities, like get_plain_text() in PHP.
 *
 * @param {string} html HTML string.
 *
 * @return {string} Plain text.
 */
export function getPlainText( html ) {
	const doc = new window.DOMParser().parseFromString(
		String( html ?? '' ),
		'text/html'
	);
	return doc.body.textContent.trim();
}
