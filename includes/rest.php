<?php
/**
 * Feed Block REST API routes, used by the block editor.
 *
 * @package feed-block
 */

namespace FeedBlock\REST;

use FeedBlock\Format_Detector;

use function FeedBlock\Feed\get_feed;

use const FeedBlock\Capabilities\FETCH_FEEDS;

/**
 * Registers the feed-block/v1/feed and feed-block/v1/detect routes.
 */
function register_routes() {
	$url_arg = array(
		'description'       => __( 'Feed URL.', 'feed-block' ),
		'type'              => 'string',
		'format'            => 'uri',
		'required'          => true,
		// The uri format only sanitizes, so check it's a web URL.
		'validate_callback' => __NAMESPACE__ . '\\is_web_url',
	);

	register_rest_route(
		'feed-block/v1',
		'/feed',
		array(
			'methods'             => \WP_REST_Server::READABLE,
			'callback'            => __NAMESPACE__ . '\\get_feed_response',
			'permission_callback' => __NAMESPACE__ . '\\can_get_feed',
			'args'                => array(
				'url'    => $url_arg,
				'format' => array(
					'description' => __( 'Feed format, xml for RSS and Atom, or json for JSON Feed.', 'feed-block' ),
					'type'        => 'string',
					'enum'        => array( 'xml', 'json' ),
					'default'     => 'xml',
				),
			),
		)
	);
	register_rest_route(
		'feed-block/v1',
		'/detect',
		array(
			'methods'             => \WP_REST_Server::READABLE,
			'callback'            => __NAMESPACE__ . '\\get_detect_response',
			'permission_callback' => __NAMESPACE__ . '\\can_get_feed',
			'args'                => array(
				'url' => $url_arg,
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
 * Checks whether the current user can fetch feeds.
 *
 * @return true|\WP_Error
 */
function can_get_feed() {
	if ( current_user_can( FETCH_FEEDS ) ) {
		return true;
	}

	return new \WP_Error(
		'rest_forbidden',
		__( 'Sorry, you are not allowed to fetch feeds.', 'feed-block' ),
		array( 'status' => rest_authorization_required_code() )
	);
}

/**
 * Fetches a feed's contents.
 *
 * @param \WP_REST_Request $request Request.
 *
 * @return array|\WP_Error Feed JSON, or an error with an HTTP status.
 */
function get_feed_response( $request ) {
	// Editors may be fixing the feed, so stale feeds and recent errors aren't used.
	return with_status( get_feed( $request['url'], $request['format'], true ) );
}

/**
 * Detects the type and format of a feed URL.
 *
 * @param \WP_REST_Request $request Request.
 *
 * @return array|\WP_Error Type and format, see Format_Detector::detect(), or
 *                         an error with an HTTP status.
 */
function get_detect_response( $request ) {
	return with_status( ( new Format_Detector() )->detect( $request['url'] ) );
}

/**
 * Adds an HTTP status to feed errors.
 *
 * @param mixed $result Feed or detection result, or an error.
 *
 * @return mixed
 */
function with_status( $result ) {
	if ( ! is_wp_error( $result ) ) {
		return $result;
	}

	// Refused URLs are valid but unprocessable, anything else is the feed's fault.
	$status = 'feed_block_site_url' === $result->get_error_code() ? 422 : 502;
	return new \WP_Error(
		$result->get_error_code(),
		$result->get_error_message(),
		array( 'status' => $status )
	);
}
