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
 * @param string $url    The feed URL.
 * @param string $format Feed format, 'xml' for RSS and Atom, or 'json' for JSON
 *                       Feed.
 * @param bool   $fresh  Whether to fetch the feed unless it's fresh, ignoring
 *                       cached errors and locks, as editors do.
 * @return array|\WP_Error
 */
function get_feed( $url, $format = 'xml', $fresh = false ) {
	return ( new Feed_Reader() )->get( $url, $format, $fresh );
}

/**
 * Fetches the feed of a Feed Loop block from block context.
 *
 * @param array $context Block context.
 * @return array|\WP_Error|null Feed, or null outside of a Feed Loop block.
 */
function get_context_feed( $context ) {
	if ( empty( $context['feed-block/feedURL'] ) ) {
		return null;
	}

	// Blocks from before JSON Feed support have no format.
	return get_feed( $context['feed-block/feedURL'], $context['feed-block/feedFormat'] ?? 'xml' );
}
