![Feed Loop Block banner](./assets/banner-1544x500.png)

# Feed Loop Block

Advanced feed block for RSS, Atom, and JSON Feed, with configurable child blocks for the WordPress Gutenberg editor, similar to the Query Loop block.

This plugin supports [Git Updater](https://github.com/afragen/git-updater) for updating the plugin from [GitHub releases](https://github.com/cr0ybot/feed-block/releases). Branch switching is not currently supported, since there are assets that need to be built for each release.

## Blocks

### Feed Loop

The Feed Loop block is the main block that is used to display items from a feed. It is similar to the Query Loop block, but instead of querying posts from the WordPress database, it queries items from an RSS, Atom, or [JSON Feed](https://www.jsonfeed.org/).

When adding a feed URL, choose whether it's an RSS/Atom feed or a JSON Feed, or click **Detect** to check. For a web page, **Detect** lists the feeds it links to.

### Feed Item Template

The Feed Item Template block is used to display the layout of a single feed item. It is similar to the Post Template block, but instead of displaying a post, it displays a feed item.

Inside the Feed Item Template block, you can add the blocks below to display parts of the feed item, such as the title, content, and summary. You can add any other block inside the Feed Item Template block as well, like groups and columns, to lay out the parts as you see fit.

### Feed Item Title

The Feed Item Title block is used to display the title of a feed item. It is similar to the Post Title block.

You can also choose to display the contents of a custom tag instead of the default title.

The title can optionally link to the feed item's URL, and includes other typography settings.

### Feed Item Content

The Feed Item Content block is used to display the content of a feed item. It is similar to the Post Content block.

You can also choose to display the contents of a custom tag instead of the default content.

The content can be displayed as HTML, HTML with images removed, and plain text, and also includes other typography settings.

### Feed Item Summary

The Feed Item Summary block is used to display the summary of a feed item. It is similar to the Post Excerpt block.

You can also choose to display the contents of a custom tag instead of the default content.

The summary can be limited to a certain number of words, and can optionally include a "read more" link.It also includes other typography settings.

### Feed Item Image

The Feed Item Image block is used to display the primary image of a feed item. It is similar to the Post Featured Image block.

The image can come from an `itunes:image` tag (in the case of a podcast feed), an image enclosure or `media:content` tag, a `media:thumbnail` tag, or the first HTML `img` tag in the primary content, in that order. You can also choose a different tag that includes an HTML `img` tag, or one of a tag's attributes, like a `url` attribute.

The image can optionally link to the feed item's URL, and includes other settings such as an optional overlay, aspect ratio, and border options.

### Feed Item Date

The Feed Item Date block is used to display the date of a feed item. It is similar to the Post Date block.

The date can be formatted using PHP date format strings, and includes other typography settings.

You can choose to display the published or modified date (if available), or the contents of a custom tag. When displaying a custom tag, additional input format options are available to read the date from the tag's contents.

### Feed Item Link

The Feed Item Link block is used to display a link to a feed item. It is similar to the Read More block.

The link can be styled with background and border options, and includes other typography settings.

It does not currently support displaying the contents of a custom tag, nor can it pull a URL from anywhere other than the feed item's main URL.

### Feed Loop - No Results

The Feed Loop - No Results block is used to display text or other blocks when no feed items are found. It is similar to the No Results block used by the Query Loop block.

### Feed Title

The Feed Title block is used to display the title of the feed. It is similar to the Site Title block, and can be placed anywhere inside the Feed Loop block.

The title can optionally link to the feed's website, and includes other typography settings.

### Feed Description

The Feed Description block is used to display the description of the feed. It is similar to the Site Tagline block, and can be placed anywhere inside the Feed Loop block.

### Feed Image

The Feed Image block is used to display the image or icon of the feed. It is similar to the Site Logo block, and can be placed anywhere inside the Feed Loop block.

The image can optionally link to the feed's website, and includes width and border radius settings.

## Block Bindings

Core blocks can show feed data with three [block bindings](https://developer.wordpress.org/block-editor/reference-guides/block-api/block-bindings/) sources:

* `feed-block/item` shows feed item data in blocks inside the Feed Item Template.
* `feed-block/feed` shows data about the feed itself in blocks anywhere in the Feed Loop.
* `feed-block/settings` shows the Feed Loop block's settings in blocks anywhere in the Feed Loop.

In WordPress 6.9 and later, connect a block attribute to a field from the Attributes panel in the block settings. In earlier versions, add the binding in the code editor:

```html
<!-- wp:heading {"metadata":{"bindings":{"content":{"source":"feed-block/item","args":{"field":"title"}}}}} -->
<h2 class="wp-block-heading"></h2>
<!-- /wp:heading -->
```

Fields of `feed-block/item` (names follow the [JSON Feed](https://www.jsonfeed.org/version/1.1/) keys):

* `title`, `summary`, and `content_text`
* `url` and `image`
* `date_published` and `date_modified`, in ISO 8601 format for the Date block
* `author`, the first author's name, and `authors`, all authors' names separated by commas
* Extension keys like `_podcast`, see [Extensions](#extensions)
* `_xml_elements`, the plain text content of a namespaced RSS or Atom tag, with `namespace` (the namespace URL) and `tag` arguments, plus an optional `attribute` argument to use one of the tag's attributes instead

Fields of `feed-block/feed`:

* `title` and `description`
* `home_page_url` (the feed's website), `feed_url`, and `icon` (the feed's image)
* `author` and `authors`, like the item fields
* Extension keys, see [Extensions](#extensions)

Fields of `feed-block/settings` (from the Feed Loop block's attributes):

* `itemLinkRel` and `itemLinkTarget`, the item link settings, for the Button block's `rel` and `linkTarget`

### Extensions

[JSON Feed extensions](https://www.jsonfeed.org/version/1.1/#extensions-a-name-extensions-a), the feed and item keys that start with an underscore, can be bound with the `feed-block/item` and `feed-block/feed` sources. Use the extension key as the `field`, and a `path` of nested keys to reach a value inside it, with numbers for list positions:

```html
<!-- wp:paragraph {"metadata":{"bindings":{"content":{"source":"feed-block/item","args":{"field":"_podcast","path":["hosts",0,"name"]}}}}} -->
<p></p>
<!-- /wp:paragraph -->
```

Text, numbers, and true or false are shown as text, and lists of them are separated by commas. Other values, like objects, aren't shown. Keys added to RSS and Atom items with the `feed_block_feed_item` filter work the same way, as long as they start with an underscore.

The editor lists the extension values of the current item or feed, up to 4 keys deep and 50 values per extension. For lists of objects, only the first entry is listed. Values beyond these limits can still be bound in the code editor.

To give a value a label in the editor, or to format it, register it with the `feed_block_extension_fields` filter:

```php
add_filter(
	'feed_block_extension_fields',
	function ( $fields ) {
		$fields[] = array(
			'source'   => 'item', // Or 'feed'.
			'field'    => '_podcast',
			'path'     => array( 'hosts' ),
			'label'    => __( 'Podcast hosts', 'my-plugin' ),
			// Optional, receives the value, the item or feed, and this field.
			'callback' => function ( $hosts ) {
				return implode( ' & ', array_column( $hosts, 'name' ) );
			},
		);
		return $fields;
	}
);
```

Callbacks only run in PHP. To format the value in the editor preview too, use the `feedBlock.extensionFieldValue` JavaScript filter:

```js
wp.hooks.addFilter(
	'feedBlock.extensionFieldValue',
	'my-plugin/podcast-hosts',
	( value, rawValue, data, args, source ) =>
		args.field === '_podcast' && args.path?.[ 0 ] === 'hosts'
			? rawValue.map( ( host ) => host.name ).join( ' & ' )
			: value
);
```

### Supported blocks

Which blocks and attributes can be bound depends on the WordPress version. For example, the Paragraph, Heading, Image, and Button blocks can be bound in all supported versions, and the Date block from 6.9.

## Feed Data

Every feed is converted to the shape of a [JSON Feed 1.1](https://www.jsonfeed.org/version/1.1/), which the blocks and block bindings read from.

The Feed Loop block's `feedFormat` attribute sets how the feed is read: `xml` for RSS and Atom (the default), or `json` for JSON Feed. When adding a feed URL, the **Detect** button checks the start of the URL's response and selects the matching format, which can still be changed by hand. If the URL is a web page, it lists the RSS, Atom, and JSON feeds linked from the page's `<link rel="alternate">` tags, and choosing one sets both the URL and the format. JSON links to the WordPress REST API are left out.

JSON Feed 1.0 `author` objects are converted to `authors` lists. Feed and item keys that start with an underscore (extensions) are kept as they are, see [Extensions](#extensions).

The plugin adds a few keys of its own to feed items:

* `_content_html_noimg`, the content with its images removed
* `_xml_elements`, the namespaced tags of RSS and Atom items, keyed by namespace URL and tag name, each with its `content` and `attributes`

The `feed_block_feed_item` and `feed_block_feed` filters change the item and feed arrays before they're cached. Their second argument is the SimplePie item or feed for RSS and Atom, or the decoded JSON Feed item or feed.

### Allowed HTML

Feed content, including the content of namespaced elements, is sanitized with a list of allowed tags that's stricter than post content's. It has text formatting, links, lists, headings, quotes, code, tables, images, audio, and video, but no forms, embeds, or `class`, `id`, and `style` attributes. It's applied when feeds are parsed and again when Feed Item Content blocks are shown, in the editor too.

To change it, use the `feed_block_allowed_html` filter, which takes an array in the format of [`wp_kses()`](https://developer.wordpress.org/reference/functions/wp_kses/):

```php
add_filter(
	'feed_block_allowed_html',
	function ( $tags ) {
		// Keep classes on images, and remove videos.
		$tags['img']['class'] = true;
		unset( $tags['video'] );
		return $tags;
	}
);
```

Cached feeds keep the HTML allowed when they were fetched, until the cache expires. The editor allows each attribute on any allowed tag, since DOMPurify can't allow attributes per tag, but feeds are sanitized on the server first.

## Permissions

Adding Feed Loop blocks, and fetching or detecting feeds in the editor, needs the `feed_block_fetch_feeds` capability. Users who can publish posts (Authors, Editors, and Administrators) have it by default. Contributors don't, since adding a feed makes the site fetch it, and their posts are reviewed before they're published.

A role or user that sets the capability, given or denied, overrides the default. Use a role editor plugin, or code like:

```php
// Let contributors add feeds.
get_role( 'contributor' )->add_cap( 'feed_block_fetch_feeds' );

// Stop authors from adding feeds.
get_role( 'author' )->add_cap( 'feed_block_fetch_feeds', false );
```

Role changes are saved in the database, so run this once, for example on plugin activation. Feed Loop blocks already in a post still show on the site, whoever edits the post.

## Caching

Parsed feeds are cached in a transient, and refreshed as often as WordPress refreshes feeds, every 12 hours unless changed with the `wp_feed_cache_transient_lifetime` filter. To refresh them at a different interval, use the `feed_block_cache_lifetime` filter:

```php
add_filter( 'feed_block_cache_lifetime', fn() => HOUR_IN_SECONDS );
```

After that, the stale feed is kept for another week. While a feed is being refreshed, other page views show the stale feed instead of fetching it too. If refreshing fails, the stale feed is shown until the next try. To keep stale feeds for a different time, use the `feed_block_stale_lifetime` filter:

```php
add_filter( 'feed_block_stale_lifetime', fn() => DAY_IN_SECONDS );
```

Feeds keep up to 50 items, which limits how much is cached. To keep a different number, use the `feed_block_max_items` filter:

```php
add_filter( 'feed_block_max_items', fn() => 100 );
```

Feeds that fail to load are tried again after 10 minutes, so they aren't fetched on every page view. Until then, the stale feed is shown, or nothing if there isn't one. The editor always fetches feeds that aren't fresh, to show their current state. To try again sooner or later, or on every page view with `0`, use the `feed_block_error_cache_lifetime` filter:

```php
add_filter( 'feed_block_error_cache_lifetime', fn() => 0 );
```

A feed that's being fetched is locked, so a page that leads back to its own feed, for example a Feed Loop showing its own page or a feed that redirects to it, doesn't fetch itself over and over. With no stale feed to show, a Feed Loop whose feed is locked shows nothing, and the page is kept out of page caches.

## Development

Requires [Node.js](https://nodejs.org/), [Composer](https://getcomposer.org/), and [Docker](https://www.docker.com/) for the local environment.

```sh
npm install
composer install
npm run build
npm run env:start
```

The local WordPress site runs at http://localhost:8888 (user `admin`, password `password`) via [wp-env](https://developer.wordpress.org/block-editor/reference-guides/packages/packages-env/). Debug logs are written to `logs/debug.log`. Use `npm run env:start:debug` to enable Xdebug, and `npm run env:stop` to stop the environment.

Leave `version` out of each block's `block.json`. The build sets it to a hash of the block's built scripts and styles, so browsers load updated CSS after a plugin update. A version set by hand is kept as is.

### Testing

PHP tests are split into two suites:

* **Unit tests** in `tests/unit` cover the plugin's PHP logic, with WordPress functions mocked by [WP_Mock](https://wp-mock.gitbook.io/). They don't need WordPress or a database.
* **Integration tests** in `tests/integration` cover block rendering and feed fetching through WordPress itself, in a separate wp-env test environment at http://localhost:8889 (configured in `.wp-env.test.json`). It has its own database, so the tests don't touch the development site.

```sh
composer test               # unit tests
npm run build               # integration tests render the built blocks
npm run env:test:start      # start the test environment
npm run test:integration    # integration tests
```

`npm test` runs both. For coverage reports, run `vendor/bin/phpunit --coverage-text` with Xdebug or PCOV installed, or start the test environment with `npm run env:test:start -- --xdebug=coverage` and run `npm run test:integration -- --coverage-text`. Use `npm run env:test:stop` to stop the test environment.

### Releasing

1. As changes are merged, add them to an `= Unreleased =` section at the top of the changelog in `readme.txt`. In new code, use `@since NEXT_VERSION` instead of guessing the version number.
2. On `main`, run `npm version patch` (or `minor`, `major`). This updates the version in `package.json`, `feed-block.php` and `readme.txt`, stamps the Unreleased heading with the date and version, replaces `NEXT_VERSION` in `feed-block.php`, `includes`, `lib`, and `src`, and commits and tags the release.
3. Run `git push --follow-tags`. The Release workflow builds the plugin and creates a GitHub release with `feed-block.zip` attached, using the changelog entry as the release notes. Tags with a suffix like `1.0.0-beta.1` are marked as prereleases.

## To Do

* [ ] Add support for displaying enclosure media (audio/video).
