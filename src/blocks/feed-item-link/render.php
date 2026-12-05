<?php
/**
 * Block: feed-item-link, render.
 *
 * Global vars: $attributes, $content, $block.
 *
 * @package feed-block
 */

use function FeedBlock\Util\get_block_border_attributes;
use function FeedBlock\Util\get_item_link_attributes;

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
