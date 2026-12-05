/**
 * Block: feed, edit.feed-content.
 */

import { useSelect } from '@wordpress/data';
import {
	BlockControls,
	InspectorControls,
	useSettings,
	useBlockProps,
	useInnerBlocksProps,
	store as blockEditorStore,
} from '@wordpress/block-editor';
import {
	Notice,
	PanelBody,
	RangeControl,
	TextControl,
	ToggleControl,
	ToolbarGroup,
	SelectControl,
} from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import { grid, list, pencil } from '@wordpress/icons';

const TEMPLATE = [
	[ 'feed-block/feed-item-template' ],
	[ 'feed-block/feed-no-results' ],
];
const DEFAULT_MIN_ITEMS = 1;
const DEFAULT_MAX_ITEMS = 20;

export default function FeedContent( {
	attributes,
	setAttributes,
	setIsEditing,
} ) {
	const {
		itemsToShow,
		displayLayout,
		tagName: Tag = 'div',
		layout = {},
		itemLinkRel,
		itemLinkTarget,
	} = attributes;

	const { themeSupportsLayout } = useSelect( ( select ) => {
		const { getSettings } = select( blockEditorStore );
		return { themeSupportsLayout: getSettings()?.supportsLayout };
	}, [] );
	const [ layoutSetting ] = useSettings( 'layout' );
	const defaultLayout = layoutSetting || {};
	const usedLayout = ! layout?.type
		? { ...defaultLayout, ...layout, type: 'default' }
		: { ...defaultLayout, ...layout };
	const blockProps = useBlockProps();
	const innerBlocksProps = useInnerBlocksProps( blockProps, {
		template: TEMPLATE,
		__experimentalLayout: themeSupportsLayout ? usedLayout : undefined,
	} );

	const showColumnsControl = displayLayout?.type === 'flex';

	const updateDisplayLayout = ( newDisplayLayout ) => {
		setAttributes( {
			displayLayout: { ...displayLayout, ...newDisplayLayout },
		} );
	};

	const toolbarControls = [
		{
			icon: pencil,
			title: __( 'Edit Feed URL', 'feed-block' ),
			onClick: () => setIsEditing( true ),
		},
		{
			icon: list,
			title: __( 'List view', 'feed-block' ),
			onClick: () => updateDisplayLayout( { type: 'list' } ),
			isActive: displayLayout?.type === 'list',
		},
		{
			icon: grid,
			title: __( 'Grid view', 'feed-block' ),
			onClick: () =>
				updateDisplayLayout( {
					type: 'flex',
					columns: displayLayout?.columns || 3,
				} ),
			isActive: displayLayout?.type === 'flex',
		},
	];

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Feed Loop Settings', 'feed-block' ) }>
					<RangeControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __( 'Number of items', 'feed-block' ) }
						value={ itemsToShow }
						onChange={ ( value ) =>
							setAttributes( { itemsToShow: value } )
						}
						min={ DEFAULT_MIN_ITEMS }
						max={ DEFAULT_MAX_ITEMS }
						required
					/>
					{ showColumnsControl && (
						<>
							<RangeControl
								__next40pxDefaultSize
								__nextHasNoMarginBottom
								label={ __( 'Columns', 'feed-block' ) }
								value={ displayLayout.columns }
								onChange={ ( value ) =>
									updateDisplayLayout( { columns: value } )
								}
								min={ 2 }
								max={ Math.max( 6, displayLayout.columns ) }
							/>
							{ displayLayout.columns > 6 && (
								<Notice
									status="warning"
									isDismissible={ false }
								>
									{ __(
										'This column count exceeds the recommended amount and may cause visual breakage.',
										'feed-block'
									) }
								</Notice>
							) }
						</>
					) }
				</PanelBody>
				<PanelBody title={ __( 'Link Settings', 'feed-block' ) }>
					<p className="description">
						These link settings apply to any feed-specific link
						elements within the Feed Loop.
					</p>
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __( 'Open in new tab', 'feed-block' ) }
						checked={ itemLinkTarget === '_blank' }
						onChange={ ( nextIsNewTab ) => {
							setAttributes( {
								itemLinkTarget: nextIsNewTab
									? '_blank'
									: '_self',
							} );
						} }
					/>
					<TextControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __( 'Link rel', 'feed-block' ) }
						value={ itemLinkRel }
						onChange={ ( nextRel ) => {
							setAttributes( { itemLinkRel: nextRel } );
						} }
					/>
				</PanelBody>
			</InspectorControls>
			<InspectorControls group="advanced">
				<SelectControl
					__next40pxDefaultSize
					__nextHasNoMarginBottom
					label={ __( 'HTML element', 'feed-block' ) }
					options={ [
						{
							label: __( 'Default (<div>)', 'feed-block' ),
							value: 'div',
						},
						{ label: '<main>', value: 'main' },
						{ label: '<section>', value: 'section' },
						{ label: '<aside>', value: 'aside' },
					] }
					value={ Tag }
					onChange={ ( value ) =>
						setAttributes( { tagName: value } )
					}
				/>
			</InspectorControls>
			<BlockControls>
				<ToolbarGroup controls={ toolbarControls } />
			</BlockControls>
			<Tag { ...innerBlocksProps } />
		</>
	);
}
