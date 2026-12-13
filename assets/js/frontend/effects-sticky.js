/**
 * OpenBuilder sticky elements.
 *
 * Provides jQuery.fn.sticky (pins an element to the top or bottom of the
 * viewport, optionally inside its parent) and the front end handler that reads
 * the `sticky*` keys from each section, container or widget's data-settings.
 */
( function ( $, window, document ) {
	'use strict';

	var DEFAULTS = {
		to: 'top',
		offset: 0,
		effectsOffset: 0,
		parent: false,
		classes: {
			sticky: 'sticky',
			stickyActive: 'sticky-active',
			stickyEffects: 'sticky-effects',
			spacer: 'sticky-spacer',
		},
		isRTL: false,
		isScrollSnapActive: false,
		handleScrollbarWidth: false,
	};

	/**
	 * Outer size of an element including padding and border (and margin when asked).
	 *
	 * @param {jQuery}  $el        Element.
	 * @param {string}  dimension  "width" or "height".
	 * @param {boolean} withMargin Include margins.
	 * @return {number} Size in px.
	 */
	function boxSize( $el, dimension, withMargin ) {
		var style = window.getComputedStyle( $el[ 0 ] );
		var size = parseFloat( style[ dimension ] ) || 0;
		var sides = 'height' === dimension ? [ 'top', 'bottom' ] : [ 'left', 'right' ];
		var parts = [];

		if ( 'border-box' !== style.boxSizing ) {
			parts.push( 'border', 'padding' );
		}
		if ( withMargin ) {
			parts.push( 'margin' );
		}

		parts.forEach( function ( part ) {
			sides.forEach( function ( side ) {
				var key = 'border' === part ? 'border-' + side + '-width' : part + '-' + side;
				size += parseFloat( style.getPropertyValue( key ) ) || 0;
			} );
		} );

		return size;
	}

	/**
	 * Position of an element's edges relative to the viewport edges.
	 *
	 * @param {jQuery} $el Element.
	 * @return {Object} { top: { fromTop, fromBottom }, bottom: { fromTop, fromBottom } }
	 */
	function edges( $el ) {
		var rect = $el[ 0 ].getBoundingClientRect();
		var height = boxSize( $el, 'height' );
		var viewport = window.innerHeight;

		return {
			top: { fromTop: rect.top, fromBottom: rect.top - viewport },
			bottom: { fromTop: rect.top + height, fromBottom: rect.top + height - viewport },
		};
	}

	function saveStyle( $el, name, properties ) {
		var saved = {};
		properties.forEach( function ( property ) {
			saved[ property ] = $el[ 0 ].style.getPropertyValue( property );
		} );
		$el.data( 'ob-sticky-style-' + name, saved );
	}

	function restoreStyle( $el, name ) {
		var saved = $el.data( 'ob-sticky-style-' + name ) || {};
		Object.keys( saved ).forEach( function ( property ) {
			$el[ 0 ].style.setProperty( property, saved[ property ] );
		} );
	}

	function StickyElement( element, options ) {
		var settings = $.extend( true, {}, DEFAULTS, options );
		var $element = $( element ).addClass( settings.classes.sticky );
		var $window = $( window );
		var $scrollTargets = settings.isScrollSnapActive ? $window.add( document.body ) : $window;
		var $parent = null;
		var $spacer = null;
		var isTop = 'top' === settings.to;
		var isStuck = false;
		var isFollowingParent = false;
		var hasEffects = false;
		var left = 0;
		var width = 0;

		if ( settings.parent ) {
			$parent = $element.parent();
			if ( 'parent' !== settings.parent ) {
				$parent = $parent.closest( settings.parent );
			}
		}

		function measure() {
			width = boxSize( $element, 'width' );
			left = $element.offset().left;

			if ( settings.isRTL ) {
				var viewportWidth = settings.handleScrollbarWidth ? window.innerWidth : document.body.offsetWidth;
				left = Math.max( viewportWidth - width - left, 0 );
			}
		}

		function addSpacer() {
			$spacer = $element.clone()
				.addClass( settings.classes.spacer )
				.removeAttr( 'id' )
				.css( { visibility: 'hidden', transition: 'none', animation: 'none' } );
			$element.after( $spacer );
		}

		function removeSpacer() {
			if ( $spacer ) {
				$spacer.remove();
				$spacer = null;
			}
		}

		function pin() {
			var css = {
				position: 'fixed',
				width: width,
				marginTop: 0,
				marginBottom: 0,
			};

			saveStyle( $element, 'free', [ 'position', 'width', 'margin-top', 'margin-bottom', 'top', 'bottom', 'inset-inline-start' ] );

			css[ settings.to ] = settings.offset;
			css[ isTop ? 'bottom' : 'top' ] = '';
			if ( left ) {
				css[ 'inset-inline-start' ] = left + 'px';
			}

			$element.css( css ).addClass( settings.classes.stickyActive );
		}

		function unpin() {
			restoreStyle( $element, 'free' );
			$element.removeClass( settings.classes.stickyActive );
		}

		function stick() {
			measure();
			addSpacer();
			pin();
			isStuck = true;
			$element.trigger( 'sticky:stick' );
		}

		function unstick() {
			unpin();
			removeSpacer();
			isStuck = false;
			$element.trigger( 'sticky:unstick' );
		}

		function followParent() {
			saveStyle( $parent, 'parent', [ 'position' ] );
			$parent.css( 'position', 'relative' );

			saveStyle( $element, 'following', [ 'position', 'inset-inline-start', 'top', 'bottom' ] );

			var position = $spacer.position().left;
			if ( settings.isRTL ) {
				var parentWidth = $element.parent().outerWidth();
				width = $spacer.outerWidth();
				position = Math.max( parentWidth - width - position, 0 );
			}

			var css = { position: 'absolute', 'inset-inline-start': position + 'px' };
			css[ settings.to ] = '';
			css[ isTop ? 'bottom' : 'top' ] = 0;

			$element.css( css );
			isFollowingParent = true;
		}

		function stopFollowingParent() {
			restoreStyle( $parent, 'parent' );
			restoreStyle( $element, 'following' );
			isFollowingParent = false;
		}

		function checkParent() {
			var element = edges( $element );

			if ( isFollowingParent ) {
				var back = isTop ? element.top.fromTop > settings.offset : element.bottom.fromBottom < -settings.offset;
				if ( back ) {
					stopFollowingParent();
				}
				return;
			}

			var parent = edges( $parent );
			var parentStyle = window.getComputedStyle( $parent[ 0 ] );
			var border = parseFloat( parentStyle[ isTop ? 'borderBottomWidth' : 'borderTopWidth' ] ) || 0;
			var limit = isTop ? parent.bottom.fromTop - border : parent.top.fromBottom + border;
			var reached = isTop ? limit <= element.bottom.fromTop : limit >= element.top.fromBottom;

			if ( reached ) {
				followParent();
			}
		}

		function distance( $target ) {
			var target = edges( $target );
			return isTop ? target.top.fromTop - settings.offset : -target.bottom.fromBottom - settings.offset;
		}

		function toggleEffects( distanceToEdge ) {
			var scrolledPast = -distanceToEdge;
			if ( hasEffects && scrolledPast < settings.effectsOffset ) {
				$element.removeClass( settings.classes.stickyEffects );
				hasEffects = false;
			} else if ( ! hasEffects && scrolledPast >= settings.effectsOffset ) {
				$element.addClass( settings.classes.stickyEffects );
				hasEffects = true;
			}
		}

		function update() {
			var distanceToEdge;

			if ( isStuck ) {
				distanceToEdge = distance( $spacer );
				if ( $parent ) {
					checkParent();
				}
				if ( distanceToEdge > 0 ) {
					unstick();
				}
			} else {
				distanceToEdge = distance( $element );
				if ( distanceToEdge <= 0 ) {
					stick();
					if ( $parent ) {
						checkParent();
					}
				}
			}

			toggleEffects( distanceToEdge );
		}

		function onResize() {
			if ( ! isStuck ) {
				return;
			}
			if ( isFollowingParent ) {
				stopFollowingParent();
			}
			unpin();
			removeSpacer();
			measure();
			addSpacer();
			pin();
			if ( $parent ) {
				checkParent();
			}
		}

		this.destroy = function () {
			if ( isFollowingParent ) {
				stopFollowingParent();
			}
			if ( isStuck ) {
				unstick();
			}
			$scrollTargets.off( 'scroll', update );
			$window.off( 'resize', onResize );
			$element.removeClass( settings.classes.sticky + ' ' + settings.classes.stickyEffects );
		};

		$scrollTargets.on( 'scroll', update );
		$window.on( 'resize', onResize );
		update();
	}

	$.fn.sticky = function ( options ) {
		var isCommand = 'string' === typeof options;
		var args = Array.prototype.slice.call( arguments, 1 );

		return this.each( function () {
			var $this = $( this );

			if ( ! isCommand ) {
				$this.data( 'sticky', new StickyElement( this, options ) );
				return;
			}

			var instance = $this.data( 'sticky' );
			if ( ! instance || 'function' !== typeof instance[ options ] ) {
				return;
			}
			instance[ options ].apply( instance, args );
			if ( 'destroy' === options ) {
				$this.removeData( 'sticky' );
			}
		} );
	};

	window.Sticky = StickyElement;

	if ( ! window.openBuilderFrontend ) {
		return;
	}

	/**
	 * Gives in-page anchor targets room for sticky elements that ask for it.
	 *
	 * @param {number} extra Offset in px.
	 */
	function applyAnchorOffset( extra ) {
		if ( ! extra ) {
			return;
		}
		$( 'a[href*="#"]' ).each( function () {
			var hash = this.hash;
			if ( ! hash || 1 >= hash.length || this.pathname !== window.location.pathname ) {
				return;
			}
			var target;
			try {
				target = document.getElementById( decodeURIComponent( hash.slice( 1 ) ) );
			} catch ( e ) {
				target = null;
			}
			if ( ! target ) {
				return;
			}
			var current = parseFloat( target.style.scrollMarginTop ) || 0;
			if ( extra > current ) {
				target.style.scrollMarginTop = extra + 'px';
			}
		} );
	}

	function stickyHandler() {
		return window.elementorModules.frontend.handlers.Base.extend( {
			currentConfig: {},
			resizeTimer: null,

			bindEvents: function () {
				window.elementorFrontend.addListenerOnce( this.getUniqueHandlerID() + 'sticky', 'resize', this.onResize );
			},

			unbindEvents: function () {
				window.elementorFrontend.removeListeners( this.getUniqueHandlerID() + 'sticky', 'resize', this.onResize );
			},

			// Not named isActive: Elementor's handler base calls isActive( settings ) before $element is set,
			// to decide whether the handler runs at all (the add-on names this isStickyInstanceActive).
			isStickyInstanceActive: function () {
				return undefined !== this.$element.data( 'sticky' );
			},

			deviceSetting: function ( key ) {
				return window.elementorFrontend.getCurrentDeviceSetting( this.getElementSettings(), key );
			},

			isContainer: function ( element ) {
				return !! element && !! element.classList && ( element.classList.contains( 'e-con' ) || element.classList.contains( 'e-con-inner' ) );
			},

			getConfig: function () {
				var settings = this.getElementSettings();
				var frontendConfig = window.elementorFrontend.config || {};
				var pageSettings = frontendConfig.settings && frontendConfig.settings.page ? frontendConfig.settings.page : {};
				var config = {
					to: settings.sticky,
					offset: Number( this.deviceSetting( 'sticky_offset' ) ) || 0,
					effectsOffset: Number( this.deviceSetting( 'sticky_effects_offset' ) ) || 0,
					classes: {
						sticky: 'elementor-sticky',
						stickyActive: 'elementor-sticky--active elementor-section--handles-inside',
						stickyEffects: 'elementor-sticky--effects',
						spacer: 'elementor-sticky__spacer',
					},
					isRTL: !! frontendConfig.is_rtl,
					isScrollSnapActive: !! pageSettings.scroll_snap,
					handleScrollbarWidth: window.elementorFrontend.isEditMode(),
				};
				var $adminBar = window.elementorFrontend.elements.$wpAdminBar;
				var isTopLevelContainer = this.isContainer( this.$element[ 0 ] ) && ! this.isContainer( this.$element[ 0 ].parentElement );

				if ( $adminBar && $adminBar.length && 'top' === settings.sticky && 'fixed' === $adminBar.css( 'position' ) ) {
					config.offset += $adminBar.height();
				}

				if ( settings.sticky_parent && ! isTopLevelContainer ) {
					config.parent = '.e-con, .e-con-inner, .elementor-widget-wrap';
				}

				return config;
			},

			activate: function () {
				this.currentConfig = this.getConfig();
				this.$element.sticky( this.currentConfig );
				applyAnchorOffset( ( Number( this.deviceSetting( 'sticky_anchor_link_offset' ) ) || 0 ) + this.$element.outerHeight() );
			},

			deactivate: function () {
				if ( this.isStickyInstanceActive() ) {
					this.$element.sticky( 'destroy' );
				}
			},

			run: function ( refresh ) {
				var settings = this.getElementSettings();

				if ( ! settings.sticky ) {
					this.deactivate();
					return;
				}

				var devices = settings.sticky_on || [];
				if ( -1 === devices.indexOf( window.elementorFrontend.getCurrentDeviceMode() ) ) {
					this.deactivate();
					return;
				}

				if ( true === refresh ) {
					this.deactivate();
					this.activate();
				} else if ( ! this.isStickyInstanceActive() ) {
					this.activate();
				}
			},

			onResize: function () {
				var self = this;
				clearTimeout( this.resizeTimer );
				this.resizeTimer = setTimeout( function () {
					if ( JSON.stringify( self.getConfig() ) !== JSON.stringify( self.currentConfig ) ) {
						self.run( true );
					}
				}, 300 );
			},

			onElementChange: function ( key ) {
				if ( -1 !== [ 'sticky', 'sticky_on' ].indexOf( key ) ) {
					this.run( true );
					return;
				}
				if ( 0 === key.indexOf( 'sticky_' ) ) {
					var self = this;
					clearTimeout( this.resizeTimer );
					this.resizeTimer = setTimeout( function () {
						self.run( true );
					}, 300 );
				}
			},

			onInit: function () {
				this.onResize = this.onResize.bind( this );
				window.elementorModules.frontend.handlers.Base.prototype.onInit.apply( this, arguments );
				var self = this;
				if ( window.elementorFrontend.isEditMode() && window.elementor && window.elementor.channels ) {
					window.elementor.listenTo( window.elementor.channels.deviceMode, 'change', function () {
						setTimeout( function () {
							self.run( true );
						} );
					} );
				}
				this.run();
			},

			onDestroy: function () {
				window.elementorModules.frontend.handlers.Base.prototype.onDestroy.apply( this, arguments );
				this.deactivate();
			},
		} );
	}

	[ 'section', 'container', 'widget' ].forEach( function ( type ) {
		window.openBuilderFrontend.addHandler( type, stickyHandler, null );
	} );
}( jQuery, window, document ) );
