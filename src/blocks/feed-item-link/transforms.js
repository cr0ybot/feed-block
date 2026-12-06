/**
 * Block: feed-item-link, transforms.
 */

import { createBlock } from '@wordpress/blocks';
import { __ } from '@wordpress/i18n';

import { getBindingAttributes } from '../../bindings/utils';

const transforms = {
	to: [
		{
			type: 'block',
			blocks: [ 'core/buttons' ],
			transform: ( { text } ) =>
				createBlock( 'core/buttons', {}, [
					createBlock( 'core/button', {
						text: text || __( 'Read more', 'feed-block' ),
						...getBindingAttributes( {
							url: { field: 'url' },
							linkTarget: { field: 'link_target' },
							rel: { field: 'link_rel' },
						} ),
					} ),
				] ),
		},
	],
};

export default transforms;
