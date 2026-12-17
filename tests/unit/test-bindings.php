<?php
/**
 * Tests for includes/bindings.php.
 *
 * @package feed-block
 */

namespace FeedBlock\Tests\Unit;

use WP_Mock;

use function FeedBlock\Bindings\get_feed_field;
use function FeedBlock\Bindings\get_item_field;
use function FeedBlock\Bindings\get_settings_field;

/**
 * Block bindings field tests.
 */
class Test_Bindings extends Test_Case {

	/**
	 * Block context for a feed item.
	 *
	 * @var array
	 */
	protected $context = array(
		'feed-block/item' => array(
			'title'               => 'Title',
			'summary'             => 'Summary',
			'content_text'        => 'Content',
			'url'                 => 'https://example.com/item',
			'image'               => 'https://example.com/image.jpg',
			'date_published'      => '2026-12-04T12:00:00+00:00',
			'date_modified'       => null,
			'authors'             => array( array( 'name' => 'Author' ), array( 'name' => 'Second' ) ),
			'_xml_elements'       => array(
				'https://example.com/ns' => array(
					'tag' => array(
						'content'    => '<b>Custom</b> &amp; more',
						'attributes' => array( 'url' => 'https://example.com/a.jpg' ),
					),
				),
			),
			'_content_html_noimg' => '<p>Content</p>',
			'_podcast'            => array(
				'explicit' => false,
				'episode'  => array(
					'number' => 3,
					'title'  => 'Episode',
				),
				'keywords' => array( 'one', null, 'two' ),
				'hosts'    => array(
					array( 'name' => 'Host' ),
				),
			),
			'_rating'             => 4.5,
		),
	);

	/**
	 * Data for test_get_item_field.
	 *
	 * @return array
	 */
	public function data_get_item_field() {
		$element = array(
			'field'     => '_xml_elements',
			'namespace' => 'https://example.com/ns',
			'tag'       => 'tag',
		);

		return array(
			'title'                     => array( array( 'field' => 'title' ), 'Title' ),
			'summary'                   => array( array( 'field' => 'summary' ), 'Summary' ),
			'content_text'              => array( array( 'field' => 'content_text' ), 'Content' ),
			'url'                       => array( array( 'field' => 'url' ), 'https://example.com/item' ),
			'image'                     => array( array( 'field' => 'image' ), 'https://example.com/image.jpg' ),
			'published date'            => array( array( 'field' => 'date_published' ), '2026-12-04T12:00:00+00:00' ),
			'missing modified date'     => array( array( 'field' => 'date_modified' ), '' ),
			'first author'              => array( array( 'field' => 'author' ), 'Author' ),
			'all authors'               => array( array( 'field' => 'authors' ), 'Author, Second' ),
			'xml element content'       => array( $element, 'Custom & more' ),
			'xml element attribute'     => array( $element + array( 'attribute' => 'url' ), 'https://example.com/a.jpg' ),
			'missing xml element'       => array( array( 'tag' => 'missing' ) + $element, '' ),
			'missing attribute'         => array( $element + array( 'attribute' => 'missing' ), '' ),
			'xml element without a tag' => array( array( 'field' => '_xml_elements' ), null ),
			'extension scalar'          => array( array( 'field' => '_rating' ), '4.5' ),
			'extension boolean'         => array( $this->extension( 'explicit' ), 'false' ),
			'extension nested value'    => array( $this->extension( 'episode', 'title' ), 'Episode' ),
			'extension number'          => array( $this->extension( 'episode', 'number' ), '3' ),
			'extension scalar list'     => array( $this->extension( 'keywords' ), 'one, two' ),
			'extension list index'      => array( $this->extension( 'hosts', 0, 'name' ), 'Host' ),
			'extension object'          => array( $this->extension( 'episode' ), null ),
			'extension object list'     => array( $this->extension( 'hosts' ), null ),
			'missing extension path'    => array( $this->extension( 'episode', 'missing' ), '' ),
			'path through a scalar'     => array( $this->extension( 'explicit', 'nope' ), '' ),
			'missing extension'         => array( array( 'field' => '_missing' ), '' ),
			'reserved key'              => array( array( 'field' => '_content_html_noimg' ), null ),
			'unknown field'             => array( array( 'field' => 'nope' ), null ),
			'no field'                  => array( array(), null ),
		);
	}

	/**
	 * Get binding arguments for a value of the _podcast extension.
	 *
	 * @param mixed ...$path Nested keys.
	 *
	 * @return array
	 */
	protected function extension( ...$path ) {
		return array(
			'field' => '_podcast',
			'path'  => $path,
		);
	}

	/**
	 * Fields are read from the feed item context as strings.
	 *
	 * @dataProvider data_get_item_field
	 *
	 * @param array       $args     Binding arguments.
	 * @param string|null $expected Expected value.
	 */
	public function test_get_item_field( $args, $expected ) {
		$this->assertSame( $expected, get_item_field( $args, $this->context ) );
	}

	/**
	 * Registered extension fields format their value with a callback.
	 */
	public function test_extension_callback() {
		WP_Mock::onFilter( 'feed_block_extension_fields' )->with( array() )->reply(
			array(
				array(
					'source'   => 'item',
					'field'    => '_podcast',
					'path'     => array( 'hosts' ),
					'label'    => 'Hosts',
					'callback' => function ( $value, $item, $field ) {
						return implode( ' & ', array_column( $value, 'name' ) ) . " ({$item['title']}, {$field['label']})";
					},
				),
				array(
					'source'   => 'feed',
					'field'    => '_podcast',
					'path'     => array( 'episode' ),
					'label'    => 'Feed only',
					'callback' => function () {
						return 'Feed';
					},
				),
			)
		);

		$this->assertSame( 'Host (Title, Hosts)', get_item_field( $this->extension( 'hosts' ), $this->context ) );
		$this->assertNull( get_item_field( $this->extension( 'episode' ), $this->context ) );
	}

	/**
	 * The JSON Feed 1.0 author object is preferred for the first author.
	 */
	public function test_get_item_field_author_object() {
		$context = array(
			'feed-block/item' => array(
				'author'  => array( 'name' => 'Old' ),
				'authors' => array( array( 'name' => 'New' ) ),
			),
		);

		$this->assertSame( 'Old', get_item_field( array( 'field' => 'author' ), $context ) );
		$this->assertSame( 'New', get_item_field( array( 'field' => 'authors' ), $context ) );
	}

	/**
	 * Fields are null outside of a feed item.
	 */
	public function test_get_item_field_without_item() {
		$this->assertNull( get_item_field( array( 'field' => 'title' ), array() ) );
	}

	/**
	 * Data for test_get_feed_field.
	 *
	 * @return array
	 */
	public function data_get_feed_field() {
		return array(
			'title as plain text'       => array( 'title', 'Ben & Jerry\'s' ),
			'description as plain text' => array( 'description', 'News' ),
			'home page url'             => array( 'home_page_url', 'https://example.com/' ),
			'feed url'                  => array( 'feed_url', 'https://example.com/feed.xml' ),
			'icon'                      => array( 'icon', 'https://example.com/icon.png' ),
			'first author'              => array( 'author', 'Author' ),
			'all authors'               => array( 'authors', 'Author, Second' ),
			'extension'                 => array( '_example', 'Example' ),
			'unknown field'             => array( 'nope', null ),
		);
	}

	/**
	 * Feed fields are read from the feed of the Feed Loop block.
	 *
	 * @dataProvider data_get_feed_field
	 *
	 * @param string      $field    Field name.
	 * @param string|null $expected Expected value.
	 */
	public function test_get_feed_field( $field, $expected ) {
		$feed = array(
			'title'         => 'Ben &amp; Jerry&#039;s',
			'description'   => '<p>News</p>',
			'home_page_url' => 'https://example.com/',
			'feed_url'      => 'https://example.com/feed.xml',
			'icon'          => 'https://example.com/icon.png',
			'authors'       => array( array( 'name' => 'Author' ), array( 'name' => 'Second' ) ),
			'_example'      => 'Example',
		);
		WP_Mock::userFunction( 'home_url' )->andReturn( 'https://site.test' );
		WP_Mock::userFunction( 'site_url' )->andReturn( 'https://site.test' );
		WP_Mock::userFunction( 'get_transient' )->with( \FeedBlock\Feed_Reader::get_cache_key( 'https://example.com/feed.xml' ) )->andReturn(
			array(
				'feed'    => $feed,
				'refresh' => time() + HOUR_IN_SECONDS,
			)
		);
		WP_Mock::userFunction( 'is_wp_error' )->andReturn( false );

		$this->assertSame( $expected, get_feed_field( array( 'field' => $field ), array( 'feed-block/feedURL' => 'https://example.com/feed.xml' ) ) );
	}

	/**
	 * Feed fields are null outside of a Feed Loop block.
	 */
	public function test_get_feed_field_without_feed() {
		$this->assertNull( get_feed_field( array( 'field' => 'title' ), array() ) );
	}

	/**
	 * Settings fields are read from the Feed Loop block's attributes.
	 */
	public function test_get_settings_field() {
		$context = array(
			'feed-block/itemLinkRel'    => 'nofollow',
			'feed-block/itemLinkTarget' => '',
		);

		$this->assertSame( 'nofollow', get_settings_field( array( 'field' => 'itemLinkRel' ), $context ) );
		$this->assertSame( '', get_settings_field( array( 'field' => 'itemLinkTarget' ), $context ) );
		$this->assertNull( get_settings_field( array( 'field' => 'feedURL' ), array( 'feed-block/feedURL' => 'https://example.com/' ) ) );
		$this->assertNull( get_settings_field( array( 'field' => 'itemLinkRel' ), array() ) );
	}
}
