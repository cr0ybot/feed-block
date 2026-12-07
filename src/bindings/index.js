/**
 * Block bindings source for showing feed item data in core blocks.
 */

import { registerBlockBindingsSource } from '@wordpress/blocks';
import { __, sprintf } from '@wordpress/i18n';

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
 * Strips tags and decodes entities, like get_plain_text() in PHP.
 *
 * @param {string} html HTML string.
 *
 * @return {string} Plain text.
 */
function getPlainText( html ) {
	const doc = new window.DOMParser().parseFromString(
		String( html ?? '' ),
		'text/html'
	);
	return doc.body.textContent.trim();
}

/**
 * Gets a feed item field value, mirroring FeedBlock\Bindings\get_field().
 *
 * @param {Object} args    Binding arguments.
 * @param {Object} context Block context.
 *
 * @return {string|null} Field value, or null if the item or field is missing.
 */
export function getField( args, context ) {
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
		case 'custom':
			if ( ! args.namespace || ! args.tag ) {
				return null;
			}
			return getPlainText(
				item.custom?.[ args.namespace ]?.[ args.tag ]
			);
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
		return args.tag || __( 'Custom tag', 'feed-block' );
	}
	return (
		FIELDS.find( ( { field } ) => field === args?.field )?.label ||
		__( 'Feed Item', 'feed-block' )
	);
}

const source = {
	name: 'feed-block/item',
	label: __( 'Feed Item', 'feed-block' ),
	usesContext: [
		'feed-block/item',
		'feed-block/itemLinkRel',
		'feed-block/itemLinkTarget',
	],
	getValues( { context, bindings } ) {
		const values = {};
		for ( const [ attributeName, { args } ] of Object.entries(
			bindings
		) ) {
			values[ attributeName ] =
				getField( args, context ) ?? `<${ getLabel( args ) }>`;
		}
		return values;
	},
};

// The field list format changed in WordPress 6.9, so older versions can only
// bind through the code editor.
if ( window.feedBlock?.hasBindingsFieldsList ) {
	source.getFieldsList = ( { context } ) => {
		const item = context?.[ 'feed-block/item' ];
		if ( ! item ) {
			return [];
		}

		const custom = Object.entries( item.custom ?? {} ).flatMap(
			( [ namespace, tags ] ) =>
				Object.keys( tags ).map( ( tag ) => ( {
					/* translators: %s: Custom feed tag name. */
					label: sprintf( __( 'Custom tag: %s', 'feed-block' ), tag ),
					type: 'string',
					args: { field: 'custom', namespace, tag },
				} ) )
		);

		return [
			...FIELDS.map( ( { field, label } ) => ( {
				label,
				type: 'string',
				args: { field },
			} ) ),
			...custom,
		];
	};
}

if ( registerBlockBindingsSource ) {
	registerBlockBindingsSource( source );
}
