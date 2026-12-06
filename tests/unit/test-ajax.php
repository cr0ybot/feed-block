<?php
/**
 * Tests for includes/ajax.php.
 *
 * @package feed-block
 */

namespace FeedBlock\Tests\Unit;

use WP_Mock;

use function FeedBlock\AJAX\get_feed_action;

/**
 * AJAX endpoint tests.
 */
class Test_Ajax extends Test_Case {

	/**
	 * Expect a JSON error response, which ends the request like
	 * wp_send_json_error() does.
	 *
	 * @param string $message Expected error message.
	 */
	protected function expect_json_error( $message ) {
		WP_Mock::userFunction( 'wp_send_json_error' )
			->once()
			->with( $message )
			->andThrow( new \RuntimeException( $message ) );

		$this->expectException( \RuntimeException::class );
		$this->expectExceptionMessage( $message );
	}

	/**
	 * The feed-block nonce is checked first.
	 */
	public function test_checks_nonce() {
		WP_Mock::userFunction( 'check_ajax_referer' )->once()->with( 'feed-block' )->andReturn( 1 );
		WP_Mock::userFunction( 'current_user_can' )->andReturn( false );
		$this->expect_json_error( 'Unauthorized' );

		get_feed_action();
	}

	/**
	 * Users who can't edit posts are rejected.
	 */
	public function test_requires_edit_posts() {
		WP_Mock::userFunction( 'check_ajax_referer' )->andReturn( 1 );
		WP_Mock::userFunction( 'current_user_can' )->once()->with( 'edit_posts' )->andReturn( false );
		$this->expect_json_error( 'Unauthorized' );

		get_feed_action();
	}

	/**
	 * Requests without a URL are rejected.
	 */
	public function test_requires_url() {
		WP_Mock::userFunction( 'check_ajax_referer' )->andReturn( 1 );
		WP_Mock::userFunction( 'current_user_can' )->andReturn( true );
		$this->expect_json_error( 'Invalid URL' );

		get_feed_action();
	}
}
