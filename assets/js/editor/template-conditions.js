/**
 * Display conditions of a theme template, edited without leaving the editor.
 *
 * Opens from the "Edit conditions" button in the template's settings. Uses the rule picker of the Theme
 * Builder screen (conditions-picker.js) and the same REST routes.
 */
( function () {
	'use strict';

	const config = window.openBuilderTemplateConditions || {};
	const apiFetch = window.wp && window.wp.apiFetch;

	if ( ! apiFetch || ! window.openBuilderRulePicker || ! config.conditions || ! config.conditions.general ) {
		return;
	}

	const { __, sprintf } = window.wp.i18n;
	const ns = '/' + ( config.restNamespace || 'openbuilder/v1' );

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

	const picker = window.openBuilderRulePicker( config.conditions, {
		search: ( condition, text ) => apiFetch( { path: ns + '/conditions/objects?condition=' + encodeURIComponent( condition ) + '&search=' + encodeURIComponent( text ) } ),
		label: ( condition, id ) => apiFetch( { path: ns + '/conditions/label?condition=' + encodeURIComponent( condition ) + '&id=' + encodeURIComponent( id ) } ),
		removeIcon: () => el( 'i', { class: 'eicon-trash-o', 'aria-hidden': 'true' } ),
	} );

	let dialog = null;
	let list = null;
	let notice = null;
	let saveButton = null;
	let currentId = 0;
	let opener = null;

	function toast( message ) {
		const editor = window.elementor;
		if ( editor && editor.notifications && editor.notifications.showToast ) {
			editor.notifications.showToast( { message } );
		}
	}

	function errorMessage( error ) {
		return ( error && error.message ) || __( 'Something went wrong. Please try again.', 'openbuilder' );
	}

	function documentId() {
		const editor = window.elementor || {};
		try {
			return parseInt( editor.documents.getCurrent().id, 10 ) || 0;
		} catch ( error ) {
			return parseInt( ( editor.config && editor.config.document && editor.config.document.id ) || 0, 10 ) || 0;
		}
	}

	function save() {
		saveButton.disabled = true;
		apiFetch( {
			path: ns + '/templates/' + currentId + '/conditions',
			method: 'POST',
			data: { conditions: picker.read( list ) },
		} )
			.then( ( result ) => {
				if ( result.conflicts && result.conflicts.length ) {
					notice.textContent = sprintf(
						/* translators: %s: template names. */
						__( 'Saved. These templates use the same condition, so the more specific one wins: %s', 'openbuilder' ),
						result.conflicts.map( ( item ) => item.template_title ).join( ', ' )
					);
					notice.hidden = false;
					return;
				}
				dialog.close();
				toast( __( 'Conditions saved.', 'openbuilder' ) );
			} )
			.catch( ( error ) => {
				notice.textContent = errorMessage( error );
				notice.hidden = false;
			} )
			.finally( () => {
				saveButton.disabled = false;
			} );
	}

	function build() {
		if ( dialog ) {
			return;
		}
		list = el( 'ol', { class: 'ob-rules' } );
		notice = el( 'div', { class: 'ob-editor-conditions__notice', role: 'status', hidden: true } );
		saveButton = el( 'button', { type: 'button', class: 'ob-editor-conditions__button ob-editor-conditions__button--primary', text: __( 'Save', 'openbuilder' ) } );

		const add = el( 'button', { type: 'button', class: 'ob-editor-conditions__button', text: __( 'Add a condition', 'openbuilder' ) } );
		const cancel = el( 'button', { type: 'button', class: 'ob-editor-conditions__button', text: __( 'Cancel', 'openbuilder' ) } );

		dialog = el( 'dialog', { class: 'ob-editor-conditions', 'aria-labelledby': 'ob-editor-conditions-title' }, [
			el( 'header', { class: 'ob-editor-conditions__head' }, [
				el( 'h2', { id: 'ob-editor-conditions-title', text: __( 'Where should this template show?', 'openbuilder' ) } ),
			] ),
			el( 'div', { class: 'ob-editor-conditions__body' }, [ list, add, notice ] ),
			el( 'footer', { class: 'ob-editor-conditions__foot' }, [ cancel, saveButton ] ),
		] );

		add.addEventListener( 'click', () => picker.renderRule( picker.parse( 'include/general' ), list ) );
		cancel.addEventListener( 'click', () => dialog.close() );
		// The editor's own Escape shortcut swallows the native cancel, so Escape closes the dialog here, like Cancel.
		dialog.addEventListener( 'keydown', ( event ) => {
			if ( 'Escape' === event.key ) {
				event.preventDefault();
				event.stopPropagation();
				dialog.close();
			}
		} );
		dialog.addEventListener( 'cancel', ( event ) => {
			event.preventDefault();
			dialog.close();
		} );
		// Focus goes back to the button that opened the dialog.
		dialog.addEventListener( 'close', () => {
			if ( opener && opener.isConnected && opener.focus ) {
				opener.focus();
			}
			opener = null;
		} );
		saveButton.addEventListener( 'click', save );
		document.body.appendChild( dialog );
	}

	function open() {
		build();
		currentId = documentId();
		if ( ! currentId || dialog.open ) {
			return;
		}
		opener = document.activeElement && document.activeElement !== document.body ? document.activeElement : null;
		list.textContent = '';
		notice.hidden = true;
		apiFetch( { path: ns + '/templates/' + currentId + '/conditions' } )
			.then( ( result ) => {
				const saved = ( result.conditions || [] ).filter( Boolean );
				( saved.length ? saved : [ 'include/general' ] ).forEach( ( string ) => picker.render( string, list ) );
				dialog.showModal();
			} )
			.catch( ( error ) => toast( errorMessage( error ) ) );
	}

	function bind() {
		const editor = window.elementor;
		if ( editor && editor.channels && editor.channels.editor ) {
			editor.channels.editor.on( 'openbuilder:conditions:open', open );
		}
	}

	if ( window.elementor && window.elementor.channels && window.elementor.channels.editor ) {
		bind();
	} else {
		window.addEventListener( 'elementor:init', bind );
		if ( window.jQuery ) {
			window.jQuery( window ).on( 'elementor:init', bind );
		}
	}

	// For tests and for other scripts that want to open the dialog.
	window.openBuilderTemplateConditions.open = open;
}() );
