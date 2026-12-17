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

	// Change when the feed array's shape, the cache entry's shape, or
	// sanitizing changes, so old cached feeds aren't used.
	const CACHE_VERSION = 4;

	// Longer than a fetch can take, including SimplePie's feed discovery.
	const LOCK_LIFETIME = MINUTE_IN_SECONDS;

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
	 * Feeds are kept past their cache lifetime, to show while they're
	 * refreshed. While a feed is being fetched, it's locked, so other requests
	 * show the stale copy instead of fetching it too. That includes a page
	 * fetching itself, which would otherwise fetch itself over and over.
	 *
	 * @param string $url    Feed URL.
	 * @param string $format Feed format, 'xml' for RSS and Atom, or 'json' for
	 *                       JSON Feed.
	 * @param bool   $fresh  Whether to fetch the feed unless it's fresh, ignoring
	 *                       cached errors and locks, as editors do.
	 *
	 * @return array|\WP_Error
	 */
	public function get( $url, $format = 'xml', $fresh = false ) {
		$format  = 'json' === $format ? 'json' : 'xml';
		$allowed = self::check_url( $url );
		if ( is_wp_error( $allowed ) ) {
			return $allowed;
		}

		$cache_key = self::get_cache_key( $url, $format );
		$entry     = get_transient( $cache_key );
		$entry     = is_array( $entry ) && isset( $entry['refresh'] ) && array_key_exists( 'feed', $entry ) ? $entry : null;
		$stale     = $entry && ! is_wp_error( $entry['feed'] ) ? $entry['feed'] : null;

		if ( $entry && time() < $entry['refresh'] && ! ( $fresh && is_wp_error( $entry['feed'] ) ) ) {
			return $entry['feed'];
		}

		$lock_key = "{$cache_key}_lock";
		if ( ! $fresh ) {
			if ( false !== get_transient( $lock_key ) ) {
				return $stale ?? self::get_locked_error();
			}
			set_transient( $lock_key, 1, self::LOCK_LIFETIME );
		}

		$parser = 'json' === $format ? new JSON_Feed_Parser() : new SimplePie_Parser();
		$feed   = $parser->parse( $url );

		if ( ! is_wp_error( $feed ) ) {
			$this->set_cache( $cache_key, $feed, $this->get_cache_lifetime( $url ), $this->get_stale_lifetime( $url ) );
		} elseif ( $stale ) {
			// Keeps showing the stale feed, and waits before trying again.
			$this->set_cache( $cache_key, $stale, $this->get_error_cache_lifetime( $url ), $this->get_stale_lifetime( $url ) );
		} else {
			// Errors are cached too, so a failing feed isn't fetched on every page view.
			$this->set_cache( $cache_key, $feed, $this->get_error_cache_lifetime( $url ), 0 );
		}

		if ( ! $fresh ) {
			delete_transient( $lock_key );
		}

		return is_wp_error( $feed ) && $stale && ! $fresh ? $stale : $feed;
	}

	/**
	 * Caches a feed or error until it needs to be refreshed, and keeps it for
	 * a while after that.
	 *
	 * @param string          $cache_key      Transient name.
	 * @param array|\WP_Error $feed           Feed or error.
	 * @param int             $lifetime       Seconds until it's refreshed.
	 * @param int             $stale_lifetime Seconds it's kept after that.
	 */
	protected function set_cache( $cache_key, $feed, $lifetime, $stale_lifetime ) {
		$lifetime = max( 0, $lifetime );

		// Transients without an expiration are autoloaded on every request.
		if ( $lifetime + $stale_lifetime <= 0 ) {
			return;
		}

		set_transient(
			$cache_key,
			array(
				'feed'    => $feed,
				'refresh' => time() + $lifetime,
			),
			$lifetime + $stale_lifetime
		);
	}

	/**
	 * Gets the error for a feed that's being fetched by another request, with
	 * no stale copy to show. Stops page caches from keeping the page without
	 * its feed.
	 *
	 * @return \WP_Error
	 */
	protected static function get_locked_error() {
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound
		}
		if ( ! headers_sent() ) {
			nocache_headers();
		}

		return new \WP_Error( 'feed_block_locked', __( 'The feed is being fetched, try again in a moment.', 'feed-block' ) );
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
		 * again, or how long a stale feed is shown after refreshing it fails.
		 * Editors fetching a feed in the block editor always retry.
		 *
		 * @since NEXT_VERSION
		 *
		 * @param int    $lifetime Lifetime in seconds, 0 to not cache errors.
		 *                         Defaults to 10 minutes.
		 * @param string $url      The feed URL.
		 */
		return (int) apply_filters( 'feed_block_error_cache_lifetime', 10 * MINUTE_IN_SECONDS, $url );
	}

	/**
	 * Gets how long a feed is kept after it needs to be refreshed, to show
	 * while it's refreshed or if refreshing it fails.
	 *
	 * @param string $url Feed URL.
	 *
	 * @return int Lifetime in seconds.
	 */
	protected function get_stale_lifetime( $url ) {
		/**
		 * Filters how long a feed is kept after it needs to be refreshed. The
		 * stale feed is shown while the feed is refreshed, and while
		 * refreshing it fails.
		 *
		 * @since NEXT_VERSION
		 *
		 * @param int    $lifetime Lifetime in seconds. Defaults to a week.
		 * @param string $url      The feed URL.
		 */
		return max( 0, (int) apply_filters( 'feed_block_stale_lifetime', WEEK_IN_SECONDS, $url ) );
	}
}
