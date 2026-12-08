/**
 * Block bindings sources for showing feed and feed item data in core blocks.
 * Field names follow the JSON Feed keys of the feed data.
 */

import { registerBlockBindingsSource } from '@wordpress/blocks';
import { __, sprintf } from '@wordpress/i18n';

import { STORE_NAME } from '../store';
import { getPlainText } from '../utils/get-plain-text';
import {
	getExtensionFields,
	getExtensionLabel,
	getExtensionValue,
	isExtensionKey,
} from './extensions';

const ITEM_FIELDS = [
	{ field: 'title', label: __( 'Title', 'feed-block' ) },
	{ field: 'summary', label: __( 'Summary', 'feed-block' ) },
	{
		field: 'content_text',
		label: __( 'Content (plain text)', 'feed-block' ),
	},
	{ field: 'url', label: __( 'Link URL', 'feed-block' ) },
	{ field: 'image', label: __( 'Image URL', 'feed-block' ) },
	{ field: 'author', label: __( 'Author', 'feed-block' ) },
	{ field: 'authors', label: __( 'Authors', 'feed-block' ) },
	{ field: 'date_published', label: __( 'Published date', 'feed-block' ) },
	{ field: 'date_modified', label: __( 'Modified date', 'feed-block' ) },
];

const FEED_FIELDS = [
	{ field: 'title', label: __( 'Title', 'feed-block' ) },
	{ field: 'description', label: __( 'Description', 'feed-block' ) },
	{ field: 'home_page_url', label: __( 'Website URL', 'feed-block' ) },
	{ field: 'feed_url', label: __( 'Feed URL', 'feed-block' ) },
	{ field: 'icon', label: __( 'Image URL', 'feed-block' ) },
	{ field: 'author', label: __( 'Author', 'feed-block' ) },
	{ field: 'authors', label: __( 'Authors', 'feed-block' ) },
];

const SETTINGS_FIELDS = [
	{ field: 'itemLinkRel', label: __( 'Item link rel', 'feed-block' ) },
	{ field: 'itemLinkTarget', label: __( 'Item link target', 'feed-block' ) },
];

/**
 * Gets author names, mirroring FeedBlock\Bindings\get_author_names().
 *
 * @param {Object}  data  Feed or feed item data.
 * @param {boolean} first Whether to get only the first author, preferring the
 *                        JSON Feed 1.0 `author` object if there is one.
 *
 * @return {string} Author names separated by commas.
 */
function getAuthorNames( data, first = false ) {
	if ( first && data.author?.name ) {
		return String( data.author.name );
	}
	const names = ( data.authors ?? [] )
		.map( ( author ) => author?.name )
		.filter( Boolean );
	return first ? String( names[ 0 ] ?? '' ) : names.join( ', ' );
}

/**
 * Gets a feed item field value, mirroring FeedBlock\Bindings\get_item_field().
 *
 * @param {Object} args    Binding arguments.
 * @param {Object} context Block context.
 *
 * @return {string|null} Field value, or null if the item or field is missing.
 */
export function getItemField( args, context ) {
	const item = context?.[ 'feed-block/item' ];
	if ( ! item ) {
		return null;
	}

	switch ( args?.field ) {
		case 'title':
		case 'summary':
		case 'url':
		case 'image':
		case 'date_published':
		case 'date_modified':
		case 'content_text':
			return String( item[ args.field ] ?? '' );
		case 'author':
			return getAuthorNames( item, true );
		case 'authors':
			return getAuthorNames( item );
		case '_xml_elements': {
			if ( ! args.namespace || ! args.tag ) {
				return null;
			}
			const element =
				item._xml_elements?.[ args.namespace ]?.[ args.tag ];
			if ( args.attribute ) {
				return String( element?.attributes?.[ args.attribute ] ?? '' );
			}
			return getPlainText( element?.content );
		}
	}

	return isExtensionKey( args?.field )
		? getExtensionValue( item, args, 'item' )
		: null;
}

/**
 * Gets a feed field value, mirroring FeedBlock\Bindings\get_feed_field().
 *
 * @param {Object}  args Binding arguments.
 * @param {?Object} feed Feed data.
 *
 * @return {string|null} Field value, or null if the feed isn't loaded or the
 *                        field is unknown.
 */
export function getFeedField( args, feed ) {
	if ( ! feed ) {
		return null;
	}

	switch ( args?.field ) {
		case 'title':
		case 'description':
			return getPlainText( feed[ args.field ] );
		case 'home_page_url':
		case 'feed_url':
		case 'icon':
			return String( feed[ args.field ] ?? '' );
		case 'author':
			return getAuthorNames( feed, true );
		case 'authors':
			return getAuthorNames( feed );
	}

	return isExtensionKey( args?.field )
		? getExtensionValue( feed, args, 'feed' )
		: null;
}

/**
 * Gets a Feed Loop setting, mirroring FeedBlock\Bindings\get_settings_field().
 *
 * @param {Object} args    Binding arguments.
 * @param {Object} context Block context.
 *
 * @return {string|null} Setting value, or null outside of a Feed Loop or for an
 *                        unknown field.
 */
export function getSettingsField( args, context ) {
	if ( ! SETTINGS_FIELDS.some( ( { field } ) => field === args?.field ) ) {
		return null;
	}
	const value = context?.[ `feed-block/${ args.field }` ];
	return value === undefined || value === null ? null : String( value );
}

/**
 * Gets the label for a binding, shown when there is no data to preview.
 *
 * @param {Object[]} fields Fields of the binding's source.
 * @param {Object}   args   Binding arguments.
 * @param {string}   source Extension source, 'item' or 'feed'.
 *
 * @return {string} Label.
 */
function getLabel( fields, args, source ) {
	if ( source && isExtensionKey( args?.field ) ) {
		return getExtensionLabel( args, source );
	}
	if ( args?.field === '_xml_elements' ) {
		if ( args.tag && args.attribute ) {
			return `${ args.tag } › ${ args.attribute }`;
		}
		return args.tag || __( 'Custom tag', 'feed-block' );
	}
	return (
		fields.find( ( { field } ) => field === args?.field )?.label ||
		__( 'Feed', 'feed-block' )
	);
}

/**
 * Gets values for a source's bindings, using labels as placeholders.
 *
 * @param {Object}                    bindings Bindings keyed by attribute.
 * @param {Object[]}                  fields   Fields of the source.
 * @param {(args: Object) => ?string} getValue Gets a binding's value.
 * @param {string}                    [source] Extension source, 'item' or
 *                                             'feed'.
 *
 * @return {Object} Values keyed by attribute name.
 */
function getValues( bindings, fields, getValue, source ) {
	return Object.fromEntries(
		Object.entries( bindings ).map( ( [ attributeName, { args } ] ) => [
			attributeName,
			getValue( args ) ?? `<${ getLabel( fields, args, source ) }>`,
		] )
	);
}

const toField = ( { field, label } ) => ( {
	label,
	type: 'string',
	args: { field },
} );

const itemSource = {
	name: 'feed-block/item',
	label: __( 'Feed Item', 'feed-block' ),
	usesContext: [ 'feed-block/item' ],
	getValues: ( { context, bindings } ) =>
		getValues(
			bindings,
			ITEM_FIELDS,
			( args ) => getItemField( args, context ),
			'item'
		),
};

const feedSource = {
	name: 'feed-block/feed',
	label: __( 'Feed', 'feed-block' ),
	usesContext: [ 'feed-block/feedURL', 'feed-block/feedFormat' ],
	getValues: ( { select, context, bindings } ) => {
		const feedURL = context?.[ 'feed-block/feedURL' ];
		const feed = feedURL
			? select( STORE_NAME ).getFeed(
					feedURL,
					context[ 'feed-block/feedFormat' ] ?? 'xml'
				)
			: null;
		return getValues(
			bindings,
			FEED_FIELDS,
			( args ) => getFeedField( args, feed ),
			'feed'
		);
	},
};

const settingsSource = {
	name: 'feed-block/settings',
	label: __( 'Feed Loop Settings', 'feed-block' ),
	usesContext: [ 'feed-block/itemLinkRel', 'feed-block/itemLinkTarget' ],
	getValues: ( { context, bindings } ) =>
		getValues( bindings, SETTINGS_FIELDS, ( args ) =>
			getSettingsField( args, context )
		),
};

// The field list format changed in WordPress 6.9, so older versions can only
// bind through the code editor.
if ( window.feedBlock?.hasBindingsFieldsList ) {
	itemSource.getFieldsList = ( { context } ) => {
		const item = context?.[ 'feed-block/item' ];
		if ( ! item ) {
			return [];
		}

		const elements = Object.entries( item._xml_elements ?? {} ).flatMap(
			( [ namespace, tags ] ) =>
				Object.entries( tags ).flatMap( ( [ tag, element ] ) => [
					{
						label: sprintf(
							/* translators: %s: Custom feed tag name. */
							__( 'Custom tag: %s', 'feed-block' ),
							tag
						),
						type: 'string',
						args: { field: '_xml_elements', namespace, tag },
					},
					...Object.keys( element.attributes ?? {} ).map(
						( attribute ) => ( {
							label: sprintf(
								/* translators: 1: Custom feed tag name, 2: Attribute name. */
								__( 'Custom tag: %1$s › %2$s', 'feed-block' ),
								tag,
								attribute
							),
							type: 'string',
							args: {
								field: '_xml_elements',
								namespace,
								tag,
								attribute,
							},
						} )
					),
				] )
		);

		return [
			...ITEM_FIELDS.map( toField ),
			...elements,
			...getExtensionFields( item, 'item' ),
		];
	};

	feedSource.getFieldsList = ( { select, context } ) => {
		const feedURL = context?.[ 'feed-block/feedURL' ];
		if ( ! feedURL ) {
			return [];
		}
		return [
			...FEED_FIELDS.map( toField ),
			...getExtensionFields(
				select( STORE_NAME ).getFeed(
					feedURL,
					context[ 'feed-block/feedFormat' ] ?? 'xml'
				),
				'feed'
			),
		];
	};

	settingsSource.getFieldsList = ( { context } ) =>
		context?.[ 'feed-block/itemLinkRel' ] !== undefined
			? SETTINGS_FIELDS.map( toField )
			: [];
}

if ( registerBlockBindingsSource ) {
	registerBlockBindingsSource( itemSource );
	registerBlockBindingsSource( feedSource );
	registerBlockBindingsSource( settingsSource );
}
