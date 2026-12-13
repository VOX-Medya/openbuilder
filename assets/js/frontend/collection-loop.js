/**
 * OpenBuilder: front end handler for the atomic (v4) loop.
 *
 * With the "AJAX" load type, the prev / next links load the next page in
 * place: the loop is fetched from the linked URL and its layout, pagination
 * and empty state are swapped in. Page reload links work as plain links.
 */
( function () {
	'use strict';

	var pushed = false;

	function parse( json ) {
		try {
			return JSON.parse( json ) || {};
		} catch ( e ) {
			return {};
		}
	}

	function loopId( root ) {
		return root.getAttribute( 'data-id' ) || '';
	}

	function findLoop( doc, id ) {
		var list = doc.querySelectorAll( '[data-e-type="e-collection-loop"], [data-element_type="e-collection-loop"]' );
		for ( var i = 0; i < list.length; i++ ) {
			if ( loopId( list[ i ] ) === id ) {
				return list[ i ];
			}
		}
		return null;
	}

	function Loop( root ) {
		this.root = root;
		this.busy = false;
		this.settings = parse( root.getAttribute( 'data-e-settings' ) );
		root.addEventListener( 'click', this.onClick.bind( this ) );
	}

	Loop.prototype.onClick = function ( event ) {
		var link = event.target.closest ? event.target.closest( '[data-e-pagination-link]' ) : null;
		if ( ! link || ! this.root.contains( link ) || 'ajax' !== this.settings.pagination_load_type ) {
			return;
		}
		if ( link.closest( '[data-e-type="e-collection-loop"], [data-element_type="e-collection-loop"]' ) !== this.root ) {
			return;
		}
		if ( event.defaultPrevented || event.button > 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey ) {
			return;
		}
		event.preventDefault();
		this.load( link.getAttribute( 'href' ), link.getAttribute( 'data-e-pagination' ) );
	};

	Loop.prototype.load = function ( url, direction ) {
		var self = this;
		if ( this.busy || ! url || ! window.fetch || ! window.DOMParser ) {
			if ( url ) {
				window.location.href = url;
			}
			return;
		}
		this.busy = true;
		this.root.setAttribute( 'aria-busy', 'true' );
		window.fetch( url, { credentials: 'same-origin' } )
			.then( function ( response ) {
				if ( ! response.ok ) {
					throw new Error( String( response.status ) );
				}
				return response.text();
			} )
			.then( function ( html ) {
				var doc = new window.DOMParser().parseFromString( html, 'text/html' );
				var fresh = findLoop( doc, loopId( self.root ) );
				if ( ! fresh ) {
					throw new Error( 'missing' );
				}
				self.swap( fresh );
				if ( window.history && window.history.pushState ) {
					window.history.pushState( { obCollectionLoop: true }, '', url );
					pushed = true;
				}
				self.focus( direction );
			} )
			.catch( function () {
				window.location.href = url;
			} )
			.then( function () {
				self.busy = false;
				self.root.removeAttribute( 'aria-busy' );
			} );
	};

	Loop.prototype.swap = function ( fresh ) {
		var root = this.root;
		while ( root.firstChild ) {
			root.removeChild( root.firstChild );
		}
		while ( fresh.firstChild ) {
			root.appendChild( document.importNode( fresh.firstChild, true ) );
			fresh.removeChild( fresh.firstChild );
		}
		document.dispatchEvent( new window.CustomEvent( 'openbuilder/collection-loop/loaded', { detail: { element: root } } ) );
		if ( window.elementorFrontend && window.elementorFrontend.elementsHandler && window.jQuery ) {
			window.jQuery( root ).find( '[data-element_type]' ).each( function () {
				window.elementorFrontend.elementsHandler.runReadyTrigger( window.jQuery( this ) );
			} );
		}
	};

	Loop.prototype.focus = function ( direction ) {
		var target = this.root.querySelector( '[data-e-pagination="' + direction + '"][data-e-pagination-link]' ) ||
			this.root.querySelector( '[data-e-pagination-link]' ) ||
			this.root.querySelector( '[data-e-pagination-status]' );
		if ( target && target.focus ) {
			target.focus( { preventScroll: true } );
		}
	};

	function start( scope ) {
		var list = ( scope || document ).querySelectorAll( '[data-e-type="e-collection-loop"], [data-element_type="e-collection-loop"]' );
		Array.prototype.forEach.call( list, function ( root ) {
			if ( root.obLoop || root.closest( '.elementor-edit-mode' ) ) {
				return;
			}
			root.obLoop = new Loop( root );
		} );
	}

	window.addEventListener( 'popstate', function () {
		if ( pushed ) {
			window.location.reload();
		}
	} );

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', function () {
			start();
		} );
	} else {
		start();
	}
}() );
