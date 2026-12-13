/**
 * OpenBuilder: player for atomic element interactions.
 *
 * Reads the interactions Elementor prints in
 * `<script type="application/json" id="elementor-interactions-data">` and
 * plays them with the Web Animations API: load, scroll in, scroll out,
 * scroll-linked, hover and click triggers; fade, slide, scale and custom
 * keyframe effects; easing, delay, replay and repeat.
 */
( function () {
	'use strict';

	var config = window.ElementorInteractionsConfig || {};
	var constants = config.constants || {};

	var EASINGS = {
		easeIn: 'ease-in',
		easeOut: 'ease-out',
		easeInOut: 'ease-in-out',
		linear: 'linear',
		backIn: 'cubic-bezier(0.36, 0, 0.66, -0.56)',
		backOut: 'cubic-bezier(0.34, 1.56, 0.64, 1)',
		backInOut: 'cubic-bezier(0.68, -0.6, 0.32, 1.6)',
	};

	// Unwraps `{ $$type, value }` props, recursively.
	function plain( prop ) {
		if ( null === prop || 'object' !== typeof prop ) {
			return prop;
		}
		if ( Array.isArray( prop ) ) {
			return prop.map( plain );
		}
		if ( Object.prototype.hasOwnProperty.call( prop, '$$type' ) ) {
			return plain( prop.value );
		}
		var out = {};
		Object.keys( prop ).forEach( function ( key ) {
			out[ key ] = plain( prop[ key ] );
		} );
		return out;
	}

	function number( value, fallback ) {
		var n = parseFloat( value );
		return isNaN( n ) ? fallback : n;
	}

	function ms( time, fallback ) {
		if ( null === time || undefined === time || '' === time ) {
			return fallback;
		}
		if ( 'object' !== typeof time ) {
			return number( time, fallback );
		}
		var size = number( time.size, fallback );
		return 's' === time.unit ? size * 1000 : size;
	}

	function size( value, unit ) {
		if ( null === value || undefined === value ) {
			return null;
		}
		if ( 'object' === typeof value ) {
			if ( '' === value.size || null === value.size || undefined === value.size ) {
				return null;
			}
			return value.size + ( value.unit && 'custom' !== value.unit ? value.unit : unit );
		}
		return value + unit;
	}

	function reducedMotion() {
		return !! ( window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches );
	}

	function currentBreakpoint() {
		var points = config.breakpoints || {};
		var width = window.innerWidth;
		var best = 'desktop';
		var bestValue = Infinity;
		Object.keys( points ).forEach( function ( key ) {
			var point = points[ key ] || {};
			var value = number( point.value, 0 );
			if ( 'min' === point.direction ) {
				if ( width >= value && 'desktop' === best ) {
					best = key;
				}
				return;
			}
			if ( width <= value && value < bestValue ) {
				best = key;
				bestValue = value;
			}
		} );
		return best;
	}

	function slideOffset( direction, distance ) {
		var d = direction || '';
		var x = 0;
		var y = 0;
		if ( d.indexOf( 'left' ) > -1 ) {
			x = -distance;
		}
		if ( d.indexOf( 'right' ) > -1 ) {
			x = distance;
		}
		if ( d.indexOf( 'top' ) > -1 ) {
			y = -distance;
		}
		if ( d.indexOf( 'bottom' ) > -1 ) {
			y = distance;
		}
		return 'translate(' + x + 'px, ' + y + 'px)';
	}

	function transformOf( settings ) {
		var parts = [];
		var move = settings.move;
		var rotate = settings.rotate;
		var scale = settings.scale;
		var skew = settings.skew;
		if ( move ) {
			parts.push( 'translate3d(' + ( size( move.x, 'px' ) || '0px' ) + ', ' + ( size( move.y, 'px' ) || '0px' ) + ', ' + ( size( move.z, 'px' ) || '0px' ) + ')' );
		}
		if ( rotate ) {
			[ 'x', 'y', 'z' ].forEach( function ( axis ) {
				var value = size( rotate[ axis ], 'deg' );
				if ( value ) {
					parts.push( 'rotate' + axis.toUpperCase() + '(' + value + ')' );
				}
			} );
		}
		if ( scale ) {
			parts.push( 'scale3d(' + number( scale.x, 1 ) + ', ' + number( scale.y, 1 ) + ', ' + number( scale.z, 1 ) + ')' );
		}
		if ( skew ) {
			parts.push( 'skew(' + ( size( skew.x, 'deg' ) || '0deg' ) + ', ' + ( size( skew.y, 'deg' ) || '0deg' ) + ')' );
		}
		return parts.join( ' ' );
	}

	function customFrames( keyframes ) {
		var frames = ( keyframes || [] ).map( function ( stop ) {
			var settings = stop.settings || {};
			var frame = { offset: Math.min( 1, Math.max( 0, number( stop.stop && 'object' === typeof stop.stop ? stop.stop.size : stop.stop, 0 ) / 100 ) ) };
			if ( settings.opacity !== undefined && settings.opacity !== null ) {
				var opacity = 'object' === typeof settings.opacity ? settings.opacity : { size: settings.opacity, unit: '%' };
				frame.opacity = '%' === opacity.unit || ! opacity.unit ? number( opacity.size, 100 ) / 100 : number( opacity.size, 1 );
			}
			var transform = transformOf( settings );
			if ( transform ) {
				frame.transform = transform;
			}
			return frame;
		} );
		frames.sort( function ( a, b ) {
			return a.offset - b.offset;
		} );
		return frames.length > 1 ? frames : null;
	}

	function frames( animation ) {
		var effect = animation.effect || 'fade';
		var hidden;
		var shown = { opacity: 1, transform: 'none' };
		if ( 'custom' === effect ) {
			return customFrames( animation.custom_effect && animation.custom_effect.keyframes );
		}
		if ( 'slide' === effect ) {
			hidden = { opacity: 0, transform: slideOffset( animation.direction, number( constants.slideDistance, 100 ) ) };
		} else if ( 'scale' === effect ) {
			hidden = { opacity: 0, transform: 'scale(' + number( constants.scaleStart, 0 ) + ')' };
		} else {
			hidden = { opacity: 0, transform: 'none' };
		}
		return 'out' === animation.type ? [ shown, hidden ] : [ hidden, shown ];
	}

	function Player( element, item ) {
		var animation = item.animation || {};
		var timing = animation.timing_config || {};
		var settings = animation.config || {};
		var keyframes = frames( animation );

		this.element = element;
		this.trigger = item.trigger || 'load';
		this.replay = !! settings.replay;
		this.played = false;
		this.settings = settings;
		this.anim = null;

		if ( ! keyframes || ! element.animate ) {
			return;
		}

		var iterations = 1;
		if ( 'loop' === settings.repeat ) {
			iterations = Infinity;
		} else if ( 'times' === settings.repeat ) {
			iterations = Math.max( 1, number( settings.times, 1 ) );
		}

		this.duration = ms( timing.duration, number( constants.defaultDuration, 600 ) );
		this.anim = element.animate( keyframes, {
			duration: this.duration,
			delay: 'scrollOn' === this.trigger ? 0 : ms( timing.delay, number( constants.defaultDelay, 0 ) ),
			easing: EASINGS[ settings.easing || constants.defaultEasing ] || 'ease-in',
			iterations: 'scrollOn' === this.trigger ? 1 : iterations,
			fill: 'both',
		} );
		this.anim.pause();
		this.anim.currentTime = 0;
		this.bind();
	}

	Player.prototype.play = function () {
		if ( ! this.anim ) {
			return;
		}
		if ( this.played && ! this.replay ) {
			return;
		}
		this.played = true;
		this.anim.playbackRate = 1;
		this.anim.currentTime = 0;
		this.anim.play();
	};

	Player.prototype.rewind = function () {
		if ( this.anim && this.replay && this.played ) {
			this.anim.reverse();
		}
	};

	Player.prototype.observe = function ( onEnter, onLeave ) {
		var self = this;
		if ( ! window.IntersectionObserver ) {
			onEnter.call( self );
			return;
		}
		var seen = false;
		var observer = new window.IntersectionObserver( function ( entries ) {
			entries.forEach( function ( entry ) {
				if ( entry.isIntersecting ) {
					seen = true;
					if ( onEnter ) {
						onEnter.call( self );
					}
				} else if ( seen && onLeave ) {
					onLeave.call( self );
				}
				if ( self.played && ! self.replay ) {
					observer.disconnect();
				}
			} );
		}, { threshold: 0.15 } );
		observer.observe( this.element );
	};

	Player.prototype.scrollLinked = function () {
		var self = this;
		var start = number( this.settings.start && 'object' === typeof this.settings.start ? this.settings.start.size : this.settings.start, number( constants.start, 85 ) );
		var end = number( this.settings.end && 'object' === typeof this.settings.end ? this.settings.end.size : this.settings.end, number( constants.end, 15 ) );
		var ticking = false;
		function update() {
			ticking = false;
			var rect = self.element.getBoundingClientRect();
			var height = window.innerHeight || 1;
			var top = ( rect.top / height ) * 100;
			var progress = start === end ? 1 : ( start - top ) / ( start - end );
			progress = Math.min( 1, Math.max( 0, progress ) );
			self.anim.currentTime = progress * self.duration;
		}
		function request() {
			if ( ! ticking ) {
				ticking = true;
				window.requestAnimationFrame( update );
			}
		}
		window.addEventListener( 'scroll', request, { passive: true } );
		window.addEventListener( 'resize', request );
		update();
	};

	Player.prototype.bind = function () {
		var self = this;
		switch ( this.trigger ) {
			case 'scrollIn':
				this.observe( this.play, this.replay ? function () {
					this.anim.pause();
					this.anim.currentTime = 0;
				} : null );
				break;
			case 'scrollOut':
				this.observe( this.replay ? function () {
					this.anim.pause();
					this.anim.currentTime = 0;
				} : null, this.play );
				break;
			case 'scrollOn':
				this.scrollLinked();
				break;
			case 'hover':
				this.element.addEventListener( 'mouseenter', function () {
					self.play();
				} );
				this.element.addEventListener( 'mouseleave', function () {
					self.rewind();
				} );
				break;
			case 'click':
				this.element.addEventListener( 'click', function () {
					self.play();
				} );
				break;
			default:
				this.play();
		}
	};

	function readData() {
		var node = document.getElementById( 'elementor-interactions-data' );
		if ( ! node ) {
			return [];
		}
		try {
			return JSON.parse( node.textContent ) || [];
		} catch ( e ) {
			return [];
		}
	}

	function targets( id ) {
		var safe = String( id ).replace( /"/g, '' );
		var list = document.querySelectorAll( '[data-interaction-id="' + safe + '"]' );
		return list.length ? list : document.querySelectorAll( '[data-id="' + safe + '"]' );
	}

	function start() {
		if ( reducedMotion() ) {
			return;
		}
		var breakpoint = currentBreakpoint();
		readData().forEach( function ( entry ) {
			var items = ( entry.interactions || [] ).map( plain );
			Array.prototype.forEach.call( targets( entry.dataId || entry.elementId ), function ( element ) {
				items.forEach( function ( item ) {
					var excluded = ( item.breakpoints && item.breakpoints.excluded ) || [];
					if ( ! item || excluded.indexOf( breakpoint ) > -1 ) {
						return;
					}
					new Player( element, item ); // eslint-disable-line no-new
				} );
			} );
		} );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', start );
	} else {
		start();
	}
}() );
