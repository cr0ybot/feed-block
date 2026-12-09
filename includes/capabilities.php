<?php
/**
 * Feed Block capabilities.
 *
 * @package feed-block
 */

namespace FeedBlock\Capabilities;

// Fetching feeds in the editor, and adding Feed Loop blocks.
const FETCH_FEEDS = 'feed_block_fetch_feeds';

/**
 * Grants the fetch feeds capability to users who can publish posts, unless
 * their role or account sets it, for example with a role editor plugin.
 *
 * @param bool[] $allcaps The user's capabilities.
 *
 * @return bool[]
 */
function grant_fetch_feeds( $allcaps ) {
	if ( ! array_key_exists( FETCH_FEEDS, $allcaps ) ) {
		$allcaps[ FETCH_FEEDS ] = ! empty( $allcaps['publish_posts'] );
	}
	return $allcaps;
}
add_filter( 'user_has_cap', __NAMESPACE__ . '\\grant_fetch_feeds' );
