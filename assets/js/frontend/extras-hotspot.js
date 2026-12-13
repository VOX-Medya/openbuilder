/**
 * OpenBuilder: Hotspot widget.
 *
 * Opens tooltips on click or hover and staggers the pin animation.
 */
( function ( $, window ) {
	'use strict';

	openBuilderFrontend.addHandler( 'hotspot', function () {
		return elementorModules.frontend.handlers.Base.extend( {
			getDefaultSettings: function () {
				return {
					selectors: { hotspot: '.e-hotspot' },
					activeClass: 'e-hotspot--active',
				};
			},

			getDefaultElements: function () {
				var $hotspots = this.$element.find( this.getSettings( 'selectors.hotspot' ) );
				return {
					$hotspots: $hotspots,
					$withTooltip: $hotspots.filter( ':not(.e-hotspot--no-tooltip)' ),
				};
			},

			onInit: function () {
				elementorModules.frontend.handlers.Base.prototype.onInit.apply( this, arguments );
				this.stagger();
			},

			triggerEvents: function () {
				var trigger = this.getCurrentDeviceSetting( 'tooltip_trigger' );
				if ( ! trigger || 'none' === trigger ) {
					return '';
				}
				return 'mouseenter' === trigger ? 'mouseenter mouseleave' : trigger;
			},

			bindEvents: function () {
				this.boundEvents = this.triggerEvents();
				if ( this.boundEvents ) {
					this.elements.$withTooltip.on( this.boundEvents, this.onTrigger.bind( this ) );
				}
			},

			unbindEvents: function () {
				if ( this.boundEvents ) {
					this.elements.$withTooltip.off( this.boundEvents );
				}
			},

			onElementChange: function ( setting ) {
				if ( 0 === setting.indexOf( 'tooltip_trigger' ) ) {
					this.unbindEvents();
					this.bindEvents();
				}
			},

			onDeviceModeChange: function () {
				this.unbindEvents();
				this.bindEvents();
			},

			onTrigger: function ( event ) {
				var $target = $( event.target );
				var hoverEvent = 'mouseenter' === event.type || 'mouseleave' === event.type;
				var onButton = $target.closest( '.e-hotspot__button' ).length > 0;
				var leavingTooltip = 'mouseleave' === event.type && $target.closest( '.e-hotspot--tooltip-position' ).length > 0;
				var linkOnMobile = $target.closest( '.e-hotspot--link' ).length > 0 && 'mobile' === elementorFrontend.getCurrentDeviceMode();
				var activeClass = this.getSettings( 'activeClass' );
				var $current;

				if ( ( linkOnMobile && hoverEvent ) || ! ( onButton || leavingTooltip ) ) {
					return;
				}

				$current = $( event.currentTarget );
				this.elements.$hotspots.not( $current ).removeClass( activeClass );
				$current.toggleClass( activeClass );
			},

			stagger: function () {
				var self = this;
				var settings = this.getElementSettings();
				var $hotspots = this.elements.$hotspots;
				var observer;

				if ( 'yes' !== settings.hotspot_sequenced_animation || ! window.IntersectionObserver ) {
					return;
				}

				observer = new IntersectionObserver( function ( entries ) {
					entries.forEach( function ( entry ) {
						var duration;
						if ( ! entry.isIntersecting ) {
							return;
						}
						observer.disconnect();
						duration = settings.hotspot_sequenced_animation_duration && settings.hotspot_sequenced_animation_duration.size ? Number( settings.hotspot_sequenced_animation_duration.size ) : 1000;
						$hotspots.each( function ( index, element ) {
							if ( index ) {
								element.style.animationDelay = ( index * ( duration / $hotspots.length ) ) + 'ms';
							}
						} );
					} );
				} );
				observer.observe( self.$element[ 0 ] );
			},
		} );
	} );
}( jQuery, window ) );
