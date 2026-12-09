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

		$feed = get_feed( self::URL );
		$key  = Feed_Reader::get_cache_key( self::URL );

		$this->assertSame( $feed, get_transient( $key ) );
		$this->assertEqualsWithDelta( time() + HOUR_IN_SECONDS, get_option( "_transient_timeout_{$key}" ), 5 );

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

		$this->assertEqualsWithDelta( time() + MINUTE_IN_SECONDS, get_option( "_transient_timeout_{$key}" ), 5 );
	}

	/**
	 * Errors are cached briefly, so failing feeds aren't fetched on every page
	 * view, unless retrying.
	 */
	public function test_error_is_cached() {
		$url = 'https://example.com/missing.xml';
		$key = Feed_Reader::get_cache_key( $url );

		$this->assertWPError( get_feed( $url ) );
		$this->assertWPError( get_transient( $key ) );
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
	 * Remove the nested request header.
	 */
	public function tear_down() {
		unset( $_SERVER['HTTP_X_FEED_BLOCK_FETCH'] );
		parent::tear_down();
	}

	/**
	 * Requests to this site are marked, but not requests to other sites.
	 */
	public function test_request_header() {
		$site_url = home_url( '/?feed=rss2' );
		$this->add_feed( $site_url, 'feed.xml' );
		$this->add_feed( 'https://example.com/feed.json', 'feed-1.1.json' );
		$this->add_feed( home_url( '/feed.json' ), 'feed-1.1.json' );

		get_feed( $site_url );
		get_feed( self::URL );
		get_feed( home_url( '/feed.json' ), 'json' );
		get_feed( 'https://example.com/feed.json', 'json' );

		$token = wp_hash( 'feed_block_fetch' );
		$this->assertSame( $token, $this->request_headers[ $site_url ]['X-Feed-Block-Fetch'] ?? null );
		$this->assertSame( $token, $this->request_headers[ home_url( '/feed.json' ) ]['X-Feed-Block-Fetch'] ?? null );
		$this->assertArrayNotHasKey( 'X-Feed-Block-Fetch', $this->request_headers[ self::URL ] );
		$this->assertArrayNotHasKey( 'X-Feed-Block-Fetch', $this->request_headers['https://example.com/feed.json'] );
	}

	/**
	 * Pages fetched by this site as feeds don't fetch feeds themselves, but
	 * cached feeds are still shown.
	 */
	public function test_nested_request() {
		$cached = get_feed( self::URL );

		$_SERVER['HTTP_X_FEED_BLOCK_FETCH'] = wp_hash( 'feed_block_fetch' );

		$url   = 'https://example.com/other.xml';
		$error = get_feed( $url );
		$this->assertWPError( $error );
		$this->assertSame( 'feed_block_nested_request', $error->get_error_code() );
		$this->assertNotContains( $url, $this->requests );
		$this->assertFalse( get_transient( Feed_Reader::get_cache_key( $url ) ) );
		$this->assertTrue( defined( 'DONOTCACHEPAGE' ) );

		$this->assertSame( $cached, get_feed( self::URL ) );
	}

	/**
	 * A header without this site's token is ignored.
	 */
	public function test_nested_request_needs_token() {
		$_SERVER['HTTP_X_FEED_BLOCK_FETCH'] = 'guess';

		$this->assertSame( 'Fixture Feed', get_feed( self::URL )['title'] );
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
