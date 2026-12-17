<?php
/**
 * Plugin Name:       Feed Loop Block
 * Plugin URI:        https://github.com/cr0ybot/feed-block
 * Description:       Advanced feed block for RSS, Atom, and JSON Feed, with configurable child blocks, similar to the Query Loop block.
 * Requires at least: 6.6
 * Requires PHP:      7.4
 * Version:           0.5.0
 * Author:            Cory Hughart
 * Author URI:        https://coryhughart.com
 * License:           GPL-3.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-3.0.html
 * Text Domain:       feed-block
 * GitHub Plugin URI: https://github.com/cr0ybot/feed-block
 * Primary Branch:    main
 * Release Asset:     true
 *
 * @package           feed-block
 */

namespace FeedBlock;

// Composer's autoloader isn't shipped, so classes in lib/ are loaded here
// (PSR-4).
spl_autoload_register(
	function ( $class_name ) {
		$prefix = __NAMESPACE__ . '\\';
		if ( 0 !== strpos( $class_name, $prefix ) ) {
			return;
		}

		$file = __DIR__ . '/lib/' . str_replace( '\\', '/', substr( $class_name, strlen( $prefix ) ) ) . '.php';
		if ( is_readable( $file ) ) {
			require $file;
		}
	}
);

// Import includes.
require_once __DIR__ . '/includes/util.php';
require_once __DIR__ . '/includes/capabilities.php';
require_once __DIR__ . '/includes/feed.php';
require_once __DIR__ . '/includes/rest.php';
require_once __DIR__ . '/includes/bindings.php';
require_once __DIR__ . '/includes/enqueue.php';

/**
 * Registers the block using the metadata loaded from the `block.json` file.
 * Behind the scenes, it registers also all assets so they can be enqueued
 * through the block editor in the corresponding context.
 *
 * @see https://developer.wordpress.org/reference/functions/register_block_type/
 */
function register_blocks() {
	foreach ( glob( plugin_dir_path( __FILE__ ) . 'build/blocks/*', GLOB_ONLYDIR ) as $block_dir ) {
		// Extra args for specific blocks.
		$block_args = array(
			'feed-item-template' => array(
				'skip_inner_blocks' => true,
			),
		);
		$args       = array();
		if ( isset( $block_args[ basename( $block_dir ) ] ) ) {
			$args = $block_args[ basename( $block_dir ) ];
		}
		register_block_type( $block_dir, $args );
	}
}
add_action( 'init', __NAMESPACE__ . '\\register_blocks' );
