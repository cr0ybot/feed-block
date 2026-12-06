/**
 * Block: feed-item-image, transforms.
 */

import { createBlock } from '@wordpress/blocks';

import { getBindingAttributes } from '../../bindings/utils';

const transforms = {
	to: [
		{
			type: 'block',
			blocks: [ 'core/image' ],
			// Custom tags may hold HTML that the image URL is extracted from, which
			// bindings can't do.
			isMatch: ( { customTag } ) => ! customTag?.length,
			transform: ( { aspectRatio, scale, width, height } ) =>
				createBlock( 'core/image', {
					aspectRatio,
					scale,
					width,
					height,
					...getBindingAttributes( {
						url: { field: 'image' },
						alt: { field: 'title' },
					} ),
				} ),
		},
	],
};

export default transforms;
