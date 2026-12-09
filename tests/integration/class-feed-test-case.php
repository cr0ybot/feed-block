<?php
/**
 * Base test case that serves feed fixtures in place of remote requests.
 *
 * @package feed-block
 */

namespace FeedBlock\Tests\Integration;

/**
 * Feed test case.
 */
abstract class Feed_Test_Case extends \WP_UnitTestCase {

	/**
	 * Fixture files keyed by URL.
	 *
	 * @var array
	 */
	protected $feeds = array();

	/**
	 * Remote requests made during the test.
	 *
	 * @var string[]
	 */
	protected $requests = array();

	/**
	 * Headers of the remote requests made during the test, keyed by URL.
	 *
	 * @var array[]
	 */
	protected $request_headers = array();

	/**
	 * Intercept remote requests.
	 */
	public function set_up() {
		parent::set_up();
		$this->feeds           = array();
		$this->requests        = array();
		$this->request_headers = array();
		add_filter( 'pre_http_request', array( $this, 'serve_fixture' ), 10, 3 );
	}

	/**
	 * Serve a fixture file at a URL.
	 *
	 * @param string $url     Feed URL.
	 * @param string $fixture Fixture file name in tests/fixtures.
	 */
	protected function add_feed( $url, $fixture ) {
		$this->feeds[ $url ] = dirname( __DIR__ ) . '/fixtures/' . $fixture;
	}

	/**
	 * Respond to remote requests with fixtures, or a 404 for unknown URLs.
	 *
	 * @param false|array $response Preempted response.
	 * @param array       $args     Request arguments.
	 * @param string      $url      Request URL.
	 *
	 * @return array
	 */
	public function serve_fixture( $response, $args, $url ) {
		$this->requests[]              = $url;
		$this->request_headers[ $url ] = (array) ( $args['headers'] ?? array() );

		if ( ! isset( $this->feeds[ $url ] ) ) {
			return array(
				'headers'  => array( 'content-type' => 'text/html; charset=UTF-8' ),
				'body'     => '',
				'response' => array(
					'code'    => 404,
					'message' => 'Not Found',
				),
				'cookies'  => array(),
				'filename' => null,
			);
		}

		$types = array(
			'json' => 'application/feed+json',
			'html' => 'text/html',
		);
		$type  = $types[ pathinfo( $this->feeds[ $url ], PATHINFO_EXTENSION ) ] ?? 'application/rss+xml';

		return array(
			'headers'  => array( 'content-type' => "{$type}; charset=UTF-8" ),
			'body'     => file_get_contents( $this->feeds[ $url ] ), // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			'response' => array(
				'code'    => 200,
				'message' => 'OK',
			),
			'cookies'  => array(),
			'filename' => null,
		);
	}
}
