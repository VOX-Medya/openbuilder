/** Editor for the public e_display_conditions grouped JSON format. */
( function ( $ ) {
	'use strict';
	// Elementor may announce elementor:init before this script runs (a preloaded document opens at once),
	// so run as well when the editor already has its document, once.
	function onEditorInit( callback ) {
		var done = false;
		function run() {
			if ( ! done ) {
				done = true;
				callback();
			}
		}
		window.jQuery( window ).on( 'elementor:init', run );
		if ( window.elementor && window.elementor.documents && window.elementor.documents.getCurrent && window.elementor.documents.getCurrent() ) {
			run();
		}
	}

	var schema = window.obDisplayConditions;
	if ( ! schema ) { return; }
	var __ = window.wp.i18n.__, sprintf = window.wp.i18n.sprintf, _n = window.wp.i18n._n;
	var setting = 'e_display_conditions', activeContainer, observedSettings, modal, serial = 0;
	var definitions = new Map( schema.conditions.map( function ( item ) { return [ item.name, item ]; } ) );

	// All variable content is assigned through textContent/value, never HTML.
	function node( tag, className, text ) {
		var result = document.createElement( tag );
		if ( className ) { result.className = className; }
		if ( text !== undefined ) { result.textContent = text; }
		return result;
	}
	function button( text, action, className ) {
		var result = node( 'button', className || 'ob-dc-btn', text );
		result.type = 'button'; result.addEventListener( 'click', action ); return result;
	}
	// Icon-only button; the text stays available to screen readers and as a tooltip.
	function iconButton( text, icon, action, className ) {
		var result = node( 'button', 'ob-dc-icon-btn' + ( className ? ' ' + className : '' ) ), glyph = node( 'i', icon );
		glyph.setAttribute( 'aria-hidden', 'true' ); result.appendChild( glyph );
		result.type = 'button'; result.title = text; result.setAttribute( 'aria-label', text ); result.addEventListener( 'click', action ); return result;
	}
	// A select with a visible label above it, so every control of a rule lines up.
	function labelled( text, control ) {
		var wrap = node( 'div', 'ob-dc-field' ), label = node( 'label', '', text );
		control.id = 'ob-dc-field-' + ( ++serial ); label.htmlFor = control.id; wrap.append( label, control ); return wrap;
	}
	function read( value ) {
		if ( ! Array.isArray( value ) || ! value.length || ! value[ 0 ] ) { return []; }
		var groups = JSON.parse( value[ 0 ] );
		if ( ! Array.isArray( groups ) ) { throw new Error( 'Invalid rules' ); }
		if ( groups.length && groups.every( function ( rule ) { return rule && typeof rule.condition === 'string'; } ) ) { groups = [ groups ]; }
		if ( ! groups.every( function ( group ) {
			return Array.isArray( group ) && group.every( function ( rule ) { return rule && typeof rule.condition === 'string'; } );
		} ) ) { throw new Error( 'Invalid groups' ); }
		return groups;
	}
	function summary() {
		var text;
		try {
			var count = read( activeContainer.settings.get( setting ) ).reduce( function ( total, group ) { return total + group.length; }, 0 );
			text = count ? sprintf( _n( '%d rule', '%d rules', count, 'openbuilder' ), count ) : __( 'No rules', 'openbuilder' );
		} catch ( error ) { text = __( 'Invalid saved rules', 'openbuilder' ); }
		document.querySelectorAll( '.ob-display-conditions__summary' ).forEach( function ( label ) {
			if ( label.textContent !== text ) { label.textContent = text; }
		} );
	}
	function track( container ) {
		if ( ! container || ! container.settings ) { return; }
		if ( observedSettings !== container.settings ) {
			if ( observedSettings ) { observedSettings.off( 'change:' + setting, summary ); }
			observedSettings = container.settings;
			observedSettings.on( 'change:' + setting, summary );
		}
		activeContainer = container; summary();
	}
	function select( options, value ) {
		var input = node( 'select' );
		var groups = {};
		options.forEach( function ( option ) {
			var item = node( 'option', '', option.label ), parent = input;
			item.value = option.value;
			if ( option.group ) {
				if ( ! groups[ option.group ] ) { groups[ option.group ] = node( 'optgroup' ); groups[ option.group ].label = option.group; input.appendChild( groups[ option.group ] ); }
				parent = groups[ option.group ];
			}
			parent.appendChild( item );
		} );
		if ( value !== undefined && ! options.some( function ( option ) { return String( option.value ) === String( value ); } ) ) {
			var legacy = node( 'option', '', String( value ) ); legacy.value = value; input.appendChild( legacy );
		}
		if ( value !== undefined ) { input.value = value; }
		return input;
	}
	function defaultRule( name ) {
		var definition = definitions.get( name || 'login_status' );
		var rule = { condition: definition.name, comparator: definition.comparators.length ? definition.comparators[ 0 ].value : '' };
		definition.fields.forEach( function ( field ) {
			if ( field.default !== undefined && field.default !== null ) { rule[ field.key ] = field.default; return; }
			rule[ field.key ] = field.type === 'autocomplete' || field.type === 'multi-select' ? [] : field.type === 'select' ? field.options[ 0 ].value : field.type === 'number' ? 0 : '';
		} );
		return rule;
	}
	function autocomplete( parent, field, rule ) {
		var selected = node( 'div', 'ob-dc-selected' ), search = node( 'input' ), results = node( 'div', 'ob-dc-results' );
		var message = node( 'span', 'ob-dc-message' ), labels = new Map(), timer, requestNumber = 0;
		var values = Array.isArray( rule[ field.key ] ) ? rule[ field.key ] : [];
		var requestData = { autocomplete: field.autocomplete, object_type: field.autocomplete.query.post_type ? [ field.autocomplete.query.post_type ] : [] };
		function draw() {
			selected.replaceChildren();
			values.forEach( function ( item ) {
				selected.appendChild( button( ( labels.get( String( item.id ) ) || String( item.id ) ) + ' ×', function () {
					values = values.filter( function ( value ) { return String( value.id ) !== String( item.id ); } );
					rule[ field.key ] = values; draw();
				}, 'ob-dc-chip' ) );
			} );
		}
		search.type = 'search'; search.placeholder = __( 'Type to search', 'openbuilder' );
		search.setAttribute( 'aria-label', field.label ); message.setAttribute( 'aria-live', 'polite' );
		values.forEach( function ( item ) { if ( item && item.text ) { labels.set( String( item.id ), String( item.text ) ); } } );
		parent.append( selected, search, results, message ); draw();
		if ( values.length ) {
			// The endpoint answers at most 20 ids per request; term pickers
			// name their taxonomy, so ids are term_id values already.
			for ( var offset = 0; offset < values.length; offset += 20 ) {
			window.elementorCommon.ajax.addRequest( 'openbuilder_query_titles', {
				data: Object.assign( {}, requestData, { id: values.slice( offset, offset + 20 ).map( function ( item ) { return item.id; } ) } ),
				success: function ( titles ) {
					Object.keys( titles ).forEach( function ( id ) { labels.set( String( id ), titles[ id ] ); } ); draw();
				},
				error: function () { message.textContent = __( 'Could not load saved titles. IDs are preserved.', 'openbuilder' ); },
			} );
			}
		}
		search.addEventListener( 'input', function () {
			clearTimeout( timer ); var sequence = ++requestNumber, q = search.value.trim(); results.replaceChildren(); message.textContent = '';
			if ( ! q ) { return; }
			timer = setTimeout( function () {
				if ( ! parent.isConnected ) { return; }
				message.textContent = __( 'Searching…', 'openbuilder' );
				window.elementorCommon.ajax.addRequest( 'openbuilder_query_search', {
					data: Object.assign( {}, requestData, { q: q } ),
					success: function ( response ) {
						if ( sequence !== requestNumber || ! parent.isConnected ) { return; }
						results.replaceChildren();
						( response.results || [] ).forEach( function ( item ) {
							labels.set( String( item.id ), item.text );
							results.appendChild( button( item.text, function () {
								if ( ! values.some( function ( value ) { return String( value.id ) === String( item.id ); } ) ) { values = values.concat( [ { id: item.id, text: item.text } ] ); }
								rule[ field.key ] = values; draw(); search.value = ''; ++requestNumber; results.replaceChildren(); message.textContent = '';
							}, 'ob-dc-result' ) );
						} );
						message.textContent = results.childElementCount ? '' : __( 'No results', 'openbuilder' );
					},
					error: function () { if ( sequence === requestNumber ) { message.textContent = __( 'Search failed. Please try again.', 'openbuilder' ); } },
				} );
			}, 250 );
		} );
	}
	function validDate( value ) {
		var match = /^(\d{2})-(\d{2})-(\d{4})$/.exec( value );
		var date = match && new Date( value.slice( 6 ) + '-' + match[ 1 ] + '-' + match[ 2 ] + 'T00:00:00Z' );
		return !! ( match && ! isNaN( date ) && date.getUTCMonth() + 1 === Number( match[ 1 ] ) && date.getUTCDate() === Number( match[ 2 ] ) );
	}
	function validRule( rule ) {
		var definition = definitions.get( rule.condition );
		return ! definition || definition.fields.every( function ( field ) {
			var value = rule[ field.key ];
			if ( field.type === 'date' ) { return typeof value === 'string' && validDate( value ); }
			if ( field.type === 'time' ) { return typeof value === 'string' && validDate( value.slice( 0, 10 ) ) && /^\d{2}-\d{2}-\d{4} ([01]\d|2[0-3]):[0-5]\d$/.test( value ); }
			if ( field.type === 'time-of-day' ) { return typeof value === 'string' && /^([01]\d|2[0-3]):[0-5]\d$/.test( value ); }
			if ( field.dateWhen && field.dateWhen.includes( rule.comparator ) ) { return typeof value === 'string' && validDate( value ); }
			if ( field.type === 'multi-select' || field.type === 'autocomplete' ) { return Array.isArray( value ) && value.length > 0; }
			return true;
		} );
	}
	function renderField( parent, field, rule ) {
		var wrap = node( 'div', 'ob-dc-field' ), label = node( 'label', '', field.label ), input;
		// The value field of the meta conditions becomes a date picker for the
		// date comparators, and is optional while a comparator ignores it.
		var asDate = ! ! field.dateWhen && field.dateWhen.includes( rule.comparator );
		var optional = ! ! field.optionalWhen && field.optionalWhen.includes( rule.comparator );
		parent.appendChild( wrap ); wrap.appendChild( label );
		if ( field.type === 'autocomplete' ) { autocomplete( wrap, field, rule ); return; }
		if ( field.type === 'multi-select' ) {
			var list = node( 'div', 'ob-dc-checkboxes' ); list.setAttribute( 'role', 'group' ); list.setAttribute( 'aria-label', field.label ); wrap.appendChild( list );
			var values = Array.isArray( rule[ field.key ] ) ? rule[ field.key ].slice() : [];
			var options = field.options.slice();
			values.forEach( function ( value ) { if ( ! options.some( function ( option ) { return option.value === value; } ) ) { options.push( { value: value, label: value } ); } } );
			options.forEach( function ( option ) {
				var item = node( 'label' ), checkbox = node( 'input' ); checkbox.type = 'checkbox'; checkbox.checked = values.includes( option.value );
				checkbox.addEventListener( 'change', function () {
					values = checkbox.checked ? values.concat( [ option.value ] ) : values.filter( function ( value ) { return value !== option.value; } ); rule[ field.key ] = values;
				} ); item.append( checkbox, document.createTextNode( option.label ) ); list.appendChild( item );
			} ); return;
		}
		input = field.type === 'select' ? select( field.options, rule[ field.key ] ) : node( 'input' );
		input.id = 'ob-dc-field-' + ( ++serial ); label.htmlFor = input.id;
		if ( field.type !== 'select' ) {
			input.type = field.type === 'date' || asDate ? 'text' : field.type === 'time-of-day' ? 'time' : field.type;
			input.value = rule[ field.key ] === undefined ? '' : rule[ field.key ];
			if ( field.type === 'date' || asDate ) { input.placeholder = schema.formats.date; input.pattern = '\\d{2}-\\d{2}-\\d{4}'; }
			if ( field.type === 'number' ) { input.min = '0'; input.step = 'any'; }
			if ( field.type === 'time' ) { input.value = String( rule[ field.key ] || '' ).slice( -5 ); }
			input.required = ! optional;
		}
		input.addEventListener( 'input', function () {
			var value = input.value;
			if ( field.type === 'time' && value ) {
				// Preserve a saved date prefix; the checker only compares the time.
				var prefix = /^\d{2}-\d{2}-\d{4} /.test( rule[ field.key ] || '' ) ? rule[ field.key ].slice( 0, 11 ) : '01-01-2000 ';
				value = prefix + value;
			}
			rule[ field.key ] = field.type === 'number' && value !== '' ? Number( value ) : value;
			if ( field.type === 'date' || asDate ) {
				input.setCustomValidity( validDate( value ) ? '' : __( 'Enter a valid date in MM-DD-YYYY format.', 'openbuilder' ) );
			}
		} );
		wrap.appendChild( input );
		if ( field.type === 'text' && field.options.length ) {
			var suggestions = node( 'datalist' ); suggestions.id = input.id + '-options'; input.setAttribute( 'list', suggestions.id );
			field.options.forEach( function ( option ) { var item = node( 'option', '', option.label ); item.value = option.value; suggestions.appendChild( item ); } ); wrap.appendChild( suggestions );
		}
	}
	function open( trigger, container ) {
		if ( modal ) { return; }
		var groups, invalid = false;
		try { groups = read( container.settings.get( setting ) ); } catch ( error ) { groups = []; invalid = true; }
		modal = node( 'dialog', 'ob-display-conditions-modal' );
		var dialog = modal, form = node( 'form' ), title = node( 'h2', '', __( 'Display Conditions', 'openbuilder' ) ), header = node( 'header', 'ob-dc-header' );
		title.id = 'ob-display-conditions-title'; dialog.setAttribute( 'aria-labelledby', title.id );
		var body = node( 'div', 'ob-dc-groups' ), errorMessage = node( 'p', 'ob-dc-error' ); errorMessage.setAttribute( 'role', 'alert' );
		var footer = node( 'footer' ), save = node( 'button', 'ob-dc-btn ob-dc-btn--primary', __( 'Save', 'openbuilder' ) ); save.type = 'submit';
		function close() { dialog.close(); }
		dialog.addEventListener( 'close', function () { dialog.remove(); modal = null; if ( trigger.isConnected ) { trigger.focus(); } } );
		function render( focusLast ) {
			body.replaceChildren();
			groups.forEach( function ( group, groupIndex ) {
				if ( groupIndex ) { body.appendChild( node( 'div', 'ob-dc-join ob-dc-join--or', __( 'OR', 'openbuilder' ) ) ); }
				var section = node( 'section', 'ob-dc-group' ), head = node( 'div', 'ob-dc-group__head' ), rules = node( 'div', 'ob-dc-group__rules' );
				/* translators: %d: number of the group. */
				var groupName = sprintf( __( 'Group %d', 'openbuilder' ), groupIndex + 1 );
				section.setAttribute( 'aria-label', groupName ); body.appendChild( section );
				head.append( node( 'span', 'ob-dc-group__title', groupName ), iconButton( __( 'Remove group', 'openbuilder' ), 'eicon-trash-o', function () { groups.splice( groupIndex, 1 ); render( true ); }, 'ob-dc-icon-btn--danger' ) );
				section.append( head, rules );
				group.forEach( function ( rule, rowIndex ) {
					if ( rowIndex ) { rules.appendChild( node( 'div', 'ob-dc-join ob-dc-join--and', __( 'AND', 'openbuilder' ) ) ); }
					var row = node( 'div', 'ob-dc-row' ), condition = node( 'select' ), definition = definitions.get( rule.condition );
					condition.setAttribute( 'aria-label', __( 'Condition', 'openbuilder' ) );
					schema.groups.forEach( function ( category ) {
						var optgroup = node( 'optgroup' ); optgroup.label = category.label;
						schema.conditions.filter( function ( item ) { return item.group === category.value; } ).forEach( function ( item ) { var option = node( 'option', '', item.label ); option.value = item.name; optgroup.appendChild( option ); } ); condition.appendChild( optgroup );
					} );
					if ( ! definition ) { var unknown = node( 'option', '', rule.condition ); unknown.value = rule.condition; condition.appendChild( unknown ); }
					condition.value = rule.condition;
					condition.addEventListener( 'change', function () { group[ rowIndex ] = defaultRule( condition.value ); render(); } ); row.appendChild( labelled( __( 'Condition', 'openbuilder' ), condition ) );
					if ( definition ) {
						// Rules registered by add-ons may have no comparator at all.
						if ( definition.comparators.length ) {
							var comparator = select( definition.comparators, rule.comparator ); comparator.setAttribute( 'aria-label', __( 'Comparator', 'openbuilder' ) );
							comparator.addEventListener( 'change', function () { rule.comparator = comparator.value; render(); } ); row.appendChild( labelled( __( 'Comparator', 'openbuilder' ), comparator ) );
						}
						definition.fields.forEach( function ( field ) { renderField( row, field, rule ); } );
						if ( definition.note ) { row.appendChild( node( 'p', 'ob-dc-note', definition.note ) ); }
					} else { row.appendChild( node( 'p', '', __( 'Unknown condition. Its saved values will be preserved.', 'openbuilder' ) ) ); }
					row.appendChild( iconButton( __( 'Remove rule', 'openbuilder' ), 'eicon-close', function () { group.splice( rowIndex, 1 ); if ( ! group.length ) { groups.splice( groupIndex, 1 ); } render( true ); }, 'ob-dc-row__remove' ) ); rules.appendChild( row );
				} );
				var addRule = button( '', function () { group.push( defaultRule() ); render( true ); }, 'ob-dc-link' ), plus = node( 'i', 'eicon-plus' );
				plus.setAttribute( 'aria-hidden', 'true' ); addRule.append( plus, document.createTextNode( __( 'Add rule', 'openbuilder' ) ) ); section.appendChild( addRule );
			} );
			if ( focusLast ) { var controls = body.querySelectorAll( 'select' ); if ( controls.length ) { controls[ controls.length - 1 ].focus(); } else { addGroup.focus(); } }
		}
		var addGroup = button( '', function () { groups.push( [ defaultRule() ] ); render( true ); }, 'ob-dc-add-group' ), addIcon = node( 'i', 'eicon-plus' );
		addIcon.setAttribute( 'aria-hidden', 'true' ); addGroup.append( addIcon, document.createTextNode( __( 'Add OR group', 'openbuilder' ) ) );
		footer.append( button( __( 'Cancel', 'openbuilder' ), close ), save );
		header.append( title, iconButton( __( 'Close', 'openbuilder' ), 'eicon-close', close ) );
		form.append( header, node( 'p', 'ob-dc-intro', __( 'All rules in a group must match. Any matching group displays the element. Current date, day and time use UTC; the Date Range and Weekday & Time conditions use the site timezone.', 'openbuilder' ) ), body, addGroup, errorMessage, footer );
		dialog.appendChild( form ); document.body.appendChild( dialog ); render();
		if ( invalid ) { errorMessage.textContent = __( 'Saved rules could not be read. Cancel to preserve them.', 'openbuilder' ); save.disabled = true; addGroup.disabled = true; }
		form.addEventListener( 'submit', async function ( event ) {
			event.preventDefault(); if ( invalid || ! form.reportValidity() ) { return; }
			if ( ! groups.every( function ( group ) { return group.every( validRule ); } ) ) {
				errorMessage.textContent = __( 'Complete every rule: select at least one value and enter valid dates and times.', 'openbuilder' ); return;
			}
			save.disabled = true;
			try {
				var json = JSON.stringify( groups.filter( function ( group ) { return group.length; } ) );
				await window.$e.run( 'document/elements/settings', { container: container, settings: { e_display_conditions: [ json ] } } );
				summary(); close();
			} catch ( error ) { errorMessage.textContent = __( 'Could not save conditions. Please try again.', 'openbuilder' ); save.disabled = false; }
		} );
		dialog.showModal();
	}
	onEditorInit( function () {
		[ 'widget', 'section', 'column', 'container' ].forEach( function ( type ) {
			window.elementor.hooks.addAction( 'panel/open_editor/' + type, function ( panel, model, view ) { track( view.getContainer() ); } );
		} );
		// Controls are rendered lazily when their Advanced tab is opened.
		new MutationObserver( function () { if ( activeContainer && document.querySelector( '.ob-display-conditions__summary' ) ) { summary(); } } ).observe( document.getElementById( 'elementor-panel' ) || document.body, { childList: true, subtree: true } );
		$( document ).on( 'click', '.ob-display-conditions__open', function ( event ) {
			event.preventDefault();
			var page = window.elementor.getPanelView().getCurrentPageView();
			var view = page && page.getOption( 'editedElementView' );
			if ( view ) { track( view.getContainer() ); }
			if ( activeContainer ) { open( this, activeContainer ); }
		} );
	} );
}( jQuery ) );
