<?php
/**
 * JSON Feed parser.
 *
 * @package feed-block
 */

namespace FeedBlock\Parser;

use FeedBlock\Feed_Reader;

use function FeedBlock\Util\get_plain_text;
use function FeedBlock\Util\sanitize_html;

/**
 * Parses JSON Feed 1.0 and 1.1 feeds.
 *
 * @link https://www.jsonfeed.org/version/1.1/
 *
 * @since NEXT_VERSION
 */
class JSON_Feed_Parser extends Parser {

	// Larger responses are cut off, and then fail to decode.
	const MAX_RESPONSE_SIZE = 5 * 1024 * 1024;

	/**
	 * Feed URL, for resolving relative URLs.
	 *
	 * @var string
	 */
	protected $url = '';

	/**
	 * Fetches and decodes the feed.
	 *
	 * @param string $url Feed URL.
	 *
	 * @return array|\WP_Error
	 */
	protected function load( $url ) {
		$this->url = $url;

		$response = wp_safe_remote_get(
			$url,
			array(
				'timeout'             => 10,
				'limit_response_size' => self::MAX_RESPONSE_SIZE,
				'headers'             => Feed_Reader::get_request_headers( $url ),
			)
		);
		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = wp_remote_retrieve_response_code( $response );
		if ( 200 !== $code ) {
			return new \WP_Error(
				'feed_block_json_feed_http',
				/* translators: %d: HTTP status code. */
				sprintf( __( 'The feed could not be fetched, the server responded with status %d.', 'feed-block' ), $code )
			);
		}

		$data = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( ! is_array( $data ) || 0 !== strpos( $this->get_string( $data, 'version' ), 'https://jsonfeed.org/version/' ) ) {
			return new \WP_Error( 'feed_block_json_feed_invalid', __( 'The URL is not a JSON Feed.', 'feed-block' ) );
		}

		return $data;
	}

	/**
	 * Maps feed-level data, without items.
	 *
	 * @param array  $source Decoded JSON Feed.
	 * @param string $url    Feed URL.
	 *
	 * @return array
	 */
	protected function get_feed( $source, $url ) {
		return array_merge(
			array(
				'version'       => 'https://jsonfeed.org/version/1.1',
				'title'         => $this->get_string( $source, 'title' ),
				'description'   => $this->get_string( $source, 'description' ),
				'feed_url'      => $url,
				'home_page_url' => $this->get_url( $source, 'home_page_url' ),
				'icon'          => $this->get_url( $source, 'icon' ) ?: $this->get_url( $source, 'favicon' ),
				'authors'       => $this->get_authors( $source ),
				'language'      => $this->get_string( $source, 'language' ),
			),
			$this->get_extensions( $source )
		);
	}

	/**
	 * Maps the feed items.
	 *
	 * @param array $source Decoded JSON Feed.
	 * @param int   $max    Most items to map.
	 *
	 * @return array[] Pairs of the item array and the JSON Feed item.
	 */
	protected function get_items( $source, $max ) {
		$items = array();
		foreach ( is_array( $source['items'] ?? null ) ? $source['items'] : array() as $feed_item ) {
			if ( count( $items ) >= $max ) {
				break;
			}
			if ( is_array( $feed_item ) ) {
				$items[] = array( $this->get_item( $feed_item ), $feed_item );
			}
		}
		return $items;
	}

	/**
	 * Maps a feed item.
	 *
	 * @param array $feed_item JSON Feed item.
	 *
	 * @return array
	 */
	protected function get_item( $feed_item ) {
		// Content may only be plain text.
		$html = $this->get_string( $feed_item, 'content_html' );
		$text = $this->get_string( $feed_item, 'content_text' );
		if ( '' !== $html ) {
			$html = sanitize_html( $html );
		} else {
			$html = wpautop( esc_html( $text ) );
		}

		$item = array_merge(
			array(
				'id'                  => $this->get_string( $feed_item, 'id' ),
				'url'                 => $this->get_url( $feed_item, 'url' ),
				'external_url'        => $this->get_url( $feed_item, 'external_url' ),
				'title'               => get_plain_text( $this->get_string( $feed_item, 'title' ) ),
				'content_html'        => $html,
				'_content_html_noimg' => $html,
				'content_text'        => '' !== $text ? $text : get_plain_text( $html ),
				'summary'             => get_plain_text( $this->get_string( $feed_item, 'summary' ) ),
				// Falls back to the first image in the content below.
				'image'               => $this->get_url( $feed_item, 'image' ) ?: $this->get_url( $feed_item, 'banner_image' ),
				'date_published'      => $this->get_date( $feed_item, 'date_published' ),
				'date_modified'       => $this->get_date( $feed_item, 'date_modified' ),
				'authors'             => $this->get_authors( $feed_item ),
				'tags'                => array_values( array_map( 'strval', array_filter( (array) ( $feed_item['tags'] ?? array() ), 'is_scalar' ) ) ),
				'_xml_elements'       => array(),
			),
			$this->get_extensions( $feed_item )
		);

		return $this->add_content_image( $item );
	}

	/**
	 * Maps authors, using the JSON Feed 1.0 `author` object if there is no
	 * `authors` list.
	 *
	 * @param array $data JSON Feed or item.
	 *
	 * @return array[]
	 */
	protected function get_authors( $data ) {
		$authors = $data['authors'] ?? null;
		if ( empty( $authors ) || ! is_array( $authors ) ) {
			$authors = is_array( $data['author'] ?? null ) ? array( $data['author'] ) : array();
		}

		$json = array();
		foreach ( $authors as $author ) {
			if ( is_array( $author ) ) {
				$json[] = array(
					'name'   => $this->get_string( $author, 'name' ),
					'url'    => $this->get_url( $author, 'url' ),
					'avatar' => $this->get_url( $author, 'avatar' ),
				);
			}
		}
		return $json;
	}

	/**
	 * Gets the extension keys, which start with an underscore.
	 *
	 * @link https://www.jsonfeed.org/version/1.1/#extensions-a-name-extensions-a
	 *
	 * @param array $data JSON Feed or item.
	 *
	 * @return array
	 */
	protected function get_extensions( $data ) {
		$extensions = array();
		foreach ( $data as $key => $value ) {
			if ( is_string( $key ) && 0 === strpos( $key, '_' ) && ! in_array( $key, self::RESERVED_KEYS, true ) ) {
				$extensions[ $key ] = $value;
			}
		}
		return $extensions;
	}

	/**
	 * Gets a scalar value as a string.
	 *
	 * @param array  $data JSON Feed or item.
	 * @param string $key  Key.
	 *
	 * @return string
	 */
	protected function get_string( $data, $key ) {
		return is_scalar( $data[ $key ] ?? null ) ? (string) $data[ $key ] : '';
	}

	/**
	 * Gets a URL, made absolute from the feed URL and with unsafe protocols
	 * removed.
	 *
	 * @param array  $data JSON Feed or item.
	 * @param string $key  Key.
	 *
	 * @return string
	 */
	protected function get_url( $data, $key ) {
		$url = trim( $this->get_string( $data, $key ) );
		if ( '' === $url ) {
			return '';
		}
		return esc_url_raw( \WP_Http::make_absolute_url( $url, $this->url ) );
	}

	/**
	 * Gets a date in ISO 8601 format and UTC, like the dates of RSS items.
	 *
	 * @param array  $data JSON Feed item.
	 * @param string $key  Key.
	 *
	 * @return string|null Date, or null if missing or invalid.
	 */
	protected function get_date( $data, $key ) {
		$date = $this->get_string( $data, $key );
		$time = '' !== $date ? strtotime( $date ) : false;
		return false === $time ? null : gmdate( 'c', $time );
	}
}
