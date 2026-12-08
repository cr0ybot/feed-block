<?php
/**
 * Feed Block REST API routes, used by the block editor.
 *
 * @package feed-block
 */

namespace FeedBlock\REST;

use function FeedBlock\Feed\get_feed;

/**
 * Registers the feed-block/v1/feed route.
 */
function register_routes() {
	register_rest_route(
		'feed-block/v1',
		'/feed',
		array(
			'methods'             => \WP_REST_Server::READABLE,
			'callback'            => __NAMESPACE__ . '\\get_feed_response',
			'permission_callback' => __NAMESPACE__ . '\\can_get_feed',
			'args'                => array(
				'url'    => array(
					'description'       => __( 'Feed URL.', 'feed-block' ),
					'type'              => 'string',
					'format'            => 'uri',
					'required'          => true,
					// The uri format only sanitizes, so check it's a web URL.
					'validate_callback' => __NAMESPACE__ . '\\is_web_url',
				),
				'format' => array(
					'description' => __( 'Feed format, xml for RSS and Atom, or json for JSON Feed.', 'feed-block' ),
					'type'        => 'string',
					'enum'        => array( 'xml', 'json' ),
					'default'     => 'xml',
				),
			),
		)
	);
}
add_action( 'rest_api_init', __NAMESPACE__ . '\\register_routes' );

/**
 * Checks whether a value is an http or https URL with a host.
 *
 * @param mixed $value Value to check.
 *
 * @return bool
 */
function is_web_url( $value ) {
	if ( ! is_string( $value ) ) {
		return false;
	}
	$parts = wp_parse_url( $value );
	return ! empty( $parts['host'] ) && in_array( strtolower( $parts['scheme'] ?? '' ), array( 'http', 'https' ), true );
}

/**
 * Checks whether the current user can fetch feeds, which only editors need.
 *
 * @return bool
 */
function can_get_feed() {
	return current_user_can( 'edit_posts' );
}

/**
 * Fetches a feed's contents.
 *
 * @param \WP_REST_Request $request Request.
 *
 * @return array|\WP_Error Feed JSON, or an error with an HTTP status.
 */
function get_feed_response( $request ) {
	$feed = get_feed( $request['url'], $request['format'] );

	if ( is_wp_error( $feed ) ) {
		// Refused URLs are valid but unprocessable, anything else is the feed's fault.
		$status = 'feed_block_site_url' === $feed->get_error_code() ? 422 : 502;
		return new \WP_Error(
			$feed->get_error_code(),
			$feed->get_error_message(),
			array( 'status' => $status )
		);
	}

	return $feed;
}
