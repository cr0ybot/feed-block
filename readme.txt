=== Feed Loop Block ===
Contributors:      cr0ybot
Tags:              block, rss, atom, feed
Requires at least: 6.6
Tested up to:      7.1
Requires PHP:      7.4
Stable tag:        0.5.0
License:           GPL-3.0-or-later
License URI:       https://www.gnu.org/licenses/gpl-3.0.html

Advanced feed block for RSS, Atom, and JSON Feed, with configurable child blocks, similar to the Query Loop block.


== Description ==

You've used other RSS feed plugins, or even the RSS Feed block available in WordPress. But you want more. You want to be able to customize the feed items as blocks like the Query Loop! You want to be able to place the image over here, and the description over there, and have the date show just here.

Look no further, because this is the plugin that solves that problem.

The Feed Loop Block can be placed in your post or page, and it will display the feed items as blocks just like the Query Loop. You can then customize the feed item blocks to display the information you want in the layout of your choosing.

= Feed Item Template Blocks =

The Feed Loop Block comes with a number of blocks that can be used to display the feed item information. These blocks can be placed in any order, and can be used multiple times.

* Feed Item Title
* Feed Item Summary
* Feed Item Content
* Feed Item Image
* Feed Item Date
* Feed Item Link

= Top-Level Feed Blocks =

These blocks can be placed outside of the Feed Item Template to display information about the feed itself.

* Feed No Results
* Feed Title
* Feed Description
* Feed Image

= Block Bindings =

Core blocks like Paragraph, Heading, Image, and Button can also show feed item data inside the Feed Item Template using the Feed Item block bindings source, or information about the feed anywhere in the Feed Loop using the Feed block bindings source.


== Frequently Asked Questions ==

= Why can't I add a Feed Loop block? =

Adding feeds needs the `feed_block_fetch_feeds` capability, which users who can publish posts (Authors, Editors, and Administrators) have by default. Contributors don't, since adding a feed makes the site fetch it. To change who can add feeds, give or deny the capability to a role or user with a role editor plugin, or in code with `get_role( 'contributor' )->add_cap( 'feed_block_fetch_feeds' )`.


== Screenshots ==

1. Each part of a feed item is its own block, arranged in the Feed Item Template like the Query Loop.
2. Switch between list and grid layouts.
3. Configure each feed item block, like linking the image or showing content from a custom feed tag.


== Changelog ==

= Unreleased =
* Breaking Change: Requires WordPress 6.6 and PHP 7.4, tested up to WordPress 7.1
* Breaking Change: Linked Feed Item Image blocks now link to the feed item instead of the image file
* Breaking Change: Feeds from the site's own home page are refused, allow them with the `feed_block_allow_site_url` filter
* Breaking Change: Removed the hidden Feed Item Image option to use a custom tag's text as the image URL
* Breaking Change: The editor fetches feeds from the `feed-block/v1/feed` REST route, replacing the `feed_block_get_feed` AJAX action
* Breaking Change: In the feed array, `feed_url` is now the feed's URL and `home_page_url` its website, as in JSON Feed
* Breaking Change: In feed items, namespaced elements moved from `custom` to `_xml_elements` with their content and attributes, and `content_html_noimg` is now `_content_html_noimg`
* Breaking Change: Adding Feed Loop blocks and fetching feeds in the editor needs the new `feed_block_fetch_feeds` capability, which users who can publish posts have by default
* Breaking Change: Feed HTML is sanitized with a stricter list of allowed tags than post content, without forms, embeds, or `class`, `id`, and `style` attributes, adjustable with the `feed_block_allowed_html` filter
* Feature: JSON Feed support, for versions 1.0 and 1.1
* Feature: Feeds keep up to 50 items, adjustable with the `feed_block_max_items` filter
* Feature: Detect whether a feed URL is an RSS, Atom, or JSON Feed when adding it to the Feed Loop block, or list the feeds a web page links to
* Feature: Git Updater support for updating from GitHub releases
* Feature: Feed Title, Feed Description, and Feed Image blocks for showing information about the feed
* Feature: Feed block bindings source, for showing information about the feed in core blocks anywhere in the Feed Loop
* Feature: Feed Item block bindings source, for showing feed item data in core blocks
* Feature: Feed Loop Settings block bindings source, for using the Feed Loop's item link settings in core blocks
* Feature: Transforms from the Feed Item Title, Summary, Content, Image, and Link blocks, and the Feed Title, Description, and Image blocks, to core blocks connected with block bindings
* Feature: Transforms between Feed Item Summary and Content blocks
* Feature: Feed Item Image blocks can use a custom tag's attribute as the image URL
* Feature: Custom tag attributes in the Feed Item block bindings source
* Feature: JSON Feed extensions in the Feed and Feed Item block bindings sources, with labels and formatting registered by the `feed_block_extension_fields` filter
* Feature: Image enclosures and media:thumbnail tags are checked for the default feed item image
* Feature: Feed Item Title, Summary and Content blocks render nothing for items without that text
* Feature: Block previews in the inserter
* Feature: Linked Feed Item Image blocks use the item title as alt text
* Feature: Feed errors are shown in the editor instead of "No items found"
* Fix: Feed Item Image blocks previewing the default image instead of the custom tag's image
* Fix: Block styles being cached by browsers after plugin updates
* Fix: Failing feeds being fetched again on every page view, they are now tried again after 10 minutes, adjustable with the `feed_block_error_cache_lifetime` filter
* Fix: Feeds disappearing while they're refreshed or when refreshing fails, stale feeds are now kept for a week and shown instead, adjustable with the `feed_block_stale_lifetime` filter
* Fix: Pages that lead back to their own feed fetching themselves over and over, feeds are now locked while they're fetched
* Fix: Parsed feeds not being cached between page loads, they are now cached for as long as WordPress caches feeds (12 hours by default), adjustable with the `feed_block_cache_lifetime` filter
* Fix: Feed Item Link rel and target values rendering incorrectly
* Fix: Linked Feed Item Title blocks not using custom tag content
* Fix: Encoded markup and entities like &#039; showing in titles and summaries
* Fix: Unescaped output in Feed Item Title and Summary blocks
* Fix: Unsanitized custom tag HTML in the Feed Item Content block, in the editor and on the site
* Fix: Feed Item Content blank after images were removed
* Fix: Linked images ignoring the aspect ratio setting
* Fix: No Results block never rendering on the front-end
* Fix: Missing feed item title, content or description returning null instead of an empty string
* Fix: Replace deprecated mb_convert_encoding
* Fix: PHP warnings for feed items missing a selected custom tag

= 2023-05-03 0.5.0 =
* Feature: Custom block icon
* Fix: Feed Item Content now displays empty string instead of default description if custom tag is empty

= 2023-03-29 0.4.2 =
* Fix: No Results blocks always rendering on front-end even if feed items are found

= 2023-03-24 0.4.1 =
* Fix: Feed Item Title not rendering the correct heading level on front-end
* Fix: Use appropriate icon for Feed Item Link block

= 2023-03-23 0.4.0 =
* Breaking Change: Removed Custom Feed Item block in favor of pulling custom tag content into each available block
* Feature: Custom content in Feed Item Title block
* Feature: Custom content in Feed Item Summary block
* Feature: Custom content in Feed Item Content block
* Feature: Custom content in Feed Item Image block
* Feature: Feed Item Date block
* Feature: Feed Item Link block
* Feature: itunes:image tag checked for default image
* Fix: Feed items with links not inheriting Feed block context for rel/target values
* Fix: Better escaped output

= 2023-03-17 0.3.0 =
* Rename again to feed-block
* Feature: No Results block
* Fix: Fatal error when no feed items are found
* Optimization: Use object cache for processed feed

= 2023-03-02 0.2.0 =
* Rename to feed-loop-block (from rss-block)
* Feature: Custom Feed Item block for custom namespaced items
* Feature: Feed Item Image block with placeholder
* Feature: Feed Item Content block with no image option

= 2022-12-21 0.1.0 =
* Initial prerelease
