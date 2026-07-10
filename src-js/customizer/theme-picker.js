export function renderThemePicker( container, themes, currentSlug, onSwitch ) {
	const { __ } = window.wp.i18n;

	container.innerHTML = '';

	const select = document.createElement( 'select' );
	select.className = 'wordavatars-customizer__theme-picker';
	select.setAttribute( 'aria-label', __( 'Avatar theme', 'wordavatars' ) );

	themes.forEach( ( theme ) => {
		const option = document.createElement( 'option' );
		option.value = theme.slug;
		option.textContent = theme.name;
		option.selected = theme.slug === currentSlug;
		select.appendChild( option );
	} );

	select.addEventListener( 'change', () => onSwitch( select.value ) );
	container.appendChild( select );
}
