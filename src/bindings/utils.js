/**
 * Block bindings helpers.
 */

import { hasBlockSupport } from '@wordpress/blocks';

/**
 * Gets block bindings to fields of one source.
 *
 * @param {Object} bindings Binding arguments keyed by attribute name.
 * @param {string} source   Block bindings source name.
 *
 * @return {Object} Bindings keyed by attribute name.
 */
export function getBindings( bindings, source = 'feed-block/item' ) {
	return Object.fromEntries(
		Object.entries( bindings ).map( ( [ attribute, args ] ) => [
			attribute,
			{ source, args },
		] )
	);
}

/**
 * Gets block metadata binding attributes to fields of one source.
 *
 * @param {Object} bindings Binding arguments keyed by attribute name.
 * @param {string} source   Block bindings source name.
 *
 * @return {Object} Block attributes with the bindings metadata.
 */
export function getBindingAttributes( bindings, source = 'feed-block/item' ) {
	return { metadata: { bindings: getBindings( bindings, source ) } };
}

/**
 * Gets binding arguments for a field, or the block's custom tag if it has one.
 *
 * @param {string}   field     Default field name.
 * @param {string[]} customTag The block's customTag attribute, with an
 *                             optional attribute name after the tag.
 *
 * @return {Object} Binding arguments.
 */
export function getFieldArgs( field, customTag ) {
	if ( Array.isArray( customTag ) && customTag.length >= 2 ) {
		const [ namespace, tag, attribute ] = customTag;
		return attribute
			? { field: '_xml_elements', namespace, tag, attribute }
			: { field: '_xml_elements', namespace, tag };
	}
	return { field };
}

/**
 * Gets text alignment attributes for a core block. Text alignment moved from
 * block attributes to a block support in WordPress 7.0.
 *
 * @param {string} blockName Core block name.
 * @param {string} textAlign Text alignment.
 *
 * @return {Object} Block attributes.
 */
export function getTextAlignAttributes( blockName, textAlign ) {
	if ( ! textAlign ) {
		return {};
	}
	if ( hasBlockSupport( blockName, 'typography.textAlign' ) ) {
		return { style: { typography: { textAlign } } };
	}
	return blockName === 'core/paragraph'
		? { align: textAlign }
		: { textAlign };
}
