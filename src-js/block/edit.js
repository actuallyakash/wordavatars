const { __ } = window.wp.i18n;
const { registerBlockType } = window.wp.blocks;
const { createElement } = window.wp.element;

registerBlockType( 'wordavatars/customizer', {
	edit() {
		return createElement(
			'div',
			{ className: 'wordavatars-block-placeholder' },
			__( 'Avatar Customizer — visible to logged-in viewers on the front end.', 'wordavatars' )
		);
	},
	save() {
		return null;
	},
} );
