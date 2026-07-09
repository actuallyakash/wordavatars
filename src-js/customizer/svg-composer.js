export function composeSvg( shellSvgText, theme, config ) {
	const parser = new DOMParser();
	const doc = parser.parseFromString( shellSvgText, 'image/svg+xml' );

	for ( const [ type, meta ] of Object.entries( theme.parts ) ) {
		const value = config.parts[ type ];
		const target = doc.getElementById( meta.elementId );
		const svgBody = meta.values[ value ];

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

	return doc.documentElement.outerHTML;
}

function applyFillByClass( root, className, color ) {
	root.querySelectorAll( `.${ className }` ).forEach( ( el ) => {
		el.setAttribute( 'fill', color );
	} );
}
