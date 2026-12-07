<?php
/**
 * Block: feed-item-image, render.
 *
 * @package feed-block
 */

use function FeedBlock\Util\get_block_border_attributes;
use function FeedBlock\Util\get_block_feed_item_image_overlay_element_markup;
use function FeedBlock\Util\get_custom_tag_attribute;
use function FeedBlock\Util\get_custom_tag_content;
use function FeedBlock\Util\get_html_attributes;
use function FeedBlock\Util\get_img_url;
use function FeedBlock\Util\get_item_link_attributes;

/**
 * Variables provided by WordPress when rendering the block.
 *
 * @var array     $attributes Block attributes.
 * @var string    $content    Block default content.
 * @var \WP_Block $block      Block instance.
 */

// A third value selects one of the tag's attributes instead of its content.
$custom_tag     = is_array( $attributes['customTag'] ) && in_array( count( $attributes['customTag'] ), array( 2, 3 ), true ) ? $attributes['customTag'] : false;
$custom_tagname = $custom_tag ? $custom_tag[1] : false;
$is_attribute   = $custom_tag && 3 === count( $custom_tag );
$custom_content = $custom_tag && ! $is_attribute ? get_custom_tag_content( $block->context, $custom_tag ) : false;
$custom_url     = $is_attribute ? get_custom_tag_attribute( $block->context, $custom_tag ) : false;

$img_url = '';
if ( $custom_url ) {
	$img_url = $custom_url;
} elseif ( $custom_content ) {
	if ( $attributes['urlFromContent'] ) {
		$img_url = $custom_content;
	} else {
		$img_url = get_img_url( $custom_content );
	}
} else {
	$img_url = $block->context['feed-block/item/image'];
}
// @see https://cmljnelson.blog/2018/08/31/url-validation-in-wordpress/
if ( esc_url_raw( $img_url ) !== $img_url ) {
	$img_url = '';
}

// If there is no image or placeholder, return early.
if ( empty( $img_url ) && empty( $attributes['placeholderURL'] ) ) {
	return;
}

$atts = array();
if ( empty( $img_url ) ) {
	$img_url                  = $attributes['placeholderURL'];
	$atts['data-placeholder'] = 'true';
}

if ( $custom_tagname ) {
	$atts['data-feed-tag'] = $custom_tagname;
}

$is_link        = isset( $attributes['isLink'] ) && $attributes['isLink'];
$size_slug      = isset( $attributes['sizeSlug'] ) ? $attributes['sizeSlug'] : 'post-thumbnail';
$img_atts       = get_block_border_attributes( $attributes );
$overlay_markup = get_block_feed_item_image_overlay_element_markup( $attributes );

if ( $is_link ) {
	$img_atts['alt'] = $block->context['feed-block/item/title'] ?? '';
}

$extra_styles = '';

// Aspect ratio with a height set needs to override the default width/height.
if ( ! empty( $attributes['aspectRatio'] ) ) {
	$extra_styles .= 'width:100%;height:100%;';
} elseif ( ! empty( $attributes['height'] ) ) {
	$extra_styles .= "height:{$attributes['height']};";
}

if ( ! empty( $attributes['scale'] ) ) {
	$extra_styles .= "object-fit:{$attributes['scale']};";
}

if ( ! empty( $extra_styles ) ) {
	$img_atts['style'] = empty( $img_atts['style'] ) ? $extra_styles : $img_atts['style'] . $extra_styles;
}

$item_image = sprintf( '<img src="%1$s"%2$s />', esc_url( $img_url ), get_html_attributes( $img_atts ) );

if ( $is_link ) {
	$link_atts = get_item_link_attributes( $block->context );
	if ( ! empty( $attributes['height'] ) ) {
		$link_atts['style'] = safecss_filter_attr( 'height:' . $attributes['height'] );
	}
	$item_image = sprintf(
		'<a href="%1$s"%2$s>%3$s%4$s</a>',
		esc_url( $block->context['feed-block/item/url'] ?? '' ),
		get_html_attributes( $link_atts ),
		$item_image,
		$overlay_markup
	);
} else {
	$item_image = $item_image . $overlay_markup;
}

// TODO: aspect-ratio is not yet supported by safecss_filter_attr().
$aspect_ratio = ! empty( $attributes['aspectRatio'] )
	? esc_attr( 'aspect-ratio:' . $attributes['aspectRatio'] . ';' )
	: '';
$width        = ! empty( $attributes['width'] )
	? esc_attr( safecss_filter_attr( 'width:' . $attributes['width'] ) . ';' )
	: '';
$height       = ! empty( $attributes['height'] )
	? esc_attr( safecss_filter_attr( 'height:' . $attributes['height'] ) . ';' )
	: '';

if ( ! $height && ! $width && ! $aspect_ratio ) {
	$wrapper_attributes = get_block_wrapper_attributes( $atts );
} else {
	$wrapper_attributes = get_block_wrapper_attributes( array_merge( $atts, array( 'style' => $aspect_ratio . $width . $height ) ) );
}
?>

<figure <?php echo $wrapper_attributes; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by get_block_wrapper_attributes(). ?>>
	<?php echo $item_image; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts above. ?>
</figure>
