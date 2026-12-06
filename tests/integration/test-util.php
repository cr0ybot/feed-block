<?php
/**
 * Tests for includes/util.php.
 *
 * @package feed-block
 */

namespace FeedBlock\Tests\Integration;

use function FeedBlock\Util\get_block_border_attributes;
use function FeedBlock\Util\get_block_feed_item_image_overlay_element_markup;
use function FeedBlock\Util\get_html_attributes;
use function FeedBlock\Util\get_img_url;
use function FeedBlock\Util\get_item_link_attributes;
use function FeedBlock\Util\load_html_fragment;
use function FeedBlock\Util\save_html_fragment;

/**
 * Utility function tests.
 */
class Test_Util extends \WP_UnitTestCase {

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
	 * Border supports produce classes and styles.
	 */
	public function test_get_block_border_attributes() {
		$this->assertSame( array(), get_block_border_attributes( array() ) );

		$atts = get_block_border_attributes(
			array(
				'borderColor' => 'contrast',
				'style'       => array(
					'border' => array(
						'width'  => '2px',
						'radius' => '4px',
					),
				),
			)
		);

		$this->assertStringContainsString( 'has-border-color', $atts['class'] );
		$this->assertStringContainsString( 'has-contrast-border-color', $atts['class'] );
		$this->assertStringContainsString( 'border-width:2px', $atts['style'] );
		$this->assertStringContainsString( 'border-radius:4px', $atts['style'] );
	}

	/**
	 * The image overlay is only rendered with a dim ratio.
	 */
	public function test_get_block_feed_item_image_overlay_element_markup() {
		$this->assertSame( '', get_block_feed_item_image_overlay_element_markup( array( 'dimRatio' => 0 ) ) );

		$markup = get_block_feed_item_image_overlay_element_markup(
			array(
				'dimRatio'       => 50,
				'overlayColor'   => 'contrast',
				'customGradient' => 'linear-gradient(red, blue)',
			)
		);

		$this->assertStringContainsString( 'has-background-dim-50', $markup );
		$this->assertStringContainsString( 'has-contrast-background-color', $markup );
		$this->assertStringContainsString( 'has-background-gradient', $markup );
		$this->assertStringContainsString( 'background-image: linear-gradient(red, blue)', $markup );
	}
}
