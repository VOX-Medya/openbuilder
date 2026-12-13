/**
 * OpenBuilder: Facebook widgets.
 *
 * Loads Facebook's SDK once from Facebook and renders the embeds in each
 * widget (button, comments, embed, page).
 */
( function ( $, window ) {
	'use strict';

	var state = { loading: false, loaded: false };
	var waiting = [];

	function config() {
		var settings = window.OpenBuilderFrontendConfig || {};
		return settings.facebook_sdk || { lang: 'en_US', app_id: '' };
	}

	function parse( element ) {
		if ( window.FB && window.FB.XFBML ) {
			window.FB.XFBML.parse( element );
		}
	}

	function load( element ) {
		var sdk = config();

		if ( state.loaded ) {
			parse( element );
			return;
		}
		waiting.push( element );
		if ( state.loading ) {
			return;
		}
		state.loading = true;

		$.ajax( {
			url: 'https://connect.facebook.net/' + encodeURIComponent( sdk.lang || 'en_US' ) + '/sdk.js',
			dataType: 'script',
			cache: true,
			success: function () {
				window.FB.init( { appId: sdk.app_id, version: 'v2.10', xfbml: false } );
				state.loaded = true;
				state.loading = false;
				while ( waiting.length ) {
					parse( waiting.shift() );
				}
			},
			error: function () {
				state.loading = false;
			},
		} );
	}

	[ 'facebook-button', 'facebook-comments', 'facebook-embed', 'facebook-page' ].forEach( function ( name ) {
		openBuilderFrontend.addHandler( name, function () {
			return elementorModules.frontend.handlers.Base.extend( {
				onInit: function () {
					elementorModules.frontend.handlers.Base.prototype.onInit.apply( this, arguments );
					load( this.$element[ 0 ] );
				},
			} );
		} );
	} );
}( jQuery, window ) );
