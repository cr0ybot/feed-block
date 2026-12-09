/**
 * Binding fields for JSON Feed extensions, the feed and item keys that start
 * with an underscore. Mirrors the extension functions in includes/bindings.php.
 */

import { applyFilters } from '@wordpress/hooks';
import { __, sprintf } from '@wordpress/i18n';

// Underscore keys the plugin adds to feed items, which aren't extensions.
const RESERVED_KEYS = [ '_xml_elements', '_content_html_noimg' ];

// Limits on discovered fields, so large extensions don't flood the field list.
const MAX_DEPTH = 4;
const MAX_FIELDS = 50;

const isScalar = ( value ) =>
	[ 'string', 'number', 'boolean' ].includes( typeof value );

const hasKey = ( value, key ) =>
	value !== null &&
	typeof value === 'object' &&
	Object.prototype.hasOwnProperty.call( value, key );

const isSamePath = ( a = [], b = [] ) =>
	a.length === b.length &&
	a.every( ( key, index ) => String( key ) === String( b[ index ] ) );

/**
 * Checks whether a key is a JSON Feed extension.
 *
 * @param {unknown} key Feed or feed item key.
 *
 * @return {boolean} Whether the key is an extension.
 */
export const isExtensionKey = ( key ) =>
	typeof key === 'string' &&
	key.startsWith( '_' ) &&
	! RESERVED_KEYS.includes( key );

/**
 * Gets the fields registered with the feed_block_extension_fields PHP filter.
 *
 * @param {string} source 'item' or 'feed'.
 *
 * @return {Object[]} Registered fields.
 */
function getRegisteredFields( source ) {
	return ( window.feedBlock?.extensionFields ?? [] ).filter(
		( field ) => field.source === source
	);
}

/**
 * Converts an extension value to a binding value.
 *
 * @param {unknown} value Extension value.
 *
 * @return {string|null} Scalars as strings, lists of scalars separated by
 *                        commas, or null for anything else.
 */
export function getExtensionString( value ) {
	if ( value === null || value === undefined ) {
		return '';
	}
	if ( typeof value === 'boolean' ) {
		return value ? 'true' : 'false';
	}
	if ( isScalar( value ) ) {
		return String( value );
	}
	if (
		! Array.isArray( value ) ||
		! value.every( ( entry ) => entry === null || isScalar( entry ) )
	) {
		return null;
	}
	return value.map( getExtensionString ).filter( Boolean ).join( ', ' );
}

/**
 * Gets the value of an extension field, formatted by the
 * feedBlock.extensionFieldValue filter.
 *
 * @param {Object} data   Feed or feed item data.
 * @param {Object} args   Binding arguments, with the extension key as `field`
 *                        and an optional `path` of nested keys.
 * @param {string} source 'item' or 'feed'.
 *
 * @return {string|null} Field value, or null if it can't be shown as text.
 */
export function getExtensionValue( data, args, source ) {
	const path = Array.isArray( args.path ) ? args.path : [];
	const value = path.reduce(
		( parent, key ) => ( hasKey( parent, key ) ? parent[ key ] : null ),
		hasKey( data, args.field ) ? data[ args.field ] : null
	);

	return applyFilters(
		'feedBlock.extensionFieldValue',
		getExtensionString( value ),
		value,
		data,
		args,
		source
	);
}

/**
 * Gets the label of an extension field.
 *
 * @param {Object} args   Binding arguments.
 * @param {string} source 'item' or 'feed'.
 *
 * @return {string} Registered label, or one made from the keys.
 */
export function getExtensionLabel( args, source ) {
	const path = Array.isArray( args.path ) ? args.path : [];
	const registered = getRegisteredFields( source ).find(
		( field ) =>
			field.field === args.field && isSamePath( field.path, path )
	);

	return (
		registered?.label ??
		sprintf(
			/* translators: %s: Extension key and nested keys. */
			__( 'Extension: %s', 'feed-block' ),
			[ args.field, ...path ].join( ' › ' )
		)
	);
}

/**
 * Lists the extension fields of feed or feed item data: values that can be
 * shown as text, and registered fields of extensions that are present.
 *
 * @param {?Object} data   Feed or feed item data.
 * @param {string}  source 'item' or 'feed'.
 *
 * @return {Object[]} Fields for getFieldsList.
 */
export function getExtensionFields( data, source ) {
	if ( ! data ) {
		return [];
	}

	return Object.keys( data )
		.filter( isExtensionKey )
		.flatMap( ( field ) => {
			const paths = [];
			const walk = ( value, path ) => {
				if ( paths.length >= MAX_FIELDS || value === null ) {
					return;
				}
				if ( getExtensionString( value ) !== null ) {
					if ( ! Array.isArray( value ) || value.length ) {
						paths.push( path );
					}
					return;
				}
				if ( path.length >= MAX_DEPTH ) {
					return;
				}
				// Only the first entry of a list of objects is listed.
				if ( Array.isArray( value ) ) {
					walk( value[ 0 ], [ ...path, 0 ] );
					return;
				}
				Object.entries( value ).forEach( ( [ key, child ] ) =>
					walk( child, [ ...path, key ] )
				);
			};
			walk( data[ field ], [] );

			const registered = getRegisteredFields( source )
				.filter( ( entry ) => entry.field === field )
				.map( ( entry ) => entry.path ?? [] );
			const unlisted = registered.filter(
				( path ) =>
					! paths.some( ( found ) => isSamePath( found, path ) )
			);

			return [ ...paths, ...unlisted ].map( ( path ) => {
				const args = path.length ? { field, path } : { field };
				return {
					label: getExtensionLabel( args, source ),
					type: 'string',
					args,
				};
			} );
		} );
}
