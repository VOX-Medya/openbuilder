/* OpenBuilder admin screens. No build step: plain ES2017 on top of wp.apiFetch, wp.i18n and conditions-picker.js. */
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

	/* Copy buttons (shortcode column) ------------------------------------ */
	document.querySelectorAll( '[data-ob-copy]' ).forEach( ( button ) => {
		button.addEventListener( 'click', () => {
			const label = button.textContent;
			const done = () => {
				button.textContent = __( 'Copied', 'openbuilder' );
				setTimeout( () => {
					button.textContent = label;
				}, 1500 );
			};
			if ( navigator.clipboard && navigator.clipboard.writeText ) {
				navigator.clipboard.writeText( button.getAttribute( 'data-ob-copy' ) ).then( done );
			}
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

	if ( ! conditions.general || ! window.openBuilderRulePicker ) {
		return;
	}

	// The rule rows come from conditions-picker.js, which the editor uses too.
	const picker = window.openBuilderRulePicker( conditions, {
		search: ( condition, text ) => apiFetch( { path: ns + '/conditions/objects?condition=' + encodeURIComponent( condition ) + '&search=' + encodeURIComponent( text ) } ),
		label: ( condition, id ) => apiFetch( { path: ns + '/conditions/label?condition=' + encodeURIComponent( condition ) + '&id=' + encodeURIComponent( id ) } ),
		removeIcon: () => icon( 'trash', 18 ),
	} );
	const parse = picker.parse;
	const renderRule = picker.renderRule;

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

		const sync = () => {
			store.value = Array.from( list.children ).map( ( row ) => row.readRule() ).join( '\n' );
		};

		store.value.split( '\n' ).map( ( line ) => line.trim() ).filter( Boolean ).forEach( ( string ) => picker.render( string, list ) );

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
			group.hidden = 'all' === type ? 'trash' === group.dataset.tbType : group.dataset.tbType !== type;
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
	// Switching the language keeps the selected type tab.
	document.addEventListener( 'click', ( event ) => {
		const link = event.target.closest( 'a[data-ob-lang]' );
		if ( link && window.location.hash ) {
			link.href = link.href.split( '#' )[ 0 ] + window.location.hash;
		}
	} );
}() );

/* Theme Builder: "Add new template" in two steps, first the type, then the name. */
( function () {
	const dialog = document.getElementById( 'ob-new-template' );
	if ( ! dialog ) {
		return;
	}
	const stepType = dialog.querySelector( '[data-nt-step="type"]' );
	const stepName = dialog.querySelector( '[data-nt-step="name"]' );
	const title = dialog.querySelector( '[data-nt-title]' );
	const stepLabel = dialog.querySelector( '[data-nt-steplabel]' );
	const chosen = dialog.querySelector( '[data-nt-chosen]' );
	const input = dialog.querySelector( '[data-nt-name]' );
	const back = dialog.querySelector( '[data-nt-back]' );
	const create = dialog.querySelector( '[data-nt-create]' );
	let current = null;

	const go = ( step ) => {
		const first = 'type' === step;
		stepType.hidden = ! first;
		stepName.hidden = first;
		back.hidden = first;
		create.hidden = first;
		title.textContent = first ? title.dataset.step1 : title.dataset.step2;
		stepLabel.textContent = first ? stepLabel.dataset.step1 : stepLabel.dataset.step2;
		if ( first ) {
			const focus = current || stepType.querySelector( '[data-nt-type]' );
			if ( focus ) {
				focus.focus();
			}
		} else {
			input.focus();
		}
	};

	const pick = ( button ) => {
		current = button;
		chosen.replaceChildren(
			button.querySelector( '.ob-badge-icon' ).cloneNode( true ),
			button.querySelector( '.ob-nt__type-text' ).cloneNode( true )
		);
		input.value = '';
		input.placeholder = button.dataset.label;
		create.disabled = false;
		go( 'name' );
	};

	const submit = () => {
		if ( ! current ) {
			return;
		}
		const url = new URL( current.dataset.url, window.location.href );
		const name = input.value.trim();
		if ( name ) {
			url.searchParams.set( 'post_data[post_title]', name );
		}
		create.disabled = true;
		window.location.assign( url.toString() );
	};

	document.addEventListener( 'click', ( event ) => {
		const opener = event.target.closest( '[data-ob-new-template]' );
		if ( ! opener ) {
			return;
		}
		const type = opener.dataset.obNewTemplate;
		const button = type ? dialog.querySelector( '[data-nt-type="' + CSS.escape( type ) + '"]' ) : null;
		if ( type && ! button ) {
			return; // Unknown type: follow the link.
		}
		event.preventDefault();
		current = null;
		dialog.showModal();
		if ( button ) {
			pick( button );
		} else {
			go( 'type' );
		}
	} );

	stepType.addEventListener( 'click', ( event ) => {
		const button = event.target.closest( '[data-nt-type]' );
		if ( button ) {
			pick( button );
		}
	} );
	back.addEventListener( 'click', () => go( 'type' ) );
	create.addEventListener( 'click', submit );
	input.addEventListener( 'keydown', ( event ) => {
		if ( 'Enter' === event.key ) {
			event.preventDefault();
			submit();
		}
	} );
}() );

/* Links that cannot be undone ask first. */
document.addEventListener( 'click', ( event ) => {
	const link = event.target.closest( 'a[data-ob-confirm]' );
	if ( link && ! window.confirm( link.dataset.obConfirm ) ) {
		event.preventDefault();
	}
} );
