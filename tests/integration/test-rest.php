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
	 * @param string|null $url Feed URL, or null to leave it out.
	 *
	 * @return \WP_REST_Response
	 */
	protected function get_feed( $url ) {
		$request = new \WP_REST_Request( 'GET', '/feed-block/v1/feed' );
		if ( null !== $url ) {
			$request->set_param( 'url', $url );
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
	 * Users who can't edit posts are refused.
	 */
	public function test_requires_edit_posts() {
		$this->assertSame( 401, $this->get_feed( self::URL )->get_status() );

		$this->log_in( 'subscriber' );
		$this->assertSame( 403, $this->get_feed( self::URL )->get_status() );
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
}
