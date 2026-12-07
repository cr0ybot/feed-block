/**
 * Block: feed-item-image, transforms.
 */

import { createBlock } from '@wordpress/blocks';

import { getBindingAttributes, getFieldArgs } from '../../bindings/utils';

const transforms = {
	to: [
		{
			type: 'block',
			blocks: [ 'core/image' ],
			// Custom tag content may hold HTML that the image URL is extracted
			// from, which bindings can't do. Tag attributes can be bound.
			isMatch: ( { customTag } ) => customTag?.length !== 2,
			transform: ( { customTag, aspectRatio, scale, width, height } ) =>
				createBlock( 'core/image', {
					aspectRatio,
					scale,
					width,
					height,
					...getBindingAttributes( {
						url: getFieldArgs( 'image', customTag ),
						alt: { field: 'title' },
					} ),
				} ),
		},
	],
};

export default transforms;
