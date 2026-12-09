/**
 * Block: feed.
 */

import { registerBlockType } from '@wordpress/blocks';

import icon from '../../icons/feed-block';
import '../../store';
import '../../bindings';

import './style.scss';
import './editor.scss';

import metadata from './block.json';
import edit from './edit';
import save from './save';

registerBlockType( metadata, {
	icon,
	supports: {
		...metadata.supports,
		// Feeds can't be previewed without the feed_block_fetch_feeds capability.
		// Localized booleans are strings, '1' or ''.
		inserter: Boolean( window.feedBlock?.canFetchFeeds ),
	},
	/**
	 * @see ./edit.js
	 */
	edit,
	/**
	 * @see ./save.js
	 */
	save,
} );
