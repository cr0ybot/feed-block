<?php
/**
 * Block: feed-item-summary, render.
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

$content = get_plain_text( $custom_content ? $custom_content : $block->context['feed-block/item/summary'] );
if ( $attributes['constrainLength'] ) {
	$content = wp_trim_words( $content, $attributes['summaryLength'] );
}

$read_more_link = '';
if ( $attributes['showMore'] && ! empty( $attributes['moreText'] ) ) {
	$read_more_link = sprintf(
		'<a href="%1$s" class="wp-block-feed-block-feed-item-summary__more-link"%2$s>%3$s</a>',
		esc_url( $block->context['feed-block/item/url'] ?? '' ),
		get_html_attributes( get_item_link_attributes( $block->context ) ),
		esc_html( $attributes['moreText'] )
	);
}

if ( '' === $content && '' === $read_more_link ) {
	return;
}

$align_class_name = empty( $attributes['textAlign'] ) ? '' : "has-text-align-{$attributes['textAlign']}";

$atts = array(
	'class' => $align_class_name,
);
if ( $custom_tagname ) {
	$atts['data-feed-tag'] = $custom_tagname;
}
$wrapper_attributes = get_block_wrapper_attributes( $atts );
?>

<div <?php echo $wrapper_attributes; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by get_block_wrapper_attributes(). ?>>
	<?php if ( ! $attributes['showMore'] ) : ?>
		<?php echo esc_html( $content ); ?>
	<?php elseif ( $attributes['showMoreOnNewLine'] ) : ?>
		<p><?php echo esc_html( $content ); ?></p>
		<p><?php echo $read_more_link; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p>
	<?php else : ?>
		<p><?php echo esc_html( $content ); ?> <?php echo $read_more_link; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p>
	<?php endif; ?>
</div>
