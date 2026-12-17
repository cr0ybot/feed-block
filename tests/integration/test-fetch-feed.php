<?php
/**
 * Tests for includes/feed.php using WordPress' own fetch_feed().
 *
 * @package feed-block
 */

namespace FeedBlock\Tests\Integration;

use FeedBlock\Feed_Reader;

use function FeedBlock\Feed\get_feed;

/**
 * Feed parsing tests that depend on how WordPress configures SimplePie.
 */
class Test_Fetch_Feed extends Feed_Test_Case {

	const URL = 'https://example.com/feed.xml';

	/**
	 * Serve the main fixture.
	 */
	public function set_up() {
		parent::set_up();
		$this->add_feed( self::URL, 'feed.xml' );
	}

	/**
	 * Feeds are parsed through WordPress' KSES-sanitized SimplePie.
	 */
	public function test_get_feed() {
		$feed  = get_feed( self::URL );
		$items = array_column( $feed['items'], null, 'title' );

		$this->assertSame( 'Fixture Feed', $feed['title'] );
		$this->assertSame( 'https://example.com/itunes.jpg', $items['iTunes image']['image'] );
		$this->assertSame( '<figure><figcaption>Café ☕</figcaption></figure><p>Text </p>', $items['Content image']['_content_html_noimg'] );
		$this->assertArrayHasKey( "Ben & Jerry's Café", $items );
	}

	/**
	 * Remote request failures return an error.
	 */
	public function test_missing_feed_returns_error() {
		$this->assertWPError( get_feed( 'https://example.com/missing.xml' ) );
	}

	/**
	 * Parsed feeds are cached in a transient, with the feed cache lifetime as
	 * the default.
	 */
	public function test_feed_is_cached() {
		add_filter(
			'wp_feed_cache_transient_lifetime',
			function () {
				return HOUR_IN_SECONDS;
			}
		);

		$feed  = get_feed( self::URL );
		$key   = Feed_Reader::get_cache_key( self::URL );
		$entry = get_transient( $key );

		$this->assertSame( $feed, $entry['feed'] );
		$this->assertEqualsWithDelta( time() + HOUR_IN_SECONDS, $entry['refresh'], 5 );
		$this->assertEqualsWithDelta( time() + HOUR_IN_SECONDS + WEEK_IN_SECONDS, get_option( "_transient_timeout_{$key}" ), 5 );
		$this->assertFalse( get_transient( "{$key}_lock" ) );

		$requests = count( $this->requests );
		$this->assertSame( $feed, get_feed( self::URL ) );
		$this->assertCount( $requests, $this->requests );
	}

	/**
	 * The cache lifetime can be filtered.
	 */
	public function test_cache_lifetime_filter() {
		add_filter(
			'feed_block_cache_lifetime',
			function ( $lifetime, $url ) {
				$this->assertSame( 12 * HOUR_IN_SECONDS, $lifetime );
				$this->assertSame( self::URL, $url );
				return MINUTE_IN_SECONDS;
			},
			10,
			2
		);

		get_feed( self::URL );
		$key = Feed_Reader::get_cache_key( self::URL );

		$this->assertEqualsWithDelta( time() + MINUTE_IN_SECONDS, get_transient( $key )['refresh'], 5 );
		$this->assertEqualsWithDelta( time() + MINUTE_IN_SECONDS + WEEK_IN_SECONDS, get_option( "_transient_timeout_{$key}" ), 5 );
	}

	/**
	 * How long stale feeds are kept can be filtered.
	 */
	public function test_stale_lifetime_filter() {
		add_filter( 'feed_block_stale_lifetime', fn() => DAY_IN_SECONDS );

		get_feed( self::URL );
		$key = Feed_Reader::get_cache_key( self::URL );

		$this->assertEqualsWithDelta( time() + 12 * HOUR_IN_SECONDS + DAY_IN_SECONDS, get_option( "_transient_timeout_{$key}" ), 5 );
	}

	/**
	 * Make the cached feed stale, including SimplePie's own cache, which
	 * expires with it.
	 *
	 * @param string $url Feed URL.
	 */
	protected function expire( $url = self::URL ) {
		$key   = Feed_Reader::get_cache_key( $url );
		$entry = get_transient( $key );

		$entry['refresh'] = time() - 1;
		set_transient( $key, $entry, WEEK_IN_SECONDS );

		// WordPress before 6.9 caches feeds in regular transients.
		foreach ( array( 'feed_', 'feed_mod_' ) as $prefix ) {
			delete_transient( $prefix . md5( $url ) );
			delete_site_transient( $prefix . md5( $url ) );
		}
	}

	/**
	 * Stale feeds are refreshed.
	 */
	public function test_stale_feed_refreshed() {
		get_feed( self::URL );
		$this->expire();

		$requests = count( $this->requests );
		get_feed( self::URL );

		$this->assertGreaterThan( $requests, count( $this->requests ) );
		$this->assertGreaterThan( time(), get_transient( Feed_Reader::get_cache_key( self::URL ) )['refresh'] );
	}

	/**
	 * While a feed is being fetched, other requests show the stale feed
	 * without fetching it, but editors still fetch it.
	 */
	public function test_stale_feed_shown_while_locked() {
		$feed = get_feed( self::URL );
		$this->expire();
		set_transient( Feed_Reader::get_cache_key( self::URL ) . '_lock', 1, MINUTE_IN_SECONDS );

		$requests = count( $this->requests );
		$this->assertSame( $feed, get_feed( self::URL ) );
		$this->assertCount( $requests, $this->requests );

		$this->assertSame( 'Fixture Feed', get_feed( self::URL, 'xml', true )['title'] );
		$this->assertGreaterThan( $requests, count( $this->requests ) );
	}

	/**
	 * A feed that's being fetched with no stale copy returns an error, and
	 * keeps the page out of page caches.
	 */
	public function test_locked_without_stale_feed() {
		set_transient( Feed_Reader::get_cache_key( self::URL ) . '_lock', 1, MINUTE_IN_SECONDS );

		$error = get_feed( self::URL );

		$this->assertWPError( $error );
		$this->assertSame( 'feed_block_locked', $error->get_error_code() );
		$this->assertSame( array(), $this->requests );
		$this->assertTrue( defined( 'DONOTCACHEPAGE' ) );
	}

	/**
	 * A feed that leads back to itself, like a page fetching itself, is only
	 * fetched once.
	 */
	public function test_recursive_fetch() {
		$nested = null;
		add_filter(
			'pre_http_request',
			function ( $response, $args, $url ) use ( &$nested ) {
				if ( self::URL === $url && null === $nested ) {
					// Rendering the fetched page would get the same feed.
					$nested = get_feed( self::URL );
				}
				return $response;
			},
			5,
			3
		);

		$this->assertSame( 'Fixture Feed', get_feed( self::URL )['title'] );
		$this->assertSame( 'feed_block_locked', $nested->get_error_code() );
		$this->assertSame( array( self::URL ), $this->requests );
	}

	/**
	 * Stale feeds are shown when refreshing them fails, until the error cache
	 * lifetime has passed. Editors get the error.
	 */
	public function test_stale_feed_shown_after_error() {
		$url = 'https://example.com/flaky.xml';
		$this->add_feed( $url, 'feed.xml' );
		$feed = get_feed( $url );
		$this->expire( $url );
		$this->feeds = array();

		$this->assertSame( $feed, get_feed( $url ) );
		$entry = get_transient( Feed_Reader::get_cache_key( $url ) );
		$this->assertSame( $feed, $entry['feed'] );
		$this->assertEqualsWithDelta( time() + 10 * MINUTE_IN_SECONDS, $entry['refresh'], 5 );

		$this->expire( $url );
		$this->assertWPError( get_feed( $url, 'xml', true ) );
		$this->assertSame( $feed, get_transient( Feed_Reader::get_cache_key( $url ) )['feed'] );
	}

	/**
	 * Errors are cached briefly, so failing feeds aren't fetched on every page
	 * view, except by editors.
	 */
	public function test_error_is_cached() {
		$url = 'https://example.com/missing.xml';
		$key = Feed_Reader::get_cache_key( $url );

		$this->assertWPError( get_feed( $url ) );
		$this->assertWPError( get_transient( $key )['feed'] );
		$this->assertEqualsWithDelta( time() + 10 * MINUTE_IN_SECONDS, get_option( "_transient_timeout_{$key}" ), 5 );

		$requests = count( $this->requests );
		$this->assertWPError( get_feed( $url ) );
		$this->assertCount( $requests, $this->requests );

		$this->add_feed( $url, 'feed.xml' );
		$this->assertSame( 'Fixture Feed', get_feed( $url, 'xml', true )['title'] );
		$this->assertSame( 'Fixture Feed', get_feed( $url )['title'] );
	}

	/**
	 * Caching errors can be turned off with a filter.
	 */
	public function test_error_cache_lifetime_filter() {
		add_filter( 'feed_block_error_cache_lifetime', '__return_zero' );

		$url = 'https://example.com/missing.xml';
		get_feed( $url );

		$this->assertFalse( get_transient( Feed_Reader::get_cache_key( $url ) ) );
	}

	/**
	 * Feeds keep up to 50 items, which can be changed with a filter.
	 */
	public function test_max_items() {
		$this->add_feed( 'https://example.com/feed.json', 'feed-1.1.json' );
		add_filter(
			'feed_block_max_items',
			function ( $max, $url ) {
				$this->assertSame( 50, $max );
				return 'https://example.com/feed.json' === $url ? 3 : 2;
			},
			10,
			2
		);

		$this->assertCount( 2, get_feed( self::URL )['items'] );
		$this->assertCount( 3, get_feed( 'https://example.com/feed.json', 'json' )['items'] );
	}

	/**
	 * Feeds from this site's home page are refused unless allowed by a filter.
	 */
	public function test_site_url() {
		$url = home_url( '/' );
		$this->add_feed( $url, 'feed.xml' );

		$error = get_feed( $url );
		$this->assertWPError( $error );
		$this->assertSame( 'feed_block_site_url', $error->get_error_code() );

		add_filter( 'feed_block_allow_site_url', '__return_true' );
		$this->assertSame( 'Fixture Feed', get_feed( $url )['title'] );
	}

	/**
	 * Filtered items with the old custom key trigger a notice.
	 */
	public function test_custom_key_doing_it_wrong() {
		$this->setExpectedIncorrectUsage( 'feed_block_feed_item' );
		add_filter(
			'feed_block_feed_item',
			function ( $item ) {
				$item['custom'] = array();
				return $item;
			}
		);

		get_feed( self::URL );
	}

	/**
	 * Feed and item filters are applied.
	 */
	public function test_filters() {
		add_filter(
			'feed_block_feed_item',
			function ( $item ) {
				$item['title'] = strtoupper( $item['title'] );
				return $item;
			}
		);
		add_filter(
			'feed_block_feed',
			function ( $feed ) {
				$feed['title'] = 'Filtered';
				return $feed;
			}
		);

		$feed = get_feed( self::URL );

		$this->assertSame( 'Filtered', $feed['title'] );
		$this->assertSame( 'ITUNES IMAGE', $feed['items'][0]['title'] );
	}
}
