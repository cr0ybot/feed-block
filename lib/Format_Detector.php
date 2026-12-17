<?php
/**
 * Feed format detector.
 *
 * @package feed-block
 */

namespace FeedBlock;

/**
 * Detects whether a URL is an RSS, Atom, or JSON Feed from the start of its
 * response, or which feeds a web page links to, for the editor to set the Feed
 * Loop block's URL and format.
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
	 *     @type array[]     $feeds  Feeds linked from a web page, see
	 *                               get_links().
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
				'headers'             => Feed_Reader::get_request_headers( $url ),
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

		$body    = wp_remote_retrieve_body( $response );
		$type    = self::get_type( $body, wp_remote_retrieve_header( $response, 'content-type' ) );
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
			'feeds'  => 'html' === $type ? self::get_links( $body, $url ) : array(),
		);
	}

	/**
	 * Gets the feeds a web page links to with `<link rel="alternate">` tags.
	 *
	 * Most JSON Feeds are still linked as `application/json`, which WordPress
	 * also uses to link every page to the REST API, so REST API links are
	 * skipped.
	 *
	 * @link https://www.jsonfeed.org/version/1.1/#discovery-a-name-discovery-a
	 *
	 * @param string $html     Web page, or its start.
	 * @param string $base_url URL of the page, for resolving relative links.
	 *
	 * @return array[] {
	 *     Linked feeds, in page order and without duplicates.
	 *
	 *     @type string      $url    Feed URL.
	 *     @type string      $type   'rss', 'atom', or 'json'.
	 *     @type string      $format Feed format for the type, 'xml' or 'json'.
	 *     @type string|null $title  Link title, if any.
	 * }
	 */
	public static function get_links( $html, $base_url ) {
		$types = array(
			'application/rss+xml'   => 'rss',
			'application/atom+xml'  => 'atom',
			'application/feed+json' => 'json',
			'application/json'      => 'json',
		);

		$feeds     = array();
		$processor = new \WP_HTML_Tag_Processor( (string) $html );
		while ( $processor->next_tag( 'link' ) ) {
			$rel = strtolower( (string) $processor->get_attribute( 'rel' ) );
			if ( ! in_array( 'alternate', preg_split( '/\s+/', $rel ), true ) ) {
				continue;
			}

			// Drops parameters like charset.
			$mime = strtolower( trim( strtok( (string) $processor->get_attribute( 'type' ), ';' ) ) );
			$href = trim( (string) $processor->get_attribute( 'href' ) );
			if ( ! isset( $types[ $mime ] ) || '' === $href ) {
				continue;
			}

			$url     = esc_url_raw( \WP_Http::make_absolute_url( $href, $base_url ), array( 'http', 'https' ) );
			$is_rest = 'json' === $types[ $mime ] && preg_match( '#/wp-json/|[?&]rest_route=#', $url );
			if ( '' === $url || $is_rest || isset( $feeds[ $url ] ) ) {
				continue;
			}

			$title = trim( (string) $processor->get_attribute( 'title' ) );

			$feeds[ $url ] = array(
				'url'    => $url,
				'type'   => $types[ $mime ],
				'format' => 'json' === $types[ $mime ] ? 'json' : 'xml',
				'title'  => '' === $title ? null : $title,
			);
		}

		return array_values( $feeds );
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
