<?php
/**
 * Feed Block block bindings sources, for showing feed and feed item data in
 * core blocks. Field names follow the JSON Feed keys of the feed array.
 *
 * @package feed-block
 */

namespace FeedBlock\Bindings;

use FeedBlock\Parser\Parser;

use function FeedBlock\Feed\get_context_feed;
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
			'uses_context'       => array( 'feed-block/feedURL', 'feed-block/feedFormat' ),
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
 *     @type string $field     Field name, listed in the editor's getFieldsList,
 *                             or an extension key.
 *     @type array  $path      Optional keys of a nested extension value.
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

	return is_extension_key( $source_args['field'] ?? '' ) ? get_extension_value( $item, $source_args, 'item' ) : null;
}

/**
 * Gets the unescaped value of a feed field.
 *
 * @param array $source_args {
 *     Binding arguments.
 *
 *     @type string $field Field name, listed in the editor's getFieldsList, or
 *                         an extension key.
 *     @type array  $path  Optional keys of a nested extension value.
 * }
 * @param array $context     Block context.
 *
 * @return string|null Field value, or null if the feed can't be fetched or the
 *                     field is unknown.
 */
function get_feed_field( $source_args, $context ) {
	$feed = get_context_feed( $context );
	if ( ! $feed || is_wp_error( $feed ) ) {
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

	return is_extension_key( $source_args['field'] ?? '' ) ? get_extension_value( $feed, $source_args, 'feed' ) : null;
}

/**
 * Checks whether a key is a JSON Feed extension, which starts with an
 * underscore, and isn't one of the keys the plugin adds to feed items.
 *
 * @param mixed $key Feed or feed item key.
 *
 * @return bool
 */
function is_extension_key( $key ) {
	return is_string( $key ) && 0 === strpos( $key, '_' ) && ! in_array( $key, Parser::RESERVED_KEYS, true );
}

/**
 * Gets the extension fields registered with the feed_block_extension_fields
 * filter, without invalid ones.
 *
 * @return array[]
 */
function get_extension_fields() {
	static $reported = array();

	/**
	 * Filters the registered binding fields of JSON Feed extensions.
	 *
	 * Extension values can be bound without being registered. Registering a
	 * field gives it a label in the editor and can format its value.
	 *
	 * @since NEXT_VERSION
	 *
	 * @param array[] $fields {
	 *     Extension fields.
	 *
	 *     @type string     $source   'item' or 'feed'.
	 *     @type string     $field    Extension key, starting with an underscore.
	 *     @type string     $label    Field label in the editor.
	 *     @type array      $path     Optional keys of a nested value.
	 *     @type callable   $callback Optional, formats the value. Receives the
	 *                                value at the path, the feed or item array,
	 *                                and the field, and returns a string or
	 *                                null.
	 * }
	 */
	$fields = apply_filters( 'feed_block_extension_fields', array() );

	$valid = array();
	foreach ( (array) $fields as $index => $field ) {
		if ( is_valid_extension_field( $field ) ) {
			$field['path'] = array_values( $field['path'] ?? array() );
			$valid[]       = $field;
			continue;
		}

		// Fields are read for every binding, so each is only reported once.
		$name = is_array( $field ) && is_string( $field['field'] ?? null ) ? $field['field'] : (string) $index;
		if ( ! isset( $reported[ $name ] ) ) {
			$reported[ $name ] = true;
			_doing_it_wrong(
				'feed_block_extension_fields',
				sprintf(
					/* translators: %s: Extension field key or index. */
					esc_html__( 'The extension field %s needs an item or feed source, an extension key starting with an underscore, and a label.', 'feed-block' ),
					esc_html( $name )
				),
				'NEXT_VERSION'
			);
		}
	}

	return $valid;
}

/**
 * Checks a registered extension field.
 *
 * @param mixed $field Extension field.
 *
 * @return bool
 */
function is_valid_extension_field( $field ) {
	if ( ! is_array( $field ) ) {
		return false;
	}

	$path = $field['path'] ?? array();
	return in_array( $field['source'] ?? null, array( 'item', 'feed' ), true )
		&& is_extension_key( $field['field'] ?? null )
		&& is_string( $field['label'] ?? null ) && '' !== $field['label']
		&& is_array( $path ) && count( array_filter( $path, 'is_scalar' ) ) === count( $path )
		&& ( ! isset( $field['callback'] ) || is_callable( $field['callback'] ) );
}

/**
 * Converts an extension value to a binding value.
 *
 * @param mixed $value Extension value.
 *
 * @return string|null Scalars as strings, lists of scalars separated by
 *                     commas, or null for anything else.
 */
function get_extension_string( $value ) {
	if ( null === $value ) {
		return '';
	}
	if ( is_bool( $value ) ) {
		return $value ? 'true' : 'false';
	}
	if ( is_scalar( $value ) ) {
		return (string) $value;
	}
	if ( ! is_array( $value ) || array_values( $value ) !== $value ) {
		return null;
	}

	$strings = array();
	foreach ( $value as $entry ) {
		if ( null !== $entry && ! is_scalar( $entry ) ) {
			return null;
		}
		$strings[] = get_extension_string( $entry );
	}
	return implode( ', ', array_filter( $strings, 'strlen' ) );
}

/**
 * Gets the unescaped value of an extension field.
 *
 * @param array  $data   Feed or feed item array.
 * @param array  $args   {
 *     Binding arguments.
 *
 *     @type string $field Extension key.
 *     @type array  $path  Optional keys of a nested value.
 * }
 * @param string $source 'item' or 'feed'.
 *
 * @return string|null Field value, or null if it can't be shown as text.
 */
function get_extension_value( $data, $args, $source ) {
	$path  = is_array( $args['path'] ?? null ) ? array_values( $args['path'] ) : array();
	$value = $data[ $args['field'] ] ?? null;
	foreach ( $path as $key ) {
		if ( ! is_array( $value ) || ! is_scalar( $key ) || ! array_key_exists( $key, $value ) ) {
			$value = null;
			break;
		}
		$value = $value[ $key ];
	}

	foreach ( get_extension_fields() as $field ) {
		if (
			isset( $field['callback'] )
			&& $source === $field['source']
			&& $args['field'] === $field['field']
			&& array_map( 'strval', $path ) === array_map( 'strval', $field['path'] )
		) {
			$result = call_user_func( $field['callback'], $value, $data, $field );
			return null === $result ? null : (string) $result;
		}
	}

	return get_extension_string( $value );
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
