<?php
/**
 * Feed format detector.
 *
 * @package feed-block
 */

namespace FeedBlock;

/**
 * Detects whether a URL is an RSS, Atom, or JSON Feed from the start of its
 * response, for the editor to set the Feed Loop block's format.
 *
 * @since NEXT_VERSION
 */
class Format_Detector {

	// Enough to find the root element or JSON Feed version.
	const SNIFF_SIZE = 64 * 1024;

	/**
	 * Detects the type of a feed URL.
	 *
	 * @param string $url Feed URL.
	 *
	 * @return array|\WP_Error {
	 *     Detected feed.
	 *
	 *     @type string|null $type   'rss', 'atom', 'json', 'html' for a web page
	 *                               that may link to a feed, or null if
	 *                               unrecognized.
	 *     @type string|null $format Feed format for the type, 'xml' or 'json'.
	 * }
	 */
	public function detect( $url ) {
		$allowed = Feed_Reader::check_url( $url );
		if ( is_wp_error( $allowed ) ) {
			return $allowed;
		}

		$response = wp_safe_remote_get(
			$url,
			array(
				'timeout'             => 10,
				'limit_response_size' => self::SNIFF_SIZE,
			)
		);
		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = wp_remote_retrieve_response_code( $response );
		if ( 200 !== $code ) {
			return new \WP_Error(
				'feed_block_detect_http',
				/* translators: %d: HTTP status code. */
				sprintf( __( 'The URL could not be fetched, the server responded with status %d.', 'feed-block' ), $code )
			);
		}

		$type    = self::get_type( wp_remote_retrieve_body( $response ), wp_remote_retrieve_header( $response, 'content-type' ) );
		$formats = array(
			'rss'  => 'xml',
			'atom' => 'xml',
			// SimplePie looks for RSS and Atom feeds linked from web pages.
			'html' => 'xml',
			'json' => 'json',
		);

		return array(
			'type'   => $type,
			'format' => $formats[ $type ] ?? null,
		);
	}

	/**
	 * Gets the type of a feed from the start of its body. Content types are
	 * often wrong for feeds, so they're only used to recognize web pages.
	 *
	 * @param string $body         Response body, or its start.
	 * @param string $content_type Content-Type header.
	 *
	 * @return string|null 'rss', 'atom', 'json', 'html', or null.
	 */
	public static function get_type( $body, $content_type = '' ) {
		$body = ltrim( preg_replace( '/^\xEF\xBB\xBF/', '', (string) $body ) );

		if ( 0 === strpos( $body, '{' ) ) {
			// Slashes may be escaped in JSON.
			return preg_match( '#"version"\s*:\s*"https:\\\\?/\\\\?/jsonfeed\.org\\\\?/version\\\\?/#', $body ) ? 'json' : null;
		}

		// The first element, after any XML declaration, doctype, or comments.
		$body = preg_replace( '#<!--.*?-->#s', '', $body );
		if ( preg_match( '#<(?![?!])([a-z][\w:.-]*)#i', $body, $matches ) ) {
			switch ( strtolower( $matches[1] ) ) {
				case 'rss':
				case 'rdf:rdf':
					return 'rss';
				case 'feed':
					return 'atom';
				case 'html':
					return 'html';
			}
		}

		return false !== stripos( (string) $content_type, 'html' ) ? 'html' : null;
	}
}
