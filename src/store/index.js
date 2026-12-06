/**
 * Data store for fetched feeds, shared by the editor blocks and block bindings.
 *
 * Registered by the Feed Loop block's script.
 */

import { createReduxStore, register } from '@wordpress/data';

export const STORE_NAME = 'feed-block';

/**
 * Fetches a feed from the AJAX endpoint.
 *
 * @param {string} url Feed URL.
 *
 * @return {Promise<{feed: ?Object, error: ?string}>} Feed JSON, or an error
 *                                                    message.
 */
async function fetchFeed( url ) {
	try {
		const response = await window.fetch( window.ajaxurl, {
			method: 'POST',
			credentials: 'same-origin',
			headers: {
				'Content-Type': 'application/x-www-form-urlencoded',
			},
			body: new URLSearchParams( {
				action: 'feed_block_get_feed',
				url,
				_ajax_nonce: window.feedBlock?.nonce,
			} ),
		} );
		const data = await response.json();
		return data?.success
			? { feed: data.data, error: null }
			: { feed: null, error: data?.data ?? null };
	} catch ( error ) {
		return { feed: null, error: error.message };
	}
}

const actions = {
	receiveFeed( url, feed, error ) {
		return { type: 'RECEIVE_FEED', url, feed, error };
	},
};

function reducer( state = {}, action ) {
	if ( action.type === 'RECEIVE_FEED' ) {
		return {
			...state,
			[ action.url ]: { feed: action.feed, error: action.error },
		};
	}
	return state;
}

const selectors = {
	getFeed( state, url ) {
		return state[ url ]?.feed ?? null;
	},
	getFeedError( state, url ) {
		return state[ url ]?.error ?? null;
	},
};

const resolvers = {
	getFeed:
		( url ) =>
		async ( { dispatch } ) => {
			if ( ! url ) {
				return;
			}
			const { feed, error } = await fetchFeed( url );
			dispatch.receiveFeed( url, feed, error );
		},
};

export const store = createReduxStore( STORE_NAME, {
	reducer,
	actions,
	selectors,
	resolvers,
} );

register( store );
