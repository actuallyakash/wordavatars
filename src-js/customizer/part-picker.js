import { createColorField } from './color-picker.js';
import { thumbnailOptions, thumbnailUrl } from './thumbnails.js';
import { makeRadioGroup } from './radio-group.js';

const BLANK = 'blank';

/**
 * Option values with "None" first. Only the display order changes: the server's
 * alphabetical order also drives identicons, which must stay stable per email.
 *
 * @param {Object} meta Part metadata from the theme manifest.
 * @return {string[]} Option values.
 */
export function optionValues( meta ) {
	const values = Object.keys( meta.values );

	return values.includes( BLANK ) ? [ BLANK, ...values.filter( ( value ) => BLANK !== value ) ] : values;
}

function optionLabel( value ) {
	const { __ } = window.wp.i18n;

	if ( BLANK === value ) {
		return __( 'None', 'wordavatars' );
	}

	const words = value.replace( /[-_]+/g, ' ' );

	return words.charAt( 0 ).toUpperCase() + words.slice( 1 );
}

export function renderPartPicker( container, theme, shellText, type, config, idPrefix, onSelect, onColorSelect ) {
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
			createColorField( meta.reapplyColor, theme.colors[ meta.reapplyColor ], config, idPrefix, onColorSelect ),
		);
	}

	const options = document.createElement( 'div' );
	options.className = 'wordavatars-customizer__options';
	options.setAttribute( 'role', 'radiogroup' );
	options.setAttribute( 'aria-labelledby', titleId );

	const thumbnail = thumbnailOptions( shellText, theme, type );

	for ( const value of optionValues( meta ) ) {
		const label = optionLabel( value );

		const button = document.createElement( 'button' );
		button.type = 'button';
		button.className = 'wordavatars-customizer__tile';
		button.title = label;
		button.setAttribute( 'role', 'radio' );
		button.setAttribute( 'aria-checked', String( config.parts[ type ] === value ) );
		button.dataset.focusKey = `part:${ type }:${ value }`;
		button.addEventListener( 'click', () => onSelect( type, value ) );

		const thumb = document.createElement( 'span' );
		thumb.className = 'wordavatars-customizer__tile-thumb';

		const image = document.createElement( 'img' );
		image.alt = '';
		image.src = thumbnailUrl( shellText, theme, type, value, config, thumbnail );
		thumb.appendChild( image );

		const text = document.createElement( 'span' );
		text.className = 'wordavatars-customizer__tile-label';
		text.textContent = label;

		button.append( thumb, text );
		options.appendChild( button );
	}

	container.append( header, options );
	makeRadioGroup( options, [ ...options.children ] );
}
