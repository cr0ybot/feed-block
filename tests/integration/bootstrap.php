<?php
/**
 * PHPUnit bootstrap, using the WordPress test library provided by wp-env.
 *
 * @package feed-block
 */

$feed_block_tests_dir = getenv( 'WP_TESTS_DIR' );
if ( ! $feed_block_tests_dir ) {
	$feed_block_tests_dir = rtrim( sys_get_temp_dir(), '/\\' ) . '/wordpress-tests-lib';
}

if ( ! file_exists( "{$feed_block_tests_dir}/includes/functions.php" ) ) {
	echo "Could not find {$feed_block_tests_dir}/includes/functions.php, run the tests with `npm run test:integration`." . PHP_EOL; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	exit( 1 );
}

// PHPUnit loads Composer's autoloader, which would otherwise mix the unit suite's SimplePie with WordPress' bundled copy.
$feed_block_loader = require dirname( __DIR__, 2 ) . '/vendor/autoload.php';
$feed_block_loader->setPsr4( 'SimplePie\\', array() );
$feed_block_loader->set( 'SimplePie', array() );

if ( ! is_dir( dirname( __DIR__, 2 ) . '/build/blocks' ) ) {
	echo 'Blocks are registered from the build directory, run `npm run build` first.' . PHP_EOL;
	exit( 1 );
}

define( 'WP_TESTS_PHPUNIT_POLYFILLS_PATH', dirname( __DIR__, 2 ) . '/vendor/yoast/phpunit-polyfills' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound

require_once "{$feed_block_tests_dir}/includes/functions.php";

tests_add_filter(
	'muplugins_loaded',
	function () {
		require dirname( __DIR__, 2 ) . '/feed-block.php';
	}
);

require "{$feed_block_tests_dir}/includes/bootstrap.php";
require __DIR__ . '/class-feed-test-case.php';
