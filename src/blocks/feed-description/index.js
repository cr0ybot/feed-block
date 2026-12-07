/**
 * Block: feed-description.
 */

import { registerBlockType } from '@wordpress/blocks';

import { postExcerpt as icon } from '@wordpress/icons';

import metadata from './block.json';
import edit from './edit';

registerBlockType( metadata.name, {
	icon,
	/**
	 * @see ./edit.js
	 */
	edit,
} );
