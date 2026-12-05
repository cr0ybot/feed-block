const config = {
	extends: [ '@wordpress/stylelint-config/scss-stylistic' ],
	rules: {
		// Disable scss/comment-no-empty rule.
		'scss/comment-no-empty': null,
	},
};

module.exports = config;
