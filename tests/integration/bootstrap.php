<?php
/**
 * PHPUnit bootstrap for integration tests, using the WordPress test library
 * provided by wp-env.
 *
 * @package feed-block
 */

// wp-env provides the WordPress test library and points WP_TESTS_DIR at it.
$feed_block_tests_dir = getenv( 'WP_TESTS_DIR' );

// Fail early with a hint when run outside wp-env, e.g. `vendor/bin/phpunit` on
// the host.
if ( ! $feed_block_tests_dir || ! file_exists( "{$feed_block_tests_dir}/includes/functions.php" ) ) {
	echo 'Could not find the WordPress test library, run the tests in wp-env with `npm run test:integration`.' . PHP_EOL;
	exit( 1 );
}

// PHPUnit loads Composer's autoloader, which would otherwise mix the unit
// suite's SimplePie with WordPress' bundled copy.
$feed_block_loader = require dirname( __DIR__, 2 ) . '/vendor/autoload.php';
$feed_block_loader->setPsr4( 'SimplePie\\', array() );
$feed_block_loader->set( 'SimplePie', array() );

// The plugin registers blocks from build/, so render tests need a build.
if ( ! is_dir( dirname( __DIR__, 2 ) . '/build/blocks' ) ) {
	echo 'Blocks are registered from the build directory, run `npm run build` first.' . PHP_EOL;
	exit( 1 );
}

// The test library requires the PHPUnit Polyfills, which come from this
// plugin's Composer dependencies.
define( 'WP_TESTS_PHPUNIT_POLYFILLS_PATH', dirname( __DIR__, 2 ) . '/vendor/yoast/phpunit-polyfills' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound

// Provides tests_add_filter(), for hooking in before WordPress loads.
require_once "{$feed_block_tests_dir}/includes/functions.php";

// Load the plugin as WordPress boots, since the test install doesn't activate
// any plugins.
tests_add_filter(
	'muplugins_loaded',
	function () {
		require dirname( __DIR__, 2 ) . '/feed-block.php';
	}
);

// Install and load WordPress into a separate test database, which is reset
// between tests.
require "{$feed_block_tests_dir}/includes/bootstrap.php";
// Shared base test case, which extends WP_UnitTestCase so it can only load
// after WordPress.
require __DIR__ . '/class-feed-test-case.php';
