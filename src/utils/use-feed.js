/**
 * Hook for reading a feed from the feed-block store.
 */

import { useSelect } from '@wordpress/data';

/**
 * Gets a feed from the feed-block store, fetching it if needed.
 *
 * The store is registered by the Feed Loop block's script, so it's selected by
 * name instead of importing it into every block's script.
 *
 * @param {string} feedURL    Feed URL.
 * @param {string} feedFormat Feed format, 'xml' or 'json'.
 *
 * @return {{feed: ?Object, isLoading: boolean}} Feed JSON and loading state.
 */
export function useFeed( feedURL, feedFormat = 'xml' ) {
	return useSelect(
		( select ) => {
			if ( ! feedURL ) {
				return { feed: null, isLoading: false };
			}
			const { getFeed, hasFinishedResolution } = select( 'feed-block' );
			return {
				feed: getFeed( feedURL, feedFormat ),
				isLoading: ! hasFinishedResolution( 'getFeed', [
					feedURL,
					feedFormat,
				] ),
			};
		},
		[ feedURL, feedFormat ]
	);
}
