/**
 * OpenBuilder: countdown widget.
 *
 * Reads data-date (unix seconds) or data-evergreen-interval (seconds per
 * visitor, remembered in localStorage) and data-expire-actions.
 */
( function ( $ ) {
	'use strict';

	var UNITS = [ 'days', 'hours', 'minutes', 'seconds' ];
	var SIZES = { days: 86400000, hours: 3600000, minutes: 60000, seconds: 1000 };

	openBuilderFrontend.addHandler( 'countdown', function () {
		return elementorModules.frontend.handlers.Base.extend( {
			timer: null,

			getDefaultSettings: function () {
				return {
					selectors: {
						wrapper: '.elementor-countdown-wrapper',
						message: '.elementor-countdown-expire--message',
					},
				};
			},

			getDefaultElements: function () {
				var sel = this.getSettings( 'selectors' );
				var elements = {
					$wrapper: this.$element.find( sel.wrapper ),
					$message: this.$element.find( sel.message ),
				};
				UNITS.forEach( function ( unit ) {
					elements[ unit ] = elements.$wrapper.find( '.elementor-countdown-' + unit );
				} );
				return elements;
			},

			onInit: function () {
				elementorModules.frontend.handlers.Base.prototype.onInit.apply( this, arguments );

				var $wrapper = this.elements.$wrapper;
				var interval = parseInt( $wrapper.data( 'evergreen-interval' ), 10 );

				this.actions = $wrapper.data( 'expire-actions' ) || [];
				this.endTime = interval > 0 ? this.evergreenEnd( interval ) : new Date( parseInt( $wrapper.data( 'date' ), 10 ) * 1000 );

				this.tick();
				if ( this.remaining() > 0 ) {
					this.timer = setInterval( this.tick.bind( this ), 1000 );
				}
			},

			onDestroy: function () {
				clearInterval( this.timer );
				elementorModules.frontend.handlers.Base.prototype.onDestroy.apply( this, arguments );
			},

			evergreenEnd: function ( interval ) {
				var key = this.getID() + '-evergreen';
				var now = Date.now();
				var saved = null;

				try {
					saved = JSON.parse( window.localStorage.getItem( key ) || 'null' );
				} catch ( e ) {
					saved = null;
				}

				if ( ! saved || saved.interval !== interval || ! saved.end ) {
					saved = { interval: interval, end: now + interval * 1000 };
					try {
						window.localStorage.setItem( key, JSON.stringify( saved ) );
					} catch ( e ) {}
				}

				return new Date( saved.end );
			},

			remaining: function () {
				return this.endTime.getTime() - Date.now();
			},

			tick: function () {
				var left = Math.max( 0, this.remaining() );
				var elements = this.elements;
				var carry = 0;

				UNITS.forEach( function ( unit, index ) {
					var size = SIZES[ unit ];
					var whole = Math.floor( left / size );
					var value;

					if ( 0 === index ) {
						value = whole;
					} else {
						value = whole % ( SIZES[ UNITS[ index - 1 ] ] / size );
					}
					value += carry * ( index ? SIZES[ UNITS[ index - 1 ] ] / size : 0 );
					carry = 0;

					if ( ! elements[ unit ].length ) {
						carry = value; // Shown in the next smaller unit instead.
						return;
					}

					value = String( value );
					elements[ unit ].text( 1 === value.length ? '0' + value : value );
				} );

				if ( left <= 0 ) {
					clearInterval( this.timer );
					this.expire();
				}
			},

			expire: function () {
				var self = this;
				var $wrapper = this.elements.$wrapper;

				$wrapper.trigger( 'countdown_expire', $wrapper );

				if ( ! Array.isArray( this.actions ) ) {
					return;
				}

				this.actions.forEach( function ( action ) {
					switch ( action.type ) {
						case 'hide':
							$wrapper.hide();
							break;
						case 'redirect':
							if ( action.redirect_url && ! elementorFrontend.isEditMode() ) {
								window.location.href = action.redirect_url;
							}
							break;
						case 'message':
							self.elements.$message.show();
							break;
					}
				} );
			},
		} );
	} );
}( jQuery ) );
