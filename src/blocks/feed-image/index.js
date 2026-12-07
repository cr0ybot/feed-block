/**
 * Block: feed-image.
 */

import { registerBlockType } from '@wordpress/blocks';

import { siteLogo as icon } from '@wordpress/icons';

import './style.scss';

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
