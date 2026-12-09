/**
 * Block: feed, edit.
 */

import apiFetch from '@wordpress/api-fetch';
import { __ } from '@wordpress/i18n';
import { useBlockProps } from '@wordpress/block-editor';
import {
	Button,
	Placeholder,
	RadioControl,
	TextControl,
} from '@wordpress/components';
import { useRef, useState } from '@wordpress/element';
import { caution, error as errorIcon, Icon, published } from '@wordpress/icons';
import { addQueryArgs, prependHTTP } from '@wordpress/url';

import icon from '../../../icons/feed-block';

import FeedContent from './feed-content';

const STATUS_ICONS = {
	success: published,
	warning: caution,
	error: errorIcon,
};

/**
 * Gets the message shown for a detected feed type.
 *
 * @param {?string} type Detected type: rss, atom, json, html, or null.
 *
 * @return {{status: string, text: string}} Message and its status: success,
 *                                          warning, or error.
 */
function getDetectedMessage( type ) {
	switch ( type ) {
		case 'rss':
			return {
				status: 'success',
				text: __( 'This looks like an RSS feed.', 'feed-block' ),
			};
		case 'atom':
			return {
				status: 'success',
				text: __( 'This looks like an Atom feed.', 'feed-block' ),
			};
		case 'json':
			return {
				status: 'success',
				text: __( 'This looks like a JSON Feed.', 'feed-block' ),
			};
		case 'html':
			return {
				status: 'warning',
				text: __(
					'This looks like a web page. RSS/Atom will look for a feed linked from it.',
					'feed-block'
				),
			};
	}
	return {
		status: 'error',
		text: __( "This doesn't look like a feed.", 'feed-block' ),
	};
}

export default function Edit( props ) {
	const { attributes, setAttributes } = props;
	const { feedURL, feedFormat } = attributes;

	const [ isEditing, setIsEditing ] = useState( ! attributes.feedURL );
	const [ isDetecting, setIsDetecting ] = useState( false );
	const [ message, setMessage ] = useState( null );
	// Ignores detection results for a URL that has since been changed.
	const detectedURL = useRef( '' );
	const blockProps = useBlockProps();

	const onChangeURL = ( value ) => {
		setAttributes( { feedURL: value } );
		setMessage( null );
		detectedURL.current = '';
	};

	const onDetect = async () => {
		const url = prependHTTP( feedURL );
		detectedURL.current = url;
		setIsDetecting( true );
		setMessage( null );

		let nextMessage;
		try {
			const { type, format } = await apiFetch( {
				path: addQueryArgs( '/feed-block/v1/detect', { url } ),
			} );
			if ( format && detectedURL.current === url ) {
				setAttributes( { feedFormat: format } );
			}
			nextMessage = getDetectedMessage( type );
		} catch ( error ) {
			nextMessage = { status: 'error', text: error.message };
		}

		if ( detectedURL.current === url ) {
			setMessage( nextMessage );
			setIsDetecting( false );
		}
	};

	const onSubmitFeedURL = ( event ) => {
		event.preventDefault();

		if ( feedURL ) {
			setAttributes( { feedURL: prependHTTP( feedURL ) } );
			setIsEditing( false );
		}
	};

	if ( isEditing ) {
		return (
			<div { ...blockProps }>
				<Placeholder icon={ icon } label="Feed Loop">
					<form
						onSubmit={ onSubmitFeedURL }
						className="wp-block-feed-block-feed__placeholder-form"
					>
						<div className="wp-block-feed-block-feed__placeholder-url">
							<TextControl
								__next40pxDefaultSize
								__nextHasNoMarginBottom
								className="wp-block-feed-block-feed__placeholder-input"
								label={ __( 'Feed URL', 'feed-block' ) }
								value={ feedURL }
								onChange={ onChangeURL }
								placeholder={ __(
									'https://example.com/feed',
									'feed-block'
								) }
							/>
							<Button
								__next40pxDefaultSize
								variant="secondary"
								onClick={ onDetect }
								isBusy={ isDetecting }
								disabled={ ! feedURL || isDetecting }
								accessibleWhenDisabled
							>
								{ __( 'Detect', 'feed-block' ) }
							</Button>
						</div>
						{ message && (
							<p
								className={ `wp-block-feed-block-feed__placeholder-message is-${ message.status }` }
								role="status"
							>
								<Icon
									icon={ STATUS_ICONS[ message.status ] }
									size={ 20 }
								/>
								{ message.text }
							</p>
						) }
						<RadioControl
							label={ __( 'Feed format', 'feed-block' ) }
							selected={ feedFormat }
							options={ [
								{
									label: __( 'RSS/Atom', 'feed-block' ),
									value: 'xml',
								},
								{
									label: __( 'JSON Feed', 'feed-block' ),
									value: 'json',
								},
							] }
							onChange={ ( value ) =>
								setAttributes( { feedFormat: value } )
							}
						/>
						<Button
							__next40pxDefaultSize
							variant="primary"
							type="submit"
						>
							{ __( 'Use URL', 'feed-block' ) }
						</Button>
					</form>
				</Placeholder>
			</div>
		);
	}

	return <FeedContent { ...props } setIsEditing={ setIsEditing } />;
}
