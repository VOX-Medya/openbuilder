/**
 * Editor: the Preview buttons of Site Settings > Page Transitions.
 *
 * The buttons fire `elementorPageTransitions:animate` on the editor channel (Elementor Pro answers it with its
 * own editor script). Without Pro this plays the transition on the <e-page-transition> element of the preview
 * frame, after bringing its preloader attributes in line with the settings on screen; the element is added
 * when the page was opened before an entrance animation or preloader was chosen.
 */
( function ( window ) {
	'use strict';

	var PREFIX = 'settings_page_transitions_';

	/**
	 * Setting of the document being edited (the kit, while its settings panel is open).
	 *
	 * @param {Object} container Document container.
	 * @param {string} key       Setting without the prefix.
	 * @return {*} Value, or undefined.
	 */
	function setting( container, key ) {
		try {
			return container.settings.get( PREFIX + key );
		} catch ( error ) {
			return undefined;
		}
	}

	/**
	 * Sets or removes an attribute.
	 *
	 * @param {Element}     element Element.
	 * @param {string}      name    Attribute.
	 * @param {string|null} value   Value; empty removes it.
	 */
	function attribute( element, name, value ) {
		if ( value ) {
			if ( element.getAttribute( name ) !== value ) {
				element.setAttribute( name, value );
			}
		} else {
			element.removeAttribute( name );
		}
	}

	/**
	 * Same text the page prints for the icon setting: the value, then the library. An uploaded SVG has an object
	 * value ({ id, url }), which PHP prints as "Array"; the page prints the SVG inline, so it must stay as it is.
	 *
	 * @param {Object} icon Icon setting.
	 * @return {string} Attribute text.
	 */
	function iconText( icon ) {
		if ( ! icon || ! icon.value ) {
			return '';
		}
		var value = 'string' === typeof icon.value ? icon.value : 'Array';
		return ( value + ( icon.library ? ' ' + icon.library : '' ) ).trim();
	}

	/**
	 * Copies the preloader settings on screen to the element's attributes.
	 *
	 * @param {Element} element   <e-page-transition>.
	 * @param {Object}  container Document container.
	 */
	function sync( element, container ) {
		if ( ! container || ! container.settings ) {
			return;
		}
		var icon = setting( container, 'preloader_icon' );
		var image = setting( container, 'preloader_image' );
		attribute( element, 'preloader-type', setting( container, 'preloader_type' ) );
		// Same text the page prints: the icon classes, then the library.
		attribute( element, 'preloader-icon', iconText( icon ) );
		attribute( element, 'preloader-image-url', image && image.url ? image.url : '' );
		attribute( element, 'preloader-animation-type', setting( container, 'preloader_animation_type' ) );
	}

	function animate() {
		var elementor = window.elementor;
		var frame = elementor && elementor.$previewContents && elementor.$previewContents[ 0 ];
		if ( ! frame || ! frame.body ) {
			return;
		}
		var container = elementor.documents && elementor.documents.getCurrent() ? elementor.documents.getCurrent().container : null;
		var element = frame.querySelector( 'e-page-transition' );
		if ( ! element ) {
			// The script that defines the element is loaded in the preview frame whenever Elementor previews a page.
			if ( ! frame.defaultView || ! frame.defaultView.customElements || ! frame.defaultView.customElements.get( 'e-page-transition' ) ) {
				return;
			}
			element = frame.createElement( 'e-page-transition' );
			element.classList.add( 'e-page-transition--entered' );
			frame.body.appendChild( element );
		}
		sync( element, container );
		if ( 'function' === typeof element.animate ) {
			element.animate();
		}
	}

	function listen() {
		window.elementor.channels.editor.on( 'elementorPageTransitions:animate', animate );
	}

	if ( window.elementor && window.elementor.channels ) {
		listen();
	} else if ( window.jQuery ) {
		window.jQuery( window ).on( 'elementor:init', listen );
	}
}( window ) );
