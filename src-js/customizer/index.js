import { createState } from './state.js';
import { loadTheme, loadThemeList } from './theme-loader.js';
import { composeSvg } from './svg-composer.js';
import { renderPartPicker } from './part-picker.js';
import { renderColorPicker } from './color-picker.js';
import { renderThemePicker } from './theme-picker.js';
import '../styles/customizer.css';

let mountCount = 0;

export async function mount( element ) {
	const { __ } = window.wp.i18n;
	const mode = element.dataset.mode || 'profile';

	const root = document.createElement( 'div' );
	root.className = 'wordavatars-customizer';
	element.appendChild( root );

	const header = document.createElement( 'div' );
	header.className = 'wordavatars-customizer__header';
	root.appendChild( header );

	const artStyleLabelId = `wordavatars-art-style-${ ++mountCount }`;
	const artStyleLabel = document.createElement( 'span' );
	artStyleLabel.className = 'wordavatars-customizer__header-label';
	artStyleLabel.id = artStyleLabelId;
	artStyleLabel.textContent = __( 'Art style', 'wordavatars' );
	header.appendChild( artStyleLabel );

	const themePickerContainer = document.createElement( 'div' );
	header.appendChild( themePickerContainer );

	const themeNote = document.createElement( 'span' );
	themeNote.className = 'wordavatars-customizer__header-note';
	themeNote.textContent = __( 'Switching styles resets your choices', 'wordavatars' );
	header.appendChild( themeNote );

	const stage = document.createElement( 'div' );
	stage.className = 'wordavatars-customizer__stage';
	root.appendChild( stage );

	const preview = document.createElement( 'div' );
	preview.className = 'wordavatars-customizer__preview';
	stage.appendChild( preview );

	const previewBadge = document.createElement( 'span' );
	previewBadge.className = 'wordavatars-customizer__preview-badge';
	previewBadge.textContent = __( 'Live preview', 'wordavatars' );
	stage.appendChild( previewBadge );

	const panel = document.createElement( 'div' );
	panel.className = 'wordavatars-customizer__panel';
	root.appendChild( panel );

	const partPickerContainer = document.createElement( 'div' );
	panel.appendChild( partPickerContainer );

	const colorPickerContainer = document.createElement( 'div' );
	panel.appendChild( colorPickerContainer );

	const footer = document.createElement( 'div' );
	footer.className = 'wordavatars-customizer__footer';
	root.appendChild( footer );

	const status = document.createElement( 'div' );
	status.className = 'wordavatars-customizer__status';
	status.setAttribute( 'role', 'status' );
	status.setAttribute( 'aria-live', 'polite' );
	footer.appendChild( status );

	const saveButton = document.createElement( 'button' );
	saveButton.type = 'button';
	saveButton.className = 'wordavatars-customizer__save';
	saveButton.textContent = __( 'Save avatar', 'wordavatars' );
	footer.appendChild( saveButton );

	const me = await window.wp.apiFetch( { path: '/wordavatars/v1/me' } );
	const theme = await loadTheme( me.config.theme );
	const shellText = await fetch( theme.shellUrl ).then( ( r ) => r.text() );
	const themeList = await loadThemeList();

	const state = createState( {
		mode,
		theme,
		shellText,
		config: me.config,
		source: me.source,
		saving: false,
	} );

	function render() {
		const { theme: currentTheme, shellText: currentShell, config } = state.get();

		preview.innerHTML = composeSvg( currentShell, currentTheme, config );

		renderPartPicker( partPickerContainer, currentTheme, config, ( type, value ) => {
			state.set( { config: { ...config, parts: { ...config.parts, [ type ]: value } } } );
		} );

		renderColorPicker( colorPickerContainer, currentTheme, config, ( key, hex ) => {
			state.set( { config: { ...config, colors: { ...config.colors, [ key ]: hex } } } );
		} );

		renderThemePicker( themePickerContainer, themeList, currentTheme.slug, artStyleLabelId, async ( slug ) => {
			const newTheme = await loadTheme( slug );
			const newShellText = await fetch( newTheme.shellUrl ).then( ( r ) => r.text() );

			const defaultParts = {};
			for ( const [ type, meta ] of Object.entries( newTheme.parts ) ) {
				defaultParts[ type ] = Object.keys( meta.values )[ 0 ];
			}

			const defaultColors = {};
			for ( const [ key, colorMeta ] of Object.entries( newTheme.colors ) ) {
				defaultColors[ key ] = colorMeta.default;
			}

			state.set( {
				theme: newTheme,
				shellText: newShellText,
				config: { version: config.version, theme: slug, parts: defaultParts, colors: defaultColors },
			} );
		} );
	}

	saveButton.addEventListener( 'click', async () => {
		state.set( { saving: true } );
		saveButton.disabled = true;

		try {
			const response = await window.wp.apiFetch( {
				path: '/wordavatars/v1/me',
				method: 'PUT',
				data: state.get().config,
			} );
			state.set( { saving: false, source: response.source } );
			status.textContent = __( 'Avatar saved.', 'wordavatars' );
		} catch ( error ) {
			state.set( { saving: false } );
			status.textContent = __( 'Could not save avatar. Please try again.', 'wordavatars' );
		} finally {
			saveButton.disabled = false;
		}
	} );

	state.subscribe( render );
	render();

	return state;
}

document.addEventListener( 'DOMContentLoaded', () => {
	document.querySelectorAll( '[data-wordavatars-mount]' ).forEach( ( el ) => {
		mount( el );
	} );
} );
