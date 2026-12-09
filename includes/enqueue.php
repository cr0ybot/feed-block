<?php
/**
 * Feed Block enqueue scripts and styles.
 *
 * @package feed-block
 */

namespace FeedBlock\Enqueue;

use function FeedBlock\Bindings\get_extension_fields;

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
	);

	wp_localize_script( 'feed-block-feed-editor-script', 'feedBlock', $localize );
}
add_action( 'enqueue_block_editor_assets', __NAMESPACE__ . '\\localize_scripts' );
