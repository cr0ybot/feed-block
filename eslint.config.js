const path = require( 'node:path' );
const { includeIgnoreFile } = require( '@eslint/config-helpers' );
const stylistic = require( '@stylistic/eslint-plugin' );
const wordpress = require( '@wordpress/eslint-plugin' );
const { defineConfig } = require( 'eslint/config' );

/**
 * WordPress packages provided as script externals at runtime, so they aren't
 * installed in node_modules. Exclude any `@wordpress` packages that are
 * installed as real dependencies.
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
		files: [ 'src/**' ],
		languageOptions: {
			globals: {
				// Provided by WordPress admin and includes/enqueue.php.
				ajaxurl: 'readonly',
				feedBlock: 'readonly',
			},
		},
		rules: {
			'@wordpress/i18n-text-domain': [
				'error',
				{
					allowedTextDomain: 'feed-block',
				},
			],
			// Experimental APIs are still needed for older WordPress versions.
			'@wordpress/no-unsafe-wp-apis': [
				'error',
				{
					'@wordpress/block-editor': [
						'__experimentalColorGradientSettingsDropdown',
						'__experimentalUseBlockPreview',
						'__experimentalUseBorderProps',
						'__experimentalUseGradient',
						'__experimentalUseMultipleOriginColorsAndGradients',
					],
					'@wordpress/components': [
						'__experimentalToggleGroupControl',
						'__experimentalToggleGroupControlOption',
						'__experimentalToolsPanelItem',
						'__experimentalUnitControl',
						'__experimentalUseCustomUnits',
					],
				},
			],
		},
	},
	{
		plugins: {
			'@stylistic': stylistic,
		},
		rules: {
			// Keep comment text within 80 characters.
			// Indentation is not counted, since its width is variable.
			// Ignores eslint directives, which can't be wrapped.
			'@stylistic/max-len': [
				'warn',
				{
					code: Number.MAX_SAFE_INTEGER,
					comments: 80,
					tabWidth: 0,
					ignoreUrls: true,
					ignoreTrailingComments: true,
					ignorePattern: '^\\s*(//|/\\*)\\s*eslint-',
				},
			],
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
