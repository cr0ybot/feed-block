/**
 * Block: feed-item-summary, edit.
 */

import classnames from 'classnames';
import DOMPurify from 'dompurify';

import {
	AlignmentToolbar,
	BlockControls,
	InspectorControls,
	RichText,
	useBlockProps,
} from '@wordpress/block-editor';
import { PanelBody, ToggleControl, RangeControl } from '@wordpress/components';
import { decodeEntities } from '@wordpress/html-entities';
import { __ } from '@wordpress/i18n';

import CustomTagSelect from '../../components/custom-tag-select';
import { trimWords } from '../../utils/trim-words';

export default function Edit( {
	attributes: {
		customTag,
		textAlign,
		constrainLength,
		summaryLength,
		moreText,
		showMore,
		showMoreOnNewLine,
	},
	setAttributes,
	context: {
		'feed-block/item/_xml_elements': xmlElements,
		'feed-block/item/summary': summary,
	},
} ) {
	// Set up block props.
	const atts = {
		className: classnames( {
			[ `has-text-align-${ textAlign }` ]: textAlign,
		} ),
	};
	const customTagname = customTag.length === 2 ? customTag[ 1 ] : false;
	if ( customTagname ) {
		atts[ 'data-feed-tag' ] = customTagname;
	}
	const blockProps = useBlockProps( atts );

	const readMoreLink = (
		<RichText
			tagName="a"
			className="wp-block-feed-block-feed-item-summary__more-link"
			value={ moreText }
			onChange={ ( nextMoreText ) => {
				setAttributes( { moreText: nextMoreText } );
			} }
			aria-label={ __( '"Read more" link text', 'feed-block' ) }
			placeholder={ __( 'Add "read more" link text', 'feed-block' ) }
			withoutInteractiveFormatting={ true }
		/>
	);

	const customContent =
		customTag.length === 2
			? xmlElements?.[ customTag[ 0 ] ]?.[ customTag[ 1 ] ]?.content
			: summary;
	const untrimmedContent =
		customContent && customContent !== ''
			? decodeEntities(
					DOMPurify.sanitize( customContent, {
						ALLOWED_TAGS: [],
					} )
				)
			: __( '<Feed Item Summary>', 'feed-block' );
	const summaryContent = constrainLength
		? trimWords( untrimmedContent, summaryLength )
		: untrimmedContent;

	return (
		<>
			<BlockControls group="block">
				<AlignmentToolbar
					value={ textAlign }
					onChange={ ( nextAlign ) => {
						setAttributes( { textAlign: nextAlign } );
					} }
				/>
			</BlockControls>
			<InspectorControls>
				<PanelBody title={ __( 'Content Settings', 'feed-block' ) }>
					<CustomTagSelect
						elements={ xmlElements }
						onChange={ ( newCustomTag ) =>
							setAttributes( { customTag: newCustomTag } )
						}
						selected={ customTag }
					/>
				</PanelBody>
				<PanelBody title={ __( 'Summary Settings', 'feed-block' ) }>
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __( 'Show read more link', 'feed-block' ) }
						description={ __(
							'Link settings can be found on the main Feed Loop block.',
							'feed-block'
						) }
						checked={ showMore }
						onChange={ () =>
							setAttributes( { showMore: ! showMore } )
						}
					/>
					{ showMore && (
						<ToggleControl
							__nextHasNoMarginBottom
							label={ __(
								'Show read more link on new line',
								'feed-block'
							) }
							checked={ showMoreOnNewLine }
							onChange={ () =>
								setAttributes( {
									showMoreOnNewLine: ! showMoreOnNewLine,
								} )
							}
						/>
					) }
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __( 'Constrain summary length', 'feed-block' ) }
						checked={ constrainLength }
						onChange={ () =>
							setAttributes( {
								constrainLength: ! constrainLength,
							} )
						}
					/>
					{ constrainLength && (
						<RangeControl
							__next40pxDefaultSize
							__nextHasNoMarginBottom
							label={ __( 'Length', 'feed-block' ) }
							value={ summaryLength }
							initialPosition={ 55 }
							onChange={ ( nextLength ) => {
								setAttributes( {
									summaryLength: nextLength,
								} );
							} }
							min={ 1 }
							max={ 100 }
							step={ 1 }
						/>
					) }
				</PanelBody>
			</InspectorControls>
			<div { ...blockProps }>
				{ ! showMore && summaryContent }
				{ showMore && showMoreOnNewLine && (
					<>
						<p>{ summaryContent }</p>
						<p>{ readMoreLink }</p>
					</>
				) }
				{ showMore && ! showMoreOnNewLine && (
					<>
						{ summaryContent } { readMoreLink }
					</>
				) }
			</div>
		</>
	);
}
