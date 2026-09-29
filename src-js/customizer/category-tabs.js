import { categoryIcon } from './icons.js';

const KEY_STEPS = { ArrowRight: 1, ArrowLeft: -1 };

export function renderCategoryTabs( container, tabs, activeType, idPrefix, onSelect ) {
	const { __ } = window.wp.i18n;

	// Rebuilding the row would otherwise reset its scroll position on every click.
	const previous = container.querySelector( '.wordavatars-customizer__tablist' );
	const previousScrollLeft = previous ? previous.scrollLeft : 0;

	container.innerHTML = '';

	const types = tabs.map( ( tab ) => tab.key );

	const tablist = document.createElement( 'div' );
	tablist.className = 'wordavatars-customizer__tablist';
	tablist.setAttribute( 'role', 'tablist' );
	tablist.setAttribute( 'aria-label', __( 'Avatar parts', 'wordavatars' ) );

	tabs.forEach( ( { key: type, label: text } ) => {
		const selected = type === activeType;
		const tab = document.createElement( 'button' );
		tab.type = 'button';
		tab.id = `${ idPrefix }-tab-${ type }`;
		tab.className = 'wordavatars-customizer__tab';
		tab.setAttribute( 'role', 'tab' );
		tab.setAttribute( 'aria-selected', String( selected ) );
		tab.setAttribute( 'aria-controls', `${ idPrefix }-panel` );
		tab.tabIndex = selected ? 0 : -1;
		tab.dataset.focusKey = `tab:${ type }`;

		const label = document.createElement( 'span' );
		label.textContent = text;
		tab.append( categoryIcon( type ), label );

		tab.addEventListener( 'click', () => onSelect( type, false ) );
		tablist.appendChild( tab );
	} );

	tablist.addEventListener( 'keydown', ( event ) => {
		const index = types.indexOf( activeType );
		let target;

		if ( event.key in KEY_STEPS ) {
			target = types[ ( index + KEY_STEPS[ event.key ] + types.length ) % types.length ];
		} else if ( 'Home' === event.key ) {
			target = types[ 0 ];
		} else if ( 'End' === event.key ) {
			target = types[ types.length - 1 ];
		} else {
			return;
		}

		event.preventDefault();
		onSelect( target, true );
	} );

	const prev = arrowButton( 'prev' );
	const next = arrowButton( 'next' );

	prev.addEventListener( 'click', () => tablist.scrollBy( { left: -tablist.clientWidth * 0.7, behavior: 'smooth' } ) );
	next.addEventListener( 'click', () => tablist.scrollBy( { left: tablist.clientWidth * 0.7, behavior: 'smooth' } ) );

	container.append( prev, tablist, next );

	tablist.scrollLeft = previousScrollLeft;
	revealTab( tablist, tablist.querySelector( '[aria-selected="true"]' ) );

	const update = () => {
		const max = tablist.scrollWidth - tablist.clientWidth;
		const canPrev = tablist.scrollLeft > 1;
		const canNext = tablist.scrollLeft < max - 1;

		container.classList.toggle( 'has-prev', canPrev );
		container.classList.toggle( 'has-next', canNext );
	};

	tablist.addEventListener( 'scroll', update, { passive: true } );
	update();

	return update;
}

function revealTab( tablist, tab ) {
	if ( ! tab ) {
		return;
	}

	// Leaves room for the edge fade and arrow so the active tab is never half-hidden.
	const gutter = 40;
	const start = tab.offsetLeft;
	const end = start + tab.offsetWidth;

	if ( start - gutter < tablist.scrollLeft ) {
		tablist.scrollLeft = Math.max( 0, start - gutter );
	} else if ( end + gutter > tablist.scrollLeft + tablist.clientWidth ) {
		tablist.scrollLeft = end + gutter - tablist.clientWidth;
	}
}

function arrowButton( direction ) {
	const button = document.createElement( 'button' );
	button.type = 'button';
	button.className = `wordavatars-customizer__tab-arrow wordavatars-customizer__tab-arrow--${ direction }`;
	button.tabIndex = -1;
	button.setAttribute( 'aria-hidden', 'true' );

	const svg = document.createElementNS( 'http://www.w3.org/2000/svg', 'svg' );
	svg.setAttribute( 'viewBox', '0 0 24 24' );
	svg.setAttribute( 'focusable', 'false' );

	const path = document.createElementNS( 'http://www.w3.org/2000/svg', 'path' );
	path.setAttribute( 'd', 'prev' === direction ? 'M15 19l-7-7 7-7' : 'M9 5l7 7-7 7' );
	svg.appendChild( path );
	button.appendChild( svg );

	return button;
}
