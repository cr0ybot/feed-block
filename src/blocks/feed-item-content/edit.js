/**
 * Block: feed-item-content, edit.
 */

import classnames from 'classnames';
import DOMPurify from 'dompurify';

import {
	AlignmentControl,
	BlockControls,
	InspectorControls,
	useBlockProps,
} from '@wordpress/block-editor';
import { PanelBody, SelectControl } from '@wordpress/components';
import { decodeEntities } from '@wordpress/html-entities';
import { __, sprintf } from '@wordpress/i18n';

import CustomTagSelect from '../../components/custom-tag-select';
import { sanitizeHTML } from '../../utils/sanitize-html';

const contentTypeMap = {
	html: 'content_html',
	htmlNoImg: '_content_html_noimg',
	text: 'content_text',
};

export default function Edit( {
	attributes: { customTag, textAlign, contentType },
	setAttributes,
	context,
} ) {
	const { 'feed-block/item/_xml_elements': xmlElements } = context;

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

	const customContent =
		customTag.length === 2
			? xmlElements?.[ customTag[ 0 ] ]?.[ customTag[ 1 ] ]?.content
			: false;
	let content =
		context[ `feed-block/item/${ contentTypeMap[ contentType ] }` ];
	if ( customContent !== false ) {
		content =
			contentType === 'htmlNoImg'
				? customContent.replace( /<img[^>]*>/gi, '' )
				: customContent;
	}
	let contentElement = (
		<div { ...blockProps }>
			{ sprintf(
				/* translators: %s: custom tag name, or "default" */
				__( '<Feed Item Content: %s>', 'feed-block' ),
				customTagname ? customTag[ 1 ] : 'default'
			) }
		</div>
	);
	if ( content && content !== '' ) {
		if ( contentType === 'text' ) {
			contentElement = (
				<div { ...blockProps }>
					{ decodeEntities(
						DOMPurify.sanitize( content, {
							ALLOWED_TAGS: [],
						} )
					) }
				</div>
			);
		} else {
			contentElement = (
				<div
					{ ...blockProps }
					dangerouslySetInnerHTML={ {
						__html: sanitizeHTML( content ),
					} }
				/>
			);
		}
	}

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
			<InspectorControls>
				<PanelBody title={ __( 'Content Settings', 'feed-block' ) }>
					<CustomTagSelect
						elements={ xmlElements }
						onChange={ ( newCustomTag ) =>
							setAttributes( { customTag: newCustomTag } )
						}
						selected={ customTag }
					/>
					<SelectControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __( 'Content Type', 'feed-block' ) }
						value={ contentType }
						options={ [
							{
								label: __( 'Plain Text', 'feed-block' ),
								value: 'text',
							},
							{
								label: __( 'HTML', 'feed-block' ),
								value: 'html',
							},
							{
								label: __(
									'HTML (images removed)',
									'feed-block'
								),
								value: 'htmlNoImg',
							},
						] }
						onChange={ ( nextType ) => {
							setAttributes( { contentType: nextType } );
						} }
					/>
				</PanelBody>
			</InspectorControls>
			{ contentElement }
		</>
	);
}
