/**
 * Block: feed-item-summary, transforms.
 */

import { createBlock } from '@wordpress/blocks';

const transforms = {
	to: [
		{
			type: 'block',
			blocks: [ 'feed-block/feed-item-content' ],
			transform: ( { customTag, textAlign } ) =>
				createBlock( 'feed-block/feed-item-content', {
					customTag,
					textAlign,
				} ),
		},
	],
};

export default transforms;
