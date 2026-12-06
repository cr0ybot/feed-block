<?php
/**
 * Tests for includes/util.php.
 *
 * @package feed-block
 */

namespace FeedBlock\Tests\Unit;

use Mockery;
use WP_Mock;

use function FeedBlock\Util\get_block_border_attributes;
use function FeedBlock\Util\get_block_feed_item_image_overlay_element_markup;
use function FeedBlock\Util\get_html_attributes;
use function FeedBlock\Util\get_img_url;
use function FeedBlock\Util\get_item_link_attributes;
use function FeedBlock\Util\get_plain_text;
use function FeedBlock\Util\load_html_fragment;
use function FeedBlock\Util\save_html_fragment;

/**
 * Utility function tests.
 */
class Test_Util extends Test_Case {

	/**
	 * Mock the WordPress functions used by the border and overlay helpers.
	 */
	public function setUp(): void {
		parent::setUp();

		// Mirrors _wp_array_get().
		WP_Mock::userFunction( '_wp_array_get' )->andReturnUsing(
			function ( $input_array, $path, $default_value = null ) {
				foreach ( $path as $key ) {
					if ( ! is_array( $input_array ) || ! array_key_exists( $key, $input_array ) ) {
						return $default_value;
					}
					$input_array = $input_array[ $key ];
				}
				return $input_array;
			}
		);

		WP_Mock::passthruFunction( 'safecss_filter_attr' );
	}

	/**
	 * HTML fragments survive a round trip without wrappers or encoding changes.
	 */
	public function test_html_fragment_round_trip() {
		$html = '<figure><img src="https://example.com/a.jpg" alt=""><figcaption>Café ☕ 日本語</figcaption></figure><p>Text</p>';

		$this->assertSame( $html, save_html_fragment( load_html_fragment( $html ) ) );
	}

	/**
	 * Empty HTML parses without errors.
	 */
	public function test_html_fragment_empty() {
		$this->assertSame( '', save_html_fragment( load_html_fragment( '' ) ) );
	}

	/**
	 * Parsing leaves no libxml errors behind.
	 */
	public function test_html_fragment_clears_libxml_errors() {
		load_html_fragment( '<section><unknown-tag>Text</unknown-tag></section>' );

		$this->assertEmpty( libxml_get_errors() );
	}

	/**
	 * A document without a body serializes to an empty string.
	 */
	public function test_save_html_fragment_without_body() {
		$this->assertSame( '', save_html_fragment( new \DOMDocument() ) );
	}

	/**
	 * The first image source is returned.
	 */
	public function test_get_img_url() {
		$this->assertSame( 'https://example.com/a.jpg', get_img_url( '<p><img src="https://example.com/a.jpg"><img src="https://example.com/b.jpg"></p>' ) );
		$this->assertSame( '', get_img_url( '<p>No images.</p>' ) );
		$this->assertSame( '', get_img_url( '' ) );
	}

	/**
	 * Entities are decoded before stripping tags, so encoded markup is removed too.
	 */
	public function test_get_plain_text() {
		$this->assertSame( "Ben & Jerry's Café", get_plain_text( 'Ben &amp; Jerry&#039;s <b>Caf&eacute;</b>' ) );
		$this->assertSame( 'Text', get_plain_text( '&lt;script&gt;alert(1)&lt;/script&gt;Text' ) );
		$this->assertSame( '', get_plain_text( null ) );
	}

	/**
	 * Link attributes are pulled from context, skipping empty values.
	 */
	public function test_get_item_link_attributes() {
		$this->assertSame(
			array(
				'rel'    => 'nofollow',
				'target' => '_blank',
			),
			get_item_link_attributes(
				array(
					'feed-block/itemLinkRel'    => 'nofollow',
					'feed-block/itemLinkTarget' => '_blank',
				)
			)
		);

		$this->assertSame(
			array(),
			get_item_link_attributes(
				array(
					'feed-block/itemLinkRel'    => '',
					'feed-block/itemLinkTarget' => '',
				)
			)
		);
		$this->assertSame( array(), get_item_link_attributes( array() ) );
	}

	/**
	 * Attribute values are escaped.
	 */
	public function test_get_html_attributes() {
		$this->assertSame( '', get_html_attributes( array() ) );
		$this->assertSame(
			' rel="nofollow" target="&quot; onclick=&quot;alert(1)"',
			get_html_attributes(
				array(
					'rel'    => 'nofollow',
					'target' => '" onclick="alert(1)',
				)
			)
		);
	}

	/**
	 * Border attributes are passed to the style engine, and its output is returned
	 * as class and style.
	 */
	public function test_get_block_border_attributes() {
		$empty_side = array(
			'color' => null,
			'style' => null,
			'width' => null,
		);

		WP_Mock::userFunction( 'wp_style_engine_get_styles' )
			->once()
			->with(
				array(
					'border' => array(
						'radius' => '4px',
						'width'  => '2px',
						'color'  => 'var:preset|color|contrast',
						'top'    => array(
							'color' => null,
							'style' => 'dashed',
							'width' => null,
						),
						'right'  => $empty_side,
						'bottom' => $empty_side,
						'left'   => $empty_side,
					),
				)
			)
			->andReturn(
				array(
					'classnames' => 'has-border-color has-contrast-border-color',
					'css'        => 'border-width:2px;',
				)
			);

		$this->assertSame(
			array(
				'class' => 'has-border-color has-contrast-border-color',
				'style' => 'border-width:2px;',
			),
			get_block_border_attributes(
				array(
					'borderColor' => 'contrast',
					'style'       => array(
						'border' => array(
							'radius' => '4px',
							'width'  => '2px',
							'top'    => array( 'style' => 'dashed' ),
						),
					),
				)
			)
		);
	}

	/**
	 * Empty style engine output adds no attributes.
	 */
	public function test_get_block_border_attributes_empty() {
		WP_Mock::userFunction( 'wp_style_engine_get_styles' )->andReturn( array() );

		$this->assertSame( array(), get_block_border_attributes( array() ) );
	}

	/**
	 * The image overlay is only rendered with a dim ratio.
	 */
	public function test_get_block_feed_item_image_overlay_element_markup() {
		WP_Mock::userFunction( 'wp_style_engine_get_styles' )->with( Mockery::type( 'array' ) )->andReturn( array() );

		$this->assertSame( '', get_block_feed_item_image_overlay_element_markup( array( 'dimRatio' => 0 ) ) );

		$this->assertSame(
			'<span class="wp-block-post-featured-image__overlay has-background-dim has-background-dim-50 has-contrast-background-color has-background-gradient" style="background-image: linear-gradient(red, blue);" aria-hidden="true"></span>',
			get_block_feed_item_image_overlay_element_markup(
				array(
					'dimRatio'       => 50,
					'overlayColor'   => 'contrast',
					'customGradient' => 'linear-gradient(red, blue)',
				)
			)
		);
	}
}
