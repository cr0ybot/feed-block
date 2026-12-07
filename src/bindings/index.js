/**
 * Block bindings source for showing feed and feed item data in core blocks.
 */

import { registerBlockBindingsSource } from '@wordpress/blocks';
import { __, sprintf } from '@wordpress/i18n';

import { STORE_NAME } from '../store';
import { getPlainText } from '../utils/get-plain-text';

const FEED_FIELDS = [
	{ field: 'feed_title', label: __( 'Feed title', 'feed-block' ) },
	{
		field: 'feed_description',
		label: __( 'Feed description', 'feed-block' ),
	},
	{ field: 'feed_link', label: __( 'Feed website URL', 'feed-block' ) },
	{ field: 'feed_icon', label: __( 'Feed image URL', 'feed-block' ) },
];

const FIELDS = [
	{ field: 'title', label: __( 'Title', 'feed-block' ) },
	{ field: 'summary', label: __( 'Summary', 'feed-block' ) },
	{ field: 'content', label: __( 'Content (plain text)', 'feed-block' ) },
	{ field: 'url', label: __( 'Link URL', 'feed-block' ) },
	{ field: 'image', label: __( 'Image URL', 'feed-block' ) },
	{ field: 'author', label: __( 'Author', 'feed-block' ) },
	{ field: 'date_published', label: __( 'Published date', 'feed-block' ) },
	{ field: 'date_modified', label: __( 'Modified date', 'feed-block' ) },
	{ field: 'link_rel', label: __( 'Link rel', 'feed-block' ) },
	{ field: 'link_target', label: __( 'Link target', 'feed-block' ) },
];

/**
 * Gets a feed-level field value, mirroring FeedBlock\Bindings\get_feed_field().
 *
 * @param {string}  field Field name without the `feed_` prefix.
 * @param {?Object} feed  Feed JSON.
 *
 * @return {string|null} Field value, or null if the feed isn't loaded or the
 *                        field is unknown.
 */
function getFeedField( field, feed ) {
	if ( ! feed ) {
		return null;
	}

	switch ( field ) {
		case 'title':
		case 'description':
			return getPlainText( feed[ field ] );
		case 'link':
			return String( feed.home_page_url ?? '' );
		case 'icon':
			return String( feed.icon ?? '' );
	}

	return null;
}

/**
 * Gets a field value, mirroring FeedBlock\Bindings\get_field().
 *
 * @param {Object}  args    Binding arguments.
 * @param {Object}  context Block context.
 * @param {?Object} feed    Feed JSON, for feed-level fields.
 *
 * @return {string|null} Field value, or null if the item or field is missing.
 */
export function getField( args, context, feed = null ) {
	if ( args?.field?.startsWith( 'feed_' ) ) {
		return getFeedField( args.field.slice( 5 ), feed );
	}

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
			return String( item[ args.field ] ?? '' );
		case 'content':
			return String( item.content_text ?? '' );
		case 'author':
			return String( item.authors?.[ 0 ]?.name ?? '' );
		case 'link_rel':
			return String( context[ 'feed-block/itemLinkRel' ] ?? '' );
		case 'link_target':
			return String( context[ 'feed-block/itemLinkTarget' ] ?? '' );
		case 'custom': {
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

	return null;
}

/**
 * Gets the label for a binding, shown when there is no feed item to preview.
 *
 * @param {Object} args Binding arguments.
 *
 * @return {string} Label.
 */
function getLabel( args ) {
	if ( args?.field === 'custom' ) {
		if ( args.tag && args.attribute ) {
			return `${ args.tag } › ${ args.attribute }`;
		}
		return args.tag || __( 'Custom tag', 'feed-block' );
	}
	return (
		[ ...FIELDS, ...FEED_FIELDS ].find(
			( { field } ) => field === args?.field
		)?.label || __( 'Feed Item', 'feed-block' )
	);
}

const source = {
	name: 'feed-block/item',
	label: __( 'Feed Item', 'feed-block' ),
	usesContext: [
		'feed-block/feedURL',
		'feed-block/item',
		'feed-block/itemLinkRel',
		'feed-block/itemLinkTarget',
	],
	getValues( { select, context, bindings } ) {
		const feedURL = context?.[ 'feed-block/feedURL' ];
		const feed = feedURL ? select( STORE_NAME ).getFeed( feedURL ) : null;
		const values = {};
		for ( const [ attributeName, { args } ] of Object.entries(
			bindings
		) ) {
			values[ attributeName ] =
				getField( args, context, feed ) ?? `<${ getLabel( args ) }>`;
		}
		return values;
	},
};

// The field list format changed in WordPress 6.9, so older versions can only
// bind through the code editor.
if ( window.feedBlock?.hasBindingsFieldsList ) {
	source.getFieldsList = ( { context } ) => {
		const toField = ( { field, label } ) => ( {
			label,
			type: 'string',
			args: { field },
		} );

		// Feed fields are available anywhere in a Feed Loop, item fields only in
		// the Feed Item Template.
		const fields = context?.[ 'feed-block/feedURL' ]
			? FEED_FIELDS.map( toField )
			: [];

		const item = context?.[ 'feed-block/item' ];
		if ( ! item ) {
			return fields;
		}

		const custom = Object.entries( item._xml_elements ?? {} ).flatMap(
			( [ namespace, tags ] ) =>
				Object.entries( tags ).flatMap( ( [ tag, element ] ) => [
					{
						label: sprintf(
							/* translators: %s: Custom feed tag name. */
							__( 'Custom tag: %s', 'feed-block' ),
							tag
						),
						type: 'string',
						args: { field: 'custom', namespace, tag },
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
								field: 'custom',
								namespace,
								tag,
								attribute,
							},
						} )
					),
				] )
		);

		return [ ...FIELDS.map( toField ), ...custom, ...fields ];
	};
}

if ( registerBlockBindingsSource ) {
	registerBlockBindingsSource( source );
}
