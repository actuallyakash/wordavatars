import { createColorField } from './color-picker.js';

export function renderPartPicker( container, theme, type, config, idPrefix, onSelect, onColorSelect ) {
	container.innerHTML = '';

	const meta = theme.parts[ type ];
	const titleId = `${ idPrefix }-section-title`;

	const header = document.createElement( 'div' );
	header.className = 'wordavatars-customizer__section-header';

	const title = document.createElement( 'h3' );
	title.className = 'wordavatars-customizer__section-title';
	title.id = titleId;
	title.textContent = meta.label;
	header.appendChild( title );

	if ( meta.reapplyColor ) {
		header.appendChild(
			createColorField( meta.reapplyColor, theme.colors[ meta.reapplyColor ], config, idPrefix, onColorSelect )
		);
	}

	const options = document.createElement( 'div' );
	options.className = 'wordavatars-customizer__options';
	options.setAttribute( 'role', 'group' );
	options.setAttribute( 'aria-labelledby', titleId );

	for ( const value of Object.keys( meta.values ) ) {
		const button = document.createElement( 'button' );
		button.type = 'button';
		button.className = 'wordavatars-customizer__part-option';
		button.textContent = value;
		button.setAttribute( 'aria-pressed', String( config.parts[ type ] === value ) );
		button.dataset.focusKey = `part:${ type }:${ value }`;
		button.addEventListener( 'click', () => onSelect( type, value ) );
		options.appendChild( button );
	}

	container.append( header, options );
}
