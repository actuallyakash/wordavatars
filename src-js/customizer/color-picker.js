export function renderColorPicker( container, theme, config, onSelect ) {
	container.innerHTML = '';

	for ( const [ key, meta ] of Object.entries( theme.colors ) ) {
		const group = document.createElement( 'fieldset' );
		group.className = 'wordavatars-customizer__color-group';

		const legend = document.createElement( 'legend' );
		legend.textContent = meta.label;
		group.appendChild( legend );

		meta.swatches.flat().forEach( ( hex ) => {
			const button = document.createElement( 'button' );
			button.type = 'button';
			button.className = 'wordavatars-customizer__swatch';
			button.style.backgroundColor = hex;
			button.setAttribute( 'aria-label', `${ meta.label }: ${ hex }` );
			button.setAttribute( 'aria-pressed', String( config.colors[ key ] === hex ) );
			button.dataset.focusKey = `color:${ key }:${ hex }`;
			button.addEventListener( 'click', () => onSelect( key, hex ) );
			group.appendChild( button );
		} );

		container.appendChild( group );
	}
}
