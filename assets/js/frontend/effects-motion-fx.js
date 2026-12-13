/**
 * OpenBuilder motion effects.
 *
 * Reads `motion_fx_*` (element) and `background_motion_fx_*` (background layer)
 * keys from data-settings and moves, rotates, scales, fades or blurs the
 * element while the page scrolls or the mouse moves.
 */
( function ( $, window, document ) {
	'use strict';

	if ( ! window.openBuilderFrontend ) {
		return;
	}

	var CLASSES = {
		element: 'elementor-motion-effects-element',
		parent: 'elementor-motion-effects-parent',
		backgroundType: 'elementor-motion-effects-element-type-background',
		container: 'elementor-motion-effects-container',
		layer: 'elementor-motion-effects-layer',
		perspective: 'elementor-motion-effects-perspective',
	};

	var EFFECTS = {
		translateY: { interaction: 'scroll', actions: [ 'translateY' ] },
		translateX: { interaction: 'scroll', actions: [ 'translateX' ] },
		rotateZ: { interaction: 'scroll', actions: [ 'rotateZ' ] },
		scale: { interaction: 'scroll', actions: [ 'scale' ] },
		opacity: { interaction: 'scroll', actions: [ 'opacity' ] },
		blur: { interaction: 'scroll', actions: [ 'blur' ] },
		mouseTrack: { interaction: 'mouseMove', actions: [ 'translateXY' ] },
		tilt: { interaction: 'mouseMove', actions: [ 'tilt' ] },
	};

	/* Scroll position helpers. */

	function clamp( value, min, max ) {
		return Math.max( min, Math.min( max, value ) );
	}

	/**
	 * How far an element has travelled through the viewport, 0 (just below)
	 * to 100 (just above).
	 *
	 * @param {jQuery} $el Element.
	 * @return {number} Percent.
	 */
	function viewportPercent( $el ) {
		var rect = $el[ 0 ].getBoundingClientRect();
		var viewport = window.innerHeight;
		var travelled = viewport - rect.top;
		var total = viewport + $el.height();
		return parseFloat( ( clamp( travelled / total, 0, 1 ) * 100 ).toFixed( 2 ) );
	}

	/**
	 * Page scroll position in percent.
	 *
	 * @param {number} [limit] Height to measure against instead of the page.
	 * @return {number} Percent.
	 */
	function pagePercent( limit ) {
		var root = document.documentElement;
		var height = limit || ( root.scrollHeight - root.clientHeight );
		var scrolled = root.scrollTop + document.body.scrollTop;
		// A page that cannot scroll has no position: NaN, as the add-on's 0 / 0, so tick() leaves the
		// element untouched (0 % applied the start transforms, which could grow the page without end).
		return height ? ( scrolled / height ) * 100 : NaN;
	}

	/* Mouse position, shared by all elements. */

	var mouse = { x: null, y: null, tracking: false };

	function trackMouse() {
		if ( mouse.tracking ) {
			return;
		}
		mouse.tracking = true;
		$( window ).on( 'mousemove', function ( event ) {
			mouse.x = event.clientX;
			mouse.y = event.clientY;
		} );
	}

	/* Style writer: keeps the transform/filter built from CSS variables. */

	function Styler( $target, elementSettings ) {
		this.$target = $target;
		this.parts = {};
		this.transformVariables = [];

		var self = this;
		// Keep transforms set in the Transform section working next to the effects.
		$.each( elementSettings || {}, function ( key, value ) {
			var match = key.match( /_transform_(.+?)_effect/m );
			if ( ! match || ! value ) {
				return;
			}
			if ( 'perspective' === match[ 1 ] ) {
				self.transformVariables.unshift( match[ 1 ] );
			} else if ( -1 === self.transformVariables.indexOf( match[ 1 ] ) ) {
				self.transformVariables.push( match[ 1 ] );
			}
		} );

		this.reset();
	}

	Styler.prototype.reset = function () {
		this.parts = {};
		this.$target.css( { transform: '', filter: '', opacity: '', 'will-change': '' } );
	};

	Styler.prototype.set = function ( property, fn, value ) {
		if ( ! this.parts[ property ] ) {
			this.parts[ property ] = [];
		}
		if ( -1 === this.parts[ property ].indexOf( fn ) ) {
			this.parts[ property ].push( fn );
			this.write( property );
		}
		this.$target[ 0 ].style.setProperty( '--' + fn, value );
	};

	Styler.prototype.write = function ( property ) {
		var value = '';

		if ( 'transform' === property ) {
			this.transformVariables.forEach( function ( name ) {
				var fn = 0 === name.indexOf( 'flip' ) ? name.replace( 'flip', 'scale' ) : name;
				var unit = 0 === fn.indexOf( 'rotate' ) || 0 === fn.indexOf( 'skew' ) ? 'deg' : 'px';
				var fallback = 0 === fn.indexOf( 'scale' ) ? 1 : '0' + unit;
				value += fn + '(var(--e-transform-' + name + ', ' + fallback + '))';
			} );
		}

		this.parts[ property ].forEach( function ( fn ) {
			value += fn + '(var(--' + fn + '))';
		} );

		this.$target.css( property, value );
	};

	/* Effect maths. */

	function movePoint( range, passed ) {
		return range ? +( ( passed / range ) * 100 ).toFixed( 2 ) : 0;
	}

	/**
	 * Position in an in/out effect (0-100) for the scroll position and the
	 * effect's viewport range.
	 *
	 * @param {number} passed    Scroll percent.
	 * @param {string} direction out-in, in-out, in-out-in or out-in-out.
	 * @param {Object} range     { start, end }.
	 * @return {number} Move point.
	 */
	function directionPoint( passed, direction, range ) {
		var point;
		range = range || { start: 0, end: 100 };

		if ( passed < range.start ) {
			if ( 'out-in' === direction ) {
				return 0;
			}
			if ( 'in-out' === direction ) {
				return 100;
			}
			point = movePoint( range.start, passed );
			return 'in-out-in' === direction ? 100 - point : point;
		}

		if ( passed < range.end ) {
			if ( 'in-out-in' === direction ) {
				return 0;
			}
			if ( 'out-in-out' === direction ) {
				return 100;
			}
			point = movePoint( range.end - range.start, passed - range.start );
			return 'in-out' === direction ? 100 - point : point;
		}

		if ( 'in-out' === direction ) {
			return 0;
		}
		if ( 'out-in' === direction ) {
			return 100;
		}
		point = movePoint( 100 - range.end, 100 - passed );
		return 'in-out-in' === direction ? 100 - point : point;
	}

	function Actions( fx ) {
		this.fx = fx;
		this.styler = new Styler( fx.$target, fx.options.elementSettings );
	}

	Actions.prototype.step = function ( passed, data ) {
		if ( 'element' === this.fx.options.type ) {
			return -( passed - 50 ) * data.speed;
		}
		var movable = this.fx.dimensions[ 'movable' + data.axis.toUpperCase() ] || 0;
		return -( movable * passed ) / 100;
	};

	Actions.prototype.transform = function ( fn, passed, data ) {
		if ( data.direction ) {
			passed = 100 - passed;
		}
		this.styler.set( 'transform', fn, this.step( passed, data ) + data.unit );
	};

	Actions.prototype.translateX = function ( data, passed ) {
		this.transform( 'translateX', passed, $.extend( {}, data, { axis: 'x', unit: 'px' } ) );
	};

	Actions.prototype.translateY = function ( data, passed ) {
		this.transform( 'translateY', passed, $.extend( {}, data, { axis: 'y', unit: 'px' } ) );
	};

	Actions.prototype.translateXY = function ( data, passedX, passedY ) {
		this.translateX( data, passedX );
		this.translateY( data, passedY );
	};

	Actions.prototype.tilt = function ( data, passedX, passedY ) {
		var options = { speed: data.speed / 10, direction: data.direction };
		this.transform( 'rotateX', passedY, $.extend( {}, options, { axis: 'x', unit: 'deg' } ) );
		this.transform( 'rotateY', 100 - passedX, $.extend( {}, options, { axis: 'y', unit: 'deg' } ) );
	};

	Actions.prototype.rotateZ = function ( data, passed ) {
		this.transform( 'rotateZ', passed, $.extend( {}, data, { unit: 'deg' } ) );
	};

	Actions.prototype.scale = function ( data, passed ) {
		var point = directionPoint( passed, data.direction, data.range );
		this.styler.set( 'transform', 'scale', 1 + ( data.speed * point ) / 1000 );
	};

	Actions.prototype.opacity = function ( data, passed ) {
		var point = directionPoint( passed, data.direction, data.range );
		var level = data.level / 10;
		this.fx.$target.css( { opacity: 1 - level + ( level * point ) / 100, 'will-change': 'opacity' } );
	};

	Actions.prototype.blur = function ( data, passed ) {
		var point = directionPoint( passed, data.direction, data.range );
		this.styler.set( 'filter', 'blur', ( data.level - ( data.level * point ) / 100 ) + 'px' );
	};

	Actions.prototype.run = function ( name, data, passed, passedY ) {
		if ( data.affectedRange ) {
			passed = clamp( passed, data.affectedRange.start, data.affectedRange.end );
		}
		this[ name ]( data, passed, passedY );
	};

	/* One running effect set (element or background). */

	function MotionFx( options ) {
		this.options = options;
		this.$element = options.$element;
		this.$parent = this.$element.parent();
		this.frame = null;
		this.observer = null;
		this.lastScroll = null;
		this.lastMouse = {};
		this.onResize = this.onResize.bind( this );
		this.loop = this.loop.bind( this );

		if ( 'background' === options.type ) {
			this.$element.addClass( CLASSES.backgroundType );
			this.addLayer();
		}

		this.measure();
		this.$target = 'element' === options.type ? this.$element : this.$layer;
		this.actions = new Actions( this );

		var tilt = !! ( options.interactions.mouseMove && options.interactions.mouseMove.tilt );
		this.$parent.toggleClass( CLASSES.perspective, tilt );

		if ( options.interactions.mouseMove ) {
			trackMouse();
		}

		this.observe();
		$( window ).on( 'resize', this.onResize );
	}

	MotionFx.prototype.addLayer = function () {
		var interactions = this.options.interactions;
		var speed = { x: 0, y: 0 };

		if ( interactions.mouseMove && interactions.mouseMove.translateXY ) {
			speed.x = speed.y = interactions.mouseMove.translateXY.speed * 10;
		}
		if ( interactions.scroll ) {
			if ( interactions.scroll.translateX ) {
				speed.x = interactions.scroll.translateX.speed * 10;
			}
			if ( interactions.scroll.translateY ) {
				speed.y = interactions.scroll.translateY.speed * 10;
			}
		}

		this.$container = $( '<div>', { class: CLASSES.container } );
		this.$layer = $( '<div>', { class: CLASSES.layer } ).css( { width: ( 100 + speed.x ) + '%', height: ( 100 + speed.y ) + '%' } );
		this.$container.prepend( this.$layer );

		var $host = this.options.addBackgroundLayerTo ? this.$element.find( this.options.addBackgroundLayerTo ) : this.$element;
		$host.prepend( this.$container );
	};

	MotionFx.prototype.measure = function () {
		var $box = this.options.$dimensionsElement || this.$element;
		var offset = $box.offset() || { top: 0, left: 0 };

		this.dimensions = {
			elementHeight: $box.outerHeight(),
			elementWidth: $box.outerWidth(),
			elementTop: offset.top,
			elementLeft: offset.left,
		};

		if ( this.$layer ) {
			this.dimensions.movableX = this.$layer.width() - this.dimensions.elementWidth;
			this.dimensions.movableY = this.$layer.height() - this.dimensions.elementHeight;
		}
	};

	MotionFx.prototype.observe = function () {
		var self = this;
		var target = 'page' === this.options.range ? document.body : this.$parent[ 0 ];

		if ( ! target ) {
			return;
		}

		if ( ! ( 'IntersectionObserver' in window ) ) {
			this.loop();
			return;
		}

		this.observer = new window.IntersectionObserver( function ( entries ) {
			entries.forEach( function ( entry ) {
				if ( entry.isIntersecting ) {
					if ( ! self.frame ) {
						self.loop();
					}
				} else {
					self.stop();
				}
			} );
		} );
		this.observer.observe( target );
	};

	MotionFx.prototype.loop = function () {
		this.tick();
		this.frame = window.requestAnimationFrame( this.loop );
	};

	MotionFx.prototype.stop = function () {
		if ( this.frame ) {
			window.cancelAnimationFrame( this.frame );
			this.frame = null;
		}
	};

	MotionFx.prototype.runInteraction = function ( name, passed, passedY ) {
		var actions = this.actions;
		$.each( this.options.interactions[ name ] || {}, function ( action, data ) {
			actions.run( action, data, passed, passedY );
		} );
	};

	MotionFx.prototype.tick = function () {
		var interactions = this.options.interactions;

		if ( interactions.scroll ) {
			var scroll = window.pageYOffset;
			if ( scroll !== this.lastScroll ) {
				this.lastScroll = scroll;
				if ( this.options.refreshDimensions ) {
					this.measure();
				}

				var passed;
				if ( 'page' === this.options.range ) {
					passed = pagePercent();
				} else if ( this.options.isFixedPosition ) {
					passed = pagePercent( window.innerHeight );
				} else {
					passed = viewportPercent( this.$parent );
				}

				if ( ! isNaN( passed ) ) {
					this.runInteraction( 'scroll', passed );
				}
				this.$element.css( '--e-transform-transition-duration', '100ms' );
			}
		}

		if ( interactions.mouseMove && null !== mouse.x ) {
			if ( mouse.x !== this.lastMouse.x || mouse.y !== this.lastMouse.y ) {
				this.lastMouse = { x: mouse.x, y: mouse.y };
				this.runInteraction( 'mouseMove', ( 100 / window.innerWidth ) * mouse.x, ( 100 / window.innerHeight ) * mouse.y );
			}
		}
	};

	MotionFx.prototype.onResize = function () {
		this.measure();
	};

	MotionFx.prototype.destroy = function () {
		this.stop();
		if ( this.observer ) {
			this.observer.disconnect();
		}
		$( window ).off( 'resize', this.onResize );
		this.actions.styler.reset();
		this.$parent.removeClass( CLASSES.perspective );
		if ( 'background' === this.options.type ) {
			this.$element.removeClass( CLASSES.backgroundType );
			if ( this.$container ) {
				this.$container.remove();
			}
		}
	};

	/* Front end handler for every element. */

	function handler() {
		var Base = window.elementorModules.frontend.handlers.Base;

		return Base.extend( {
			instances: null,
			resizeTimer: null,

			bindEvents: function () {
				window.elementorFrontend.elements.$window.on( 'resize', this.onResize );
			},

			unbindEvents: function () {
				window.elementorFrontend.elements.$window.off( 'resize', this.onResize );
			},

			onResize: function () {
				var self = this;
				clearTimeout( this.resizeTimer );
				this.resizeTimer = setTimeout( function () {
					self.toggle();
				}, 200 );
			},

			/**
			 * Effects grouped by interaction, from the settings with a prefix.
			 *
			 * @param {string} prefix motion_fx or background_motion_fx.
			 * @return {Object} Options for MotionFx.
			 */
			options: function ( prefix ) {
				var settings = this.getElementSettings();
				var type = 'motion_fx' === prefix ? 'element' : 'background';
				var interactions = {};
				var effectPattern = new RegExp( '^' + prefix + '_(.+?)_effect$' );

				$.each( settings, function ( key, value ) {
					var match = key.match( effectPattern );
					if ( ! match || ! value || ! EFFECTS[ match[ 1 ] ] ) {
						return;
					}

					var effect = match[ 1 ];
					var optionPattern = new RegExp( '^' + prefix + '_' + effect + '_(.+)$' );
					var data = {};

					$.each( settings, function ( subKey, subValue ) {
						var subMatch = subKey.match( optionPattern );
						if ( ! subMatch || 'effect' === subMatch[ 1 ] ) {
							return;
						}
						if ( subValue && 'object' === typeof subValue ) {
							subValue = subValue.sizes && Object.keys( subValue.sizes ).length ? subValue.sizes : subValue.size;
						}
						data[ subMatch[ 1 ] ] = subValue;
					} );

					var interaction = EFFECTS[ effect ].interaction;
					interactions[ interaction ] = interactions[ interaction ] || {};
					EFFECTS[ effect ].actions.forEach( function ( action ) {
						interactions[ interaction ][ action ] = data;
					} );
				} );

				var $element = this.$element;
				var $dimensions = null;
				var elementType = this.getElementType();

				if ( 'element' === type && -1 === [ 'section', 'container' ].indexOf( elementType ) ) {
					$dimensions = $element;
					var legacy = window.elementorFrontend.config.legacyMode && window.elementorFrontend.config.legacyMode.elementWrappers;
					var child = 'column' === elementType ? ( legacy ? '.elementor-column-wrap' : '.elementor-widget-wrap' ) : '.elementor-widget-container';
					var $child = $element.find( '> ' + child );
					// Widgets without an inner wrapper move themselves.
					$element = $child.length ? $child : $element;
				}

				var position = window.elementorFrontend.getCurrentDeviceSetting( settings, '_position' );
				var options = {
					type: type,
					interactions: interactions,
					elementSettings: settings,
					$element: $element,
					$dimensionsElement: $dimensions,
					refreshDimensions: this.isEdit,
					range: settings[ prefix + '_range' ],
				};

				if ( ! options.range && 'fixed' === position ) {
					options.range = 'page';
				}
				if ( 'fixed' === position ) {
					options.isFixedPosition = true;
				}
				if ( 'background' === type && 'column' === elementType ) {
					options.addBackgroundLayerTo = ' > .elementor-element-populated';
				}

				return options;
			},

			activate: function ( prefix ) {
				var options = this.options( prefix );
				if ( $.isEmptyObject( options.interactions ) ) {
					return;
				}
				this.instances[ prefix ] = new MotionFx( options );
			},

			deactivate: function ( prefix ) {
				if ( this.instances[ prefix ] ) {
					this.instances[ prefix ].destroy();
					delete this.instances[ prefix ];
				}
			},

			toggle: function () {
				var settings = this.getElementSettings();
				var device = window.elementorFrontend.getCurrentDeviceMode();
				var self = this;

				[ 'motion_fx', 'background_motion_fx' ].forEach( function ( prefix ) {
					var devices = settings[ prefix + '_devices' ];
					var onThisDevice = ! devices || -1 !== devices.indexOf( device );
					var enabled = settings[ prefix + '_motion_fx_scrolling' ] || settings[ prefix + '_motion_fx_mouse' ];

					if ( onThisDevice && enabled ) {
						self.deactivate( prefix );
						self.activate( prefix );
					} else {
						self.deactivate( prefix );
					}
				} );
			},

			onInit: function () {
				this.instances = {};
				this.onResize = this.onResize.bind( this );
				Base.prototype.onInit.apply( this, arguments );

				// Let hover transforms animate again once the pointer is over the element.
				if ( this.getElementSettings( 'motion_fx_motion_fx_scrolling' ) ) {
					var $target = this.$element.find( '> .elementor-widget-container' );
					( $target.length ? $target : this.$element ).on( 'mouseenter', function () {
						$( this ).css( '--e-transform-transition-duration', '' );
					} );
				}

				this.toggle();
			},

			onElementChange: function ( key ) {
				if ( /motion_fx/.test( key ) ) {
					this.toggle();
				}
			},

			onDestroy: function () {
				Base.prototype.onDestroy.apply( this, arguments );
				this.deactivate( 'motion_fx' );
				this.deactivate( 'background_motion_fx' );
			},
		} );
	}

	window.openBuilderFrontend.addHandler( 'global', handler, null );
}( jQuery, window, document ) );
