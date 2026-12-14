/**
 * Draws the bundled icon sets (Lucide, Tabler, Phosphor) in the Elementor editor:
 * the picker, the panel and the canvas. Loaded in the editor and its preview only;
 * the front end gets the same icons as inline SVG from PHP.
 *
 * An icon element looks like <i class="ob-lucide obi-heart">. Each one is filled with
 * its SVG file, fetched once per icon; picker items are filled when they scroll into view.
 *
 * Sets switched off on the Modules screen are not in Elementor's library list, so the
 * picker does not offer them. Elementor's renderIcon() needs a library's settings to
 * print a saved icon, so in the editor window getIconLibrarySettings() falls back to
 * the hidden tabs the server passes as OpenBuilderIconSets.hidden.
 */
( function () {
	'use strict';

	if ( window.__OpenBuilderIconSetsStarted ) {
		return;
	}
	window.__OpenBuilderIconSetsStarted = true;

	var config = window.OpenBuilderIconSets || {};
	var iconPrefix = String( config.iconPrefix || 'obi-' );
	var libraries = config.libraries && 'object' === typeof config.libraries ? config.libraries : {};
	var hidden = config.hidden && 'object' === typeof config.hidden ? config.hidden : {};
	var slugPattern = /^[a-z0-9]+(?:-[a-z0-9]+)*$/;
	var has = function ( object, key ) {
		return Object.prototype.hasOwnProperty.call( object, key );
	};
	var cache = new Map();
	var selector = 'i[class*="' + iconPrefix + '"]';

	/**
	 * Library and icon name of an element, or null.
	 *
	 * @param {Element} node Element.
	 * @return {?{library: string, slug: string, key: string}} Parsed classes.
	 */
	function parseKey( node ) {
		if ( ! node || ! node.classList ) {
			return null;
		}
		var library = null;
		var slug = null;
		node.classList.forEach( function ( className ) {
			if ( has( libraries, className ) ) {
				library = className;
			} else if ( 0 === className.indexOf( iconPrefix ) ) {
				slug = className.slice( iconPrefix.length );
			}
		} );
		if ( ! library || ! slug || ! slugPattern.test( slug ) ) {
			return null;
		}
		return { library: library, slug: slug, key: library + '/' + slug };
	}

	/**
	 * SVG text of one icon; one request per icon.
	 *
	 * @param {Object} key Parsed classes.
	 * @return {Promise<string>} SVG text.
	 */
	function fetchSvg( key ) {
		if ( cache.has( key.key ) ) {
			return cache.get( key.key );
		}
		var library = libraries[ key.library ];
		var url = String( library.url || '' ) + encodeURIComponent( key.slug ) + '.svg?ver=' + encodeURIComponent( String( library.ver || '' ) );
		var request = fetch( url, { credentials: 'same-origin' } ).then( function ( response ) {
			if ( ! response.ok ) {
				throw new Error( 'Icon request failed: ' + response.status );
			}
			return response.text();
		} ).catch( function ( error ) {
			cache.delete( key.key );
			throw error;
		} );
		cache.set( key.key, request );
		return request;
	}

	/**
	 * Parses SVG text into an element of the given document.
	 *
	 * @param {string}   text SVG text.
	 * @param {Document} doc  Target document.
	 * @return {SVGElement} Imported element.
	 */
	function parseSvg( text, doc ) {
		var parsed = new DOMParser().parseFromString( text, 'image/svg+xml' );
		var svg = parsed.documentElement;
		if ( ! svg || 'svg' !== svg.localName || parsed.querySelector( 'parsererror' ) || svg.querySelector( 'script, foreignObject' ) ) {
			throw new Error( 'Invalid icon SVG' );
		}
		svg = doc.importNode( svg, true );
		svg.setAttribute( 'class', 'ob-iconset-svg' );
		svg.setAttribute( 'width', '1em' );
		svg.setAttribute( 'height', '1em' );
		svg.setAttribute( 'aria-hidden', 'true' );
		svg.setAttribute( 'focusable', 'false' );
		return svg;
	}

	/**
	 * Fills one icon element with its SVG.
	 *
	 * @param {Element} node Icon element.
	 * @return {Promise<boolean>} Whether it was drawn.
	 */
	function renderNode( node ) {
		var key = parseKey( node );
		if ( ! key ) {
			return Promise.resolve( false );
		}
		if ( node.dataset.obIconSet === key.key && node.querySelector( ':scope > svg.ob-iconset-svg' ) ) {
			return Promise.resolve( true );
		}
		node.dataset.obIconSetRequest = key.key;
		return fetchSvg( key ).then( function ( text ) {
			var current = parseKey( node );
			if ( ! node.isConnected || node.dataset.obIconSetRequest !== key.key || ! current || current.key !== key.key ) {
				return false;
			}
			node.replaceChildren( parseSvg( text, node.ownerDocument ) );
			node.dataset.obIconSet = key.key;
			return true;
		} ).catch( function () {
			return false;
		} );
	}

	/**
	 * Watches a document for icon elements: picker items when they come into view,
	 * everything else at once.
	 *
	 * @param {Document} doc Document.
	 */
	function attachDocument( doc ) {
		var view = doc.defaultView || window;
		var lazy = view.IntersectionObserver ? new view.IntersectionObserver( function ( entries, observer ) {
			entries.forEach( function ( entry ) {
				if ( entry.isIntersecting ) {
					observer.unobserve( entry.target );
					renderNode( entry.target );
				}
			} );
		}, { rootMargin: '300px 0px' } ) : null;
		var observed = new WeakSet();

		function register( node ) {
			if ( ! node || 1 !== node.nodeType ) {
				return;
			}
			var candidates = [];
			if ( node.matches && node.matches( selector ) ) {
				candidates.push( node );
			}
			if ( node.querySelectorAll ) {
				node.querySelectorAll( selector ).forEach( function ( candidate ) {
					candidates.push( candidate );
				} );
			}
			candidates.forEach( function ( candidate ) {
				var inPicker = candidate.classList.contains( 'elementor-icons-manager__tab__item__icon' ) || !! candidate.closest( '#elementor-icons-manager-modal' );
				if ( lazy && inPicker ) {
					if ( ! observed.has( candidate ) ) {
						observed.add( candidate );
						lazy.observe( candidate );
					}
				} else {
					renderNode( candidate );
				}
			} );
		}

		register( doc.documentElement );
		new MutationObserver( function ( mutations ) {
			mutations.forEach( function ( mutation ) {
				if ( 'attributes' === mutation.type ) {
					register( mutation.target );
					return;
				}
				mutation.addedNodes.forEach( register );
			} );
		} ).observe( doc.documentElement, { childList: true, subtree: true, attributes: true, attributeFilter: [ 'class' ] } );
	}

	/**
	 * Lets Elementor's renderIcon() print icons of sets hidden from the picker.
	 *
	 * @return {boolean} Whether the editor helpers are patched.
	 */
	function patchEditor() {
		var helpers = window.elementor && window.elementor.helpers;
		if ( ! helpers || 'function' !== typeof helpers.getIconLibrarySettings ) {
			return false;
		}
		if ( helpers.__obIconSetsPatched ) {
			return true;
		}
		var original = helpers.getIconLibrarySettings;
		helpers.getIconLibrarySettings = function ( iconType ) {
			var found = original.apply( this, arguments );
			if ( found || 'string' !== typeof iconType || ! has( hidden, iconType ) ) {
				return found;
			}
			return hidden[ iconType ];
		};
		helpers.__obIconSetsPatched = true;
		return true;
	}

	function start() {
		attachDocument( document );
	}

	if ( Object.keys( hidden ).length && ! patchEditor() ) {
		window.addEventListener( 'elementor/init', patchEditor );
		if ( window.jQuery ) {
			window.jQuery( window ).on( 'elementor:init', patchEditor );
		}
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', start, { once: true } );
	} else {
		start();
	}
}() );
