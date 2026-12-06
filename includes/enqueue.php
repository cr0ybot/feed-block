<?php
/**
 * Feed Block enqueue scripts and styles.
 *
 * @package feed-block
 */

namespace FeedBlock\Enqueue;

/**
 * Block script localizations.
 */
function localize_scripts() {
	$localize = array(
		'nonce'                 => wp_create_nonce( 'feed-block' ),
		// The editor's bindings field list changed format in 6.9.
		'hasBindingsFieldsList' => is_wp_version_compatible( '6.9' ),
	);

	wp_localize_script( 'feed-block-feed-editor-script', 'feedBlock', $localize );
}
add_action( 'enqueue_block_editor_assets', __NAMESPACE__ . '\\localize_scripts' );
