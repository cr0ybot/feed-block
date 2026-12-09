<?php
/**
 * Tests for block rendering.
 *
 * @package feed-block
 */

namespace FeedBlock\Tests\Integration;

use function FeedBlock\Feed\get_feed;

/**
 * Block render tests.
 */
class Test_Render extends Feed_Test_Case {

	const URL = 'https://example.com/feed.xml';

	/**
	 * Serve the fixtures.
	 */
	public function set_up() {
		parent::set_up();
		$this->add_feed( self::URL, 'feed.xml' );
		$this->add_feed( 'https://example.com/empty.xml', 'empty.xml' );
	}

	/**
	 * Render a Feed Loop block with the given inner template blocks.
	 *
	 * @param string $template Serialized blocks for the item template.
	 * @param array  $atts     Feed Loop block attributes.
	 *
	 * @return string Rendered HTML.
	 */
	protected function render_feed( $template, $atts = array() ) {
		$atts = wp_json_encode( array_merge( array( 'feedURL' => self::URL ), $atts ) );

		return do_blocks(
			"<!-- wp:feed-block/feed {$atts} --><div class=\"wp-block-feed-block-feed\">"
			. "<!-- wp:feed-block/feed-item-template -->{$template}<!-- /wp:feed-block/feed-item-template -->"
			. '<!-- wp:feed-block/feed-no-results --><!-- wp:paragraph --><p>No results.</p><!-- /wp:paragraph --><!-- /wp:feed-block/feed-no-results -->'
			. '</div><!-- /wp:feed-block/feed -->'
		);
	}

	/**
	 * All blocks are registered.
	 */
	public function test_blocks_registered() {
		$registry = \WP_Block_Type_Registry::get_instance();
		foreach ( array( 'feed', 'feed-item-template', 'feed-item-title', 'feed-item-summary', 'feed-item-content', 'feed-item-image', 'feed-item-date', 'feed-item-link', 'feed-no-results', 'feed-title', 'feed-description', 'feed-image' ) as $name ) {
			$this->assertTrue( $registry->is_registered( "feed-block/{$name}" ), "feed-block/{$name} is not registered." );
		}
	}

	/**
	 * Render a Feed Loop block with blocks outside the item template.
	 *
	 * @param string $blocks Serialized blocks.
	 * @param string $url    Feed URL.
	 *
	 * @return string Rendered HTML.
	 */
	protected function render_feed_blocks( $blocks, $url = self::URL ) {
		$atts = wp_json_encode( array( 'feedURL' => $url ) );

		return do_blocks( "<!-- wp:feed-block/feed {$atts} --><div class=\"wp-block-feed-block-feed\">{$blocks}</div><!-- /wp:feed-block/feed -->" );
	}

	/**
	 * Feed-level blocks show the feed's title, description, and image.
	 */
	public function test_feed_blocks() {
		$html = $this->render_feed_blocks(
			'<!-- wp:feed-block/feed-title {"level":1} /-->'
			. '<!-- wp:feed-block/feed-description /-->'
			. '<!-- wp:feed-block/feed-image {"width":"64px"} /-->'
		);

		$this->assertMatchesRegularExpression( '#<h1 class="wp-block-feed-block-feed-title">Fixture Feed</h1>#', $html );
		$this->assertMatchesRegularExpression( '#<p class="wp-block-feed-block-feed-description">A feed for testing.</p>#', $html );
		$this->assertMatchesRegularExpression( '#<img src="https://example.com/icon.png" alt="" style="width:64px" />#', $html );
	}

	/**
	 * JSON Feeds are rendered with the json format, in the item template and
	 * in feed-level blocks.
	 */
	public function test_json_feed() {
		$url = 'https://example.com/feed.json';
		$this->add_feed( $url, 'feed-1.1.json' );

		$html = $this->render_feed(
			'<!-- wp:feed-block/feed-item-title /--><!-- wp:feed-block/feed-title /-->',
			array(
				'feedURL'    => $url,
				'feedFormat' => 'json',
			)
		);

		$this->assertStringContainsString( 'HTML content', $html );
		$this->assertStringContainsString( 'JSON Fixture Feed', $html );
	}

	/**
	 * Linked feed-level blocks link to the feed's website.
	 */
	public function test_linked_feed_blocks() {
		$html = $this->render_feed_blocks(
			'<!-- wp:feed-block/feed-title {"isLink":true} /-->'
			. '<!-- wp:feed-block/feed-image {"isLink":true} /-->'
		);

		$this->assertStringContainsString( '<a href="https://example.com/" rel="nofollow noopener noreferrer" target="_blank">Fixture Feed</a>', $html );
		$this->assertStringContainsString( '<img src="https://example.com/icon.png" alt="Fixture Feed" /></a>', $html );
	}

	/**
	 * Feed-level blocks render nothing when the feed can't be fetched.
	 */
	public function test_feed_blocks_missing_feed() {
		$html = $this->render_feed_blocks(
			'<!-- wp:feed-block/feed-title /--><!-- wp:feed-block/feed-description /--><!-- wp:feed-block/feed-image /-->',
			'https://example.com/missing.xml'
		);

		$this->assertDoesNotMatchRegularExpression( '#wp-block-feed-block-feed-(title|description|image)#', $html );
	}

	/**
	 * Items are rendered up to itemsToShow, hiding the no results block.
	 */
	public function test_items_to_show() {
		$html = $this->render_feed( '<!-- wp:feed-block/feed-item-title /-->', array( 'itemsToShow' => 3 ) );

		$this->assertSame( 3, substr_count( $html, '<li class="wp-block-feed-block-feed-item">' ) );
		$this->assertStringContainsString( '>iTunes image</h2>', $html );
		$this->assertStringNotContainsString( 'No results.', $html );
	}

	/**
	 * The grid layout adds column classes.
	 */
	public function test_grid_layout() {
		$html = $this->render_feed(
			'<!-- wp:feed-block/feed-item-title /-->',
			array(
				'displayLayout' => array(
					'type'    => 'flex',
					'columns' => 3,
				),
			)
		);

		$this->assertStringContainsString( 'is-flex-container columns-3', $html );
	}

	/**
	 * The no results block renders for empty and failed feeds.
	 */
	public function test_no_results() {
		foreach ( array( 'https://example.com/empty.xml', 'https://example.com/missing.xml' ) as $url ) {
			$html = $this->render_feed( '<!-- wp:feed-block/feed-item-title /-->', array( 'feedURL' => $url ) );

			$this->assertStringContainsString( 'No results.', $html );
			$this->assertStringNotContainsString( '<li', $html );
		}
	}

	/**
	 * Linked titles get rel and target from the Feed Loop block, and are escaped.
	 */
	public function test_title_link() {
		$html = $this->render_feed(
			'<!-- wp:feed-block/feed-item-title {"isLink":true,"level":3} /-->',
			array(
				'itemLinkRel'    => 'nofollow',
				'itemLinkTarget' => '_blank',
				'itemsToShow'    => 10,
			)
		);

		$this->assertStringContainsString( '<a href="https://example.com/itunes" rel="nofollow" target="_blank">iTunes image</a></h3>', $html );
		$this->assertStringContainsString( '>Ben &amp; Jerry&#039;s Café</a>', $html );
	}

	/**
	 * Empty rel and target values are omitted.
	 */
	public function test_link_omits_empty_attributes() {
		$html = $this->render_feed(
			'<!-- wp:feed-block/feed-item-link {"text":"Read"} /-->',
			array(
				'itemLinkRel'    => '',
				'itemLinkTarget' => '',
				'itemsToShow'    => 1,
			)
		);

		$this->assertStringContainsString( 'href="https://example.com/itunes"', $html );
		$this->assertStringNotContainsString( 'rel=', $html );
		$this->assertStringNotContainsString( 'target=', $html );
	}

	/**
	 * Linked images point at the item URL with the item title as alt text.
	 */
	public function test_image_link() {
		$html = $this->render_feed( '<!-- wp:feed-block/feed-item-image {"isLink":true} /-->', array( 'itemsToShow' => 1 ) );

		$this->assertStringContainsString( 'href="https://example.com/itunes"', $html );
		$this->assertStringContainsString( 'src="https://example.com/itunes.jpg"', $html );
		$this->assertStringContainsString( 'alt="iTunes image"', $html );
	}

	/**
	 * Images can come from a custom tag attribute, falling back to the default
	 * image for items without it.
	 */
	public function test_image_custom_tag_attribute() {
		$html = $this->render_feed( '<!-- wp:feed-block/feed-item-image {"customTag":["https://example.com/custom","thumbnail","url"]} /-->', array( 'itemsToShow' => 2 ) );

		$this->assertStringContainsString( 'src="https://example.com/custom-thumbnail.jpg"', $html );
		$this->assertStringContainsString( 'src="https://example.com/enclosure.jpg"', $html );
	}

	/**
	 * Summaries are escaped and can be trimmed with a read more link.
	 */
	public function test_summary() {
		$html = $this->render_feed( '<!-- wp:feed-block/feed-item-summary {"showMore":false} /-->', array( 'itemsToShow' => 10 ) );

		$this->assertStringNotContainsString( '<script', $html );
		$this->assertStringNotContainsString( '<b>', $html );

		$html = $this->render_feed( '<!-- wp:feed-block/feed-item-summary {"constrainLength":true,"summaryLength":3,"moreText":"More"} /-->', array( 'itemsToShow' => 1 ) );

		$this->assertStringContainsString( 'Has an itunes:image,&hellip;', $html );
		$this->assertStringContainsString( 'class="wp-block-feed-block-feed-item-summary__more-link"', $html );
		$this->assertStringContainsString( '>More</a>', $html );
	}

	/**
	 * Data for test_empty_text_blocks.
	 *
	 * @return array
	 */
	public function data_empty_text_blocks() {
		return array(
			'summary' => array( '<!-- wp:feed-block/feed-item-summary {"showMore":false} /-->' ),
			'content' => array( '<!-- wp:feed-block/feed-item-content /-->' ),
		);
	}

	/**
	 * Text blocks render nothing for items without that text, not an empty wrapper.
	 *
	 * @dataProvider data_empty_text_blocks
	 *
	 * @param string $template Item template.
	 */
	public function test_empty_text_blocks( $template ) {
		$html = $this->render_feed( $template, array( 'itemsToShow' => 10 ) );

		$this->assertMatchesRegularExpression( '#<li class="wp-block-feed-block-feed-item">\s*</li>#', $html );
	}

	/**
	 * A summary without text still renders its read more link.
	 */
	public function test_empty_summary_with_more_link() {
		$html = $this->render_feed( '<!-- wp:feed-block/feed-item-summary {"moreText":"More"} /-->', array( 'itemsToShow' => 10 ) );

		$this->assertDoesNotMatchRegularExpression( '#<li class="wp-block-feed-block-feed-item">\s*</li>#', $html );
	}

	/**
	 * Content can be rendered without images.
	 */
	public function test_content_no_images() {
		$html = $this->render_feed( '<!-- wp:feed-block/feed-item-content {"contentType":"htmlNoImg"} /-->', array( 'itemsToShow' => 10 ) );

		$this->assertStringContainsString( '<figcaption>Café ☕</figcaption>', $html );
		$this->assertStringNotContainsString( '<img', $html );
	}

	/**
	 * Images are removed from custom tag content, regardless of case.
	 */
	public function test_custom_tag_content_no_images() {
		$html = $this->render_feed( '<!-- wp:feed-block/feed-item-content {"customTag":["https://example.com/custom","body"],"contentType":"htmlNoImg"} /-->', array( 'itemsToShow' => 1 ) );

		$this->assertStringContainsString( '<p>Hi  there</p>', $html );
		$this->assertStringNotContainsStringIgnoringCase( '<img', $html );
	}

	/**
	 * Custom tag content is sanitized, since SimplePie leaves it as it is.
	 */
	public function test_custom_tag_content_sanitized() {
		$html = $this->render_feed( '<!-- wp:feed-block/feed-item-content {"customTag":["https://example.com/custom","body"],"contentType":"html"} /-->', array( 'itemsToShow' => 1 ) );

		$this->assertStringContainsString( '<img src="https://example.com/lower.jpg"', $html );
		$this->assertStringNotContainsStringIgnoringCase( '<svg', $html );
		$this->assertStringNotContainsString( 'onload', $html );
		$this->assertStringNotContainsString( '<form', $html );
		$this->assertStringNotContainsString( 'alert(2)', $html );
	}

	/**
	 * Custom tag content is sanitized when the feed is parsed, for the editor.
	 */
	public function test_custom_tag_content_sanitized_in_feed() {
		$feed = get_feed( self::URL );
		$body = $feed['items'][0]['_xml_elements']['https://example.com/custom']['body']['content'];

		$this->assertStringNotContainsStringIgnoringCase( '<svg', $body );
		$this->assertStringNotContainsString( '<form', $body );
		$this->assertStringNotContainsString( 'alert(2)', $body );
	}

	/**
	 * Content is sanitized again when shown, in case filters added HTML.
	 */
	public function test_content_sanitized_on_render() {
		add_filter(
			'feed_block_feed_item',
			function ( $item ) {
				$item['content_html'] .= '<form action="https://example.com/phish"><button>Go</button></form>';
				return $item;
			}
		);

		$html = $this->render_feed( '<!-- wp:feed-block/feed-item-content {"contentType":"html"} /-->', array( 'itemsToShow' => 1 ) );

		$this->assertStringContainsString( 'Go', $html );
		$this->assertStringNotContainsString( '<form', $html );
		$this->assertStringNotContainsString( '<button', $html );
	}

	/**
	 * Items without the custom tag fall back to their default title.
	 */
	public function test_custom_tag_missing_from_item() {
		$html = $this->render_feed( '<!-- wp:feed-block/feed-item-title {"customTag":["https://example.com/custom","subtitle"]} /-->', array( 'itemsToShow' => 2 ) );

		$this->assertStringContainsString( '>Custom subtitle</h2>', $html );
		$this->assertStringContainsString( '>Enclosure image</h2>', $html );
	}

	/**
	 * Custom tag content can replace the default title.
	 */
	public function test_custom_tag_title() {
		$html = $this->render_feed( '<!-- wp:feed-block/feed-item-title {"customTag":["https://example.com/custom","subtitle"]} /-->', array( 'itemsToShow' => 1 ) );

		$this->assertStringContainsString( 'data-feed-tag="subtitle"', $html );
		$this->assertStringContainsString( '>Custom subtitle</h2>', $html );
	}

	/**
	 * Dates are localized from the published date.
	 */
	public function test_date() {
		$html = $this->render_feed( '<!-- wp:feed-block/feed-item-date {"dateType":"date"} /-->', array( 'itemsToShow' => 1 ) );

		$this->assertStringContainsString( 'datetime="2026-12-04"', $html );
		$this->assertStringContainsString( '>' . wp_date( get_option( 'date_format' ), strtotime( '2026-12-04T12:00:00Z' ) ) . '</time>', $html );

		$html = $this->render_feed( '<!-- wp:feed-block/feed-item-date {"displayFormat":"Y/m/d H:i"} /-->', array( 'itemsToShow' => 1 ) );

		$this->assertStringContainsString( 'datetime="2026-12-04T12:00:00+00:00"', $html );
		$this->assertStringContainsString( '>2026/12/04 12:00</time>', $html );
	}

	/**
	 * Dates can be read from custom tags with an input format.
	 */
	public function test_date_custom_tag() {
		$html = $this->render_feed( '<!-- wp:feed-block/feed-item-date {"customTag":["https://example.com/custom","published"],"inputFormat":"Y-m-d H:i:s","displayFormat":"j M Y, H:i"} /-->', array( 'itemsToShow' => 1 ) );

		$this->assertStringContainsString( 'data-feed-tag="published"', $html );
		$this->assertStringContainsString( '>4 Dec 2026, 08:30</time>', $html );

		$html = $this->render_feed( '<!-- wp:feed-block/feed-item-date {"customTag":["https://example.com/custom","subtitle"]} /-->', array( 'itemsToShow' => 1 ) );

		$this->assertStringContainsString( '>Custom subtitle</time>', $html );
	}
}
