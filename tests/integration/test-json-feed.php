<?php
/**
 * Tests for JSON Feed support.
 *
 * @package feed-block
 */

namespace FeedBlock\Tests\Integration;

use function FeedBlock\Feed\get_feed;

/**
 * JSON Feed parsing tests.
 */
class Test_JSON_Feed extends Feed_Test_Case {

	const URL = 'https://example.com/feed.json';

	/**
	 * Serve the JSON Feed fixtures.
	 */
	public function set_up() {
		parent::set_up();
		$this->add_feed( self::URL, 'feed-1.1.json' );
	}

	/**
	 * Get the items of a feed keyed by title.
	 *
	 * @param string $url Feed URL.
	 *
	 * @return array
	 */
	protected function get_items( $url = self::URL ) {
		return array_column( get_feed( $url, 'json' )['items'], null, 'title' );
	}

	/**
	 * Feed-level data is mapped, keeping the requested URL as the feed URL.
	 */
	public function test_feed() {
		$feed = get_feed( self::URL, 'json' );

		$this->assertSame( 'https://jsonfeed.org/version/1.1', $feed['version'] );
		$this->assertSame( 'JSON Fixture Feed', $feed['title'] );
		$this->assertSame( 'A JSON feed for testing.', $feed['description'] );
		$this->assertSame( self::URL, $feed['feed_url'] );
		$this->assertSame( 'https://example.com/', $feed['home_page_url'] );
		$this->assertSame( 'https://example.com/favicon.png', $feed['icon'] );
		$this->assertSame( 'en-US', $feed['language'] );
		$this->assertSame(
			array(
				array(
					'name'   => 'Feed Author',
					'url'    => 'https://example.com/author',
					'avatar' => 'https://example.com/avatar.png',
				),
			),
			$feed['authors']
		);
		$this->assertSame( array( 'about' => 'https://example.com/extension' ), $feed['_example'] );
		$this->assertCount( 4, $feed['items'] );
	}

	/**
	 * Item HTML is sanitized, and its first image is used as the item image.
	 */
	public function test_item_html() {
		$item = $this->get_items()['HTML content'];

		$this->assertSame( '1', $item['id'] );
		$this->assertSame( 'https://example.com/html', $item['url'] );
		$this->assertStringNotContainsString( 'alert(1)', $item['content_html'] );
		$this->assertStringNotContainsString( 'onerror', $item['content_html'] );
		$this->assertStringStartsWith( '<p>Hello ', $item['content_html'] );
		$this->assertStringNotContainsString( '<form', $item['content_html'] );
		$this->assertStringNotContainsString( '<button', $item['content_html'] );
		$this->assertStringContainsString( '<img src="https://example.com/content.jpg"', $item['content_html'] );
		$this->assertStringNotContainsString( '<img', $item['_content_html_noimg'] );
		$this->assertStringContainsString( 'world', $item['content_text'] );
		$this->assertSame( 'https://example.com/content.jpg', $item['image'] );
		$this->assertSame( 'Summary & more', $item['summary'] );
		$this->assertSame( '2026-12-04T12:00:00+00:00', $item['date_published'] );
		$this->assertSame( '2026-12-05T12:00:00+00:00', $item['date_modified'] );
		$this->assertSame( 'Item Author', $item['authors'][0]['name'] );
		$this->assertSame( array( 'one', 'two' ), $item['tags'] );
	}

	/**
	 * The allowed HTML can be changed with a filter.
	 */
	public function test_allowed_html_filter() {
		add_filter(
			'feed_block_allowed_html',
			function ( $tags ) {
				$tags['p']['class'] = true;
				unset( $tags['img'] );
				return $tags;
			}
		);

		$item = $this->get_items()['HTML content'];

		$this->assertStringStartsWith( '<p class="alignfull">Hello ', $item['content_html'] );
		$this->assertStringNotContainsString( '<img', $item['content_html'] );
	}

	/**
	 * Extensions are kept, but not the plugin's own underscore keys.
	 */
	public function test_item_extensions() {
		$item = $this->get_items()['HTML content'];

		$this->assertSame( array( 'rating' => 5 ), $item['_example'] );
		$this->assertSame( array(), $item['_xml_elements'] );
	}

	/**
	 * Plain text content is converted to HTML, and the item image comes before
	 * the banner image.
	 */
	public function test_item_text() {
		$item = $this->get_items()['Text content'];

		$this->assertSame( '2', $item['id'] );
		$this->assertSame( 'https://example.com/relative', $item['url'] );
		$this->assertSame( "<p>Line one.</p>\n<p>Line two &amp; more.</p>\n", $item['content_html'] );
		$this->assertSame( "Line one.\n\nLine two & more.", $item['content_text'] );
		$this->assertSame( 'https://example.com/image.jpg', $item['image'] );
		$this->assertNull( $item['date_published'] );
	}

	/**
	 * The banner image is used when there is no item image, and invalid dates
	 * are null.
	 */
	public function test_item_banner_image() {
		$item = $this->get_items()['Banner image'];

		$this->assertSame( 'https://example.com/banner.jpg', $item['image'] );
		$this->assertSame( 'https://example.org/linked', $item['external_url'] );
		$this->assertNull( $item['date_published'] );
	}

	/**
	 * URLs with unsafe protocols are removed.
	 */
	public function test_unsafe_urls() {
		$item = $this->get_items()['Unsafe URLs'];

		$this->assertSame( '', $item['url'] );
		$this->assertSame( '', $item['image'] );
		$this->assertSame( '', $item['content_html'] );
	}

	/**
	 * JSON Feed 1.0 author objects become authors lists.
	 */
	public function test_version_1_0_author() {
		$url = 'https://example.com/feed-1.0.json';
		$this->add_feed( $url, 'feed-1.0.json' );
		$feed = get_feed( $url, 'json' );

		$this->assertSame( 'Old Author', $feed['authors'][0]['name'] );
		$this->assertSame( 'https://example.com/icon.png', $feed['icon'] );
		$this->assertSame( 'Old Item Author', $feed['items'][0]['authors'][0]['name'] );
	}

	/**
	 * Feeds are only fetched once, with the parser of their format.
	 */
	public function test_fetched_once() {
		get_feed( self::URL, 'json' );

		$this->assertSame( array( self::URL ), $this->requests );
	}

	/**
	 * Feeds are only read in the given format.
	 */
	public function test_wrong_format() {
		$this->add_feed( 'https://example.com/feed.xml', 'feed.xml' );

		$this->assertSame( 'feed_block_json_feed_invalid', get_feed( 'https://example.com/feed.xml', 'json' )->get_error_code() );
		$this->assertWPError( get_feed( self::URL ) );
		$this->assertCount( 2, $this->requests );
	}

	/**
	 * Feeds in each format are cached separately.
	 */
	public function test_cached_by_format() {
		get_feed( self::URL, 'json' );

		$this->assertNotFalse( get_transient( \FeedBlock\Feed_Reader::get_cache_key( self::URL, 'json' ) ) );
		$this->assertFalse( get_transient( \FeedBlock\Feed_Reader::get_cache_key( self::URL ) ) );
	}

	/**
	 * Failed requests return an error.
	 */
	public function test_missing_feed() {
		$error = get_feed( 'https://example.com/missing.json', 'json' );

		$this->assertWPError( $error );
		$this->assertSame( 'feed_block_json_feed_http', $error->get_error_code() );
	}

	/**
	 * Filters receive the JSON Feed data as the source.
	 */
	public function test_filters_receive_json() {
		$sources = array();
		add_filter(
			'feed_block_feed_item',
			function ( $item, $source ) use ( &$sources ) {
				$sources[] = $source;
				return $item;
			},
			10,
			2
		);

		get_feed( self::URL, 'json' );

		$this->assertSame( '1', $sources[0]['id'] );
	}
}
