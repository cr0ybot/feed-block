<?php
/**
 * Feed Block block bindings source, for showing feed item data in core blocks.
 *
 * @package feed-block
 */

namespace FeedBlock\Bindings;

use function FeedBlock\Util\get_plain_text;

/**
 * Registers the feed-block/item block bindings source.
 */
function register_sources() {
	register_block_bindings_source(
		'feed-block/item',
		array(
			'label'              => _x( 'Feed Item', 'block bindings source', 'feed-block' ),
			'get_value_callback' => __NAMESPACE__ . '\\get_value',
			'uses_context'       => array( 'feed-block/item', 'feed-block/itemLinkRel', 'feed-block/itemLinkTarget' ),
		)
	);
}
add_action( 'init', __NAMESPACE__ . '\\register_sources' );

/**
 * Gets the unescaped value of a feed item field.
 *
 * @param array $source_args {
 *     Binding arguments.
 *
 *     @type string $field     Field name, listed in the editor's getFieldsList.
 *     @type string $namespace Namespace URL, for the `custom` field.
 *     @type string $tag       Tag name, for the `custom` field.
 * }
 * @param array $context     Block context.
 *
 * @return string|null Field value, or null if the item or field is missing.
 */
function get_field( $source_args, $context ) {
	$item  = $context['feed-block/item'] ?? null;
	$field = $source_args['field'] ?? '';

	if ( ! is_array( $item ) ) {
		return null;
	}

	switch ( $field ) {
		case 'title':
		case 'summary':
		case 'url':
		case 'image':
		case 'date_published':
		case 'date_modified':
			return (string) ( $item[ $field ] ?? '' );
		case 'content':
			return (string) ( $item['content_text'] ?? '' );
		case 'author':
			return (string) ( $item['authors'][0]['name'] ?? '' );
		case 'link_rel':
			return (string) ( $context['feed-block/itemLinkRel'] ?? '' );
		case 'link_target':
			return (string) ( $context['feed-block/itemLinkTarget'] ?? '' );
		case 'custom':
			if ( empty( $source_args['namespace'] ) || empty( $source_args['tag'] ) ) {
				return null;
			}
			return get_plain_text( $item['custom'][ $source_args['namespace'] ][ $source_args['tag'] ] ?? '' );
	}

	return null;
}

/**
 * Gets the escaped value of a binding for a block attribute.
 *
 * @param array     $source_args    Binding arguments.
 * @param \WP_Block $block_instance Block instance.
 * @param string    $attribute_name Bound attribute name.
 *
 * @return string|null
 */
function get_value( array $source_args, $block_instance, $attribute_name ) {
	$value = get_field( $source_args, $block_instance->context );

	if ( null === $value ) {
		return null;
	}

	return 'url' === $attribute_name ? esc_url( $value ) : esc_html( $value );
}
