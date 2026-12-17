<?php
/**
 * PHPUnit bootstrap for unit tests, which mock WordPress with WP_Mock instead
 * of loading it.
 *
 * @package feed-block
 */

// Composer loads WP_Mock, SimplePie, and the plugin classes in lib/.
require_once dirname( __DIR__, 2 ) . '/vendor/autoload.php';

// WordPress runs in UTC regardless of the server timezone.
date_default_timezone_set( 'UTC' ); // phpcs:ignore WordPress.DateTime.RestrictedFunctions.timezone_change_date_default_timezone_set

// Autoloading the legacy class defines the SIMPLEPIE_NAMESPACE_* constants, as
// WordPress does.
class_exists( 'SimplePie' );

WP_Mock::bootstrap();

// WordPress time constants, used for cache lifetimes.
define( 'MINUTE_IN_SECONDS', 60 ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound
define( 'HOUR_IN_SECONDS', 3600 ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound
define( 'WEEK_IN_SECONDS', 604800 ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound

// Load the plugin code under test. WP_Mock records the hooks these files add.
require_once dirname( __DIR__, 2 ) . '/includes/util.php';
require_once dirname( __DIR__, 2 ) . '/includes/feed.php';
require_once dirname( __DIR__, 2 ) . '/includes/rest.php';
require_once dirname( __DIR__, 2 ) . '/includes/bindings.php';
require_once __DIR__ . '/class-test-case.php';
