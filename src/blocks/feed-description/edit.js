/**
 * Block: feed-description, edit.
 */

import classnames from 'classnames';

import {
	AlignmentControl,
	BlockControls,
	useBlockProps,
} from '@wordpress/block-editor';
import { __ } from '@wordpress/i18n';

import { getPlainText } from '../../utils/get-plain-text';
import { useFeed } from '../../utils/use-feed';

export default function Edit( {
	attributes: { textAlign },
	setAttributes,
	context: {
		'feed-block/feedURL': feedURL,
		'feed-block/feedFormat': feedFormat,
	},
} ) {
	const { feed } = useFeed( feedURL, feedFormat );

	const blockProps = useBlockProps( {
		className: classnames( {
			[ `has-text-align-${ textAlign }` ]: textAlign,
		} ),
	} );

	return (
		<>
			<BlockControls group="block">
				<AlignmentControl
					value={ textAlign }
					onChange={ ( nextAlign ) => {
						setAttributes( { textAlign: nextAlign } );
					} }
				/>
			</BlockControls>
			<p { ...blockProps }>
				{ getPlainText( feed?.description ) ||
					__( '<Feed Description>', 'feed-block' ) }
			</p>
		</>
	);
}
