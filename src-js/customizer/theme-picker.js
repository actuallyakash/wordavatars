export function renderThemePicker( container, themes, currentSlug, labelId, onSwitch ) {
	container.innerHTML = '';

	const group = document.createElement( 'div' );
	group.className = 'wordavatars-customizer__segmented';
	group.setAttribute( 'role', 'group' );
	group.setAttribute( 'aria-labelledby', labelId );

	themes.forEach( ( theme ) => {
		const button = document.createElement( 'button' );
		button.type = 'button';
		button.className = 'wordavatars-customizer__segment';
		button.textContent = theme.name;
		button.setAttribute( 'aria-pressed', String( theme.slug === currentSlug ) );
		button.dataset.focusKey = `theme:${ theme.slug }`;
		button.addEventListener( 'click', () => {
			if ( theme.slug !== currentSlug ) {
				onSwitch( theme.slug );
			}
		} );
		group.appendChild( button );
	} );

	container.appendChild( group );
}
