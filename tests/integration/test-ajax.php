<?php
/**
 * Tests for includes/ajax.php.
 *
 * @package feed-block
 */

namespace FeedBlock\Tests\Integration;

/**
 * AJAX endpoint tests.
 *
 * @group ajax
 */
class Test_Ajax extends \WP_Ajax_UnitTestCase {

	/**
	 * Call the feed endpoint and return the decoded response.
	 *
	 * @return array
	 */
	protected function get_feed_response() {
		try {
			$this->_handleAjax( 'feed_block_get_feed' );
		} catch ( \WPAjaxDieContinueException $e ) {
			unset( $e );
		}
		return json_decode( $this->_last_response, true );
	}

	/**
	 * Requests without a valid nonce are rejected.
	 */
	public function test_requires_nonce() {
		$this->_setRole( 'editor' );
		$_POST['_ajax_nonce'] = 'invalid';

		$this->expectException( \WPAjaxDieStopException::class );
		$this->_handleAjax( 'feed_block_get_feed' );
	}

	/**
	 * Users who can't edit posts are rejected.
	 */
	public function test_requires_edit_posts() {
		$this->_setRole( 'subscriber' );
		$_POST['_ajax_nonce'] = wp_create_nonce( 'feed-block' );

		$response = $this->get_feed_response();

		$this->assertFalse( $response['success'] );
		$this->assertSame( 'Unauthorized', $response['data'] );
	}

	/**
	 * Requests without a URL are rejected.
	 */
	public function test_requires_url() {
		$this->_setRole( 'editor' );
		$_POST['_ajax_nonce'] = wp_create_nonce( 'feed-block' );

		$response = $this->get_feed_response();

		$this->assertFalse( $response['success'] );
		$this->assertSame( 'Invalid URL', $response['data'] );
	}
}
