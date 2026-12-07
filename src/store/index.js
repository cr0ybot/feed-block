/**
 * Data store for fetched feeds, shared by the editor blocks and block bindings.
 *
 * Registered by the Feed Loop block's script.
 */

import apiFetch from '@wordpress/api-fetch';
import { createReduxStore, register } from '@wordpress/data';
import { addQueryArgs } from '@wordpress/url';

export const STORE_NAME = 'feed-block';

/**
 * Fetches a feed from the REST API.
 *
 * @param {string} url Feed URL.
 *
 * @return {Promise<{feed: ?Object, error: ?string}>} Feed JSON, or an error
 *                                                    message.
 */
async function fetchFeed( url ) {
	try {
		const feed = await apiFetch( {
			path: addQueryArgs( '/feed-block/v1/feed', { url } ),
		} );
		return { feed, error: null };
	} catch ( error ) {
		return { feed: null, error: error.message ?? null };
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
