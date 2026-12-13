/* OpenBuilder admin screens. No build step: plain ES2017 on top of wp.apiFetch and wp.i18n. */
( function () {
	'use strict';

	// WP can reselect its native Templates parent after the parent_file filter.
	// This script is enqueued only on screens rendered with OpenBuilder's layout.
	const wpMenu = document.getElementById( 'toplevel_page_openbuilder' );
	if ( wpMenu && document.body.classList.contains( 'openbuilder-admin' ) ) {
		document.querySelectorAll( '#adminmenu > li' ).forEach( ( item ) => {
			if ( item === wpMenu ) {
				return;
			}
			if ( item.classList.contains( 'wp-has-current-submenu' ) || item.classList.contains( 'current' ) ) {
				item.classList.remove( 'wp-has-current-submenu', 'wp-menu-open', 'current' );
				item.classList.add( 'wp-not-current-submenu' );
				item.querySelectorAll( '.wp-has-current-submenu, .current' ).forEach( ( link ) => {
					link.classList.remove( 'wp-has-current-submenu', 'current' );
				} );
				item.querySelectorAll( '[aria-current]' ).forEach( ( link ) => link.removeAttribute( 'aria-current' ) );
			}
		} );
		wpMenu.classList.remove( 'wp-not-current-submenu' );
		wpMenu.classList.add( 'wp-has-current-submenu', 'wp-menu-open' );
		const menuLink = wpMenu.querySelector( ':scope > a' );
		if ( menuLink ) {
			menuLink.classList.remove( 'wp-not-current-submenu' );
			menuLink.classList.add( 'wp-has-current-submenu', 'wp-menu-open' );
		}
	}

	// Display Conditions shares the Modules page and selects its own nav item.
	const modulesNav = document.querySelector( '[data-ob-nav-id="openbuilder-modules"].is-active' );
	if ( modulesNav ) {
		const updateNav = () => {
			const active = '#ob-display-conditions' === window.location.hash ? 'display-conditions' : 'openbuilder-modules';
			document.querySelectorAll( '[data-ob-nav-id]' ).forEach( ( item ) => {
				const on = item.dataset.obNavId === active;
				item.classList.toggle( 'is-active', on );
				if ( on ) {
					item.setAttribute( 'aria-current', 'page' );
				} else {
					item.removeAttribute( 'aria-current' );
				}
			} );
		};
		window.addEventListener( 'hashchange', updateNav );
		updateNav();
	}

	const config = window.openBuilderConfig || {};
	const apiFetch = window.wp && window.wp.apiFetch;
	const { __, sprintf } = window.wp.i18n;
	const ns = '/' + ( config.restNamespace || 'openbuilder/v1' );

	if ( ! apiFetch ) {
		return;
	}

	function el( tag, attrs, children ) {
		const node = document.createElement( tag );
		Object.entries( attrs || {} ).forEach( ( [ key, value ] ) => {
			if ( 'text' === key ) {
				node.textContent = value;
			} else if ( value !== false && value !== null && value !== undefined ) {
				node.setAttribute( key, true === value ? '' : value );
			}
		} );
		( children || [] ).forEach( ( child ) => child && node.appendChild( child ) );
		return node;
	}

	function icon( name, size ) {
		const svg = document.createElementNS( 'http://www.w3.org/2000/svg', 'svg' );
		const use = document.createElementNS( 'http://www.w3.org/2000/svg', 'use' );
		svg.setAttribute( 'class', 'ob-icon' );
		svg.setAttribute( 'width', size || 16 );
		svg.setAttribute( 'height', size || 16 );
		svg.setAttribute( 'aria-hidden', 'true' );
		use.setAttribute( 'href', '#ob-icon-' + name );
		svg.appendChild( use );
		return svg;
	}

	function toast( message, tone ) {
		const node = el( 'div', { class: 'ob-toast ob-tone--' + ( tone || 'mint' ), role: 'status' }, [
			icon( 'mint' === ( tone || 'mint' ) ? 'check' : 'warning', 18 ),
			el( 'span', { text: message } ),
		] );
		document.body.appendChild( node );
		setTimeout( () => node.remove(), 4000 );
	}

	function errorMessage( error ) {
		return ( error && error.message ) || __( 'Something went wrong. Please try again.', 'openbuilder' );
	}

	/* Modules page ------------------------------------------------------- */
	document.querySelectorAll( '[data-module]' ).forEach( ( input ) => {
		input.addEventListener( 'change', () => {
			input.disabled = true;
			apiFetch( {
				path: ns + '/modules/' + encodeURIComponent( input.dataset.module ),
				method: 'POST',
				data: { active: input.checked },
			} )
				.then( ( result ) => {
					input.checked = !! result.active;
					toast( result.active ? __( 'Module switched on.', 'openbuilder' ) : __( 'Module switched off.', 'openbuilder' ) );
				} )
				.catch( ( error ) => {
					input.checked = ! input.checked;
					toast( errorMessage( error ), 'rose' );
				} )
				.finally( () => {
					input.disabled = false;
				} );
		} );
	} );

	/* Migration page ----------------------------------------------------- */
	document.querySelectorAll( '[data-run-scan]' ).forEach( ( button ) => {
		button.addEventListener( 'click', () => {
			button.disabled = true;
			button.lastChild.textContent = __( 'Scanning…', 'openbuilder' );
			apiFetch( { path: ns + '/migration/scan', method: 'POST' } )
				.then( () => window.location.reload() )
				.catch( ( error ) => {
					button.disabled = false;
					toast( errorMessage( error ), 'rose' );
				} );
		} );
	} );

	/* Theme builder conditions ------------------------------------------- */
	const dialog = document.getElementById( 'ob-conditions-dialog' );
	const conditions = config.conditions || {};

	if ( ! conditions.general ) {
		return;
	}

	// Top-level choices: "Entire site" plus the direct children of "general".
	const topLevel = [ 'general' ].concat( conditions.general.sub_conditions || [] ).filter( ( name ) => conditions[ name ] );

	// Every descendant of a condition, with its depth, for the second select.
	function descendants( name, depth, seen ) {
		const list = [];
		( ( conditions[ name ] && conditions[ name ].sub_conditions ) || [] ).forEach( ( sub ) => {
			if ( ! conditions[ sub ] || seen[ sub ] ) {
				return;
			}
			seen[ sub ] = true;
			list.push( { name: sub, depth } );
			descendants( sub, depth + 1, seen ).forEach( ( item ) => list.push( item ) );
		} );
		return list;
	}

	function parse( string ) {
		const parts = String( string ).split( '/' );
		return {
			type: 'exclude' === parts[ 0 ] ? 'exclude' : 'include',
			name: parts[ 1 ] || 'general',
			subName: parts[ 2 ] || '',
			subId: parts[ 3 ] || '',
		};
	}

	function buildString( rule ) {
		return [ rule.type, rule.name, rule.subName, rule.subId ].join( '/' ).replace( /\/+$/, '' );
	}

	function renderRule( rule, list ) {
		const row = el( 'li', { class: 'ob-rule is-' + rule.type } );

		const typeSelect = el( 'select', { 'aria-label': __( 'Include or exclude', 'openbuilder' ) }, [
			el( 'option', { value: 'include', text: __( 'Include', 'openbuilder' ) } ),
			el( 'option', { value: 'exclude', text: __( 'Exclude', 'openbuilder' ) } ),
		] );
		typeSelect.value = rule.type;

		const nameSelect = el( 'select', { 'aria-label': __( 'Where', 'openbuilder' ) } );
		topLevel.forEach( ( name ) => {
			nameSelect.appendChild( el( 'option', { value: name, text: 'general' === name ? conditions[ name ].all_label : conditions[ name ].label } ) );
		} );
		nameSelect.value = conditions[ rule.name ] ? rule.name : 'general';

		const subSelect = el( 'select', { 'aria-label': __( 'Which', 'openbuilder' ) } );
		const idInput = el( 'input', { type: 'search', 'aria-label': __( 'Specific item', 'openbuilder' ), placeholder: __( 'All', 'openbuilder' ), autocomplete: 'off' } );
		const listId = 'ob-objects-' + Math.random().toString( 36 ).slice( 2 );
		const dataList = el( 'datalist', { id: listId } );
		idInput.setAttribute( 'list', listId );

		function fillSub() {
			subSelect.textContent = '';
			const name = nameSelect.value;
			const items = descendants( name, 0, {} );
			subSelect.appendChild( el( 'option', { value: '', text: conditions[ name ].all_label } ) );
			items.forEach( ( item ) => {
				subSelect.appendChild( el( 'option', { value: item.name, text: '  '.repeat( item.depth ) + conditions[ item.name ].label } ) );
			} );
			subSelect.disabled = 0 === items.length;
		}

		function fillId() {
			const sub = conditions[ subSelect.value ];
			const targetable = !! ( sub && sub.id_object );
			idInput.disabled = ! targetable;
			if ( ! targetable ) {
				idInput.value = '';
			}
		}

		let searchTimer = 0;
		idInput.addEventListener( 'input', () => {
			clearTimeout( searchTimer );
			searchTimer = setTimeout( () => {
				if ( ! subSelect.value ) {
					return;
				}
				apiFetch( {
					path: ns + '/conditions/objects?condition=' + encodeURIComponent( subSelect.value ) + '&search=' + encodeURIComponent( idInput.value.replace( /\s*\(#\d+\)$/, '' ) ),
				} ).then( ( result ) => {
					dataList.textContent = '';
					( result.items || [] ).forEach( ( item ) => {
						dataList.appendChild( el( 'option', { value: item.text + ' (#' + item.id + ')' } ) );
					} );
				} ).catch( () => {} );
			}, 250 );
		} );

		fillSub();
		subSelect.value = rule.subName;
		if ( subSelect.value !== rule.subName ) {
			subSelect.value = '';
		}
		fillId();
		if ( rule.subId ) {
			idInput.value = '#' + rule.subId;
		}

		typeSelect.addEventListener( 'change', () => {
			row.className = 'ob-rule is-' + typeSelect.value;
		} );
		nameSelect.addEventListener( 'change', () => {
			fillSub();
			fillId();
		} );
		subSelect.addEventListener( 'change', fillId );

		const remove = el( 'button', { type: 'button', class: 'ob-icon-button ob-icon-button--danger', 'aria-label': __( 'Remove condition', 'openbuilder' ) }, [ icon( 'trash', 18 ) ] );
		remove.addEventListener( 'click', () => row.remove() );

		row.readRule = () => {
			const match = idInput.value.match( /#?(\d+)\)?\s*$/ );
			return buildString( {
				type: typeSelect.value,
				name: nameSelect.value,
				subName: subSelect.value,
				subId: idInput.disabled || ! match ? '' : match[ 1 ],
			} );
		};

		[ typeSelect, nameSelect, subSelect, idInput, remove, dataList ].forEach( ( node ) => row.appendChild( node ) );
		list.appendChild( row );
	}

	if ( dialog ) {
		const rulesList = dialog.querySelector( '[data-rules]' );
		const conflictsBox = dialog.querySelector( '[data-conflicts]' );
		const saveButton = dialog.querySelector( '[data-save-rules]' );
		let currentId = 0;

		dialog.querySelector( '[data-add-rule]' ).addEventListener( 'click', () => {
			renderRule( parse( 'include/general' ), rulesList );
		} );

		document.querySelectorAll( '[data-edit-conditions]' ).forEach( ( button ) => {
			button.addEventListener( 'click', () => {
				currentId = parseInt( button.dataset.editConditions, 10 );
				rulesList.textContent = '';
				conflictsBox.hidden = true;
				dialog.querySelector( '[data-dialog-subtitle]' ).textContent = button.dataset.title || '';
				button.disabled = true;
				apiFetch( { path: ns + '/templates/' + currentId + '/conditions' } )
					.then( ( result ) => {
						( result.conditions.filter( Boolean ).length ? result.conditions.filter( Boolean ) : [ 'include/general' ] ).forEach( ( string ) => renderRule( parse( string ), rulesList ) );
						dialog.showModal();
					} )
					.catch( ( error ) => toast( errorMessage( error ), 'rose' ) )
					.finally( () => {
						button.disabled = false;
					} );
			} );
		} );

		saveButton.addEventListener( 'click', () => {
			const strings = Array.from( rulesList.children ).map( ( row ) => row.readRule() );
			saveButton.disabled = true;
			apiFetch( {
				path: ns + '/templates/' + currentId + '/conditions',
				method: 'POST',
				data: { conditions: strings },
			} )
				.then( ( result ) => {
					if ( result.conflicts && result.conflicts.length ) {
						conflictsBox.textContent = sprintf(
							/* translators: %s: template names. */
							__( 'Saved. These templates use the same condition, so the more specific one wins: %s', 'openbuilder' ),
							result.conflicts.map( ( item ) => item.template_title ).join( ', ' )
						);
						conflictsBox.hidden = false;
						dialog.addEventListener( 'close', () => window.location.reload(), { once: true } );
						return;
					}
					dialog.close();
					window.location.reload();
				} )
				.catch( ( error ) => toast( errorMessage( error ), 'rose' ) )
				.finally( () => {
					saveButton.disabled = false;
				} );
		} );
	}

	/* Conditions as a form field (custom code) ----------------------------- */
	document.querySelectorAll( '[data-ob-rules-field]' ).forEach( ( field ) => {
		const list = field.querySelector( '[data-rules]' );
		const store = document.getElementById( field.dataset.obRulesField );
		const add = field.querySelector( '[data-add-rule]' );
		if ( ! list || ! store || ! add ) {
			return;
		}

		// A saved rule this screen does not know (its plugin may be off) is kept as it is.
		function renderRaw( string ) {
			const row = el( 'li', { class: 'ob-rule ob-rule--raw' }, [ el( 'code', { text: string } ) ] );
			const remove = el( 'button', { type: 'button', class: 'ob-icon-button ob-icon-button--danger', 'aria-label': __( 'Remove condition', 'openbuilder' ) }, [ icon( 'trash', 18 ) ] );
			remove.addEventListener( 'click', () => row.remove() );
			row.appendChild( remove );
			row.readRule = () => string;
			list.appendChild( row );
		}

		const sync = () => {
			store.value = Array.from( list.children ).map( ( row ) => row.readRule() ).join( '\n' );
		};

		store.value.split( '\n' ).map( ( line ) => line.trim() ).filter( Boolean ).forEach( ( string ) => {
			const rule = parse( string );
			if ( conditions[ rule.name ] && ( ! rule.subName || conditions[ rule.subName ] ) ) {
				renderRule( rule, list );
			} else {
				renderRaw( string );
			}
		} );

		add.addEventListener( 'click', () => {
			renderRule( parse( 'include/general' ), list );
			sync();
		} );
		[ 'change', 'input' ].forEach( ( type ) => list.addEventListener( type, sync ) );
		list.addEventListener( 'click', () => setTimeout( sync, 0 ) );
		if ( store.form ) {
			store.form.addEventListener( 'submit', sync );
		}

		// The plain text field stays as the fallback when this script does not run.
		field.hidden = false;
		const fallback = store.closest( '[data-ob-rules-fallback]' );
		( fallback || store ).hidden = true;
	} );
}() );

/* Theme Builder: filter template types with the tab bar; the hash keeps the choice. */
( function () {
	const bar = document.querySelector( '[data-tb-tabs]' );
	if ( ! bar ) {
		return;
	}
	const tabs = Array.from( bar.querySelectorAll( '[data-tb-filter]' ) );
	const groups = Array.from( document.querySelectorAll( '[data-tb-type]' ) );
	const show = ( type ) => {
		if ( ! tabs.some( ( tab ) => tab.dataset.tbFilter === type ) ) {
			type = 'all';
		}
		tabs.forEach( ( tab ) => {
			const on = tab.dataset.tbFilter === type;
			tab.classList.toggle( 'is-active', on );
			tab.setAttribute( 'aria-selected', on ? 'true' : 'false' );
		} );
		groups.forEach( ( group ) => {
			group.hidden = 'all' !== type && group.dataset.tbType !== type;
		} );
	};
	bar.addEventListener( 'click', ( event ) => {
		const tab = event.target.closest( '[data-tb-filter]' );
		if ( ! tab ) {
			return;
		}
		event.preventDefault();
		history.replaceState( null, '', '#' + tab.dataset.tbFilter );
		show( tab.dataset.tbFilter );
	} );
	show( window.location.hash.slice( 1 ) || 'all' );
}() );
