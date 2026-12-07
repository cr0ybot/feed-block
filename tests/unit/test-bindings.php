<?php
/**
 * Tests for includes/bindings.php.
 *
 * @package feed-block
 */

namespace FeedBlock\Tests\Unit;

use function FeedBlock\Bindings\get_field;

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
		'feed-block/item'           => array(
			'title'          => 'Title',
			'summary'        => 'Summary',
			'content_text'   => 'Content',
			'url'            => 'https://example.com/item',
			'image'          => 'https://example.com/image.jpg',
			'date_published' => '2026-12-04T12:00:00+00:00',
			'date_modified'  => null,
			'authors'        => array( array( 'name' => 'Author' ) ),
			'custom'         => array( 'https://example.com/ns' => array( 'tag' => '<b>Custom</b> &amp; more' ) ),
		),
		'feed-block/itemLinkRel'    => 'nofollow',
		'feed-block/itemLinkTarget' => '_blank',
	);

	/**
	 * Data for test_get_field.
	 *
	 * @return array
	 */
	public function data_get_field() {
		return array(
			'title'                 => array( array( 'field' => 'title' ), 'Title' ),
			'summary'               => array( array( 'field' => 'summary' ), 'Summary' ),
			'content as plain text' => array( array( 'field' => 'content' ), 'Content' ),
			'url'                   => array( array( 'field' => 'url' ), 'https://example.com/item' ),
			'image'                 => array( array( 'field' => 'image' ), 'https://example.com/image.jpg' ),
			'published date'        => array( array( 'field' => 'date_published' ), '2026-12-04T12:00:00+00:00' ),
			'missing modified date' => array( array( 'field' => 'date_modified' ), '' ),
			'first author'          => array( array( 'field' => 'author' ), 'Author' ),
			'link rel'              => array( array( 'field' => 'link_rel' ), 'nofollow' ),
			'link target'           => array( array( 'field' => 'link_target' ), '_blank' ),
			'custom tag'            => array(
				array(
					'field'     => 'custom',
					'namespace' => 'https://example.com/ns',
					'tag'       => 'tag',
				),
				'Custom & more',
			),
			'missing custom tag'    => array(
				array(
					'field'     => 'custom',
					'namespace' => 'https://example.com/ns',
					'tag'       => 'missing',
				),
				'',
			),
			'custom without tag'    => array( array( 'field' => 'custom' ), null ),
			'unknown field'         => array( array( 'field' => 'nope' ), null ),
			'no field'              => array( array(), null ),
		);
	}

	/**
	 * Fields are read from the feed item context as strings.
	 *
	 * @dataProvider data_get_field
	 *
	 * @param array       $args     Binding arguments.
	 * @param string|null $expected Expected value.
	 */
	public function test_get_field( $args, $expected ) {
		$this->assertSame( $expected, get_field( $args, $this->context ) );
	}

	/**
	 * Fields are null outside of a feed item.
	 */
	public function test_get_field_without_item() {
		$this->assertNull( get_field( array( 'field' => 'title' ), array() ) );
	}
}
