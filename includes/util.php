<?php
/**
 * Feed Block utilities.
 *
 * @package feed-block
 */

namespace FeedBlock\Util;

/**
 * Generate markup for the HTML element that will be used for the overlay.
 *
 * @param array $attributes Block attributes.
 *
 * @return string HTML markup in string format.
 */
function get_block_feed_item_image_overlay_element_markup( $attributes ) {
	$has_dim_background  = isset( $attributes['dimRatio'] ) && $attributes['dimRatio'];
	$has_gradient        = isset( $attributes['gradient'] ) && $attributes['gradient'];
	$has_custom_gradient = isset( $attributes['customGradient'] ) && $attributes['customGradient'];
	$has_solid_overlay   = isset( $attributes['overlayColor'] ) && $attributes['overlayColor'];
	$has_custom_overlay  = isset( $attributes['customOverlayColor'] ) && $attributes['customOverlayColor'];
	$class_names         = array( 'wp-block-post-featured-image__overlay' );
	$styles              = array();

	if ( ! $has_dim_background ) {
		return '';
	}

	// Apply border classes and styles.
	$border_attributes = get_block_border_attributes( $attributes );

	if ( ! empty( $border_attributes['class'] ) ) {
		$class_names[] = $border_attributes['class'];
	}

	if ( ! empty( $border_attributes['style'] ) ) {
		$styles[] = $border_attributes['style'];
	}

	// Apply overlay and gradient classes.
	if ( $has_dim_background ) {
		$class_names[] = 'has-background-dim';
		$class_names[] = "has-background-dim-{$attributes['dimRatio']}";
	}

	if ( $has_solid_overlay ) {
		$class_names[] = "has-{$attributes['overlayColor']}-background-color";
	}

	if ( $has_gradient || $has_custom_gradient ) {
		$class_names[] = 'has-background-gradient';
	}

	if ( $has_gradient ) {
		$class_names[] = "has-{$attributes['gradient']}-gradient-background";
	}

	// Apply background styles.
	if ( $has_custom_gradient ) {
		$styles[] = sprintf( 'background-image: %s;', $attributes['customGradient'] );
	}

	if ( $has_custom_overlay ) {
		$styles[] = sprintf( 'background-color: %s;', $attributes['customOverlayColor'] );
	}

	return sprintf(
		'<span class="%s" style="%s" aria-hidden="true"></span>',
		esc_attr( implode( ' ', $class_names ) ),
		esc_attr( safecss_filter_attr( implode( ' ', $styles ) ) )
	);
}

/**
 * Get rel and target attributes for feed item links, skipping empty values.
 *
 * @param array $context Block context.
 *
 * @return array Unescaped attribute values keyed by attribute name.
 */
function get_item_link_attributes( $context ) {
	$atts = array();
	if ( ! empty( $context['feed-block/itemLinkRel'] ) ) {
		$atts['rel'] = $context['feed-block/itemLinkRel'];
	}
	if ( ! empty( $context['feed-block/itemLinkTarget'] ) ) {
		$atts['target'] = $context['feed-block/itemLinkTarget'];
	}
	return $atts;
}

/**
 * Gets a feed item's custom tag content, which may be missing from some items.
 *
 * @param array    $context    Block context.
 * @param string[] $custom_tag Namespace URL and tag name.
 *
 * @return string
 */
function get_custom_tag_content( $context, $custom_tag ) {
	return (string) ( $context['feed-block/item/_xml_elements'][ $custom_tag[0] ][ $custom_tag[1] ]['content'] ?? '' );
}

/**
 * Gets a feed item's custom tag attribute, which may be missing from some
 * items.
 *
 * @param array    $context    Block context.
 * @param string[] $custom_tag Namespace URL, tag name, and attribute name.
 *
 * @return string
 */
function get_custom_tag_attribute( $context, $custom_tag ) {
	return (string) ( $context['feed-block/item/_xml_elements'][ $custom_tag[0] ][ $custom_tag[1] ]['attributes'][ $custom_tag[2] ] ?? '' );
}

/**
 * Build an escaped HTML attribute string, each attribute with a leading space.
 *
 * @param array $atts Unescaped attribute values keyed by attribute name.
 *
 * @return string
 */
function get_html_attributes( $atts ) {
	$html = '';
	foreach ( $atts as $name => $value ) {
		$html .= sprintf( ' %s="%s"', esc_attr( $name ), esc_attr( $value ) );
	}
	return $html;
}

/**
 * Generates class names and styles to apply the border support styles
 *
 * @param array $attributes The block attributes.
 * @return array The border-related classnames and styles for the block.
 */
function get_block_border_attributes( $attributes ) {
	$border_styles = array();
	$sides         = array( 'top', 'right', 'bottom', 'left' );

	// Border radius.
	if ( isset( $attributes['style']['border']['radius'] ) ) {
		$border_styles['radius'] = $attributes['style']['border']['radius'];
	}

	// Border style.
	if ( isset( $attributes['style']['border']['style'] ) ) {
		$border_styles['style'] = $attributes['style']['border']['style'];
	}

	// Border width.
	if ( isset( $attributes['style']['border']['width'] ) ) {
		$border_styles['width'] = $attributes['style']['border']['width'];
	}

	// Border color.
	$preset_color           = array_key_exists( 'borderColor', $attributes ) ? "var:preset|color|{$attributes['borderColor']}" : null;
	$custom_color           = _wp_array_get( $attributes, array( 'style', 'border', 'color' ), null );
	$border_styles['color'] = $preset_color ? $preset_color : $custom_color;

	// Individual border styles e.g. top, left etc.
	foreach ( $sides as $side ) {
		$border                 = _wp_array_get( $attributes, array( 'style', 'border', $side ), null );
		$border_styles[ $side ] = array(
			'color' => isset( $border['color'] ) ? $border['color'] : null,
			'style' => isset( $border['style'] ) ? $border['style'] : null,
			'width' => isset( $border['width'] ) ? $border['width'] : null,
		);
	}

	$styles     = wp_style_engine_get_styles( array( 'border' => $border_styles ) );
	$attributes = array();
	if ( ! empty( $styles['classnames'] ) ) {
		$attributes['class'] = $styles['classnames'];
	}
	if ( ! empty( $styles['css'] ) ) {
		$attributes['style'] = $styles['css'];
	}
	return $attributes;
}

/**
 * Parse a UTF-8 HTML fragment into a DOMDocument without doctype or html tags.
 *
 * @param string $html HTML fragment.
 *
 * @return \DOMDocument
 */
function load_html_fragment( $html ) {
	$dom             = new \DOMDocument();
	$internal_errors = libxml_use_internal_errors( true );

	// See https://stackoverflow.com/a/28502287/900971
	// The XML declaration keeps libxml from reading UTF-8 as ISO-8859-1.
	$dom->loadHTML( '<?xml encoding="UTF-8"><body>' . $html . '</body>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD );

	// libxml warns about HTML5 elements like figure.
	libxml_clear_errors();
	libxml_use_internal_errors( $internal_errors );

	return $dom;
}

/**
 * Serialize a DOMDocument from load_html_fragment() back to an HTML fragment.
 *
 * @param \DOMDocument $dom Document to serialize.
 *
 * @return string HTML fragment.
 */
function save_html_fragment( \DOMDocument $dom ) {
	$body = $dom->getElementsByTagName( 'body' )->item( 0 );
	if ( ! $body ) {
		return '';
	}

	$html = '';
	foreach ( $body->childNodes as $node ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
		$html .= $dom->saveHTML( $node );
	}
	return $html;
}

/**
 * Get a URL from an img tag in an HTML string.
 *
 * @param string $html HTML string.
 *
 * @return string Image URL, or empty string if none found.
 */
function get_img_url( $html ) {
	$dom    = load_html_fragment( $html );
	$images = $dom->getElementsByTagName( 'img' );
	if ( $images->length ) {
		return $images->item( 0 )->getAttribute( 'src' );
	}
	return '';
}

/**
 * Convert feed HTML to plain text, decoding all entities so encoded markup is
 * stripped too.
 *
 * @param string $html HTML string.
 *
 * @return string Plain text, unescaped.
 */
function get_plain_text( $html ) {
	return wp_strip_all_tags( html_entity_decode( (string) $html, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
}

/**
 * Checks whether a URL is this site's home or WordPress address, ignoring
 * scheme, case and trailing slashes.
 *
 * @param string $url URL to check.
 *
 * @return bool
 */
function is_site_url( $url ) {
	$normalize = function ( $value ) {
		return rtrim( strtolower( preg_replace( '#^https?://#i', '', trim( (string) $value ) ) ), '/' );
	};

	return in_array( $normalize( $url ), array( $normalize( home_url() ), $normalize( site_url() ) ), true );
}
