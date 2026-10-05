import { createState } from './state.js';
import { loadTheme, loadThemeList } from './theme-loader.js';
import { composeSvg } from './svg-composer.js';
import { optionValues, renderPartPicker } from './part-picker.js';
import { renderPalette } from './color-picker.js';
import { renderThemePicker } from './theme-picker.js';
import { renderCategoryTabs } from './category-tabs.js';
import '../styles/customizer.css';

let mountCount = 0;

const PALETTE_TAB = 'palette';

// Key order differs between configs built by the server and by the widget.
function canonical( value ) {
	if ( Array.isArray( value ) ) {
		return value.map( canonical );
	}

	if ( value && 'object' === typeof value ) {
		return Object.fromEntries(
			Object.keys( value )
				.sort()
				.map( ( key ) => [ key, canonical( value[ key ] ) ] ),
		);
	}

	return value;
}

function sameConfig( a, b ) {
	return JSON.stringify( canonical( a ) ) === JSON.stringify( canonical( b ) );
}

// Colours not bound to a part (e.g. background, skin) live on their own tab.
function paletteKeys( theme ) {
	const bound = new Set( Object.values( theme.parts ).map( ( meta ) => meta.reapplyColor ) );

	return Object.keys( theme.colors ).filter( ( key ) => ! bound.has( key ) );
}

export async function mount( element ) {
	const { __ } = window.wp.i18n;
	const mode = element.dataset.mode || 'profile';

	const root = document.createElement( 'div' );
	root.className = 'wordavatars-customizer';
	element.appendChild( root );

	const header = document.createElement( 'div' );
	header.className = 'wordavatars-customizer__header';
	root.appendChild( header );

	const idPrefix = `wordavatars-${ ++mountCount }`;
	const artStyleLabelId = `${ idPrefix }-art-style`;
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

	const tabsContainer = document.createElement( 'div' );
	tabsContainer.className = 'wordavatars-customizer__tabs';
	stage.appendChild( tabsContainer );

	const preview = document.createElement( 'div' );
	preview.className = 'wordavatars-customizer__preview';
	stage.appendChild( preview );

	const previewBadge = document.createElement( 'span' );
	previewBadge.className = 'wordavatars-customizer__preview-badge';
	previewBadge.textContent = __( 'Live preview', 'wordavatars' );
	stage.appendChild( previewBadge );

	const panel = document.createElement( 'div' );
	panel.className = 'wordavatars-customizer__panel';
	panel.id = `${ idPrefix }-panel`;
	panel.setAttribute( 'role', 'tabpanel' );
	root.appendChild( panel );

	const panelContent = document.createElement( 'div' );
	panel.appendChild( panelContent );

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
		activeType: Object.keys( theme.parts )[ 0 ],
		config: me.config,
		source: me.source,
		savedConfig: me.config,
		saving: false,
		failedConfig: null,
	} );

	// Every render rebuilds the controls, so focus is carried over by a stable key.
	let pendingFocusKey = null;
	let updateTabArrows = () => {};

	new ResizeObserver( () => updateTabArrows() ).observe( tabsContainer );

	function render() {
		const { theme: currentTheme, shellText: currentShell, config, activeType } = state.get();

		const { activeElement } = root.ownerDocument;
		const focused = root.contains( activeElement ) ? activeElement.dataset.focusKey : undefined;
		const focusKey = pendingFocusKey ?? focused;
		pendingFocusKey = null;

		preview.innerHTML = composeSvg( currentShell, currentTheme, config );

		const unboundColors = paletteKeys( currentTheme );
		const tabs = Object.entries( currentTheme.parts ).map( ( [ key, meta ] ) => ( { key, label: meta.label } ) );

		if ( unboundColors.length ) {
			tabs.push( { key: PALETTE_TAB, label: __( 'Palette', 'wordavatars' ) } );
		}

		updateTabArrows = renderCategoryTabs( tabsContainer, tabs, activeType, idPrefix, ( type, moveFocus ) => {
			if ( moveFocus ) {
				pendingFocusKey = `tab:${ type }`;
			}
			state.set( { activeType: type } );
		} );

		panel.setAttribute( 'aria-labelledby', `${ idPrefix }-tab-${ activeType }` );

		const selectColor = ( key, hex ) => {
			state.set( { config: { ...config, colors: { ...config.colors, [ key ]: hex } } } );
		};

		if ( PALETTE_TAB === activeType ) {
			renderPalette( panelContent, currentTheme, unboundColors, config, idPrefix, __( 'Palette', 'wordavatars' ), selectColor );
		} else {
			renderPartPicker(
				panelContent,
				currentTheme,
				currentShell,
				activeType,
				config,
				idPrefix,
				( type, value ) => {
					state.set( { config: { ...config, parts: { ...config.parts, [ type ]: value } } } );
				},
				selectColor,
			);
		}

		renderThemePicker( themePickerContainer, themeList, currentTheme.slug, artStyleLabelId, async ( slug ) => {
			const newTheme = await loadTheme( slug );
			const newShellText = await fetch( newTheme.shellUrl ).then( ( r ) => r.text() );

			const defaultParts = {};
			for ( const [ type, meta ] of Object.entries( newTheme.parts ) ) {
				defaultParts[ type ] = optionValues( meta )[ 0 ];
			}

			const defaultColors = {};
			for ( const [ key, colorMeta ] of Object.entries( newTheme.colors ) ) {
				defaultColors[ key ] = colorMeta.default;
			}

			state.set( {
				theme: newTheme,
				shellText: newShellText,
				activeType: Object.keys( newTheme.parts )[ 0 ],
				config: { version: config.version, theme: slug, parts: defaultParts, colors: defaultColors },
			} );
		} );

		renderSaveState();

		if ( focusKey ) {
			root.querySelector( `[data-focus-key="${ CSS.escape( focusKey ) }"]` )?.focus( { preventScroll: true } );
		}
	}

	function renderSaveState() {
		const { config, savedConfig, source, saving, failedConfig } = state.get();
		const failed = null !== failedConfig && sameConfig( config, failedConfig );

		let message = '';
		let tone = '';

		if ( saving ) {
			message = __( 'Saving your avatar…', 'wordavatars' );
		} else if ( failed ) {
			message = __( "Couldn't save your avatar. Please try again.", 'wordavatars' );
			tone = 'error';
		} else if ( ! sameConfig( config, savedConfig ) ) {
			message = __( 'Unsaved changes', 'wordavatars' );
			tone = 'pending';
		} else if ( 'saved' === source ) {
			message = __( 'All changes saved', 'wordavatars' );
			tone = 'success';
		}

		// Only touch the live region when the text changes, so it isn't re-announced on every click.
		if ( status.textContent !== message ) {
			status.textContent = message;
		}
		status.dataset.tone = tone;

		if ( saving ) {
			saveButton.textContent = __( 'Saving…', 'wordavatars' );
		} else if ( failed ) {
			saveButton.textContent = __( 'Retry save', 'wordavatars' );
		} else {
			saveButton.textContent = __( 'Save avatar', 'wordavatars' );
		}
		saveButton.classList.toggle( 'is-busy', saving );

		// aria-disabled rather than disabled, so keyboard focus stays on the button.
		if ( saving ) {
			saveButton.setAttribute( 'aria-disabled', 'true' );
		} else {
			saveButton.removeAttribute( 'aria-disabled' );
		}
	}

	saveButton.addEventListener( 'click', async () => {
		if ( state.get().saving ) {
			return;
		}

		const sentConfig = state.get().config;
		state.set( { saving: true } );

		try {
			const response = await window.wp.apiFetch( {
				path: '/wordavatars/v1/me',
				method: 'PUT',
				data: sentConfig,
			} );
			state.set( { saving: false, source: response.source, savedConfig: sentConfig, failedConfig: null } );
		} catch ( error ) {
			// eslint-disable-next-line no-console
			console.error( 'WordAvatars: saving the avatar failed.', error );
			state.set( { saving: false, failedConfig: sentConfig } );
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
