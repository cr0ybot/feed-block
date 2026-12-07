/**
 * Block: feed-title.
 */

import { registerBlockType } from '@wordpress/blocks';

import { title as icon } from '@wordpress/icons';

import metadata from './block.json';
import edit from './edit';
import transforms from './transforms';

registerBlockType( metadata.name, {
	icon,
	/**
	 * @see ./edit.js
	 */
	edit,
	transforms,
} );
