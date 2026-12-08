<?php
/**
 * Feed reader.
 *
 * @package feed-block
 */

namespace FeedBlock;

use FeedBlock\Parser\SimplePie_Parser;

use function FeedBlock\Util\is_site_url;

/**
 * Fetches, parses, and caches feeds as JSON Feed-compatible arrays.
 *
 * @since NEXT_VERSION
 */
class Feed_Reader {

	// Change when the feed array's shape changes, so old cached feeds aren't used.
	const CACHE_GROUP = 'feed-block-2';

	/**
	 * Gets a feed.
	 *
	 * @param string $url Feed URL.
	 *
	 * @return array|\WP_Error
	 */
	public function get( $url ) {
		/**
		 * Filters whether feeds from this site's home or WordPress address are
		 * allowed.
		 *
		 * Disallowed by default, as with the core RSS block, since a page could
		 * end up fetching itself.
		 *
		 * @since NEXT_VERSION
		 *
		 * @param bool   $allow Whether to allow the URL.
		 * @param string $url   The feed URL.
		 */
		if ( is_site_url( $url ) && ! apply_filters( 'feed_block_allow_site_url', false, $url ) ) {
			return new \WP_Error( 'feed_block_site_url', __( 'Adding a feed from this site\'s home page is not supported.', 'feed-block' ) );
		}

		$cached = wp_cache_get( $url, self::CACHE_GROUP );
		if ( false !== $cached ) {
			return $cached;
		}

		$feed = ( new SimplePie_Parser() )->parse( $url );
		if ( is_wp_error( $feed ) ) {
			return $feed;
		}

		wp_cache_set( $url, $feed, self::CACHE_GROUP );

		return $feed;
	}
}
