export function renderPartPicker( container, theme, config, onSelect ) {
	container.innerHTML = '';

	for ( const [ type, meta ] of Object.entries( theme.parts ) ) {
		const group = document.createElement( 'fieldset' );
		group.className = 'wordavatars-customizer__part-group';

		const legend = document.createElement( 'legend' );
		legend.textContent = meta.label;
		group.appendChild( legend );

		for ( const value of Object.keys( meta.values ) ) {
			const button = document.createElement( 'button' );
			button.type = 'button';
			button.className = 'wordavatars-customizer__part-option';
			button.textContent = value;
			button.setAttribute( 'aria-pressed', String( config.parts[ type ] === value ) );
			button.addEventListener( 'click', () => onSelect( type, value ) );
			group.appendChild( button );
		}

		container.appendChild( group );
	}
}
