/**
 * OpenBuilder form widget: AJAX submit, steps, date/time pickers, reCAPTCHA.
 *
 * Talks to admin-ajax.php?action=elementor_pro_forms_send_form and reads the
 * JSON shape { success, data: { message, errors, data: { redirect_url } } }.
 */
( function ( $, window ) {
	'use strict';

	var config = window.OpenBuilderFrontendConfig || {};
	var ACTION = 'elementor_pro_forms_send_form';

	/* ---------- reCAPTCHA ---------- */

	var recaptcha = {
		ready: null,

		load: function () {
			if ( this.ready ) {
				return this.ready;
			}
			this.ready = $.Deferred();
			var deferred = this.ready;
			( function wait() {
				if ( window.grecaptcha && window.grecaptcha.render ) {
					window.grecaptcha.ready( function () {
						deferred.resolve( window.grecaptcha );
					} );
				} else {
					setTimeout( wait, 350 );
				}
			}() );
			return deferred;
		},

		init: function ( $form ) {
			$form.find( '.elementor-g-recaptcha:not(.ob-recaptcha-ready)' ).each( function () {
				var $el = $( this ).addClass( 'ob-recaptcha-ready' );
				recaptcha.load().done( function ( api ) {
					var v3 = 'v3' === $el.data( 'type' );
					var id = api.render( $el[ 0 ], {
						sitekey: $el.data( 'sitekey' ),
						theme: $el.data( 'theme' ),
						size: v3 ? 'invisible' : $el.data( 'size' ),
						badge: $el.data( 'badge' ),
					} );
					$el.data( 'widgetId', id );
					if ( v3 ) {
						$form.data( 'obRecaptchaV3', { api: api, id: id, action: $el.data( 'action' ) || 'Form' } );
					}
				} );
			} );
		},

		/**
		 * Runs reCAPTCHA v3 (if any) before sending; resolves with the form.
		 */
		beforeSend: function ( $form ) {
			var deferred = $.Deferred();
			var v3 = $form.data( 'obRecaptchaV3' );
			if ( ! v3 ) {
				return deferred.resolve().promise();
			}
			v3.api.execute( v3.id, { action: v3.action } ).then( function ( token ) {
				$form.find( '[name="g-recaptcha-response"]' ).val( token );
				deferred.resolve();
			} );
			return deferred.promise();
		},

		reset: function ( $form ) {
			$form.find( '.elementor-g-recaptcha' ).each( function () {
				var id = $( this ).data( 'widgetId' );
				if ( undefined !== id && window.grecaptcha ) {
					window.grecaptcha.reset( id );
				}
			} );
		},
	};

	/* ---------- Steps ---------- */

	function Steps( $form, settings ) {
		this.$form = $form;
		this.settings = settings || {};
		this.steps = [];
		this.current = 0;
		this.iconObjects = [];
		this.build();
	}

	Steps.prototype.build = function () {
		var self = this;
		this.$wrapper = this.$form.children( '.elementor-form-fields-wrapper' );
		this.$markers = this.$wrapper.children( '.elementor-field-type-step' );
		this.$submit = this.$wrapper.children( '.elementor-field-type-submit' );
		this.$submitButton = this.$submit.children( '[type="submit"]' );

		if ( ! this.$markers.length ) {
			return;
		}

		this.$markers.each( function ( index ) {
			var $step = $( this );
			var $field = $step.children( '.e-field-step' );
			var data = { $el: $step };

			// Keep the marker, its column classes and hidden field as the step.
			// Fields preceding the first marker stay outside the steps.
			$step.addClass( 'e-form__step' ).removeClass( 'elementor-field-group' );
			if ( index ) {
				$step.addClass( 'elementor-hidden' );
			}
			$.each( [ 'label', 'previousButton', 'nextButton', 'iconUrl', 'iconLibrary', 'icon' ], function ( i, name ) {
				var value = $field.attr( 'data-' + name );
				if ( value ) {
					data[ name ] = value;
				}
			} );
			self.steps.push( data );
			$step.append( $step.nextUntil( self.$markers ).not( self.$submit ) );
		} );

		this.renderIndicators();
		$.each( this.steps, function ( index, step ) {
			step.$el.append( self.buttons( index ) );
		} );
		this.setProgress();

		var responsiveClasses;
		this.$submit.removeClass( function ( index, className ) {
			var matches = className.match( /elementor-(sm|md)-[0-9]+/g );
			responsiveClasses = matches ? matches.join( ' ' ) : undefined;
			return responsiveClasses;
		} );
		this.$markers.find( '.e-form__buttons' ).addClass( responsiveClasses );

		this.$form.on( {
			submit: function () {
				self.reset();
			},
			keydown: function ( event ) {
				if ( 13 === event.keyCode && self.current !== self.steps.length - 1 && 'textarea' !== event.target.localName ) {
					event.preventDefault();
					self.apply( $( event.target ).closest( '.e-form__buttons__wrapper__button' ).attr( 'data-direction' ) || 'next' );
				}
			},
			error: function () {
				self.showErrors();
			},
		} );
	};

	Steps.prototype.button = function ( kind, index ) {
		var self = this;
		var size = this.$submitButton.attr( 'class' ).match( /elementor-size-([^\W\d]+)/g );
		var $button = $( '<button>', {
			type: 'button',
			text: this.steps[ index ][ kind + 'Button' ] || this.settings[ 'step_' + kind + '_label' ],
			'class': [ 'elementor-button', size, 'e-form__buttons__wrapper__button', 'e-form__buttons__wrapper__button-' + kind ].join( ' ' ),
			'data-direction': kind,
		} ).on( 'click', function () {
			self.apply( kind );
		} );

		return $( '<div>', {
			'class': 'elementor-field-group e-form__buttons__wrapper elementor-field-type-' + kind,
		} ).append( $button );
	};

	Steps.prototype.buttons = function ( index ) {
		var $row = $( '<div>', {
			'class': 'e-form__buttons elementor-column elementor-col-' + this.settings.button_width,
		} );

		if ( index ) {
			$row.append( this.button( 'previous', index ) );
			if ( index === this.steps.length - 1 ) {
				this.$submitButton.addClass( 'e-form__buttons__wrapper__button' );
				this.$submit.attr( 'class', function ( i, className ) {
					return className.replace( /elementor-col-([0-9]+)/g, '' );
				} ).removeClass( 'elementor-column' ).removeClass( 'e-form__buttons' ).addClass( 'e-form__buttons__wrapper' );
				$row.append( this.$submit );
			} else {
				$row.append( this.button( 'next', index ) );
			}
		} else {
			$row.append( this.button( 'next', index ) );
		}
		return $row;
	};

	Steps.prototype.renderIndicators = function () {
		var self = this;
		var type = this.settings.step_type;
		var shape = this.settings.step_icon_shape;
		var prefix = 'e-form__indicators__indicator';

		this.type = type;
		if ( 'none' === type ) {
			return;
		}
		this.$indicators = $( '<div>', { 'class': 'e-form__indicators e-form__indicators--type-' + type } );
		if ( 'progress_bar' === type ) {
			this.$indicators.append( '<div class="e-form__indicators__indicator__progress"><div class="e-form__indicators__indicator__progress__meter"></div></div>' );
		} else {
			$.each( this.steps, function ( index, step ) {
				var state = index < self.current ? 'completed' : ( index > self.current ? 'inactive' : 'active' );
				var $indicator = $( '<div>', { 'class': prefix + ' ' + prefix + '--state-' + state } );
				var shapeClass = /^(circle|square|rounded|none)$/.test( shape ) ? prefix + '--shape-' + shape : '';

				if ( index ) {
					self.$indicators.append( $( '<div>', { 'class': prefix + '__separator' } ) );
				}
				if ( -1 !== type.indexOf( 'icon' ) ) {
					var $icon = $( '<div>', { 'class': prefix + '__icon ' + shapeClass } );
					if ( step.icon ) {
						$icon.html( step.icon );
					} else if ( step.iconLibrary ) {
						$icon.append( $( '<i>', { 'class': step.iconLibrary } ) );
					} else {
						var $object = $( '<object>', { type: 'image/svg+xml', data: String( step.iconUrl ) } );
						$object.on( 'load', function ( event ) {
							event.target.contentDocument.querySelector( 'svg' ).style.fill = $object.css( 'fill' );
						} );
						self.iconObjects.push( $object );
						$icon.append( $object );
					}
					$indicator.append( $icon );
				}
				if ( -1 !== type.indexOf( 'number' ) ) {
					$indicator.append( $( '<div>', { 'class': prefix + '__number ' + shapeClass, text: index + 1 } ) );
				}
				if ( -1 !== type.indexOf( 'text' ) ) {
					$indicator.append( $( '<label>', { 'class': prefix + '__label', text: step.label } ) );
				}
				self.$indicators.append( $indicator );
			} );
			this.$indicatorItems = this.$indicators.find( '.' + prefix );
			this.$currentIndicator = this.$indicatorItems.eq( this.current );
		}
		this.$wrapper.before( this.$indicators );
	};

	Steps.prototype.setProgress = function () {
		if ( 'progress_bar' !== this.type ) {
			return;
		}
		var percentage = this.current ? ( this.current + 1 ) / this.steps.length * 100 : 100 / this.steps.length;
		var value = Math.floor( percentage ) + '%';
		this.$form.closest( '.elementor-element' )[ 0 ].style.setProperty( '--e-form-steps-indicator-progress-meter-width', value );
		this.$indicators.find( '.e-form__indicators__indicator__progress__meter' ).text( value );
	};

	Steps.prototype.apply = function ( direction ) {
		var next = 'next' === direction ? this.current + 1 : this.current - 1;
		if ( 'next' === direction && ! this.validate() ) {
			return false;
		}
		this.go( next );
		this.current = next;
		if ( 'progress_bar' === this.type ) {
			this.setProgress();
		} else if ( 'none' !== this.type ) {
			var prefix = 'e-form__indicators__indicator--state-';
			this.$currentIndicator.removeClass( prefix + 'active' ).addClass( prefix + ( 'next' === direction ? 'completed' : 'inactive' ) );
			this.$currentIndicator = this.$indicatorItems.eq( this.current );
			this.$currentIndicator.removeClass( prefix + ( 'next' === direction ? 'inactive' : 'completed' ) ).addClass( prefix + 'active' );
			$.each( this.iconObjects, function ( index, $object ) {
				$object.contents().children( 'svg' ).css( 'fill', $object.css( 'fill' ) );
			} );
		}
	};

	Steps.prototype.go = function ( index ) {
		this.$markers.eq( this.current ).addClass( 'elementor-hidden' );
		this.$markers.eq( index ).removeClass( 'elementor-hidden' );
		this.$markers.eq( index ).children( '.elementor-field-group' ).each( function () {
			var $group = $( this );
			if ( ! $group.is( ':visible' ) ) {
				return;
			}
			var $input = $group.find( ':input' ).first();
			( $input.length ? $input : $group ).attr( 'tabindex', '0' ).trigger( 'focus' );
			return false;
		} );
	};

	Steps.prototype.validate = function () {
		var valid = true;
		this.$markers.eq( this.current ).find( '.elementor-field-group :input' ).each( function () {
			if ( ! this.checkValidity() ) {
				this.reportValidity();
				valid = false;
				return false;
			}
		} );
		return valid;
	};

	Steps.prototype.reset = function () {
		this.current = 0;
		this.$markers.addClass( 'elementor-hidden' ).eq( 0 ).removeClass( 'elementor-hidden' );
		if ( 'progress_bar' === this.type ) {
			this.setProgress();
		} else if ( 'none' !== this.type ) {
			var prefix = 'e-form__indicators__indicator--state-';
			this.$currentIndicator = this.$indicatorItems.eq( 0 );
			this.$indicatorItems.removeClass( prefix + 'inactive ' + prefix + 'active ' + prefix + 'completed' )
				.not( this.$currentIndicator ).addClass( prefix + 'inactive' );
			this.$currentIndicator.addClass( prefix + 'active' );
		}
	};

	Steps.prototype.showErrors = function () {
		var $step = this.$form.find( '.elementor-form-help-inline' ).closest( '.elementor-field-type-step' );
		if ( $step.length ) {
			this.go( $step.index() );
		}
	};

	/* ---------- Pickers ---------- */

	function initPickers( $form ) {
		if ( ! window.flatpickr ) {
			return;
		}
		var mobile = /Android|iPhone|iPad|iPod/i.test( window.navigator.userAgent );

		$form.find( '.elementor-date-field' ).each( function () {
			if ( mobile || $( this ).hasClass( 'elementor-use-native' ) ) {
				return;
			}
			this.type = 'text';
			window.flatpickr( this, {
				minDate: $( this ).attr( 'min' ) || null,
				maxDate: $( this ).attr( 'max' ) || null,
				dateFormat: 'Y-m-d',
				allowInput: true,
			} );
		} );

		$form.find( '.elementor-time-field' ).each( function () {
			if ( mobile || $( this ).hasClass( 'elementor-use-native' ) ) {
				return;
			}
			this.type = 'text';
			window.flatpickr( this, {
				noCalendar: true,
				enableTime: true,
				dateFormat: 'H:i',
				time_24hr: true,
				allowInput: true,
			} );
		} );
	}

	/* ---------- Submit ---------- */

	function clearMessages( $form ) {
		$form.find( '.elementor-message' ).remove();
		$form.find( '.elementor-error' ).removeClass( 'elementor-error' );
		$form.find( '[aria-invalid]' ).removeAttr( 'aria-invalid' );
	}

	function checkFileSizes( $form ) {
		var ok = true;
		$form.find( '.elementor-upload-field[data-maxsize]' ).each( function () {
			var max = parseFloat( $( this ).data( 'maxsize' ) ) * 1024 * 1024;
			var files = this.files || [];
			for ( var i = 0; i < files.length; i++ ) {
				if ( files[ i ].size > max ) {
					$( this ).parent().addClass( 'elementor-error' ).append(
						$( '<span class="elementor-message elementor-message-danger elementor-help-inline elementor-form-help-inline" role="alert"></span>' ).text( $( this ).data( 'maxsize-message' ) )
					);
					ok = false;
					break;
				}
			}
		} );
		return ok;
	}

	function send( $form, steps ) {
		var $button = $form.find( '[type="submit"]' );

		clearMessages( $form );
		if ( ! checkFileSizes( $form ) ) {
			return;
		}

		$form.animate( { opacity: '0.45' }, 500 ).addClass( 'elementor-form-waiting' );
		$button.attr( 'disabled', 'disabled' ).find( '> span' ).prepend( '<span class="elementor-button-text elementor-form-spinner"><i class="fa fa-spinner fa-spin"></i>&nbsp;</span>' );

		recaptcha.beforeSend( $form ).then( function () {
			var data = new window.FormData( $form[ 0 ] );
			data.append( 'action', ACTION );
			data.append( 'referrer', window.location.toString() );

			$.ajax( {
				url: config.ajaxurl,
				type: 'POST',
				dataType: 'json',
				data: data,
				processData: false,
				contentType: false,
				success: function ( response ) {
					done( $form, $button );
					response = response || {};
					var payload = response.data || {};

					if ( ! response.success ) {
						if ( payload.errors ) {
							$.each( payload.errors, function ( key, title ) {
								$form.find( '#form-field-' + key ).parent().addClass( 'elementor-error' )
									.append( $( '<span class="elementor-message elementor-message-danger elementor-help-inline elementor-form-help-inline" role="alert"></span>' ).text( title ) )
									.find( ':input' ).attr( 'aria-invalid', 'true' );
							} );
							$form.trigger( 'error' );
							if ( steps ) {
								steps.showErrors();
							}
						}
						$form.append( $( '<div class="elementor-message elementor-message-danger" role="alert"></div>' ).html( payload.message || '' ) );
						recaptcha.reset( $form );
						return;
					}

					$form.trigger( 'submit_success', payload.data || {} );
					$form.trigger( 'reset' );
					recaptcha.reset( $form );

					if ( payload.message ) {
						$form.append( $( '<div class="elementor-message elementor-message-success" role="alert"></div>' ).html( payload.message ) );
					}

					if ( payload.data && payload.data.redirect_url ) {
						window.location.href = payload.data.redirect_url;
					}
				},
				error: function ( xhr, status ) {
					done( $form, $button );
					$form.append( $( '<div class="elementor-message elementor-message-danger" role="alert"></div>' ).text( status ) );
					$form.trigger( 'error' );
				},
			} );
		} );
	}

	function done( $form, $button ) {
		$button.removeAttr( 'disabled' ).find( '.elementor-form-spinner' ).remove();
		$form.stop().animate( { opacity: '1' }, 100 ).removeClass( 'elementor-form-waiting' );
	}

	/* ---------- Handler ---------- */

	window.openBuilderFrontend.addHandler( 'form', function () {
		return window.elementorModules.frontend.handlers.Base.extend( {
			getDefaultSettings: function () {
				return { selectors: { form: '.elementor-form' } };
			},

			getDefaultElements: function () {
				return { $form: this.$element.find( this.getSettings( 'selectors.form' ) ).first() };
			},

			onInit: function () {
				window.elementorModules.frontend.handlers.Base.prototype.onInit.apply( this, arguments );

				var $form = this.elements.$form;
				if ( ! $form.length || $form.data( 'obForm' ) ) {
					return;
				}
				$form.data( 'obForm', true );

				var steps = $form.find( '.e-field-step' ).length ? new Steps( $form, this.getElementSettings() ) : null;

				initPickers( $form );
				recaptcha.init( $form );

				if ( $form.find( '.elementor-g-recaptcha[data-type="v3"]' ).length ) {
					$form.append( '<input type="hidden" name="g-recaptcha-response" value="">' );
				}

				$form.on( 'submit', function ( event ) {
					event.preventDefault();
					if ( window.elementorFrontend && window.elementorFrontend.isEditMode() ) {
						return;
					}
					send( $form, steps );
				} );
			},
		} );
	} );
}( jQuery, window ) );
