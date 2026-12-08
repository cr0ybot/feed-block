/**
 * Block: feed-title, edit.
 */

import classnames from 'classnames';

import {
	AlignmentControl,
	BlockControls,
	InspectorControls,
	useBlockProps,
} from '@wordpress/block-editor';
import { PanelBody, ToggleControl } from '@wordpress/components';
import { __ } from '@wordpress/i18n';

import { getPlainText } from '../../utils/get-plain-text';
import { useFeed } from '../../utils/use-feed';
import HeadingLevelDropdown from '../feed-item-title/heading-level-dropdown';

export default function Edit( {
	attributes: { level, textAlign, isLink },
	setAttributes,
	context: {
		'feed-block/feedURL': feedURL,
		'feed-block/feedFormat': feedFormat,
		'feed-block/itemLinkRel': rel,
		'feed-block/itemLinkTarget': linkTarget,
	},
} ) {
	const { feed } = useFeed( feedURL, feedFormat );
	const Tag = 0 === level ? 'p' : `h${ level }`;

	const blockProps = useBlockProps( {
		className: classnames( {
			[ `has-text-align-${ textAlign }` ]: textAlign,
		} ),
	} );

	const content =
		getPlainText( feed?.title ) || __( '<Feed Title>', 'feed-block' );

	return (
		<>
			<BlockControls group="block">
				<HeadingLevelDropdown
					selectedLevel={ level }
					onChange={ ( newLevel ) =>
						setAttributes( { level: newLevel } )
					}
				/>
				<AlignmentControl
					value={ textAlign }
					onChange={ ( nextAlign ) => {
						setAttributes( { textAlign: nextAlign } );
					} }
				/>
			</BlockControls>
			<InspectorControls>
				<PanelBody title={ __( 'Link Settings', 'feed-block' ) }>
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __(
							"Make title a link to the feed's website",
							'feed-block'
						) }
						description={ __(
							'Link settings can be found on the main Feed Loop block.',
							'feed-block'
						) }
						checked={ isLink }
						onChange={ ( nextIsLink ) => {
							setAttributes( { isLink: nextIsLink } );
						} }
					/>
				</PanelBody>
			</InspectorControls>
			<Tag { ...blockProps }>
				{ isLink && feed?.home_page_url ? (
					<a
						href={ feed.home_page_url }
						rel={ rel }
						target={ linkTarget }
						onClick={ ( event ) => event.preventDefault() }
					>
						{ content }
					</a>
				) : (
					content
				) }
			</Tag>
		</>
	);
}
