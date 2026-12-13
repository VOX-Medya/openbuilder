/**
 * Editor view of the `query` control: a select2 that searches posts, terms
 * or authors over AJAX and shows the titles of saved ids.
 */
( function ( $ ) {
	'use strict';

	$( window ).on( 'elementor:init', function () {
		var Select2 = window.elementor.modules.controls.Select2;

		var QueryControl = Select2.extend( {
			titlesLoaded: false,

			requestData: function () {
				var data = {
					autocomplete: this.model.get( 'autocomplete' ) || {},
					object_type: this.model.get( 'object_type' ) || [],
				};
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
						cache: true,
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

				this.addControlSpinner();

				window.elementorCommon.ajax.addRequest( 'openbuilder_query_titles', {
					data: $.extend( this.requestData(), { id: Array.isArray( ids ) ? ids : [ ids ] } ),
					success: function ( labels ) {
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
