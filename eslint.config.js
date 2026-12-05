const path = require( 'node:path' );
const { includeIgnoreFile } = require( '@eslint/config-helpers' );
const wordpress = require( '@wordpress/eslint-plugin' );
const { defineConfig } = require( 'eslint/config' );

/**
 * WordPress packages provided as script externals at runtime, so they aren't installed in node_modules.
 * Exclude any `@wordpress` packages that are installed as real dependencies.
 */
const wordpressExternals = '^@wordpress/(?!icons)';

module.exports = defineConfig( [
	...wordpress.configs.recommended,
	includeIgnoreFile( path.resolve( __dirname, '.gitignore' ), {
		gitignoreResolution: true,
	} ),
	{
		// Build tooling is provided by @wordpress/scripts.
		files: [ 'webpack.config.js' ],
		rules: {
			'import/no-extraneous-dependencies': 'off',
		},
	},
	{
		settings: {
			'import/internal-regex': wordpressExternals,
		},
		rules: {
			'import/no-unresolved': [
				'error',
				{
					ignore: [ wordpressExternals ],
				},
			],
		},
	},
] );
