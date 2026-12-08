/**
 * Block: feed-item-content, transforms.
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
			blocks: [ 'feed-block/feed-item-summary' ],
			transform: ( { customTag, textAlign } ) =>
				createBlock( 'feed-block/feed-item-summary', {
					customTag,
					textAlign,
				} ),
		},
		{
			type: 'block',
			blocks: [ 'core/paragraph' ],
			// Bindings only provide plain text.
			isMatch: ( { contentType } ) => contentType === 'text',
			transform: ( { customTag, textAlign } ) =>
				createBlock( 'core/paragraph', {
					...getTextAlignAttributes( 'core/paragraph', textAlign ),
					...getBindingAttributes( {
						content: getFieldArgs( 'content_text', customTag ),
					} ),
				} ),
		},
	],
};

export default transforms;
