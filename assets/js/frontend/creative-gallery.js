/**
 * OpenBuilder: gallery widget.
 *
 * Lays the images out with Elementor's gallery library (EGallery) using the
 * per-device columns, gaps and row heights from the widget settings, and
 * handles the filter bar of multiple galleries.
 */
( function ( $ ) {
	'use strict';

	openBuilderFrontend.addHandler( 'gallery', function () {
		return elementorModules.frontend.handlers.Base.extend( {
			gallery: null,

			getDefaultElements: function () {
				return {
					$container: this.$element.find( '.elementor-gallery__container' ),
					$titles: this.$element.find( '.elementor-gallery-title' ),
				};
			},

			value: function ( key, prop, device ) {
				var s = this.getElementSettings();
				var utils = elementorFrontend.utils.controls;
				var value = utils && utils.getResponsiveControlValue ? utils.getResponsiveControlValue( s, key, prop || '', device ) : s[ key ];
				if ( value && 'object' === typeof value && ! prop ) {
					value = value.size;
				}
				return value;
			},

			options: function () {
				var s = this.getElementSettings();
				var self = this;
				var points = elementorFrontend.config.responsive.activeBreakpoints;
				var options = {
					container: this.elements.$container,
					type: s.gallery_layout,
					idealRowHeight: this.value( 'ideal_row_height', 'size', 'desktop' ),
					columns: this.value( 'columns', '', 'desktop' ),
					aspectRatio: s.aspect_ratio,
					lastRow: 'normal',
					horizontalGap: this.value( 'gap', 'size', 'desktop' ),
					verticalGap: this.value( 'gap', 'size', 'desktop' ),
					animationDuration: s.content_animation_duration,
					breakpoints: {},
					rtl: elementorFrontend.config.is_rtl,
					lazyLoad: 'yes' === s.lazyload,
				};

				Object.keys( points ).forEach( function ( device ) {
					options.breakpoints[ points[ device ].value ] = {
						horizontalGap: self.value( 'gap', 'size', device ),
						verticalGap: self.value( 'gap', 'size', device ),
						columns: self.value( 'columns', '', device ),
						idealRowHeight: self.value( 'ideal_row_height', 'size', device ),
					};
				} );

				return options;
			},

			onInit: function () {
				elementorModules.frontend.handlers.Base.prototype.onInit.apply( this, arguments );

				if ( ! this.elements.$container.length || 'function' !== typeof window.EGallery ) {
					return;
				}

				this.gallery = new window.EGallery( this.options() );
				this.animations();
				this.bindFilters();
			},

			/**
			 * Hover animation classes on the items EGallery built, as the add-on sets them:
			 * without them the overlay content shows all the time instead of on hover.
			 */
			animations: function () {
				var s = this.getElementSettings();
				var $items = this.elements.$container.children();
				var $content = $items.children( '.elementor-gallery-item__content' );
				var add = function ( $el, animation ) {
					$el.removeClass( function ( index, className ) {
						return ( className.match( /elementor-animated-item-\S+/g ) || [] ).join( ' ' );
					} );
					if ( animation ) {
						$el.addClass( 'elementor-animated-item--' + animation );
					}
				};

				$items.toggleClass( 'elementor-animated-content', !! ( s.background_overlay_hover_animation || s.content_hover_animation || s.image_hover_animation ) );
				add( $items.children( '.e-gallery-image' ), s.image_hover_animation );
				add( $items.children( '.elementor-gallery-item__overlay' ), s.background_overlay_hover_animation );
				add( $content.children(), s.content_hover_animation );
				$content.toggleClass( 'elementor-gallery--sequenced-animation', 'yes' === s.content_sequenced_animation );
			},

			bindFilters: function () {
				var self = this;
				var $titles = this.elements.$titles;

				if ( ! $titles.length ) {
					return;
				}

				$titles.on( 'click keydown', function ( event ) {
					if ( 'keydown' === event.type && 'Enter' !== event.key && ' ' !== event.key ) {
						return;
					}
					event.preventDefault();
					self.filter( $( this ) );
				} );

				this.filter( $titles.first() );
			},

			filter: function ( $title ) {
				var index = String( $title.data( 'gallery-index' ) );

				this.elements.$titles.removeClass( 'elementor-item-active' ).attr( 'aria-pressed', 'false' );
				$title.addClass( 'elementor-item-active' ).attr( 'aria-pressed', 'true' );

				if ( this.gallery ) {
					this.gallery.setSettings( 'tags', 'all' === index ? [] : [ index ] );
				}
			},

			onElementChange: function () {
				this.animations();
				if ( this.gallery && this.gallery.setSettings ) {
					var options = this.options();
					delete options.container;
					var gallery = this.gallery;
					Object.keys( options ).forEach( function ( key ) {
						gallery.setSettings( key, options[ key ] );
					} );
				}
			},

			onDestroy: function () {
				if ( this.gallery && this.gallery.destroy ) {
					this.gallery.destroy();
				}
				elementorModules.frontend.handlers.Base.prototype.onDestroy.apply( this, arguments );
			},
		} );
	} );
}( jQuery ) );
