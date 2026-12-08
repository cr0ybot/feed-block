<?php
/**
 * Feed Block feed utilities.
 *
 * @package feed-block
 */

namespace FeedBlock\Feed;

use FeedBlock\Feed_Reader;

/**
 * Fetches a feed and returns a JSON Feed-compatible array.
 *
 * @param string $url The feed URL.
 * @return array|\WP_Error
 */
function get_feed( $url ) {
	return ( new Feed_Reader() )->get( $url );
}
