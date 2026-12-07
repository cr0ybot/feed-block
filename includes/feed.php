<?php
/**
 * Feed Block feed utilities.
 *
 * @package feed-block
 */

namespace FeedBlock\Feed;

use function FeedBlock\Util\get_plain_text;
use function FeedBlock\Util\is_site_url;
use function FeedBlock\Util\load_html_fragment;
use function FeedBlock\Util\save_html_fragment;

// Change when the feed array's shape changes, so old cached feeds aren't used.
const CACHE_GROUP = 'feed-block-2';

/**
 * Fetches an Feed Loop contents and returns a JSONFeed-compatible array.
 *
 * @param string $url The feed URL.
 * @return array|\WP_Error
 */
function get_feed( $url ) {

	/**
	 * Filters whether feeds from this site's home or WordPress address are allowed.
	 *
	 * Disallowed by default, as with the core RSS block, since a page could end up
	 * fetching itself.
	 *
	 * @since NEXT_VERSION
	 *
	 * @param bool   $allow Whether to allow the URL.
	 * @param string $url   The feed URL.
	 */
	if ( is_site_url( $url ) && ! apply_filters( 'feed_block_allow_site_url', false, $url ) ) {
		return new \WP_Error( 'feed_block_site_url', __( 'Adding a feed from this site\'s home page is not supported.', 'feed-block' ) );
	}

	// Use object cache if available.
	$cached_json = wp_cache_get( $url, CACHE_GROUP );
	if ( false !== $cached_json ) {
		return $cached_json;
	}

	$feed = fetch_feed( $url );

	if ( is_wp_error( $feed ) ) {
		// Return the error object.
		return $feed;
	}

	/**
	 * Build an array in the format of JSONFeed v1.1.
	 *
	 * @link https://www.jsonfeed.org/version/1.1/
	 */
	$json = array(
		'version'       => 'https://jsonfeed.org/version/1.1',
		'title'         => $feed->get_title(),
		'description'   => $feed->get_description(),
		'feed_url'      => $url,
		'home_page_url' => $feed->get_permalink(),
		'icon'          => $feed->get_image_url(),
		'authors'       => array(),
		'language'      => $feed->get_language(),
		'items'         => array(),
	);

	// Populate authors, if any.
	$authors = $feed->get_authors();
	if ( ! empty( $authors ) ) {
		foreach ( $authors as $author ) {
			$json['authors'][] = array(
				'name'  => $author->get_name(),
				'url'   => $author->get_link(),
				'email' => $author->get_email(),
			);
		}
	}

	// Populate items.
	$items          = $feed->get_items();
	$has_custom_key = false;
	if ( ! empty( $items ) ) {
		foreach ( $items as $feed_item ) {
			// SimplePie returns null for missing elements.
			$title       = (string) $feed_item->get_title();
			$content     = (string) $feed_item->get_content();
			$description = (string) $feed_item->get_description();

			$item = array(
				'id'                  => $feed_item->get_id(),
				'url'                 => $feed_item->get_permalink(),
				// JSON Feed external_url is omitted since RSS has no equivalent.
				'title'               => get_plain_text( $title ),
				'content_html'        => $content,
				'_content_html_noimg' => $content,
				'content_text'        => get_plain_text( $content ),
				'summary'             => get_plain_text( $description ),
				'image'               => '',
				'date_published'      => $feed_item->get_date( 'c' ),
				'date_modified'       => $feed_item->get_updated_date( 'c' ),
				'authors'             => array(),
				'tags'                => array(),
				'_xml_elements'       => array(),
			);

			// Populate authors.
			$item_authors = $feed_item->get_authors();
			if ( ! empty( $item_authors ) ) {
				foreach ( $item_authors as $author ) {
					$item['authors'][] = array(
						'name'  => $author->get_name(),
						'url'   => $author->get_link(),
						'email' => $author->get_email(),
					);
				}
			}

			// Populate tags.
			$item_categories = $feed_item->get_categories();
			if ( ! empty( $item_categories ) ) {
				foreach ( $item_categories as $category ) {
					$item['tags'][] = $category->get_label();
				}
			}

			// Populate namespaced elements, keyed by namespace URL rather than prefix.
			// Only the first of each element is kept, with its attributes that
			// have no namespace.
			if ( ! empty( $feed_item->data['child'] ) && count( $feed_item->data['child'] ) > 1 ) {
				$namespaces = array_slice( $feed_item->data['child'], 1 );
				foreach ( $namespaces as $namespace => $elements ) {
					foreach ( $elements as $tag => $element ) {
						$item['_xml_elements'][ $namespace ][ $tag ] = array(
							'content'    => (string) ( $element[0]['data'] ?? '' ),
							'attributes' => $element[0]['attribs'][''] ?? array(),
						);
					}
				}
			}

			// Find the primary image, falling back to the first image in the content below.
			$image = get_item_image( $feed_item );

			// Parse and strip images from content, grab first image if needed.
			$dom    = load_html_fragment( $content );
			$images = $dom->getElementsByTagName( 'img' );
			if ( $images->length ) {
				if ( ! $image ) {
					$image = $images->item( 0 )->getAttribute( 'src' );
				}

				// If an image is found, remove all img tags.
				while ( $images->length > 0 ) {
					$img = $images->item( 0 );
					$img->parentNode->removeChild( $img ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
				}

				// Add noimg value.
				$item['_content_html_noimg'] = save_html_fragment( $dom );
			}

			// Save found img URL.
			if ( $image ) {
				$item['image'] = $image;
			}

			/**
			 * Filters the feed item array.
			 *
			 * @since 0.1.0
			 *
			 * @param array $item The feed item array.
			 * @param \SimplePie_Item $feed_item The feed item object.
			 * @return array
			 */
			$item = apply_filters( 'feed_block_feed_item', $item, $feed_item );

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
	}

	/**
	 * Filters the feed array.
	 *
	 * @since 0.1.0
	 *
	 * @param array $json The feed array.
	 * @param \SimplePie $feed The feed object.
	 * @return array
	 */
	$json = apply_filters( 'feed_block_feed', $json, $feed );

	// Cache the feed.
	wp_cache_set( $url, $json, CACHE_GROUP );

	return $json;
}

/**
 * Finds the primary image URL of a feed item from its tags.
 *
 * Does not look at the item content, see get_feed() for that fallback.
 *
 * @param \SimplePie_Item $feed_item The feed item object.
 * @return string|false Image URL, or false if none found.
 */
function get_item_image( $feed_item ) {
	// Check for itunes:image.
	$itunes_image = $feed_item->get_item_tags( SIMPLEPIE_NAMESPACE_ITUNES, 'image' );
	if ( ! empty( $itunes_image[0]['attribs']['']['href'] ) ) {
		return $itunes_image[0]['attribs']['']['href'];
	}

	// Check for image enclosures, including media:content and Atom enclosure links.
	$enclosures = $feed_item->get_enclosures();
	if ( ! empty( $enclosures ) ) {
		foreach ( $enclosures as $enclosure ) {
			$link = $enclosure->get_link();
			if ( ! $link ) {
				continue;
			}
			if ( 'image' === $enclosure->get_medium() || 0 === strpos( (string) $enclosure->get_type(), 'image/' ) ) {
				return $link;
			}
		}
	}

	// Check for item-level media:thumbnail. Some feeds (e.g. note.com) put the URL
	// in the element text instead of a url attribute.
	$media_thumbnail = $feed_item->get_item_tags( SIMPLEPIE_NAMESPACE_MEDIARSS, 'thumbnail' );
	if ( ! empty( $media_thumbnail[0]['attribs']['']['url'] ) ) {
		return $media_thumbnail[0]['attribs']['']['url'];
	}
	if ( ! empty( $media_thumbnail[0]['data'] ) ) {
		return trim( $media_thumbnail[0]['data'] );
	}

	return false;
}
