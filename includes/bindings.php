<?php
/**
 * Feed Block block bindings sources, for showing feed and feed item data in
 * core blocks. Field names follow the JSON Feed keys of the feed array.
 *
 * @package feed-block
 */

namespace FeedBlock\Bindings;

use function FeedBlock\Feed\get_feed;
use function FeedBlock\Util\get_plain_text;

/**
 * Registers the feed-block/item, feed-block/feed, and feed-block/settings block
 * bindings sources.
 */
function register_sources() {
	register_block_bindings_source(
		'feed-block/item',
		array(
			'label'              => _x( 'Feed Item', 'block bindings source', 'feed-block' ),
			'get_value_callback' => __NAMESPACE__ . '\\get_item_value',
			'uses_context'       => array( 'feed-block/item' ),
		)
	);
	register_block_bindings_source(
		'feed-block/feed',
		array(
			'label'              => _x( 'Feed', 'block bindings source', 'feed-block' ),
			'get_value_callback' => __NAMESPACE__ . '\\get_feed_value',
			'uses_context'       => array( 'feed-block/feedURL' ),
		)
	);
	register_block_bindings_source(
		'feed-block/settings',
		array(
			'label'              => _x( 'Feed Loop Settings', 'block bindings source', 'feed-block' ),
			'get_value_callback' => __NAMESPACE__ . '\\get_settings_value',
			'uses_context'       => array( 'feed-block/itemLinkRel', 'feed-block/itemLinkTarget' ),
		)
	);
}
add_action( 'init', __NAMESPACE__ . '\\register_sources' );

/**
 * Gets author names from a feed or feed item.
 *
 * @param array $data  Feed or feed item array.
 * @param bool  $first Whether to get only the first author, preferring the
 *                     JSON Feed 1.0 `author` object if there is one.
 *
 * @return string Author names separated by commas.
 */
function get_author_names( $data, $first = false ) {
	if ( $first && ! empty( $data['author']['name'] ) ) {
		return (string) $data['author']['name'];
	}

	$names = array_filter( array_column( $data['authors'] ?? array(), 'name' ) );
	if ( $first ) {
		return (string) ( reset( $names ) ?: '' );
	}

	return implode( ', ', $names );
}

/**
 * Gets the unescaped value of a feed item field.
 *
 * @param array $source_args {
 *     Binding arguments.
 *
 *     @type string $field     Field name, listed in the editor's getFieldsList.
 *     @type string $namespace Namespace URL, for the `_xml_elements` field.
 *     @type string $tag       Tag name, for the `_xml_elements` field.
 *     @type string $attribute Optional attribute name, for the `_xml_elements`
 *                             field to use one of the tag's attributes.
 * }
 * @param array $context     Block context.
 *
 * @return string|null Field value, or null if the item or field is missing.
 */
function get_item_field( $source_args, $context ) {
	$item = $context['feed-block/item'] ?? null;
	if ( ! is_array( $item ) ) {
		return null;
	}

	switch ( $source_args['field'] ?? '' ) {
		case 'title':
		case 'summary':
		case 'url':
		case 'image':
		case 'date_published':
		case 'date_modified':
		case 'content_text':
			return (string) ( $item[ $source_args['field'] ] ?? '' );
		case 'author':
			return get_author_names( $item, true );
		case 'authors':
			return get_author_names( $item );
		case '_xml_elements':
			if ( empty( $source_args['namespace'] ) || empty( $source_args['tag'] ) ) {
				return null;
			}
			$element = $item['_xml_elements'][ $source_args['namespace'] ][ $source_args['tag'] ] ?? array();
			if ( ! empty( $source_args['attribute'] ) ) {
				return (string) ( $element['attributes'][ $source_args['attribute'] ] ?? '' );
			}
			return get_plain_text( $element['content'] ?? '' );
	}

	return null;
}

/**
 * Gets the unescaped value of a feed field.
 *
 * @param array $source_args {
 *     Binding arguments.
 *
 *     @type string $field Field name, listed in the editor's getFieldsList.
 * }
 * @param array $context     Block context.
 *
 * @return string|null Field value, or null if the feed can't be fetched or the
 *                     field is unknown.
 */
function get_feed_field( $source_args, $context ) {
	if ( empty( $context['feed-block/feedURL'] ) ) {
		return null;
	}

	$feed = get_feed( $context['feed-block/feedURL'] );
	if ( is_wp_error( $feed ) ) {
		return null;
	}

	switch ( $source_args['field'] ?? '' ) {
		case 'title':
		case 'description':
			return get_plain_text( $feed[ $source_args['field'] ] ?? '' );
		case 'home_page_url':
		case 'feed_url':
		case 'icon':
			return (string) ( $feed[ $source_args['field'] ] ?? '' );
		case 'author':
			return get_author_names( $feed, true );
		case 'authors':
			return get_author_names( $feed );
	}

	return null;
}

/**
 * Gets the unescaped value of a Feed Loop setting.
 *
 * @param array $source_args {
 *     Binding arguments.
 *
 *     @type string $field Feed Loop block attribute: itemLinkRel or
 *                         itemLinkTarget.
 * }
 * @param array $context     Block context.
 *
 * @return string|null Setting value, or null outside of a Feed Loop or for an
 *                     unknown field.
 */
function get_settings_field( $source_args, $context ) {
	$field = $source_args['field'] ?? '';
	if ( ! in_array( $field, array( 'itemLinkRel', 'itemLinkTarget' ), true ) ) {
		return null;
	}

	$value = $context[ "feed-block/{$field}" ] ?? null;
	return null === $value ? null : (string) $value;
}

/**
 * Escapes a binding value for a block attribute.
 *
 * @param string|null $value          Unescaped value.
 * @param string      $attribute_name Bound attribute name.
 *
 * @return string|null
 */
function escape_value( $value, $attribute_name ) {
	if ( null === $value ) {
		return null;
	}

	return 'url' === $attribute_name ? esc_url( $value ) : esc_html( $value );
}

/**
 * Gets the escaped value of a feed item binding.
 *
 * @param array     $source_args    Binding arguments.
 * @param \WP_Block $block_instance Block instance.
 * @param string    $attribute_name Bound attribute name.
 *
 * @return string|null
 */
function get_item_value( array $source_args, $block_instance, $attribute_name ) {
	return escape_value( get_item_field( $source_args, $block_instance->context ), $attribute_name );
}

/**
 * Gets the escaped value of a feed binding.
 *
 * @param array     $source_args    Binding arguments.
 * @param \WP_Block $block_instance Block instance.
 * @param string    $attribute_name Bound attribute name.
 *
 * @return string|null
 */
function get_feed_value( array $source_args, $block_instance, $attribute_name ) {
	return escape_value( get_feed_field( $source_args, $block_instance->context ), $attribute_name );
}

/**
 * Gets the escaped value of a Feed Loop settings binding.
 *
 * @param array     $source_args    Binding arguments.
 * @param \WP_Block $block_instance Block instance.
 * @param string    $attribute_name Bound attribute name.
 *
 * @return string|null
 */
function get_settings_value( array $source_args, $block_instance, $attribute_name ) {
	return escape_value( get_settings_field( $source_args, $block_instance->context ), $attribute_name );
}
