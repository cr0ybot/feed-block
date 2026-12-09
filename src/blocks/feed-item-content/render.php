<?php
/**
 * Block: feed-item-content, render.
 *
 * @package feed-block
 */

use function FeedBlock\Util\get_custom_tag_content;
use function FeedBlock\Util\sanitize_html;

/**
 * Variables provided by WordPress when rendering the block.
 *
 * @var array     $attributes Block attributes.
 * @var string    $content    Block default content.
 * @var \WP_Block $block      Block instance.
 */

$content_type_map = array(
	'text'      => 'content_text',
	'html'      => 'content_html',
	'htmlNoImg' => '_content_html_noimg',
);

$custom_tag     = is_array( $attributes['customTag'] ) && count( $attributes['customTag'] ) === 2 ? $attributes['customTag'] : false;
$custom_tagname = $custom_tag ? $custom_tag[1] : false;
$custom_content = $custom_tag ? get_custom_tag_content( $block->context, $custom_tag ) : false;

$content = $custom_content !== false // Empty string is valid content.
	? (
		'htmlNoImg' === $attributes['contentType']
			? preg_replace( '/<img[^>]*>/i', '', $custom_content )
			: $custom_content
	) : $block->context[ 'feed-block/item/' . $content_type_map[ $attributes['contentType'] ] ];
// Sanitized again in case filters or the allowed HTML changed since caching.
$content = 'text' === $attributes['contentType']
	? esc_html( wp_strip_all_tags( $content ) )
	: sanitize_html( $content );

if ( '' === trim( $content ) ) {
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
	<?php echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Sanitized above. ?>
</div>
