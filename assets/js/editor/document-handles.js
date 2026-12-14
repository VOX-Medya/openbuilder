/**
 * Editor preview: an "Edit" handle on every other document shown on the page (header, footer, a template
 * placed with the Template widget), as the premium add-on shows. A click switches the editor to that
 * document; the edited document itself gets no handle.
 *
 * Handles use the same class names and data attributes as the premium add-on, so saved custom CSS and
 * Elementor's own styles keep working.
 *
 * @package OpenBuilder
 */
( function ( window ) {
	'use strict';

	var HANDLE = 'elementor-document-handle';
	var EDIT_MODE = 'elementor-edit-mode';
	var ACTIVE_PARENT = 'e-embedded-document-active';

	var __ = window.wp && window.wp.i18n ? window.wp.i18n.__ : function ( text ) {
		return text;
	};

	function make( tag, className, children ) {
		var element = window.document.createElement( tag );
		element.className = className;
		( children || [] ).forEach( function ( child ) {
			element.appendChild( child );
		} );
		return element;
	}

	function label( element, title ) {
		// Header and footer show their own name; other documents read "Edit <name>".
		var type = element.getAttribute( 'data-elementor-type' );
		if ( 'header' === type || 'footer' === type ) {
			return title;
		}
		/* translators: %s: Template name, for example "Section". */
		return __( 'Edit %s', 'openbuilder' ).replace( '%s', title );
	}

	function switchTo( id ) {
		var top = window.top;
		if ( ! top || ! top.$e ) {
			return;
		}
		top.$e.internal( 'panel/state-loading' );
		var done = function () {
			top.$e.internal( 'panel/state-ready' );
		};
		var result;
		try {
			result = top.$e.run( 'editor/documents/switch', { id: parseInt( id, 10 ), selector: '.elementor-' + id } );
		} catch ( e ) {
			done();
			return;
		}
		if ( result && 'function' === typeof result.then ) {
			result.then( done, done );
		} else {
			done();
		}
	}

	function addHandle( element, id ) {
		if ( ! id || element.classList.contains( EDIT_MODE ) || element.hasAttribute( 'data-custom-edit-handle' ) ) {
			return;
		}
		for ( var i = 0; i < element.children.length; i++ ) {
			if ( element.children[ i ].classList.contains( HANDLE ) ) {
				return;
			}
		}
		var title = element.getAttribute( 'data-elementor-title' ) || __( 'Template', 'openbuilder' );
		var handle = make( 'div', HANDLE, [
			make( 'div', HANDLE + '__inner', [
				make( 'i', 'eicon-edit' ),
				make( 'div', HANDLE + '__title', [ window.document.createTextNode( label( element, title ) ) ] ),
			] ),
		] );
		handle.addEventListener( 'click', function ( event ) {
			event.preventDefault();
			event.stopPropagation();
			switchTo( id );
		} );
		element.insertBefore( handle, element.firstChild );
		element.setAttribute( 'data-editable-elementor-document', id );
	}

	function editor() {
		return window.elementor || ( window.parent && window.parent.elementor ) || null;
	}

	function documents() {
		var manager = window.elementorFrontend && window.elementorFrontend.documentsManager;
		return manager && manager.documents ? Object.keys( manager.documents ).map( function ( key ) {
			return manager.documents[ key ];
		} ) : [];
	}

	function refresh() {
		documents().forEach( function ( doc ) {
			var element = doc.$element && doc.$element.get( 0 );
			if ( element ) {
				addHandle( element, doc.getSettings( 'id' ) );
			}
		} );
		var app = editor();
		var current = app && app.documents && app.documents.getCurrent();
		if ( current && current.$element ) {
			current.$element.parents( '[data-elementor-id]' ).addClass( ACTIVE_PARENT );
		}
	}

	function clearActive() {
		documents().forEach( function ( doc ) {
			if ( doc.$element && doc.$element.get( 0 ) ) {
				doc.$element.get( 0 ).classList.remove( ACTIVE_PARENT );
			}
		} );
	}

	function start() {
		var app = editor();
		refresh();
		if ( app && 'function' === typeof app.on ) {
			app.on( 'document:loaded', refresh );
			app.on( 'document:unloaded', clearActive );
		}
	}

	// The preview frame reaches the editor through window.parent; elementorFrontend fires components:init once
	// its documents manager has found the documents on the page.
	if ( window.elementorFrontend && window.elementorFrontend.documentsManager ) {
		start();
	} else if ( window.elementorFrontend && 'function' === typeof window.elementorFrontend.on ) {
		window.elementorFrontend.on( 'components:init', start );
	} else {
		window.addEventListener( 'elementor/frontend/init', function () {
			if ( window.elementorFrontend.documentsManager ) {
				start();
			} else {
				window.elementorFrontend.on( 'components:init', start );
			}
		} );
	}
}( window ) );
