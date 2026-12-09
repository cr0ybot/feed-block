<?php
/**
 * RSS and Atom feed parser.
 *
 * @package feed-block
 */

namespace FeedBlock\Parser;

use FeedBlock\Feed_Reader;

use function FeedBlock\Util\get_plain_text;
use function FeedBlock\Util\sanitize_html;

/**
 * Parses RSS and Atom feeds with WordPress' SimplePie.
 *
 * @since NEXT_VERSION
 */
class SimplePie_Parser extends Parser {

	/**
	 * Loads the feed with fetch_feed(), which has its own cache.
	 *
	 * @param string $url Feed URL.
	 *
	 * @return \SimplePie|\WP_Error
	 */
	protected function load( $url ) {
		// SimplePie makes its own requests, including for feeds linked from pages.
		add_filter( 'http_request_args', array( Feed_Reader::class, 'add_request_headers' ), 10, 2 );
		$feed = fetch_feed( $url );
		remove_filter( 'http_request_args', array( Feed_Reader::class, 'add_request_headers' ), 10 );

		return $feed;
	}

	/**
	 * Maps feed-level data, without items.
	 *
	 * @param \SimplePie $source SimplePie feed.
	 * @param string     $url    Feed URL.
	 *
	 * @return array
	 */
	protected function get_feed( $source, $url ) {
		return array(
			'version'       => 'https://jsonfeed.org/version/1.1',
			'title'         => $source->get_title(),
			'description'   => $source->get_description(),
			'feed_url'      => $url,
			'home_page_url' => $source->get_permalink(),
			'icon'          => $source->get_image_url(),
			'authors'       => $this->get_authors( $source->get_authors() ),
			'language'      => $source->get_language(),
		);
	}

	/**
	 * Maps the feed items.
	 *
	 * @param \SimplePie $source SimplePie feed.
	 * @param int        $max    Most items to map.
	 *
	 * @return array[] Pairs of the item array and its SimplePie item.
	 */
	protected function get_items( $source, $max ) {
		$items = array();
		foreach ( $source->get_items( 0, $max ) ?: array() as $feed_item ) {
			$items[] = array( $this->get_item( $feed_item ), $feed_item );
		}
		return $items;
	}

	/**
	 * Maps a feed item.
	 *
	 * @param \SimplePie_Item $feed_item SimplePie item.
	 *
	 * @return array
	 */
	protected function get_item( $feed_item ) {
		// SimplePie returns null for missing elements, and its sanitizer allows
		// the same HTML as post content.
		$title       = (string) $feed_item->get_title();
		$content     = sanitize_html( $feed_item->get_content() );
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
			// Falls back to the first image in the content below.
			'image'               => $this->get_item_image( $feed_item ) ?: '',
			'date_published'      => $feed_item->get_date( 'c' ),
			'date_modified'       => $feed_item->get_updated_date( 'c' ),
			'authors'             => $this->get_authors( $feed_item->get_authors() ),
			'tags'                => array(),
			'_xml_elements'       => $this->get_xml_elements( $feed_item ),
		);

		foreach ( $feed_item->get_categories() ?: array() as $category ) {
			$item['tags'][] = $category->get_label();
		}

		return $this->add_content_image( $item );
	}

	/**
	 * Maps SimplePie authors.
	 *
	 * @param \SimplePie_Author[]|null $authors SimplePie authors.
	 *
	 * @return array[]
	 */
	protected function get_authors( $authors ) {
		$json = array();
		foreach ( $authors ?: array() as $author ) {
			$json[] = array(
				'name'  => $author->get_name(),
				'url'   => $author->get_link(),
				'email' => $author->get_email(),
			);
		}
		return $json;
	}

	/**
	 * Gets namespaced elements, keyed by namespace URL rather than prefix.
	 *
	 * Only the first of each element is kept, with its attributes that have no
	 * namespace. SimplePie doesn't sanitize element data, so the content is
	 * sanitized here.
	 *
	 * @param \SimplePie_Item $feed_item SimplePie item.
	 *
	 * @return array
	 */
	protected function get_xml_elements( $feed_item ) {
		$elements = array();
		if ( empty( $feed_item->data['child'] ) || count( $feed_item->data['child'] ) < 2 ) {
			return $elements;
		}

		foreach ( array_slice( $feed_item->data['child'], 1 ) as $namespace => $tags ) {
			foreach ( $tags as $tag => $element ) {
				$elements[ $namespace ][ $tag ] = array(
					'content'    => sanitize_html( $element[0]['data'] ?? '' ),
					'attributes' => $element[0]['attribs'][''] ?? array(),
				);
			}
		}
		return $elements;
	}

	/**
	 * Finds the primary image URL of a feed item from its tags.
	 *
	 * Does not look at the item content, see Parser::add_content_image() for
	 * that fallback.
	 *
	 * @param \SimplePie_Item $feed_item SimplePie item.
	 *
	 * @return string|false Image URL, or false if none found.
	 */
	protected function get_item_image( $feed_item ) {
		// Check for itunes:image.
		$itunes_image = $feed_item->get_item_tags( SIMPLEPIE_NAMESPACE_ITUNES, 'image' );
		if ( ! empty( $itunes_image[0]['attribs']['']['href'] ) ) {
			return $itunes_image[0]['attribs']['']['href'];
		}

		// Check for image enclosures, including media:content and Atom enclosure
		// links.
		foreach ( $feed_item->get_enclosures() ?: array() as $enclosure ) {
			$link = $enclosure->get_link();
			if ( ! $link ) {
				continue;
			}
			if ( 'image' === $enclosure->get_medium() || 0 === strpos( (string) $enclosure->get_type(), 'image/' ) ) {
				return $link;
			}
		}

		// Check for item-level media:thumbnail. Some feeds (e.g. note.com) put the
		// URL in the element text instead of a url attribute.
		$media_thumbnail = $feed_item->get_item_tags( SIMPLEPIE_NAMESPACE_MEDIARSS, 'thumbnail' );
		if ( ! empty( $media_thumbnail[0]['attribs']['']['url'] ) ) {
			return $media_thumbnail[0]['attribs']['']['url'];
		}
		if ( ! empty( $media_thumbnail[0]['data'] ) ) {
			return trim( $media_thumbnail[0]['data'] );
		}

		return false;
	}
}
