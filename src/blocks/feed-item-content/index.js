/**
 * Block: feed-item-content.
 */

import { registerBlockType } from '@wordpress/blocks';

import { postContent as icon } from '@wordpress/icons';

import './style.scss';
import './editor.scss';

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
