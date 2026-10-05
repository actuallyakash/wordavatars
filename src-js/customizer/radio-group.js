/**
 * Arrow-key navigation for a single-choice group (roving tabindex).
 * Moving also selects, as with native radio buttons. In a CSS grid,
 * Up/Down move by a full row; elsewhere they behave like Left/Right.
 *
 * @param {HTMLElement}   group Container that receives the keydown events.
 * @param {HTMLElement[]} items Options in the group, in DOM order.
 */
export function makeRadioGroup( group, items ) {
	const checked = items.findIndex( ( item ) => 'true' === item.getAttribute( 'aria-checked' ) );
	const tabbable = -1 === checked ? 0 : checked;

	items.forEach( ( item, index ) => {
		item.tabIndex = index === tabbable ? 0 : -1;
	} );

	group.addEventListener( 'keydown', ( event ) => {
		const index = items.indexOf( group.ownerDocument.activeElement );

		if ( -1 === index ) {
			return;
		}

		const columns = columnCount( group );
		const targets = {
			ArrowRight: index + 1,
			ArrowLeft: index - 1,
			ArrowDown: index + columns,
			ArrowUp: index - columns,
			Home: 0,
			End: items.length - 1,
		};

		if ( ! ( event.key in targets ) ) {
			return;
		}

		event.preventDefault();

		const next = Math.max( 0, Math.min( items.length - 1, targets[ event.key ] ) );

		if ( next !== index ) {
			// Focus first: the re-render triggered by click() restores focus to the active element.
			items[ next ].focus();
			items[ next ].click();
		}
	} );
}

function columnCount( group ) {
	const columns = getComputedStyle( group ).gridTemplateColumns;

	return columns && 'none' !== columns ? columns.split( ' ' ).length : 1;
}
