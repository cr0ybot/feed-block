/**
 * Block: feed-title, transforms.
 */

import { createBlock } from '@wordpress/blocks';

import {
	getBindingAttributes,
	getTextAlignAttributes,
} from '../../bindings/utils';

const transforms = {
	to: [
		{
			type: 'block',
			blocks: [ 'core/heading' ],
			transform: ( { level, textAlign } ) =>
				createBlock( 'core/heading', {
					level: level || 2,
					...getTextAlignAttributes( 'core/heading', textAlign ),
					...getBindingAttributes(
						{
							content: { field: 'title' },
						},
						'feed-block/feed'
					),
				} ),
		},
		{
			type: 'block',
			blocks: [ 'core/paragraph' ],
			transform: ( { textAlign } ) =>
				createBlock( 'core/paragraph', {
					...getTextAlignAttributes( 'core/paragraph', textAlign ),
					...getBindingAttributes(
						{
							content: { field: 'title' },
						},
						'feed-block/feed'
					),
				} ),
		},
	],
};

export default transforms;
