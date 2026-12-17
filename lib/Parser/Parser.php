<?php
/**
 * Base feed parser.
 *
 * @package feed-block
 */

namespace FeedBlock\Parser;

use function FeedBlock\Util\load_html_fragment;
use function FeedBlock\Util\sanitize_html;
use function FeedBlock\Util\save_html_fragment;

/**
 * Loads a feed and maps it to a JSON Feed-compatible array.
 *
 * @since NEXT_VERSION
 */
abstract class Parser {

	// Underscore keys the plugin adds to feed items, which aren't extensions.
	const RESERVED_KEYS = array( '_xml_elements', '_content_html_noimg' );

	/**
	 * Loads the feed.
	 *
	 * @param string $url Feed URL.
	 *
	 * @return mixed|\WP_Error Parsed feed source, passed to the other methods.
	 */
	abstract protected function load( $url );

	/**
	 * Maps feed-level data, without items.
	 *
	 * @param mixed  $source Parsed feed source.
	 * @param string $url    Feed URL.
	 *
	 * @return array
	 */
	abstract protected function get_feed( $source, $url );

	/**
	 * Maps the feed items.
	 *
	 * @param mixed $source Parsed feed source.
	 * @param int   $max    Most items to map.
	 *
	 * @return array[] Pairs of the item array and its source, for filters.
	 */
	abstract protected function get_items( $source, $max );

	/**
	 * Parses a feed into the format of JSON Feed v1.1.
	 *
	 * @link https://www.jsonfeed.org/version/1.1/
	 *
	 * @param string $url Feed URL.
	 *
	 * @return array|\WP_Error
	 */
	public function parse( $url ) {
		$source = $this->load( $url );
		if ( is_wp_error( $source ) ) {
			return $source;
		}

		$json          = $this->get_feed( $source, $url );
		$json['items'] = array();

		$has_custom_key = false;
		/**
		 * Filters how many items of a feed are kept, which limits how much is
		 * stored in the cache.
		 *
		 * @since NEXT_VERSION
		 *
		 * @param int    $max Most items to keep. Defaults to 50.
		 * @param string $url The feed URL.
		 */
		$max = max( 1, (int) apply_filters( 'feed_block_max_items', 50, $url ) );

		foreach ( $this->get_items( $source, $max ) as list( $item, $item_source ) ) {
			/**
			 * Filters the feed item array.
			 *
			 * @since 0.1.0
			 * @since NEXT_VERSION The item source is an array for JSON Feeds.
			 *
			 * @param array                $item        The feed item array.
			 * @param \SimplePie_Item|array $item_source The SimplePie item, or the
			 *                                          JSON Feed item.
			 * @return array
			 */
			$item = apply_filters( 'feed_block_feed_item', $item, $item_source );

			$has_custom_key = $has_custom_key || isset( $item['custom'] );

			$json['items'][] = $item;
		}

		if ( $has_custom_key ) {
			_doing_it_wrong(
				'feed_block_feed_item',
				esc_html__( 'The custom key of feed items is no longer used. Namespaced elements are in the _xml_elements key.', 'feed-block' ),
				'NEXT_VERSION'
			);
		}

		/**
		 * Filters the feed array.
		 *
		 * @since 0.1.0
		 * @since NEXT_VERSION The feed source is an array for JSON Feeds.
		 *
		 * @param array            $json   The feed array.
		 * @param \SimplePie|array $source The SimplePie feed, or the JSON Feed.
		 * @return array
		 */
		return apply_filters( 'feed_block_feed', $json, $source );
	}

	/**
	 * Strips images from the item content into `_content_html_noimg`, and uses
	 * the first one as the item image if it has none.
	 *
	 * @param array $item Feed item array with `content_html` and `image`.
	 *
	 * @return array
	 */
	protected function add_content_image( $item ) {
		$item['_content_html_noimg'] = $item['content_html'];

		$dom    = load_html_fragment( $item['content_html'] );
		$images = $dom->getElementsByTagName( 'img' );
		if ( ! $images->length ) {
			return $item;
		}

		if ( ! $item['image'] ) {
			$item['image'] = $images->item( 0 )->getAttribute( 'src' );
		}

		while ( $images->length > 0 ) {
			$img = $images->item( 0 );
			$img->parentNode->removeChild( $img ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
		}

		// libxml's HTML4 serializer may not match how browsers parse its output.
		$item['_content_html_noimg'] = sanitize_html( save_html_fragment( $dom ) );

		return $item;
	}
}
