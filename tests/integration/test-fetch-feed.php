<?php
/**
 * Tests for includes/feed.php using WordPress' own fetch_feed().
 *
 * @package feed-block
 */

namespace FeedBlock\Tests\Integration;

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
