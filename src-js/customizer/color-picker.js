import { makeRadioGroup } from './radio-group.js';

export function createColorField( key, meta, config, idPrefix, onSelect ) {
	const labelId = `${ idPrefix }-color-${ key }`;

	const field = document.createElement( 'div' );
	field.className = 'wordavatars-customizer__color-field';

	const label = document.createElement( 'span' );
	label.className = 'wordavatars-customizer__color-label';
	label.id = labelId;
	label.textContent = meta.label;

	const swatches = document.createElement( 'div' );
	swatches.className = 'wordavatars-customizer__swatches';
	swatches.setAttribute( 'role', 'radiogroup' );
	swatches.setAttribute( 'aria-labelledby', labelId );

	// Saved colours may differ in case from the swatch list; both are valid hex.
	const selected = String( config.colors[ key ] ).toLowerCase();

	meta.swatches.flat().forEach( ( hex ) => {
		const button = document.createElement( 'button' );
		button.type = 'button';
		button.className = 'wordavatars-customizer__swatch';
		button.style.backgroundColor = hex;
		button.setAttribute( 'aria-label', hex );
		button.setAttribute( 'role', 'radio' );
		button.setAttribute( 'aria-checked', String( selected === hex.toLowerCase() ) );
		button.dataset.focusKey = `color:${ key }:${ hex }`;
		button.addEventListener( 'click', () => onSelect( key, hex ) );
		swatches.appendChild( button );
	} );

	field.append( label, swatches );
	makeRadioGroup( swatches, [ ...swatches.children ] );

	return field;
}

export function renderPalette( container, theme, keys, config, idPrefix, title, onSelect ) {
	container.innerHTML = '';

	const header = document.createElement( 'div' );
	header.className = 'wordavatars-customizer__section-header';

	const heading = document.createElement( 'h3' );
	heading.className = 'wordavatars-customizer__section-title';
	heading.id = `${ idPrefix }-section-title`;
	heading.textContent = title;
	header.appendChild( heading );

	const grid = document.createElement( 'div' );
	grid.className = 'wordavatars-customizer__palette';

	keys.forEach( ( key ) => {
		const card = document.createElement( 'div' );
		card.className = 'wordavatars-customizer__palette-card';
		card.appendChild( createColorField( key, theme.colors[ key ], config, idPrefix, onSelect ) );
		grid.appendChild( card );
	} );

	container.append( header, grid );
}
