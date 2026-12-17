<?php
/**
 * Base unit test case.
 *
 * @package feed-block
 */

namespace FeedBlock\Tests\Unit;

use WP_Mock;

/**
 * Unit test case with WordPress text helpers mocked by their real behavior.
 */
abstract class Test_Case extends WP_Mock\Tools\TestCase {

	/**
	 * Mock the WordPress functions used throughout the plugin.
	 */
	public function setUp(): void {
		parent::setUp();

		// Mirrors wp_strip_all_tags() without the $remove_breaks option.
		WP_Mock::userFunction( 'wp_strip_all_tags' )->andReturnUsing(
			function ( $text ) {
				$text = preg_replace( '@<(script|style)[^>]*?>.*?</\\1>@si', '', (string) $text );
				return trim( strip_tags( $text ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.strip_tags_strip_tags
			}
		);

		// Sanitizing is covered by integration tests with the real wp_kses().
		WP_Mock::userFunction( 'wp_kses' )->andReturnUsing(
			function ( $html ) {
				return $html;
			}
		);

		WP_Mock::userFunction( 'wp_parse_url' )->andReturnUsing(
			function ( ...$args ) {
				return parse_url( ...$args ); // phpcs:ignore WordPress.WP.AlternativeFunctions.parse_url_parse_url
			}
		);
		WP_Mock::userFunction( 'remove_filter' )->andReturn( true );

		WP_Mock::userFunction( 'esc_attr' )->andReturnUsing(
			function ( $text ) {
				return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
			}
		);
	}
}
