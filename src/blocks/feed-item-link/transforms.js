/**
 * Block: feed-item-link, transforms.
 */

import { createBlock } from '@wordpress/blocks';
import { __ } from '@wordpress/i18n';

import { getBindings } from '../../bindings/utils';

const transforms = {
	to: [
		{
			type: 'block',
			blocks: [ 'core/buttons' ],
			transform: ( { text } ) =>
				createBlock( 'core/buttons', {}, [
					createBlock( 'core/button', {
						text: text || __( 'Read more', 'feed-block' ),
						metadata: {
							bindings: {
								...getBindings( { url: { field: 'url' } } ),
								...getBindings(
									{
										linkTarget: { field: 'itemLinkTarget' },
										rel: { field: 'itemLinkRel' },
									},
									'feed-block/settings'
								),
							},
						},
					} ),
				] ),
		},
	],
};

export default transforms;
