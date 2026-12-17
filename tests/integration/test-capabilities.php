<?php
/**
 * Tests for includes/capabilities.php.
 *
 * @package feed-block
 */

namespace FeedBlock\Tests\Integration;

/**
 * Capability tests.
 */
class Test_Capabilities extends \WP_UnitTestCase {

	/**
	 * Restore the roles changed by tests.
	 */
	public function tear_down() {
		get_role( 'contributor' )->remove_cap( 'feed_block_fetch_feeds' );
		get_role( 'author' )->remove_cap( 'feed_block_fetch_feeds' );
		parent::tear_down();
	}

	/**
	 * Users who can publish posts can fetch feeds by default.
	 */
	public function test_default() {
		foreach ( array(
			'administrator' => true,
			'editor'        => true,
			'author'        => true,
			'contributor'   => false,
			'subscriber'    => false,
		) as $role => $expected ) {
			$user = self::factory()->user->create( array( 'role' => $role ) );
			$this->assertSame( $expected, user_can( $user, 'feed_block_fetch_feeds' ), $role );
		}
	}

	/**
	 * Roles can be given or denied the capability.
	 */
	public function test_role_overrides_default() {
		get_role( 'contributor' )->add_cap( 'feed_block_fetch_feeds' );
		get_role( 'author' )->add_cap( 'feed_block_fetch_feeds', false );

		$this->assertTrue( user_can( self::factory()->user->create( array( 'role' => 'contributor' ) ), 'feed_block_fetch_feeds' ) );
		$this->assertFalse( user_can( self::factory()->user->create( array( 'role' => 'author' ) ), 'feed_block_fetch_feeds' ) );
	}

	/**
	 * Users can be given the capability.
	 */
	public function test_user_overrides_default() {
		$user = new \WP_User( self::factory()->user->create( array( 'role' => 'contributor' ) ) );
		$user->add_cap( 'feed_block_fetch_feeds' );

		$this->assertTrue( user_can( $user->ID, 'feed_block_fetch_feeds' ) );
	}
}
