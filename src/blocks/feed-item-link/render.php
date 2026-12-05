<?php
/**
 * Block: feed-item-link, render.
 *
 * @package feed-block
 */

use function FeedBlock\Util\get_block_border_attributes;
use function FeedBlock\Util\get_item_link_attributes;

/**
 * Variables provided by WordPress when rendering the block.
 *
 * @var array     $attributes Block attributes.
 * @var string    $content    Block default content.
 * @var \WP_Block $block      Block instance.
 */

$text = $attributes['text'] ?? '';

if ( empty( $text ) ) {
	return;
}

$atts = array_merge(
	get_block_border_attributes( $attributes ),
	get_item_link_attributes( $block->context )
);

printf(
	'<a href="%1$s" %2$s>%3$s</a>',
	esc_url( $block->context['feed-block/item/url'] ?? '' ),
	get_block_wrapper_attributes( $atts ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by get_block_wrapper_attributes().
	esc_html( $text )
);
