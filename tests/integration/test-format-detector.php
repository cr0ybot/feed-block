<?php
/**
 * Tests for feed links in lib/Format_Detector.php, which need WordPress's
 * HTML processor.
 *
 * @package feed-block
 */

namespace FeedBlock\Tests\Integration;

use FeedBlock\Format_Detector;

/**
 * Feed link tests.
 */
class Test_Format_Detector extends \WP_UnitTestCase {

	/**
	 * Feeds are read from alternate links, resolved, and deduplicated.
	 */
	public function test_get_links() {
		$html = file_get_contents( dirname( __DIR__ ) . '/fixtures/page.html' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents

		$this->assertSame(
			array(
				array(
					'url'    => 'https://example.com/feed/',
					'type'   => 'rss',
					'format' => 'xml',
					'title'  => 'Example Feed',
				),
				array(
					'url'    => 'https://example.com/comments/feed/',
					'type'   => 'rss',
					'format' => 'xml',
					'title'  => 'Example Comments Feed',
				),
				array(
					'url'    => 'https://example.com/blog/atom.xml',
					'type'   => 'atom',
					'format' => 'xml',
					'title'  => null,
				),
				array(
					'url'    => 'https://example.com/blog/feed.json',
					'type'   => 'json',
					'format' => 'json',
					'title'  => 'Example JSON Feed',
				),
				array(
					'url'    => 'https://example.com/feed-1.0.json',
					'type'   => 'json',
					'format' => 'json',
					'title'  => 'JSON Feed 1.0',
				),
			),
			Format_Detector::get_links( $html, 'https://example.com/blog/' )
		);
	}

	/**
	 * Pages without feed links have none.
	 */
	public function test_get_links_none() {
		$this->assertSame( array(), Format_Detector::get_links( '<html><head><title>Page</title></head>', 'https://example.com/' ) );
		$this->assertSame( array(), Format_Detector::get_links( '', 'https://example.com/' ) );
	}
}
