<?php
/**
 * Block: feed-description, render.
 *
 * @package feed-block
 */

use function FeedBlock\Feed\get_feed;
use function FeedBlock\Util\get_plain_text;

/**
 * Variables provided by WordPress when rendering the block.
 *
 * @var array     $attributes Block attributes.
 * @var string    $content    Block default content.
 * @var \WP_Block $block      Block instance.
 */

if ( empty( $block->context['feed-block/feedURL'] ) ) {
	return;
}

$feed = get_feed( $block->context['feed-block/feedURL'] );
if ( is_wp_error( $feed ) ) {
	return;
}

$content = get_plain_text( $feed['description'] ?? '' );
if ( '' === $content ) {
	return;
}

$wrapper_attributes = get_block_wrapper_attributes(
	array(
		'class' => empty( $attributes['textAlign'] ) ? '' : "has-text-align-{$attributes['textAlign']}",
	)
);

printf(
	'<p %1$s>%2$s</p>',
	$wrapper_attributes, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	esc_html( $content )
);
