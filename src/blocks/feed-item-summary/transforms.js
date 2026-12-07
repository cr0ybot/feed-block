/**
 * Block: feed-item-summary, transforms.
 */

import { createBlock } from '@wordpress/blocks';

import {
	getBindingAttributes,
	getFieldArgs,
	getTextAlignAttributes,
} from '../../bindings/utils';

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
		{
			type: 'block',
			blocks: [ 'core/paragraph' ],
			transform: ( { customTag, textAlign } ) =>
				createBlock( 'core/paragraph', {
					...getTextAlignAttributes( 'core/paragraph', textAlign ),
					...getBindingAttributes( {
						content: getFieldArgs( 'summary', customTag ),
					} ),
				} ),
		},
	],
};

export default transforms;
