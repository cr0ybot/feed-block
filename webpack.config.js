/**
 * Custom webpack config for multiple blocks.
 */

const { createHash } = require( 'crypto' );
const { basename, dirname, parse } = require( 'path' );

const defaultConfig = require( '@wordpress/scripts/config/webpack.config' );

/**
 * Sets each built block.json version to a hash of the block's built scripts and
 * styles, unless the block sets its own version.
 *
 * WordPress versions block stylesheets with the block.json version, so without
 * one, CSS changes wouldn't bust the browser cache.
 */
class BlockVersionPlugin {
	apply( compiler ) {
		const { Compilation, sources } = compiler.webpack;

		compiler.hooks.thisCompilation.tap(
			'BlockVersionPlugin',
			( compilation ) => {
				compilation.hooks.processAssets.tap(
					{
						name: 'BlockVersionPlugin',
						// After block.json is copied and assets are minified.
						stage: Compilation.PROCESS_ASSETS_STAGE_ANALYSE,
					},
					( assets ) => {
						for ( const name of Object.keys( assets ) ) {
							if ( basename( name ) !== 'block.json' ) {
								continue;
							}

							const blockJson = JSON.parse(
								assets[ name ].source().toString()
							);
							if ( blockJson.version ) {
								continue;
							}

							const dir = `${ dirname( name ) }/`;
							const hash = createHash( 'md5' );
							Object.keys( assets )
								.filter(
									( asset ) =>
										asset.startsWith( dir ) &&
										/\.(js|css)$/.test( asset )
								)
								.sort()
								.forEach( ( asset ) => {
									hash.update( asset );
									hash.update( assets[ asset ].source() );
								} );

							// Insert the version after the name, where it usually goes.
							const version = hash.digest( 'hex' ).slice( 0, 20 );
							const versioned = Object.fromEntries(
								Object.entries( blockJson ).flatMap(
									( entry ) =>
										entry[ 0 ] === 'name'
											? [ entry, [ 'version', version ] ]
											: [ entry ]
								)
							);
							compilation.updateAsset(
								name,
								new sources.RawSource(
									JSON.stringify( versioned, null, 2 )
								)
							);
						}
					}
				);
			}
		);
	}
}

module.exports = {
	...defaultConfig,
	optimization: {
		...( defaultConfig?.optimization || {} ),
		splitChunks: {
			...( defaultConfig?.optimization?.splitChunks || {} ),
			cacheGroups: {
				...( defaultConfig?.optimization?.splitChunks?.cacheGroups ||
					{} ),
				// Output individual CSS files with original filename.
				style: {
					type: 'css/mini-extract',
					test: /\.(sc|sa|c)ss$/,
					chunks: 'all',
					enforce: true,
					name( module, chunks ) {
						const chunkName = dirname( chunks[ 0 ].name );
						const fileName = parse( module._identifier ).name;
						return `${ dirname( chunkName ) }/${ basename(
							chunkName
						) }/${ fileName }`;
					},
				},
				default: false,
			},
		},
	},
	plugins: [ ...defaultConfig.plugins, new BlockVersionPlugin() ],
};
