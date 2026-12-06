<?php
/**
 * Tests for includes/feed.php.
 *
 * @package feed-block
 */

namespace FeedBlock\Tests\Integration;

use function FeedBlock\Feed\get_feed;

/**
 * Feed parsing tests.
 */
class Test_Feed extends Feed_Test_Case {

	const URL = 'https://example.com/feed.xml';

	/**
	 * Serve the main fixture.
	 */
	public function set_up() {
		parent::set_up();
		$this->add_feed( self::URL, 'feed.xml' );
	}

	/**
	 * Get a parsed feed item by title.
	 *
	 * @param string $title Item title.
	 *
	 * @return array
	 */
	protected function get_item( $title ) {
		$feed = get_feed( self::URL );
		foreach ( $feed['items'] as $item ) {
			if ( $item['title'] === $title ) {
				return $item;
			}
		}
		$this->fail( "No item titled {$title}." );
	}

	/**
	 * The feed is returned in JSON Feed format.
	 */
	public function test_json_feed_format() {
		$feed = get_feed( self::URL );

		$this->assertSame( 'https://jsonfeed.org/version/1.1', $feed['version'] );
		$this->assertSame( 'Fixture Feed', $feed['title'] );
		$this->assertSame( 'A feed for testing.', $feed['description'] );
		$this->assertSame( 'en-US', $feed['language'] );
		$this->assertCount( 8, $feed['items'] );

		$item = $feed['items'][0];
		$this->assertSame( 'https://example.com/itunes', $item['url'] );
		$this->assertSame( 'iTunes image', $item['title'] );
		$this->assertSame( '2026-12-04T12:00:00+00:00', $item['date_published'] );
	}

	/**
	 * Items without an HTTP response return an error.
	 */
	public function test_missing_feed_returns_error() {
		$this->assertWPError( get_feed( 'https://example.com/missing.xml' ) );
	}

	/**
	 * Parsed feeds are cached in the feed-block group.
	 */
	public function test_feed_is_cached() {
		$feed = get_feed( self::URL );

		$this->assertSame( $feed, wp_cache_get( self::URL, 'feed-block' ) );

		$this->requests = array();
		$this->assertSame( $feed, get_feed( self::URL ) );
		$this->assertEmpty( $this->requests );
	}

	/**
	 * Data for test_item_image.
	 *
	 * @return array
	 */
	public function data_item_image() {
		return array(
			'itunes:image before enclosures and content' => array( 'iTunes image', 'https://example.com/itunes.jpg' ),
			'image enclosure before content'             => array( 'Enclosure image', 'https://example.com/enclosure.jpg' ),
			'media:content image'                        => array( 'Media content image', 'https://example.com/media-content.jpg' ),
			'media:thumbnail url attribute'              => array( 'Media thumbnail', 'https://example.com/media-thumbnail.jpg' ),
			'media:thumbnail text'                       => array( 'Media thumbnail text', 'https://example.com/media-thumbnail-text.jpg' ),
			'first content image, skipping audio'        => array( 'Content image', 'https://example.com/content.jpg' ),
			'no image'                                   => array( 'Empty content', '' ),
		);
	}

	/**
	 * Item images are found in order of precedence.
	 *
	 * @dataProvider data_item_image
	 *
	 * @param string $title    Item title.
	 * @param string $expected Expected image URL.
	 */
	public function test_item_image( $title, $expected ) {
		$this->assertSame( $expected, $this->get_item( $title )['image'] );
	}

	/**
	 * Images are removed from content_html_noimg, keeping other markup intact.
	 */
	public function test_content_html_noimg() {
		$item = $this->get_item( 'Content image' );

		$this->assertStringContainsString( '<img', $item['content_html'] );
		$this->assertSame( '<figure><figcaption>Café ☕</figcaption></figure><p>Text </p>', $item['content_html_noimg'] );
	}

	/**
	 * Items without content parse without errors.
	 */
	public function test_empty_content() {
		$item = $this->get_item( 'Empty content' );

		$this->assertSame( '', $item['content_html'] );
		$this->assertSame( '', $item['content_html_noimg'] );
		$this->assertSame( '', $item['content_text'] );
		$this->assertSame( '', $item['summary'] );
		$this->assertSame( '', $item['image'] );
	}

	/**
	 * Encoded markup is decoded and stripped from text fields.
	 */
	public function test_text_fields_strip_encoded_markup() {
		$item = $this->get_item( "Ben & Jerry's Café" );

		$this->assertStringNotContainsString( '<', $item['summary'] );
		$this->assertStringNotContainsString( '&lt;', $item['summary'] );
		$this->assertStringContainsString( 'Encoded', $item['summary'] );
	}

	/**
	 * Custom namespaced tags are keyed by namespace URL.
	 */
	public function test_custom_tags() {
		$item = $this->get_item( 'iTunes image' );

		$this->assertSame( 'Custom subtitle', $item['custom']['https://example.com/custom']['subtitle'] );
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

	/**
	 * Quote entities are decoded in titles.
	 */
	public function test_title_decodes_quotes() {
		$titles = wp_list_pluck( get_feed( self::URL )['items'], 'title' );

		$this->assertContains( "Ben & Jerry's Café", $titles );
		$this->assertEmpty( preg_grep( '/&#0?39;|&apos;/', $titles ) );
	}
}
