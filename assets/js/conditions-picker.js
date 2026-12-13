/**
 * Rule picker for template conditions ("include / singular / page / #12").
 *
 * Shared by the Theme Builder screen, the custom code screen and the editor. No build step: plain ES2017
 * on top of wp.i18n.
 *
 * window.openBuilderRulePicker( conditions, options ) returns { parse, renderRule }.
 *   conditions  the conditions tree from the server (name => label, all_label, sub_conditions, id_object)
 *   options     search( condition, text ) => Promise of { items: [ { id, text } ] }
 *               label( condition, id ) => Promise of { label } for a saved item, shown as "Title (#id)" (optional)
 *               removeIcon() => a node for the remove button (optional)
 */
( function () {
	'use strict';

	const { __ } = window.wp.i18n;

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

	window.openBuilderRulePicker = function ( conditions, options ) {
		options = options || {};

		// Top-level choices: "Entire site" plus the direct children of "general".
		const topLevel = [ 'general' ].concat( ( conditions.general && conditions.general.sub_conditions ) || [] ).filter( ( name ) => conditions[ name ] );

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

		// Whether this screen can show a saved rule (its plugin may be switched off).
		function knows( rule ) {
			return !! ( conditions[ rule.name ] && ( ! rule.subName || conditions[ rule.subName ] ) );
		}

		function removeButton( row ) {
			const remove = el( 'button', { type: 'button', class: 'ob-icon-button ob-icon-button--danger', 'aria-label': __( 'Remove condition', 'openbuilder' ) }, [ options.removeIcon ? options.removeIcon() : el( 'span', { 'aria-hidden': 'true', text: '×' } ) ] );
			remove.addEventListener( 'click', () => row.remove() );
			return remove;
		}

		// A saved rule this screen does not know is shown as text and kept as it is.
		function renderRaw( string, list ) {
			const row = el( 'li', { class: 'ob-rule ob-rule--raw' }, [ el( 'code', { text: string } ) ] );
			row.appendChild( removeButton( row ) );
			row.readRule = () => string;
			list.appendChild( row );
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
					subSelect.appendChild( el( 'option', { value: item.name, text: '  '.repeat( item.depth ) + conditions[ item.name ].label } ) );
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
					if ( ! subSelect.value || ! options.search ) {
						return;
					}
					options.search( subSelect.value, idInput.value.replace( /\s*\(#\d+\)$/, '' ) ).then( ( result ) => {
						dataList.textContent = '';
						( ( result && result.items ) || [] ).forEach( ( item ) => {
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
				const shown = '#' + rule.subId;
				idInput.value = shown;
				// The saved rule holds only the id: look the title up, unless the user already typed.
				if ( options.label && rule.subName ) {
					options.label( rule.subName, rule.subId ).then( ( result ) => {
						if ( result && result.label && idInput.value === shown ) {
							idInput.value = result.label + ' (#' + rule.subId + ')';
						}
					} ).catch( () => {} );
				}
			}

			typeSelect.addEventListener( 'change', () => {
				row.className = 'ob-rule is-' + typeSelect.value;
			} );
			nameSelect.addEventListener( 'change', () => {
				fillSub();
				fillId();
			} );
			subSelect.addEventListener( 'change', fillId );

			row.readRule = () => {
				const match = idInput.value.match( /#?(\d+)\)?\s*$/ );
				return buildString( {
					type: typeSelect.value,
					name: nameSelect.value,
					subName: subSelect.value,
					subId: idInput.disabled || ! match ? '' : match[ 1 ],
				} );
			};

			[ typeSelect, nameSelect, subSelect, idInput, removeButton( row ), dataList ].forEach( ( node ) => row.appendChild( node ) );
			list.appendChild( row );
		}

		// Shows a saved rule: with the selects when this screen knows it, as text otherwise.
		function render( string, list ) {
			const rule = parse( string );
			if ( knows( rule ) ) {
				renderRule( rule, list );
			} else {
				renderRaw( string, list );
			}
		}

		function read( list ) {
			return Array.from( list.children ).map( ( row ) => row.readRule() ).filter( Boolean );
		}

		return { parse, render, renderRule, read };
	};
}() );
