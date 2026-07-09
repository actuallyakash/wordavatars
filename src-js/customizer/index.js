import { createState } from './state.js';
import { loadTheme } from './theme-loader.js';
import { composeSvg } from './svg-composer.js';

export async function mount( element ) {
	const mode = element.dataset.mode || 'profile';

	const root = document.createElement( 'div' );
	root.className = 'wordavatars-customizer';
	element.appendChild( root );

	const preview = document.createElement( 'div' );
	preview.className = 'wordavatars-customizer__preview';
	root.appendChild( preview );

	const status = document.createElement( 'div' );
	status.className = 'wordavatars-customizer__status';
	status.setAttribute( 'role', 'status' );
	status.setAttribute( 'aria-live', 'polite' );
	root.appendChild( status );

	const me = await window.wp.apiFetch( { path: '/wordavatars/v1/me' } );
	const theme = await loadTheme( me.config.theme );
	const shellText = await fetch( theme.shellUrl ).then( ( r ) => r.text() );

	const state = createState( {
		mode,
		root,
		preview,
		status,
		theme,
		shellText,
		config: me.config,
		source: me.source,
		saving: false,
	} );

	function render() {
		const { theme: currentTheme, shellText: currentShell, config } = state.get();
		preview.innerHTML = composeSvg( currentShell, currentTheme, config );
	}

	state.subscribe( render );
	render();

	return state;
}

document.addEventListener( 'DOMContentLoaded', () => {
	document.querySelectorAll( '[data-wordavatars-mount]' ).forEach( ( el ) => {
		mount( el );
	} );
} );
