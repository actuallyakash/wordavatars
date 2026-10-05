import { composeSvg } from './svg-composer.js';

const layerCache = new Map();

// Part types in the order the shell draws them, bottom layer first.
function layerOrder( shellText, theme ) {
	if ( ! layerCache.has( theme.slug ) ) {
		const doc = new DOMParser().parseFromString( shellText, 'image/svg+xml' );
		const typeByElement = new Map( Object.entries( theme.parts ).map( ( [ type, meta ] ) => [ meta.elementId, type ] ) );
		const order = [ ...doc.querySelectorAll( '[id]' ) ].map( ( el ) => typeByElement.get( el.id ) ).filter( Boolean );

		layerCache.set( theme.slug, order );
	}

	return layerCache.get( theme.slug );
}

/**
 * Parts drawn above a type are left out of its thumbnails,
 * so e.g. glasses don't cover every eye option.
 *
 * @param {string} shellText Theme shell SVG markup.
 * @param {Object} theme     Theme manifest.
 * @param {string} type      Part type to render thumbnails for.
 * @return {Object} Thumbnail viewBox and the part types to hide.
 */
export function thumbnailOptions( shellText, theme, type ) {
	const order = layerOrder( shellText, theme );

	return {
		viewBox: theme.parts[ type ].thumbnail ?? null,
		hide: order.slice( order.indexOf( type ) + 1 ),
	};
}

export function thumbnailUrl( shellText, theme, type, value, config, options ) {
	const svg = composeSvg( shellText, theme, { ...config, parts: { ...config.parts, [ type ]: value } }, options );

	return `data:image/svg+xml;charset=utf-8,${ encodeURIComponent( svg ) }`;
}
