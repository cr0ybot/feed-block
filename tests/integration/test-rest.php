<?php
/**
 * Tests for includes/rest.php.
 *
 * @package feed-block
 */

namespace FeedBlock\Tests\Integration;

/**
 * REST API route tests.
 */
class Test_REST extends Feed_Test_Case {

	const URL = 'https://example.com/feed.xml';

	/**
	 * Serve the main fixture.
	 */
	public function set_up() {
		parent::set_up();
		$this->add_feed( self::URL, 'feed.xml' );
	}

	/**
	 * Request a feed from the route.
	 *
	 * @param string|null $url    Feed URL, or null to leave it out.
	 * @param string|null $format Feed format, or null to leave it out.
	 *
	 * @return \WP_REST_Response
	 */
	protected function get_feed( $url, $format = null ) {
		$request = new \WP_REST_Request( 'GET', '/feed-block/v1/feed' );
		if ( null !== $url ) {
			$request->set_param( 'url', $url );
		}
		if ( null !== $format ) {
			$request->set_param( 'format', $format );
		}
		return rest_do_request( $request );
	}

	/**
	 * Log in as a user with a role.
	 *
	 * @param string $role User role.
	 */
	protected function log_in( $role ) {
		wp_set_current_user( self::factory()->user->create( array( 'role' => $role ) ) );
	}

	/**
	 * Editors get the feed JSON.
	 */
	public function test_get_feed() {
		$this->log_in( 'author' );
		$response = $this->get_feed( self::URL );

		$this->assertSame( 200, $response->get_status() );
		$this->assertSame( 'Fixture Feed', $response->get_data()['title'] );
	}

	/**
	 * JSON Feeds are read with the json format, which must be xml or json.
	 */
	public function test_format() {
		$this->log_in( 'author' );
		$this->add_feed( 'https://example.com/feed.json', 'feed-1.1.json' );

		$this->assertSame( 'JSON Fixture Feed', $this->get_feed( 'https://example.com/feed.json', 'json' )->get_data()['title'] );
		$this->assertSame( 502, $this->get_feed( 'https://example.com/feed.json' )->get_status() );
		$this->assertSame( 400, $this->get_feed( self::URL, 'atom' )->get_status() );
	}

	/**
	 * Users without the feed_block_fetch_feeds capability are refused, which
	 * contributors don't have by default.
	 */
	public function test_requires_fetch_feeds() {
		$this->assertSame( 401, $this->get_feed( self::URL )->get_status() );
		$this->assertSame( 401, $this->detect( self::URL )->get_status() );

		foreach ( array( 'subscriber', 'contributor' ) as $role ) {
			$this->log_in( $role );
			$this->assertSame( 403, $this->get_feed( self::URL )->get_status(), $role );
			$this->assertSame( 403, $this->detect( self::URL )->get_status(), $role );
		}

		$this->assertSame( array(), $this->requests );
	}

	/**
	 * The URL is required and must be a URL.
	 */
	public function test_requires_url() {
		$this->log_in( 'author' );

		$this->assertSame( 400, $this->get_feed( null )->get_status() );
		$this->assertSame( 400, $this->get_feed( 'not a url' )->get_status() );
	}

	/**
	 * Feed errors keep their code and message, with an HTTP status.
	 */
	public function test_feed_errors() {
		$this->log_in( 'author' );

		$response = $this->get_feed( 'https://example.com/missing.xml' );
		$this->assertSame( 502, $response->get_status() );

		$response = $this->get_feed( home_url( '/' ) );
		$this->assertSame( 422, $response->get_status() );
		$this->assertSame( 'feed_block_site_url', $response->get_data()['code'] );
	}

	/**
	 * The editor fetches feeds again instead of getting a cached error.
	 */
	public function test_feed_errors_retried() {
		$this->log_in( 'author' );
		$url = 'https://example.com/missing.xml';

		$this->assertSame( 502, $this->get_feed( $url )->get_status() );

		$this->add_feed( $url, 'feed.xml' );
		$this->assertSame( 200, $this->get_feed( $url )->get_status() );
	}

	/**
	 * Request a feed's type from the detect route.
	 *
	 * @param string $url Feed URL.
	 *
	 * @return \WP_REST_Response
	 */
	protected function detect( $url ) {
		$request = new \WP_REST_Request( 'GET', '/feed-block/v1/detect' );
		$request->set_param( 'url', $url );
		return rest_do_request( $request );
	}

	/**
	 * Feed types are detected with a single request.
	 */
	public function test_detect() {
		$this->log_in( 'author' );
		$this->add_feed( 'https://example.com/feed.json', 'feed-1.1.json' );

		$this->assertSame(
			array(
				'type'   => 'rss',
				'format' => 'xml',
				'feeds'  => array(),
			),
			$this->detect( self::URL )->get_data()
		);
		$this->assertSame(
			array(
				'type'   => 'json',
				'format' => 'json',
				'feeds'  => array(),
			),
			$this->detect( 'https://example.com/feed.json' )->get_data()
		);
		$this->assertSame( array( self::URL, 'https://example.com/feed.json' ), $this->requests );
	}

	/**
	 * Web pages are detected with the feeds they link to.
	 */
	public function test_detect_page() {
		$this->log_in( 'author' );
		$this->add_feed( 'https://example.com/blog/', 'page.html' );

		$data = $this->detect( 'https://example.com/blog/' )->get_data();
		$this->assertSame( 'html', $data['type'] );
		$this->assertSame( 'xml', $data['format'] );
		$this->assertSame(
			array(
				'https://example.com/feed/',
				'https://example.com/comments/feed/',
				'https://example.com/blog/atom.xml',
				'https://example.com/blog/feed.json',
				'https://example.com/feed-1.0.json',
			),
			wp_list_pluck( $data['feeds'], 'url' )
		);
		$this->assertSame( array( 'https://example.com/blog/' ), $this->requests );
	}

	/**
	 * Detection has the same permissions and errors as the feed route.
	 */
	public function test_detect_errors() {
		$this->assertSame( 401, $this->detect( self::URL )->get_status() );

		$this->log_in( 'author' );
		$this->assertSame( 400, $this->detect( 'not a url' )->get_status() );
		$this->assertSame( 422, $this->detect( home_url( '/' ) )->get_status() );

		$response = $this->detect( 'https://example.com/missing.xml' );
		$this->assertSame( 502, $response->get_status() );
		$this->assertSame( 'feed_block_detect_http', $response->get_data()['code'] );
	}
}
