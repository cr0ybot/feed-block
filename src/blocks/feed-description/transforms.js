/**
 * Block: feed-description, transforms.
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
			blocks: [ 'core/paragraph' ],
			transform: ( { textAlign } ) =>
				createBlock( 'core/paragraph', {
					...getTextAlignAttributes( 'core/paragraph', textAlign ),
					...getBindingAttributes(
						{
							content: { field: 'description' },
						},
						'feed-block/feed'
					),
				} ),
		},
	],
};

export default transforms;
