/**
 * OpenBuilder: search widget.
 *
 * Shows live results under the field as the visitor types (when turned on),
 * pages through them, handles the clear icon, the keyboard and the submit
 * trigger setting. Results come from the `openbuilder_loop_search` AJAX
 * action, which renders the widget's own loop item template.
 */
( function ( $, window, document ) {
	'use strict';

	var ACTION = 'openbuilder_loop_search';
	var DELAY = 300;

	window.openBuilderFrontend.addHandler( 'search', function () {
		return window.elementorModules.frontend.handlers.Base.extend( {
			getDefaultSettings: function () {
				return {
					selectors: {
						wrapper: '.e-search',
						form: '.e-search-form',
						label: '.e-search-label',
						inputWrapper: '.e-search-input-wrapper',
						input: '.e-search-input',
						container: '.e-search-results-container',
						results: '.e-search-results',
						props: 'input[name="e_search_props"]',
						pageLinks: '.elementor-pagination a',
					},
					classes: {
						hidden: 'hidden',
						hideLoader: 'hide-loader',
						noResults: 'no-results',
						noIconClear: 'no-icon-clear',
						noIconLabel: 'no-icon-label',
					},
				};
			},

			getDefaultElements: function () {
				var s = this.getSettings( 'selectors' );
				var $wrapper = this.$element.find( s.wrapper ).first();
				var $inputWrapper = $wrapper.find( s.inputWrapper ).first();
				return {
					$wrapper: $wrapper,
					$form: $wrapper.find( s.form ).first(),
					$label: $wrapper.find( s.label ).first(),
					$input: $inputWrapper.children( s.input ),
					$clear: $inputWrapper.children( 'i, svg' ).first(),
					$container: $wrapper.find( s.container ).first(),
					$results: $wrapper.find( s.results ).first(),
					$props: $wrapper.find( s.props ).first(),
				};
			},

			hasLiveResults: function () {
				return 'yes' === this.getElementSettings( 'live_results' ) && !! this.getElementSettings( 'template_id' );
			},

			minimumCharacters: function () {
				var value = parseInt( this.getElementSettings( 'minimum_search_characters' ), 10 );
				return isNaN( value ) ? 3 : value;
			},

			documentId: function () {
				var value = String( this.elements.$props.val() || '' );
				var at = value.lastIndexOf( '-' );
				return -1 === at ? 0 : parseInt( value.slice( at + 1 ), 10 ) || 0;
			},

			onInit: function () {
				var classes = this.getSettings( 'classes' );

				window.elementorModules.frontend.handlers.Base.prototype.onInit.apply( this, arguments );

				this.elements.$input.toggleClass( classes.noIconClear, ! this.elements.$clear.length );
				this.elements.$input.toggleClass( classes.noIconLabel, ! this.elements.$label.children( 'i, svg' ).length );
				this.updateClearIcon();
				this.elements.$wrapper.removeClass( classes.hidden );
			},

			bindEvents: function () {
				var self = this;
				var selectors = this.getSettings( 'selectors' );

				this.elements.$input.on( 'input.obSearch', function () {
					self.updateClearIcon();
					self.schedule();
				} ).on( 'keydown.obSearch', function ( event ) {
					self.onInputKeydown( event );
				} ).on( 'focus.obSearch', function () {
					if ( self.elements.$results.children().length ) {
						self.showResults( true );
					}
				} );

				this.elements.$clear.on( 'click.obSearch', function () {
					self.elements.$input.val( '' ).trigger( 'focus' );
					self.updateClearIcon();
					self.clearResults();
				} );

				this.elements.$container.on( 'click.obSearch', selectors.pageLinks, function ( event ) {
					var href = this.getAttribute( 'href' ) || '';
					var match = /[?&]e-search-page=(\d+)/.exec( href ) || /\/page\/(\d+)\/?(?:[?#]|$)/.exec( href ) || /[?&]paged?=(\d+)/.exec( href );
					// The first page's link carries no page number.
					event.preventDefault();
					self.fetchResults( match ? parseInt( match[ 1 ], 10 ) : 1 );
				} ).on( 'keydown.obSearch', function ( event ) {
					self.onResultsKeydown( event );
				} );

				this.elements.$form.on( 'submit.obSearch', function ( event ) {
					if ( '' === String( self.elements.$input.val() ).trim() ) {
						event.preventDefault();
					}
				} );

				this.onDocumentClick = function ( event ) {
					if ( ! $( event.target ).closest( self.elements.$wrapper ).length ) {
						self.showResults( false );
					}
				};
				$( document ).on( 'click', this.onDocumentClick );
			},

			unbindEvents: function () {
				this.elements.$input.off( '.obSearch' );
				this.elements.$clear.off( '.obSearch' );
				this.elements.$container.off( '.obSearch' );
				this.elements.$form.off( '.obSearch' );
				$( document ).off( 'click', this.onDocumentClick );
				clearTimeout( this.timer );
			},

			updateClearIcon: function () {
				var empty = '' === String( this.elements.$input.val() || '' );
				this.elements.$clear.css( 'visibility', empty ? 'hidden' : '' );
			},

			onInputKeydown: function ( event ) {
				var trigger = this.getElementSettings( 'submit_trigger' );

				if ( 'Enter' === event.key && 'click_submit' === trigger ) {
					// Only the button submits.
					event.preventDefault();
					return;
				}
				if ( 'Escape' === event.key ) {
					this.showResults( false );
					return;
				}
				if ( 'ArrowDown' === event.key && this.isShown() ) {
					var $first = this.focusableResults().first();
					if ( $first.length ) {
						event.preventDefault();
						$first.trigger( 'focus' );
					}
				}
			},

			onResultsKeydown: function ( event ) {
				var $items = this.focusableResults();
				var index = $items.index( document.activeElement );

				if ( 'Escape' === event.key ) {
					this.showResults( false );
					this.elements.$input.trigger( 'focus' );
				} else if ( 'ArrowDown' === event.key && index > -1 ) {
					event.preventDefault();
					$items.eq( Math.min( index + 1, $items.length - 1 ) ).trigger( 'focus' );
				} else if ( 'ArrowUp' === event.key && index > -1 ) {
					event.preventDefault();
					if ( 0 === index ) {
						this.elements.$input.trigger( 'focus' );
					} else {
						$items.eq( index - 1 ).trigger( 'focus' );
					}
				}
			},

			focusableResults: function () {
				return this.elements.$results.find( 'a[href], button:not([disabled])' ).filter( ':visible' );
			},

			isShown: function () {
				return 'true' === this.elements.$input.attr( 'aria-expanded' );
			},

			showResults: function ( show ) {
				this.elements.$input.attr( 'aria-expanded', show ? 'true' : 'false' );
				this.elements.$container.css( 'display', show ? '' : 'none' );
			},

			clearResults: function () {
				clearTimeout( this.timer );
				if ( this.request ) {
					this.request.abort();
					this.request = null;
				}
				this.elements.$results.empty();
				this.elements.$container.removeClass( this.getSettings( 'classes.noResults' ) ).addClass( this.getSettings( 'classes.hideLoader' ) );
				this.showResults( false );
			},

			schedule: function () {
				var self = this;
				var term = String( this.elements.$input.val() || '' ).trim();

				if ( ! this.hasLiveResults() ) {
					return;
				}

				clearTimeout( this.timer );

				if ( term.length < this.minimumCharacters() ) {
					this.clearResults();
					return;
				}

				this.timer = setTimeout( function () {
					self.fetchResults( 1 );
				}, DELAY );
			},

			fetchResults: function ( page ) {
				var self = this;
				var classes = this.getSettings( 'classes' );
				var config = window.openBuilderFrontend.config || window.OpenBuilderFrontendConfig || {};
				var term = String( this.elements.$input.val() || '' ).trim();

				if ( ! config.ajaxurl || ! term ) {
					return;
				}

				if ( this.request ) {
					this.request.abort();
				}

				this.showResults( true );
				this.elements.$container.removeClass( classes.hideLoader );

				this.request = $.ajax( {
					url: config.ajaxurl,
					method: 'POST',
					dataType: 'json',
					data: {
						action: ACTION,
						nonce: config.nonce,
						post_id: this.documentId(),
						widget_id: this.getID(),
						search_term: term,
						page_number: page || 1,
						breakpoint: window.elementorFrontend.getCurrentDeviceMode(),
					},
				} );

				this.request.done( function ( response ) {
					var data = response && response.success ? response.data : null;
					var hasItems;

					if ( ! data ) {
						self.clearResults();
						return;
					}

					self.elements.$results.html(
						'<div class="e-search-results-list">' + ( data.data || '' ) + '</div>' +
						( data.pagination ? '<nav class="elementor-pagination" aria-label="' + self.paginationLabel() + '">' + data.pagination + '</nav>' : '' )
					);
					hasItems = ! self.elements.$results.find( '.e-search-nothing-found-message' ).length;
					self.elements.$container.toggleClass( classes.noResults, ! hasItems );

					self.adoptStyles();
					self.runHandlers();
				} ).fail( function ( xhr, status ) {
					if ( 'abort' !== status ) {
						self.clearResults();
					}
				} ).always( function ( xhr, status ) {
					if ( 'abort' !== status ) {
						self.request = null;
						self.elements.$container.addClass( classes.hideLoader );
					}
				} );
			},

			paginationLabel: function () {
				var i18n = ( window.openBuilderFrontend.config || {} ).i18n || {};
				return String( i18n.pagination || 'Pagination' ).replace( /"/g, '&quot;' );
			},

			/**
			 * Loop item styles printed with the results move to the head once.
			 */
			adoptStyles: function () {
				this.elements.$results.find( 'style[id]' ).each( function () {
					if ( document.getElementById( this.id ) && document.getElementById( this.id ) !== this ) {
						$( this ).remove();
					} else {
						document.head.appendChild( this );
					}
				} );
			},

			runHandlers: function () {
				var handler = window.elementorFrontend.elementsHandler;
				if ( ! handler || ! handler.runReadyTrigger ) {
					return;
				}
				this.elements.$results.find( '.elementor-element' ).each( function () {
					handler.runReadyTrigger( this );
				} );
			},

			onDestroy: function () {
				if ( this.request ) {
					this.request.abort();
				}
				window.elementorModules.frontend.handlers.Base.prototype.onDestroy.apply( this, arguments );
			},
		} );
	} );
}( jQuery, window, document ) );
