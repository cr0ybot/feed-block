/**
 * Block: feed-image, transforms.
 */

import { createBlock } from '@wordpress/blocks';

import { getBindingAttributes } from '../../bindings/utils';

const transforms = {
	to: [
		{
			type: 'block',
			blocks: [ 'core/image' ],
			transform: ( { width } ) =>
				createBlock( 'core/image', {
					width,
					...getBindingAttributes(
						{
							url: { field: 'icon' },
							alt: { field: 'title' },
						},
						'feed-block/feed'
					),
				} ),
		},
	],
};

export default transforms;
