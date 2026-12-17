<?php
/**
 * Tests for includes/feed.php.
 *
 * @package feed-block
 */

namespace FeedBlock\Tests\Unit;

use FeedBlock\Feed_Reader;
use Mockery;
use SimplePie\SimplePie;
use WP_Mock;

use function FeedBlock\Feed\get_feed;

/**
 * Feed parsing tests.
 */
class Test_Feed extends Test_Case {

	const URL = 'https://example.com/feed.xml';

	/**
	 * In-memory transients, with their lifetimes.
	 *
	 * @var array
	 */
	protected $cache = array();

	/**
	 * Mock fetching and caching, serving the main fixture.
	 */
	public function setUp(): void {
		parent::setUp();

		$this->cache = array();
		WP_Mock::userFunction( 'get_transient' )->andReturnUsing(
			function ( $key ) {
				return $this->cache[ $key ][0] ?? false;
			}
		);
		WP_Mock::userFunction( 'set_transient' )->andReturnUsing(
			function ( $key, $data, $lifetime ) {
				$this->cache[ $key ] = array( $data, $lifetime );
				return true;
			}
		);
		WP_Mock::userFunction( 'home_url' )->andReturn( 'https://site.test' );
		WP_Mock::userFunction( 'site_url' )->andReturn( 'https://site.test/wp' );
		WP_Mock::userFunction( 'is_wp_error' )->andReturnUsing(
			function ( $thing ) {
				return $thing instanceof \WP_Error;
			}
		);
	}

	/**
	 * Expect fetch_feed() to be called for a URL, returning the parsed fixture.
	 *
	 * @param string $fixture Fixture file name in tests/fixtures.
	 * @param string $url     Feed URL.
	 */
	protected function expect_fetch( $fixture = 'feed.xml', $url = self::URL ) {
		$feed = new SimplePie();
		$feed->set_raw_data( file_get_contents( dirname( __DIR__ ) . '/fixtures/' . $fixture ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$feed->enable_cache( false );
		$feed->init();

		WP_Mock::userFunction( 'fetch_feed' )->once()->with( $url )->andReturn( $feed );
	}

	/**
	 * Get a parsed feed item by title.
	 *
	 * @param string $title Item title.
	 *
	 * @return array
	 */
	protected function get_item( $title ) {
		$this->expect_fetch();
		foreach ( get_feed( self::URL )['items'] as $item ) {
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
		$this->expect_fetch();
		$feed = get_feed( self::URL );

		$this->assertSame( 'https://jsonfeed.org/version/1.1', $feed['version'] );
		$this->assertSame( 'Fixture Feed', $feed['title'] );
		$this->assertSame( 'A feed for testing.', $feed['description'] );
		$this->assertSame( 'en-US', $feed['language'] );
		$this->assertSame( self::URL, $feed['feed_url'] );
		$this->assertSame( 'https://example.com/', $feed['home_page_url'] );
		$this->assertCount( 8, $feed['items'] );

		$item = $feed['items'][0];
		$this->assertSame( 'https://example.com/itunes', $item['url'] );
		$this->assertSame( 'iTunes image', $item['title'] );
		$this->assertSame( '2026-12-04T12:00:00+00:00', $item['date_published'] );
	}

	/**
	 * Fetch errors are returned as is, and cached for 10 minutes.
	 */
	public function test_fetch_error_is_returned() {
		$error = Mockery::mock( 'WP_Error' );
		WP_Mock::userFunction( 'fetch_feed' )->once()->andReturn( $error );

		$this->assertSame( $error, get_feed( self::URL ) );
		$this->assertSame( array( $error, 10 * MINUTE_IN_SECONDS ), $this->cache[ Feed_Reader::get_cache_key( self::URL ) ] );
		$this->assertSame( $error, get_feed( self::URL ) );
	}

	/**
	 * Cached errors are fetched again when retrying.
	 */
	public function test_cached_error_retried() {
		$this->cache[ Feed_Reader::get_cache_key( self::URL ) ] = array( Mockery::mock( 'WP_Error' ), 10 * MINUTE_IN_SECONDS );
		$this->expect_fetch();

		$this->assertSame( 'Fixture Feed', get_feed( self::URL, 'xml', true )['title'] );
	}

	/**
	 * Parsed feeds are cached for 12 hours and only fetched once.
	 */
	public function test_feed_is_cached() {
		$this->expect_fetch();
		$feed = get_feed( self::URL );

		$this->assertSame( array( $feed, 12 * HOUR_IN_SECONDS ), $this->cache[ Feed_Reader::get_cache_key( self::URL ) ] );
		$this->assertSame( $feed, get_feed( self::URL ) );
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
	 * Images are removed from _content_html_noimg, keeping other markup intact.
	 */
	public function test_content_html_noimg() {
		$item = $this->get_item( 'Content image' );

		$this->assertStringContainsString( '<img', $item['content_html'] );
		$this->assertSame( '<figure><figcaption>Café ☕</figcaption></figure><p>Text </p>', $item['_content_html_noimg'] );
	}

	/**
	 * Items without content have empty strings instead of null.
	 */
	public function test_empty_content() {
		$item = $this->get_item( 'Empty content' );

		$this->assertSame( '', $item['content_html'] );
		$this->assertSame( '', $item['_content_html_noimg'] );
		$this->assertSame( '', $item['content_text'] );
		$this->assertSame( '', $item['summary'] );
	}

	/**
	 * Entities are decoded in text fields, and encoded markup is stripped.
	 */
	public function test_text_fields_decode_entities() {
		$item = $this->get_item( "Ben & Jerry's Café" );

		$this->assertStringNotContainsString( '<', $item['summary'] );
		$this->assertStringNotContainsString( '&lt;', $item['summary'] );
		$this->assertStringContainsString( 'Encoded', $item['summary'] );
	}

	/**
	 * Namespaced elements are keyed by namespace URL and tag, with their content
	 * and attributes.
	 */
	public function test_xml_elements() {
		$item = $this->get_item( 'iTunes image' );

		$this->assertSame(
			array(
				'content'    => 'Custom subtitle',
				'attributes' => array(),
			),
			$item['_xml_elements']['https://example.com/custom']['subtitle']
		);
		$this->assertSame(
			array( 'href' => 'https://example.com/itunes.jpg' ),
			$item['_xml_elements']['http://www.itunes.com/dtds/podcast-1.0.dtd']['image']['attributes']
		);
	}
}
