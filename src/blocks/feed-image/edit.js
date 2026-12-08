/**
 * Block: feed-image, edit.
 */

import {
	InspectorControls,
	useBlockProps,
	__experimentalUseBorderProps as useBorderProps,
} from '@wordpress/block-editor';
import {
	PanelBody,
	Placeholder,
	Spinner,
	ToggleControl,
	__experimentalUnitControl as UnitControl,
} from '@wordpress/components';
import { __ } from '@wordpress/i18n';

import { getPlainText } from '../../utils/get-plain-text';
import { useFeed } from '../../utils/use-feed';

export default function Edit( {
	attributes,
	setAttributes,
	context: {
		'feed-block/feedURL': feedURL,
		'feed-block/feedFormat': feedFormat,
	},
} ) {
	const { isLink, width } = attributes;
	const { feed, isLoading } = useFeed( feedURL, feedFormat );
	const blockProps = useBlockProps();
	const borderProps = useBorderProps( attributes );

	const controls = (
		<InspectorControls>
			<PanelBody title={ __( 'Settings', 'feed-block' ) }>
				<UnitControl
					__next40pxDefaultSize
					label={ __( 'Width', 'feed-block' ) }
					value={ width }
					onChange={ ( nextWidth ) =>
						setAttributes( { width: nextWidth || undefined } )
					}
					units={ [
						{ value: 'px', label: 'px' },
						{ value: '%', label: '%' },
						{ value: 'em', label: 'em' },
						{ value: 'rem', label: 'rem' },
					] }
				/>
				<ToggleControl
					__nextHasNoMarginBottom
					label={ __(
						"Make image a link to the feed's website",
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
	);

	if ( ! feed?.icon ) {
		return (
			<>
				{ controls }
				<div { ...blockProps }>
					<Placeholder
						className={ borderProps.className }
						style={ { ...borderProps.style, width } }
						withIllustration
					>
						{ isLoading && <Spinner /> }
					</Placeholder>
				</div>
			</>
		);
	}

	return (
		<>
			{ controls }
			<figure { ...blockProps }>
				<img
					className={ borderProps.className }
					style={ { ...borderProps.style, width } }
					src={ feed.icon }
					alt={ isLink ? getPlainText( feed.title ) : '' }
				/>
			</figure>
		</>
	);
}
