<?php
/**
 * Block: feed-item-title, render.
 *
 * @package feed-block
 */

use function FeedBlock\Util\get_custom_tag_content;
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

$custom_tag     = is_array( $attributes['customTag'] ) && count( $attributes['customTag'] ) === 2 ? $attributes['customTag'] : false;
$custom_tagname = $custom_tag ? $custom_tag[1] : false;
$custom_content = $custom_tag ? get_custom_tag_content( $block->context, $custom_tag ) : false;

$content = esc_html( get_plain_text( $custom_content ? $custom_content : $block->context['feed-block/item/title'] ) );
if ( '' === $content ) {
	return;
}

$tagname = 'h2';
if ( isset( $attributes['level'] ) ) {
	$tagname = 0 === $attributes['level'] ? 'p' : 'h' . $attributes['level'];
}

$align_class_name = empty( $attributes['textAlign'] ) ? '' : "has-text-align-{$attributes['textAlign']}";

if ( isset( $attributes['isLink'] ) && $attributes['isLink'] && isset( $block->context['feed-block/item/url'] ) ) {
	$content = sprintf(
		'<a href="%1$s"%2$s>%3$s</a>',
		esc_url( $block->context['feed-block/item/url'] ),
		get_html_attributes( get_item_link_attributes( $block->context ) ),
		$content
	);
}

$atts = array(
	'class' => $align_class_name,
);
if ( $custom_tagname ) {
	$atts['data-feed-tag'] = $custom_tagname;
}
$wrapper_attributes = get_block_wrapper_attributes( $atts );

printf(
	'<%1$s %2$s>%3$s</%1$s>',
	esc_html( $tagname ),
	$wrapper_attributes, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	$content // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
);
