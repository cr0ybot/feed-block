<?php
/**
 * Block: feed-image, render.
 *
 * @package feed-block
 */

use function FeedBlock\Feed\get_feed;
use function FeedBlock\Util\get_block_border_attributes;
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
if ( is_wp_error( $feed ) || empty( $feed['icon'] ) ) {
	return;
}

$is_link  = ! empty( $attributes['isLink'] ) && ! empty( $feed['home_page_url'] );
$img_atts = get_block_border_attributes( $attributes );

// A linked image needs alt text to describe where the link goes.
$img_atts['alt'] = $is_link ? get_plain_text( $feed['title'] ?? '' ) : '';

if ( ! empty( $attributes['width'] ) ) {
	$width             = safecss_filter_attr( 'width:' . $attributes['width'] );
	$img_atts['style'] = empty( $img_atts['style'] ) ? $width : rtrim( $img_atts['style'], ';' ) . ";{$width}";
}

$image = sprintf( '<img src="%1$s"%2$s />', esc_url( $feed['icon'] ), get_html_attributes( $img_atts ) );

if ( $is_link ) {
	$image = sprintf(
		'<a href="%1$s"%2$s>%3$s</a>',
		esc_url( $feed['home_page_url'] ),
		get_html_attributes( get_item_link_attributes( $block->context ) ),
		$image
	);
}

printf(
	'<figure %1$s>%2$s</figure>',
	get_block_wrapper_attributes(), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	$image // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
);
