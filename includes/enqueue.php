<?php
/**
 * Feed Block enqueue scripts and styles.
 *
 * @package feed-block
 */

namespace FeedBlock\Enqueue;

use function FeedBlock\Bindings\get_extension_fields;
use function FeedBlock\Util\get_allowed_html;

use const FeedBlock\Capabilities\FETCH_FEEDS;

/**
 * Block script localizations.
 */
function localize_scripts() {
	$localize = array(
		// The editor's bindings field list changed format in 6.9.
		'hasBindingsFieldsList' => is_wp_version_compatible( '6.9' ),
		// Callbacks only run in PHP, see the feedBlock.extensionFieldValue hook.
		'extensionFields'       => array_map(
			function ( $field ) {
				return array_intersect_key( $field, array_flip( array( 'source', 'field', 'path', 'label' ) ) );
			},
			get_extension_fields()
		),
		'allowedHTML'           => get_editor_allowed_html(),
		'canFetchFeeds'         => current_user_can( FETCH_FEEDS ),
	);

	wp_localize_script( 'feed-block-feed-editor-script', 'feedBlock', $localize );
}
add_action( 'enqueue_block_editor_assets', __NAMESPACE__ . '\\localize_scripts' );

/**
 * Gets the HTML allowed in feed content for DOMPurify in the editor, which
 * doesn't support attributes per tag.
 *
 * @return array {
 *     @type string[] $tags       Allowed tag names.
 *     @type string[] $attributes Attribute names allowed on any of the tags.
 * }
 */
function get_editor_allowed_html() {
	$allowed    = get_allowed_html();
	$attributes = array();
	foreach ( $allowed as $tag_attributes ) {
		if ( is_array( $tag_attributes ) ) {
			$attributes = array_merge( $attributes, array_keys( $tag_attributes ) );
		}
	}

	return array(
		'tags'       => array_keys( $allowed ),
		'attributes' => array_values( array_unique( $attributes ) ),
	);
}
