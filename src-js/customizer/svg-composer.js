export function composeSvg( shellSvgText, theme, config, { viewBox = null, hide = [] } = {} ) {
	const parser = new DOMParser();
	const doc = parser.parseFromString( shellSvgText, 'image/svg+xml' );

	for ( const [ type, meta ] of Object.entries( theme.parts ) ) {
		const value = config.parts[ type ];
		const target = doc.getElementById( meta.elementId );
		const svgBody = meta.values[ value ];

		if ( target && hide.includes( type ) ) {
			target.innerHTML = '';
			continue;
		}

		if ( ! target || ! svgBody ) {
			continue;
		}

		target.innerHTML = svgBody;

		if ( meta.reapplyColor && config.colors[ meta.reapplyColor ] ) {
			applyFillByClass( target, meta.reapplyColor, config.colors[ meta.reapplyColor ] );
		}
	}

	for ( const [ key, value ] of Object.entries( config.colors ) ) {
		applyFillByClass( doc.documentElement, key, value );
	}

	if ( viewBox ) {
		// Without fixed width/height the image takes the crop's aspect ratio.
		doc.documentElement.setAttribute( 'viewBox', viewBox );
		doc.documentElement.removeAttribute( 'width' );
		doc.documentElement.removeAttribute( 'height' );
	}

	return doc.documentElement.outerHTML;
}

function applyFillByClass( root, className, color ) {
	root.querySelectorAll( `.${ className }` ).forEach( ( el ) => {
		el.setAttribute( 'fill', color );
	} );
}
