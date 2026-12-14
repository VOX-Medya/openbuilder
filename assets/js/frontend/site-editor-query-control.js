/**
 * Editor view of the `query` control: a select2 that searches posts, terms
 * or authors over AJAX and shows the titles of saved ids.
 */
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


	onEditorInit( function () {
		var Select2 = window.elementor.modules.controls.Select2;

		var QueryControl = Select2.extend( {
			titlesLoaded: false,

			requestData: function () {
				var data = {
					autocomplete: this.model.get( 'autocomplete' ) || {},
					object_type: this.model.get( 'object_type' ) || [],
				};
				// The preview picker of a theme template follows its "Preview Dynamic Content as" choice.
				if ( 'ob_preview' === data.autocomplete.object ) {
					var preview = String( ( this.container && this.container.settings && this.container.settings.get( 'preview_type' ) ) || '' ).split( '/' );
					if ( ( 'taxonomy' === preview[ 0 ] || 'post_taxonomy' === preview[ 0 ] ) && preview[ 1 ] ) {
						data.autocomplete = { object: 'tax', query: { taxonomy: preview[ 1 ] } };
					} else if ( 'archive' === preview[ 0 ] && 'author' === preview[ 1 ] ) {
						data.autocomplete = { object: 'author' };
					} else {
						data.autocomplete = { object: 'post' };
						data.object_type = 'single' === preview[ 0 ] && preview[ 1 ] ? [ preview[ 1 ] ] : [];
					}
				}
				var prefix = this.model.get( 'group_prefix' );
				if ( prefix && this.container && this.container.settings ) {
					data.post_type = this.container.settings.get( prefix + 'post_type' );
				}
				return data;
			},

			getSelect2DefaultOptions: function () {
				var self = this;

				return $.extend( Select2.prototype.getSelect2DefaultOptions.apply( this, arguments ), {
					minimumInputLength: 1,
					ajax: {
						delay: 250,
						cache: 'ob_preview' !== ( self.model.get( 'autocomplete' ) || {} ).object,
						data: function ( params ) {
							return { q: params.term };
						},
						transport: function ( params, success, failure ) {
							var data = $.extend( self.requestData(), { q: params.data.q } );
							return window.elementorCommon.ajax.addRequest( 'openbuilder_query_search', {
								data: data,
								success: success,
								error: failure,
							} );
						},
					},
				} );
			},

			loadTitles: function () {
				var self = this;
				var ids = this.getControlValue();

				if ( ! ids || ( Array.isArray( ids ) && ! ids.length ) ) {
					return;
				}

				// The control view has no spinner helper of its own: show one beside the title while the titles load.
				var $spinner = $( '<span class="elementor-control-spinner"><i class="eicon-spinner eicon-animation-spin"></i>&nbsp;</span>' );
				this.$el.find( '.elementor-control-title' ).first().after( $spinner );

				window.elementorCommon.ajax.addRequest( 'openbuilder_query_titles', {
					data: $.extend( this.requestData(), { id: Array.isArray( ids ) ? ids : [ ids ] } ),
					error: function () {
						$spinner.remove();
					},
					success: function ( labels ) {
						$spinner.remove();
						self.titlesLoaded = true;
						self.model.set( 'options', labels );
						self.render();
					},
				} );
			},

			onReady: function () {
				var self = this;
				setTimeout( function () {
					Select2.prototype.onReady.apply( self, arguments );
				} );
				if ( ! this.titlesLoaded ) {
					this.loadTitles();
				}
			},
		} );

		window.elementor.addControlView( 'query', QueryControl );
	} );
}( jQuery ) );
