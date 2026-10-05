const { __ } = window.wp.i18n;
const { registerBlockType } = window.wp.blocks;
const { useBlockProps } = window.wp.blockEditor;
const { createElement } = window.wp.element;

registerBlockType( 'wordavatars/customizer', {
	edit: function Edit() {
		const blockProps = useBlockProps( { className: 'wordavatars-block-placeholder' } );

		return createElement(
			'div',
			blockProps,
			__( 'WordAvatars — visible to logged-in viewers on the front end.', 'wordavatars' ),
		);
	},
	save() {
		return null;
	},
} );
