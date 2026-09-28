const PATHS = {
	tops: 'M5 13a7 7 0 0 1 14 0v2M5 13c3 0 6-2 7-5 1 3 4 5 7 5',
	hair: 'M5 13a7 7 0 0 1 14 0v2M5 13c3 0 6-2 7-5 1 3 4 5 7 5',
	eyes: 'M4 12a2.5 2.5 0 1 0 5 0 2.5 2.5 0 1 0-5 0M15 12a2.5 2.5 0 1 0 5 0 2.5 2.5 0 1 0-5 0',
	eyebrows: 'M3 11c2-2 4-2 6 0m6 0c2-2 4-2 6 0',
	mouths: 'M7 12c1.5 3 8.5 3 10 0',
	beards: 'M4 12c2.5 2 5.5 2 8 0 2.5 2 5.5 2 8 0',
	accessories: 'M3 12a3 3 0 1 0 6 0 3 3 0 1 0-6 0M15 12a3 3 0 1 0 6 0 3 3 0 1 0-6 0M9 12h6',
	glasses: 'M3 12a3 3 0 1 0 6 0 3 3 0 1 0-6 0M15 12a3 3 0 1 0 6 0 3 3 0 1 0-6 0M9 12h6',
	clothes: 'M9 4 4 7l2 4 2-1v10h8V10l2 1 2-4-5-3a3 3 0 0 1-6 0Z',
	earrings: 'M12 3v5M12 11a3 3 0 1 0 0 6 3 3 0 1 0 0-6Z',
	features: 'M12 4v4M12 16v4M4 12h4M16 12h4',
};

const FALLBACK = 'M4 12a8 8 0 1 0 16 0 8 8 0 1 0-16 0';

export function categoryIcon( type ) {
	const svg = document.createElementNS( 'http://www.w3.org/2000/svg', 'svg' );
	svg.setAttribute( 'viewBox', '0 0 24 24' );
	svg.setAttribute( 'aria-hidden', 'true' );
	svg.setAttribute( 'focusable', 'false' );
	svg.classList.add( 'wordavatars-customizer__tab-icon' );

	const path = document.createElementNS( 'http://www.w3.org/2000/svg', 'path' );
	path.setAttribute( 'd', PATHS[ type ] ?? FALLBACK );
	svg.appendChild( path );

	return svg;
}
