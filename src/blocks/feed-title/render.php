<?php
/**
 * Block: feed-title, render.
 *
 * @package feed-block
 */

use function FeedBlock\Feed\get_feed;
use function FeedBlock\Util\get_html_attributes;
use function FeedBlock\Util\get_item_link_attributes;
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

$content = esc_html( get_plain_text( $feed['title'] ?? '' ) );
if ( '' === $content ) {
	return;
}

$tagname = 'h2';
if ( isset( $attributes['level'] ) ) {
	$tagname = 0 === $attributes['level'] ? 'p' : 'h' . $attributes['level'];
}

if ( ! empty( $attributes['isLink'] ) && ! empty( $feed['home_page_url'] ) ) {
	$content = sprintf(
		'<a href="%1$s"%2$s>%3$s</a>',
		esc_url( $feed['home_page_url'] ),
		get_html_attributes( get_item_link_attributes( $block->context ) ),
		$content
	);
}

$wrapper_attributes = get_block_wrapper_attributes(
	array(
		'class' => empty( $attributes['textAlign'] ) ? '' : "has-text-align-{$attributes['textAlign']}",
	)
);

printf(
	'<%1$s %2$s>%3$s</%1$s>',
	esc_html( $tagname ),
	$wrapper_attributes, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	$content // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
);
