/**
 * Block: feed-item-content, transforms.
 */

import { createBlock } from '@wordpress/blocks';

const transforms = {
	to: [
		{
			type: 'block',
			blocks: [ 'feed-block/feed-item-summary' ],
			transform: ( { customTag, textAlign } ) =>
				createBlock( 'feed-block/feed-item-summary', {
					customTag,
					textAlign,
				} ),
		},
	],
};

export default transforms;
