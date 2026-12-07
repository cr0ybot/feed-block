/**
 * Block: feed-item-image, edit.
 */

import classnames from 'classnames';
import DOMPurify from 'dompurify';

import {
	InspectorControls,
	MediaUpload,
	MediaUploadCheck,
	useBlockProps,
	__experimentalUseBorderProps as useBorderProps,
} from '@wordpress/block-editor';
import {
	Button,
	PanelBody,
	Placeholder,
	Spinner,
	ToggleControl,
} from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import { isURL } from '@wordpress/url';

import CustomTagSelect from '../../components/custom-tag-select';

import DimensionControls from './dimension-controls';
import Overlay from './overlay';

const ALLOWED_MEDIA_TYPES = [ 'image' ];

const instructions = (
	<p>
		{ __(
			'To edit the placeholder image, you need permission to upload media.',
			'feed-block'
		) }
	</p>
);

// Find the first src URL in a given arbitrary HTML string.
function getImgURL( html ) {
	// First, strip all except img tags.
	const strippedHTML = DOMPurify.sanitize( html, {
		ALLOWED_TAGS: [ 'img' ],
	} );
	// Then, find the first img tag's src attribute.
	const imgs = new window.DOMParser()
		.parseFromString( strippedHTML, 'text/html' )
		.getElementsByTagName( 'img' );
	return imgs.length ? imgs[ 0 ].src : '';
}

export default function Edit( {
	clientId,
	attributes,
	setAttributes,
	context: {
		'feed-block/item/_xml_elements': xmlElements,
		'feed-block/item/image': image,
	},
} ) {
	const {
		customTag,
		urlFromContent,
		isLink,
		aspectRatio,
		height,
		width,
		scale,
		placeholderURL,
		placeholderId,
	} = attributes;

	// Set up block props.
	const atts = {};
	const customTagname = customTag.length >= 2 ? customTag[ 1 ] : false;
	if ( customTagname ) {
		atts[ 'data-feed-tag' ] = customTagname;
	}
	const blockProps = useBlockProps( {
		style: {
			width,
			height,
			aspectRatio,
		},
		...atts,
	} );
	const borderProps = useBorderProps( attributes );

	// Determine content (URL).
	const [ namespace, tag, attribute ] = customTag;
	const element = xmlElements?.[ namespace ]?.[ tag ];
	const customURL = attribute ? element?.attributes?.[ attribute ] : false;
	const customContent = customTag.length === 2 ? element?.content : false;
	let content = image;
	if ( customURL ) {
		content = customURL;
	} else if ( customContent ) {
		content = urlFromContent ? customContent : getImgURL( customContent );
	}
	const imgURL = isURL( content ) ? content : '';

	const onUpdatePlaceholder = ( placeholder ) => {
		if ( placeholder ) {
			setAttributes( {
				placeholderURL: placeholder.url,
				placeholderId: placeholder.id,
			} );
		} else {
			setAttributes( {
				placeholderURL: null,
				placeholderId: null,
			} );
		}
	};

	const hasAspectRatio = aspectRatio && aspectRatio !== 'auto';

	const imageStyles = {
		...borderProps.style,
		height: ( hasAspectRatio && '100%' ) || height,
		width: hasAspectRatio && '100%',
		objectFit: !! ( height || hasAspectRatio ) && scale,
	};

	const ItemPlaceholder = ( props ) => {
		return (
			<Placeholder
				className={ classnames(
					'wp-block-feed-block-feed-item-image__placeholder',
					'block-editor-media-placeholder',
					borderProps.className,
					placeholderURL && 'has-placeholder-image'
				) }
				withIllustration={ true }
				style={ imageStyles }
				{ ...props }
			/>
		);
	};

	const controls = (
		<>
			<DimensionControls
				clientId={ clientId }
				attributes={ attributes }
				setAttributes={ setAttributes }
			/>
			<InspectorControls>
				<PanelBody title={ __( 'Content Settings', 'feed-block' ) }>
					<CustomTagSelect
						elements={ xmlElements }
						withAttributes
						onChange={ ( newCustomTag ) =>
							setAttributes( { customTag: newCustomTag } )
						}
						selected={ customTag }
					/>
					{ /*
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __(
							'Use tag contents as image URL',
							'feed-block'
						) }
						description={ __(
							'If checked, the full text within the tag will be used as the image URL.',
							'feed-block'
						) }
						checked={ urlFromContent }
						onChange={ ( nextUrlFromContent ) => {
							setAttributes( {
								urlFromContent: nextUrlFromContent,
							} );
						} }
					/>
					*/ }
				</PanelBody>
				<PanelBody title={ __( 'Link Settings', 'feed-block' ) }>
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __( 'Make image a link', 'feed-block' ) }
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

				<PanelBody title={ __( 'Placeholder Image', 'feed-block' ) }>
					<MediaUploadCheck fallback={ instructions }>
						<MediaUpload
							title={ __( 'Placeholder Image', 'feed-block' ) }
							onSelect={ onUpdatePlaceholder }
							allowedTypes={ ALLOWED_MEDIA_TYPES }
							value={ placeholderId }
							modalClass="editor-post-featured-image__media-modal"
							render={ ( { open } ) => (
								<div className="editor-post-featured-image__container">
									<Button
										className={
											! placeholderId
												? 'editor-post-featured-image__toggle'
												: 'editor-post-featured-image__preview'
										}
										onClick={ open }
										aria-label={
											! placeholderId
												? null
												: __(
														'Edit or update the placeholder image',
														'feed-block'
													)
										}
										aria-describedby={
											! placeholderId
												? null
												: `editor-post-featured-image-${ placeholderId }-describedby`
										}
									>
										{ !! placeholderId &&
											placeholderURL && (
												<img
													src={ placeholderURL }
													alt=""
												/>
											) }
										{ !! placeholderId &&
											! placeholderURL && <Spinner /> }
										{ ! placeholderId &&
											__(
												'Set placeholder image',
												'feed-block'
											) }
									</Button>
								</div>
							) }
						/>
						{ !! placeholderId && placeholderURL && (
							<MediaUpload
								title={ __(
									'Placeholder Image',
									'feed-block'
								) }
								onSelect={ onUpdatePlaceholder }
								allowedTypes={ ALLOWED_MEDIA_TYPES }
								modalClass="editor-post-featured-image__media-modal"
								render={ ( { open } ) => (
									<Button
										onClick={ open }
										variant="secondary"
									>
										{ __(
											'Replace placeholder image',
											'feed-block'
										) }
									</Button>
								) }
							/>
						) }
						{ !! placeholderId && (
							<Button
								onClick={ () => onUpdatePlaceholder( null ) }
								variant="link"
								isDestructive
							>
								{ __(
									'Remove placeholder image',
									'feed-block'
								) }
							</Button>
						) }
					</MediaUploadCheck>
				</PanelBody>
			</InspectorControls>
		</>
	);

	if ( ! imgURL || imgURL === '' ) {
		return (
			<>
				{ controls }
				<div { ...blockProps }>
					<ItemPlaceholder
						preview={
							<>
								{ placeholderURL && (
									<img
										className={ borderProps.className }
										src={ placeholderURL }
										alt=""
										style={ imageStyles }
									/>
								) }
								{ content !== '' && imgURL === '' && (
									<span className="url-not-valid">
										{ __(
											'Not a valid URL:',
											'feed-block'
										) }{ ' ' }
										{ content }
									</span>
								) }
							</>
						}
					/>
					<Overlay
						attributes={ attributes }
						setAttributes={ setAttributes }
						clientId={ clientId }
					/>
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
					src={ imgURL }
					alt=""
					style={ imageStyles }
				/>
				<Overlay
					attributes={ attributes }
					setAttributes={ setAttributes }
					clientId={ clientId }
				/>
			</figure>
		</>
	);
}
