/**
 * Block: feed, edit.
 */

import apiFetch from '@wordpress/api-fetch';
import { __, sprintf } from '@wordpress/i18n';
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

const TYPE_LABELS = {
	rss: __( 'RSS', 'feed-block' ),
	atom: __( 'Atom', 'feed-block' ),
	json: __( 'JSON Feed', 'feed-block' ),
};

/**
 * Gets the message shown for a detected feed type.
 *
 * @param {?string} type     Detected type: rss, atom, json, html, or null.
 * @param {boolean} hasFeeds Whether a web page links to feeds.
 *
 * @return {{status: string, text: string}} Message and its status: success,
 *                                          warning, or error.
 */
function getDetectedMessage( type, hasFeeds = false ) {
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
			if ( hasFeeds ) {
				return {
					status: 'success',
					text: __(
						'This looks like a web page that links to these feeds:',
						'feed-block'
					),
				};
			}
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
			const {
				type,
				format,
				feeds = [],
			} = await apiFetch( {
				path: addQueryArgs( '/feed-block/v1/detect', { url } ),
			} );
			if ( format && detectedURL.current === url ) {
				setAttributes( { feedFormat: format } );
			}
			nextMessage = {
				...getDetectedMessage( type, feeds.length > 0 ),
				feeds,
			};
		} catch ( error ) {
			nextMessage = { status: 'error', text: error.message };
		}

		if ( detectedURL.current === url ) {
			setMessage( nextMessage );
			setIsDetecting( false );
		}
	};

	const onSelectFeed = ( feed ) => {
		setAttributes( { feedURL: feed.url, feedFormat: feed.format } );
		setMessage( getDetectedMessage( feed.type ) );
		detectedURL.current = '';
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
						{ message?.feeds?.length > 0 && (
							<ul className="wp-block-feed-block-feed__placeholder-feeds">
								{ message.feeds.map( ( feed ) => (
									<li key={ feed.url }>
										<Button
											size="compact"
											variant="secondary"
											onClick={ () =>
												onSelectFeed( feed )
											}
										>
											{ sprintf(
												/* translators: 1: Feed title or URL, 2: Feed type, such as RSS. */
												__(
													'%1$s (%2$s)',
													'feed-block'
												),
												feed.title || feed.url,
												TYPE_LABELS[ feed.type ]
											) }
										</Button>
									</li>
								) ) }
							</ul>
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
