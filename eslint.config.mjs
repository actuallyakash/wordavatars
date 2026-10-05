import wordpress from '@wordpress/eslint-plugin';
import globals from 'globals';

export default [
	{
		ignores: [ 'dist/', 'docs/', 'vendor/' ],
	},
	// Native ESLint formatting rules instead of Prettier — standard Prettier
	// can't produce WordPress spacing ( `foo( bar )` ).
	...wordpress.configs[ 'recommended-with-formatting' ],
	{
		files: [ 'src-js/**/*.js' ],
		languageOptions: {
			globals: globals.browser,
		},
	},
	{
		files: [ '*.config.{js,mjs}' ],
		languageOptions: {
			globals: globals.node,
		},
	},
];
