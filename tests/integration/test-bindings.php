<?php
/**
 * Tests for includes/bindings.php through block rendering.
 *
 * @package feed-block
 */

namespace FeedBlock\Tests\Integration;

/**
 * Block bindings rendering tests.
 */
class Test_Bindings extends Feed_Test_Case {

	const URL = 'https://example.com/feed.xml';

	/**
	 * Serve the main fixture.
	 */
	public function set_up() {
		parent::set_up();
		$this->add_feed( self::URL, 'feed.xml' );
	}

	/**
	 * Serialize a block bound to feed or feed item fields.
	 *
	 * @param string $name     Block name, without the core namespace.
	 * @param array  $bindings Field binding arguments keyed by attribute name, or
	 *                         full bindings with their own source.
	 * @param string $html     Block HTML.
	 * @param string $source   Block bindings source name.
	 *
	 * @return string
	 */
	protected function bound_block( $name, $bindings, $html, $source = 'feed-block/item' ) {
		$bindings = array_map(
			function ( $args ) use ( $source ) {
				if ( isset( $args['source'] ) ) {
					return $args;
				}
				return array(
					'source' => $source,
					'args'   => $args,
				);
			},
			$bindings
		);
		$atts     = wp_json_encode( array( 'metadata' => array( 'bindings' => $bindings ) ) );

		return "<!-- wp:{$name} {$atts} -->{$html}<!-- /wp:{$name} -->";
	}

	/**
	 * Render a Feed Loop block with the given inner template blocks.
	 *
	 * @param string $template    Serialized blocks for the item template.
	 * @param int    $items       Number of items to show.
	 * @param array  $feed_atts   Additional Feed Loop block attributes.
	 *
	 * @return string Rendered HTML.
	 */
	protected function render_feed( $template, $items = 1, $feed_atts = array() ) {
		$atts = wp_json_encode(
			array_merge(
				array(
					'feedURL'     => self::URL,
					'itemsToShow' => $items,
				),
				$feed_atts
			)
		);

		return do_blocks(
			"<!-- wp:feed-block/feed {$atts} --><div class=\"wp-block-feed-block-feed\">"
			. "<!-- wp:feed-block/feed-item-template -->{$template}<!-- /wp:feed-block/feed-item-template -->"
			. '</div><!-- /wp:feed-block/feed -->'
		);
	}

	/**
	 * The source is registered.
	 */
	public function test_source_registered() {
		$this->assertNotNull( get_block_bindings_source( 'feed-block/item' ) );
	}

	/**
	 * Text fields are escaped plain text in rich text attributes.
	 */
	public function test_heading_title() {
		$html = $this->render_feed( $this->bound_block( 'heading', array( 'content' => array( 'field' => 'title' ) ), '<h2 class="wp-block-heading"></h2>' ), 8 );

		$this->assertStringContainsString( '<h2 class="wp-block-heading">iTunes image</h2>', $html );
		// Newer WordPress versions write the apostrophe as &#39;.
		$this->assertMatchesRegularExpression( '/>Ben &amp; Jerry&#0?39;s Café<\/h2>/', $html );
	}

	/**
	 * Custom tags are bound by namespace and tag name.
	 */
	public function test_paragraph_custom_tag() {
		$args = array(
			'field'     => '_xml_elements',
			'namespace' => 'https://example.com/custom',
			'tag'       => 'subtitle',
		);
		$html = $this->render_feed( $this->bound_block( 'paragraph', array( 'content' => $args ), '<p></p>' ) );

		$this->assertStringContainsString( '>Custom subtitle</p>', $html );
	}

	/**
	 * Image URLs and alt text can be bound.
	 */
	public function test_image() {
		$block = $this->bound_block(
			'image',
			array(
				'url' => array( 'field' => 'image' ),
				'alt' => array( 'field' => 'title' ),
			),
			'<figure class="wp-block-image"><img alt=""/></figure>'
		);
		$html  = $this->render_feed( $block );

		$this->assertStringContainsString( 'src="https://example.com/itunes.jpg"', $html );
		$this->assertStringContainsString( 'alt="iTunes image"', $html );
	}

	/**
	 * Image URLs can be bound to a custom tag attribute.
	 */
	public function test_image_custom_tag_attribute() {
		$args  = array(
			'field'     => '_xml_elements',
			'namespace' => 'https://example.com/custom',
			'tag'       => 'thumbnail',
			'attribute' => 'url',
		);
		$block = $this->bound_block( 'image', array( 'url' => $args ), '<figure class="wp-block-image"><img alt=""/></figure>' );

		$this->assertStringContainsString( 'src="https://example.com/custom-thumbnail.jpg"', $this->render_feed( $block ) );
	}

	/**
	 * Buttons can link to the item with the Feed Loop's link settings.
	 */
	public function test_button() {
		$block = $this->bound_block(
			'button',
			array(
				'url'        => array( 'field' => 'url' ),
				'linkTarget' => array(
					'source' => 'feed-block/settings',
					'args'   => array( 'field' => 'itemLinkTarget' ),
				),
				'rel'        => array(
					'source' => 'feed-block/settings',
					'args'   => array( 'field' => 'itemLinkRel' ),
				),
			),
			'<div class="wp-block-button"><a class="wp-block-button__link wp-element-button">Read</a></div>'
		);
		$html  = $this->render_feed(
			$block,
			1,
			array(
				'itemLinkTarget' => '_blank',
				'itemLinkRel'    => 'nofollow',
			)
		);

		$this->assertStringContainsString( 'href="https://example.com/itunes"', $html );
		$this->assertStringContainsString( 'target="_blank"', $html );
		$this->assertStringContainsString( 'rel="nofollow"', $html );
	}

	/**
	 * Feed fields can be bound outside of the Feed Item Template.
	 */
	public function test_feed_title_outside_template() {
		$atts = wp_json_encode( array( 'feedURL' => self::URL ) );
		$html = do_blocks(
			"<!-- wp:feed-block/feed {$atts} --><div class=\"wp-block-feed-block-feed\">"
			. $this->bound_block( 'heading', array( 'content' => array( 'field' => 'title' ) ), '<h2 class="wp-block-heading"></h2>', 'feed-block/feed' )
			. '</div><!-- /wp:feed-block/feed -->'
		);

		$this->assertStringContainsString( '>Fixture Feed</h2>', $html );
	}

	/**
	 * Bindings outside of a feed item leave the block as is.
	 */
	public function test_outside_feed() {
		$html = do_blocks( $this->bound_block( 'paragraph', array( 'content' => array( 'field' => 'title' ) ), '<p>Fallback</p>' ) );

		$this->assertStringContainsString( '>Fallback</p>', $html );
	}

	/**
	 * Render a JSON Feed with a bound block in the item template.
	 *
	 * @param string $template Serialized blocks for the item template.
	 *
	 * @return string Rendered HTML.
	 */
	protected function render_json_feed( $template ) {
		$url = 'https://example.com/feed.json';
		$this->add_feed( $url, 'feed-1.1.json' );

		return $this->render_feed(
			$template,
			1,
			array(
				'feedURL'    => $url,
				'feedFormat' => 'json',
			)
		);
	}

	/**
	 * JSON Feed extension values are bound without being registered.
	 */
	public function test_item_extension() {
		$args = array(
			'field' => '_podcast',
			'path'  => array( 'hosts', 0, 'name' ),
		);
		$html = $this->render_json_feed( $this->bound_block( 'paragraph', array( 'content' => $args ), '<p></p>' ) );

		$this->assertStringContainsString( '>Ada</p>', $html );
	}

	/**
	 * Feed-level extensions are bound with the feed source.
	 */
	public function test_feed_extension() {
		$args = array(
			'field' => '_example',
			'path'  => array( 'about' ),
		);
		$html = $this->render_json_feed( $this->bound_block( 'paragraph', array( 'content' => $args ), '<p></p>', 'feed-block/feed' ) );

		$this->assertStringContainsString( '>https://example.com/extension</p>', $html );
	}

	/**
	 * Registered extension fields can format their value.
	 */
	public function test_extension_callback() {
		add_filter(
			'feed_block_extension_fields',
			function ( $fields ) {
				$fields[] = array(
					'source'   => 'item',
					'field'    => '_podcast',
					'path'     => array( 'hosts' ),
					'label'    => 'Hosts',
					'callback' => function ( $hosts ) {
						return implode( ' & ', array_column( $hosts, 'name' ) );
					},
				);
				return $fields;
			}
		);
		$args = array(
			'field' => '_podcast',
			'path'  => array( 'hosts' ),
		);
		$html = $this->render_json_feed( $this->bound_block( 'paragraph', array( 'content' => $args ), '<p></p>' ) );

		$this->assertStringContainsString( '>Ada &amp; Grace</p>', $html );
	}

	/**
	 * Underscore keys added to RSS items by a filter are bound like extensions.
	 */
	public function test_rss_extension() {
		add_filter(
			'feed_block_feed_item',
			function ( $item ) {
				$item['_added'] = array( 'value' => 'Added' );
				return $item;
			}
		);
		$args = array(
			'field' => '_added',
			'path'  => array( 'value' ),
		);
		$html = $this->render_feed( $this->bound_block( 'paragraph', array( 'content' => $args ), '<p></p>' ) );

		$this->assertStringContainsString( '>Added</p>', $html );
	}

	/**
	 * Invalid extension fields are dropped with a notice.
	 */
	public function test_invalid_extension_field() {
		$this->setExpectedIncorrectUsage( 'feed_block_extension_fields' );
		add_filter(
			'feed_block_extension_fields',
			function ( $fields ) {
				$fields[] = array(
					'source' => 'item',
					'field'  => 'no_underscore',
					'label'  => 'Invalid',
				);
				return $fields;
			}
		);

		$this->assertSame( array(), \FeedBlock\Bindings\get_extension_fields() );
	}

	/**
	 * Registered extension fields are passed to the editor without callbacks.
	 */
	public function test_extension_fields_localized() {
		add_filter(
			'feed_block_extension_fields',
			function ( $fields ) {
				$fields[] = array(
					'source'   => 'feed',
					'field'    => '_example',
					'label'    => 'Example',
					'callback' => '__return_empty_string',
				);
				return $fields;
			}
		);

		\FeedBlock\Enqueue\localize_scripts();
		$data = wp_scripts()->get_data( 'feed-block-feed-editor-script', 'data' );

		$this->assertStringContainsString( '"extensionFields":[{"source":"feed","field":"_example","label":"Example","path":[]}]', $data );
	}
}
