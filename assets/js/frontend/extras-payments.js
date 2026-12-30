/**
 * OpenBuilder: PayPal and Stripe buttons.
 *
 * Shows the widget's error message instead of submitting a broken checkout,
 * and asks the server for a Stripe Checkout session.
 */
( function ( $, window ) {
	'use strict';

	/**
	 * Translated text from the localized settings (PHP), with the English text as fallback.
	 *
	 * @param {string} key      Key of the i18n settings.
	 * @param {string} fallback English text.
	 * @return {string}
	 */
	function i18n( key, fallback ) {
		var texts = ( window.OpenBuilderFrontendConfig && window.OpenBuilderFrontendConfig.i18n ) || {};
		return texts[ key ] || fallback;
	}

	function showErrors( $scope, type ) {
		var $messages = $scope.find( '.elementor-message' );
		var $wanted = type ? $messages.filter( '.elementor-error-message-' + type ) : $messages;

		( $wanted.length ? $wanted : $messages ).removeClass( 'elementor-hidden' ).show();
	}

	openBuilderFrontend.addHandler( 'paypal-button', function () {
		return elementorModules.frontend.handlers.Base.extend( {
			bindEvents: function () {
				var $element = this.$element;

				$element.on( 'click.obPayments', '.elementor-paypal-legacy', function ( event ) {
					if ( $element.find( '.elementor-message' ).length ) {
						event.preventDefault();
						showErrors( $element );
					}
				} );
			},

			unbindEvents: function () {
				this.$element.off( '.obPayments' );
			},
		} );
	} );

	openBuilderFrontend.addHandler( 'stripe-button', function () {
		return elementorModules.frontend.handlers.Base.extend( {
			bindEvents: function () {
				this.$element.on( 'submit.obPayments', '.elementor-stripe-form', this.onSubmit.bind( this ) );
			},

			unbindEvents: function () {
				this.$element.off( '.obPayments' );
			},

			field: function ( $form, name ) {
				return $form.find( '[name="' + name + '"]' ).val() || '';
			},

			onSubmit: function ( event ) {
				var self = this;
				var $form = $( event.currentTarget );
				var $button = $form.find( '.elementor-button' );
				var newWindow = 'yes' === this.field( $form, 'open_in_new_window' );
				var popup = newWindow ? window.open( '', '_blank' ) : null;

				event.preventDefault();

				if ( $form.find( '.elementor-message' ).length && ! window.elementorFrontend.isEditMode() ) {
					showErrors( $form, 'global' );
					if ( popup ) {
						popup.close();
					}
					return;
				}

				$button.addClass( 'elementor-loading' ).prop( 'disabled', true );

				$.ajax( {
					type: 'POST',
					url: this.field( $form, 'url' ),
					dataType: 'json',
					data: {
						action: 'openbuilder_stripe_checkout',
						data: {
							postId: this.$element.closest( '[data-elementor-id]' ).attr( 'data-elementor-id' ),
							widgetId: this.getID(),
							pageUrl: window.location.href,
							nonce: this.field( $form, 'stripe_form_submit_nonce' ),
						},
					},
				} ).done( function ( result ) {
					var body = {};
					var code = result && result.response ? parseInt( result.response.code, 10 ) : 0;

					try {
						body = JSON.parse( result.body || '{}' );
					} catch ( e ) {
						body = {};
					}

					if ( 200 === code && body.url ) {
						if ( popup ) {
							popup.location.href = body.url;
						} else {
							window.location.href = body.url;
						}
						return;
					}

					if ( popup ) {
						popup.close();
					}
					self.showFailure( $form, code );
				} ).fail( function () {
					if ( popup ) {
						popup.close();
					}
					self.showFailure( $form, 0 );
				} ).always( function () {
					$button.removeClass( 'elementor-loading' ).prop( 'disabled', false );
				} );
			},

			showFailure: function ( $form, code ) {
				var custom = '' !== this.field( $form, 'custom_error_msg' );
				var type = 401 === code ? 'payment' : 'global';
				var text = custom ? this.field( $form, 'custom_error_msg_' + type ) : '';
				var $message = $form.find( '.elementor-error-message-' + type );

				if ( ! $message.length ) {
					$message = $( '<div class="elementor-message elementor-message-danger elementor-error-message-' + type + '"></div>' ).appendTo( $form );
				}
				if ( text ) {
					$message.text( text );
				} else if ( ! $message.text().trim() ) {
					$message.text( 'payment' === type ? i18n( 'paymentGatewayError', 'Gateway not connected. Contact seller' ) : i18n( 'paymentGlobalError', 'Something went wrong' ) );
				}
				$message.removeClass( 'elementor-hidden' ).show();
			},
		} );
	} );
}( jQuery, window ) );
