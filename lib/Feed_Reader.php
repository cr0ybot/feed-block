<?php
/**
 * Feed reader.
 *
 * @package feed-block
 */

namespace FeedBlock;

use FeedBlock\Parser\JSON_Feed_Parser;
use FeedBlock\Parser\SimplePie_Parser;

use function FeedBlock\Util\is_site_url;

/**
 * Fetches, parses, and caches feeds as JSON Feed-compatible arrays.
 *
 * @since NEXT_VERSION
 */
class Feed_Reader {

	// Change when the feed array's shape or sanitizing changes, so old cached
	// feeds aren't used.
	const CACHE_VERSION = 3;

	/**
	 * Gets the transient name for a feed.
	 *
	 * @param string $url    Feed URL.
	 * @param string $format Feed format, 'xml' or 'json'.
	 *
	 * @return string
	 */
	public static function get_cache_key( $url, $format = 'xml' ) {
		return 'feed_block_' . self::CACHE_VERSION . '_' . md5( "{$format}|{$url}" );
	}

	/**
	 * Checks whether a feed URL may be fetched.
	 *
	 * @param string $url Feed URL.
	 *
	 * @return true|\WP_Error
	 */
	public static function check_url( $url ) {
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

		return true;
	}

	/**
	 * Gets a feed.
	 *
	 * @param string $url          Feed URL.
	 * @param string $format       Feed format, 'xml' for RSS and Atom, or 'json'
	 *                             for JSON Feed.
	 * @param bool   $retry_errors Whether to fetch the feed again if it failed
	 *                             recently, instead of returning the cached error.
	 *
	 * @return array|\WP_Error
	 */
	public function get( $url, $format = 'xml', $retry_errors = false ) {
		$format  = 'json' === $format ? 'json' : 'xml';
		$allowed = self::check_url( $url );
		if ( is_wp_error( $allowed ) ) {
			return $allowed;
		}

		$cache_key = self::get_cache_key( $url, $format );
		$cached    = get_transient( $cache_key );
		if ( false !== $cached && ! ( $retry_errors && is_wp_error( $cached ) ) ) {
			return $cached;
		}

		$parser = 'json' === $format ? new JSON_Feed_Parser() : new SimplePie_Parser();
		$feed   = $parser->parse( $url );

		// Errors are cached too, so a failing feed isn't fetched on every page view.
		$lifetime = is_wp_error( $feed ) ? $this->get_error_cache_lifetime( $url ) : $this->get_cache_lifetime( $url );
		if ( $lifetime > 0 ) {
			set_transient( $cache_key, $feed, $lifetime );
		}

		return $feed;
	}

	/**
	 * Gets how long a parsed feed is cached.
	 *
	 * @param string $url Feed URL.
	 *
	 * @return int Lifetime in seconds.
	 */
	protected function get_cache_lifetime( $url ) {
		// Core filter, see wp-includes/class-wp-feed-cache-transient.php.
		$lifetime = apply_filters( 'wp_feed_cache_transient_lifetime', 12 * HOUR_IN_SECONDS, $url ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound

		/**
		 * Filters how long a parsed feed is cached.
		 *
		 * @since NEXT_VERSION
		 *
		 * @param int    $lifetime Lifetime in seconds. Defaults to the lifetime of
		 *                         WordPress' own feed cache, 12 hours.
		 * @param string $url      The feed URL.
		 */
		return (int) apply_filters( 'feed_block_cache_lifetime', $lifetime, $url );
	}

	/**
	 * Gets how long a feed error is cached.
	 *
	 * @param string $url Feed URL.
	 *
	 * @return int Lifetime in seconds.
	 */
	protected function get_error_cache_lifetime( $url ) {
		/**
		 * Filters how long a feed error is cached before the feed is fetched
		 * again. Editors fetching a feed in the block editor always retry.
		 *
		 * @since NEXT_VERSION
		 *
		 * @param int    $lifetime Lifetime in seconds, 0 to not cache errors.
		 *                         Defaults to 10 minutes.
		 * @param string $url      The feed URL.
		 */
		return (int) apply_filters( 'feed_block_error_cache_lifetime', 10 * MINUTE_IN_SECONDS, $url );
	}
}
