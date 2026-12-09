<?php
/**
 * Tests for lib/Format_Detector.php.
 *
 * @package feed-block
 */

namespace FeedBlock\Tests\Unit;

use FeedBlock\Format_Detector;

/**
 * Feed type detection tests.
 */
class Test_Format_Detector extends Test_Case {

	/**
	 * Data for test_get_type.
	 *
	 * @return array
	 */
	public function data_get_type() {
		$fixtures = dirname( __DIR__ ) . '/fixtures/';

		return array(
			'rss fixture'                  => array( file_get_contents( $fixtures . 'feed.xml' ), '', 'rss' ), // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			'json feed 1.1 fixture'        => array( file_get_contents( $fixtures . 'feed-1.1.json' ), '', 'json' ), // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			'json feed 1.0 fixture'        => array( file_get_contents( $fixtures . 'feed-1.0.json' ), '', 'json' ), // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			'escaped json slashes'         => array( '{"title":"x","version":"https:\/\/jsonfeed.org\/version\/1.1"}', '', 'json' ),
			'other json'                   => array( '{"version":"1.0","items":[]}', 'application/json', null ),
			'atom with declaration'        => array( "<?xml version=\"1.0\"?>\n<feed xmlns=\"http://www.w3.org/2005/Atom\">", '', 'atom' ),
			'rss 1.0'                      => array( '<?xml version="1.0"?><rdf:RDF xmlns:rdf="http://www.w3.org/1999/02/22-rdf-syntax-ns#">', '', 'rss' ),
			'byte order mark and comments' => array( "\xEF\xBB\xBF  <!-- <feed> --><rss version=\"2.0\">", 'text/plain', 'rss' ),
			'stylesheet instruction'       => array( '<?xml version="1.0"?><?xml-stylesheet href="feed.xsl"?><rss>', '', 'rss' ),
			'html page'                    => array( "<!DOCTYPE html>\n<html lang=\"en\">", 'text/html', 'html' ),
			'html content type'            => array( '<head><title>Page</title>', 'text/html; charset=UTF-8', 'html' ),
			'other xml'                    => array( '<?xml version="1.0"?><svg>', 'image/svg+xml', null ),
			'plain text'                   => array( 'Not a feed', 'text/plain', null ),
			'empty'                        => array( '', '', null ),
		);
	}

	/**
	 * Feed types are recognized from the start of the body.
	 *
	 * @dataProvider data_get_type
	 *
	 * @param string      $body         Response body.
	 * @param string      $content_type Content-Type header.
	 * @param string|null $expected     Expected type.
	 */
	public function test_get_type( $body, $content_type, $expected ) {
		$this->assertSame( $expected, Format_Detector::get_type( $body, $content_type ) );
	}
}
