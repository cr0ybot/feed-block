/**
 * Block: feed-item-title, transforms.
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
			blocks: [ 'core/heading' ],
			transform: ( { customTag, level, textAlign } ) =>
				createBlock( 'core/heading', {
					level: level || 2,
					...getTextAlignAttributes( 'core/heading', textAlign ),
					...getBindingAttributes( {
						content: getFieldArgs( 'title', customTag ),
					} ),
				} ),
		},
		{
			type: 'block',
			blocks: [ 'core/paragraph' ],
			transform: ( { customTag, textAlign } ) =>
				createBlock( 'core/paragraph', {
					...getTextAlignAttributes( 'core/paragraph', textAlign ),
					...getBindingAttributes( {
						content: getFieldArgs( 'title', customTag ),
					} ),
				} ),
		},
	],
};

export default transforms;
