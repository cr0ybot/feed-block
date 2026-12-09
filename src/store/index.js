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
 * @param {string} url    Feed URL.
 * @param {string} format Feed format, 'xml' or 'json'.
 *
 * @return {Promise<{feed: ?Object, error: ?string}>} Feed JSON, or an error
 *                                                    message.
 */
async function fetchFeed( url, format ) {
	try {
		const feed = await apiFetch( {
			path: addQueryArgs( '/feed-block/v1/feed', { url, format } ),
		} );
		return { feed, error: null };
	} catch ( error ) {
		return { feed: null, error: error.message ?? null };
	}
}

// Selectors and resolvers take the format as a separate argument, so pass it
// every time for resolution to be tracked under the same arguments.
const getKey = ( url, format = 'xml' ) => `${ format }|${ url }`;

const actions = {
	receiveFeed( url, format, feed, error ) {
		return { type: 'RECEIVE_FEED', url, format, feed, error };
	},
};

function reducer( state = {}, action ) {
	if ( action.type === 'RECEIVE_FEED' ) {
		return {
			...state,
			[ getKey( action.url, action.format ) ]: {
				feed: action.feed,
				error: action.error,
			},
		};
	}
	return state;
}

const selectors = {
	getFeed( state, url, format ) {
		return state[ getKey( url, format ) ]?.feed ?? null;
	},
	getFeedError( state, url, format ) {
		return state[ getKey( url, format ) ]?.error ?? null;
	},
};

const resolvers = {
	getFeed:
		( url, format = 'xml' ) =>
		async ( { dispatch } ) => {
			if ( ! url ) {
				return;
			}
			const { feed, error } = await fetchFeed( url, format );
			dispatch.receiveFeed( url, format, feed, error );
		},
};

export const store = createReduxStore( STORE_NAME, {
	reducer,
	actions,
	selectors,
	resolvers,
} );

register( store );
