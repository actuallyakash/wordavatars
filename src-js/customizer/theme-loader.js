const cache = new Map();

export async function loadTheme( slug ) {
	if ( cache.has( slug ) ) {
		return cache.get( slug );
	}

	const theme = await window.wp.apiFetch( { path: `/wordavatars/v1/themes/${ slug }` } );
	cache.set( slug, theme );

	return theme;
}

export async function loadThemeList() {
	return window.wp.apiFetch( { path: '/wordavatars/v1/themes' } );
}
