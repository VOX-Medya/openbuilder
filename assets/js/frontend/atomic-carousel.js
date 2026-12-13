/**
 * OpenBuilder: front end handler for the atomic (v4) carousel.
 *
 * Reads the settings the carousel prints in `data-e-settings`, moves the
 * slide track, builds one pagination dot per position from the saved dot
 * prototype and runs autoplay with its play/pause controls.
 */
( function () {
	'use strict';

	var STATE_SELECTED = 'e--selected';
	var STATE_DISABLED = 'e--disabled';

	function parse( json, fallback ) {
		try {
			return JSON.parse( json ) || fallback;
		} catch ( e ) {
			return fallback;
		}
	}

	function format( text, a, b ) {
		return String( text ).replace( '%1$d', a ).replace( '%2$d', b ).replace( '%d', a );
	}

	function directChild( parent, className ) {
		for ( var i = 0; i < parent.children.length; i++ ) {
			if ( parent.children[ i ].classList.contains( className ) ) {
				return parent.children[ i ];
			}
		}
		return null;
	}

	function reducedMotion() {
		return window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
	}

	function Carousel( root ) {
		this.root = root;
		this.settings = parse( root.getAttribute( 'data-e-settings' ), {} );
		this.labels = parse( root.getAttribute( 'data-e-carousel-labels' ), {} );
		this.viewport = directChild( root, 'e-carousel__viewport' );
		this.track = this.viewport ? directChild( this.viewport, 'e-carousel__container' ) : null;
		if ( ! this.track ) {
			return;
		}
		this.slides = Array.prototype.filter.call( this.track.children, function ( el ) {
			return el.classList.contains( 'e-carousel__slide' );
		} );
		this.prev = directChild( root, 'e-carousel__arrow--prev' );
		this.next = directChild( root, 'e-carousel__arrow--next' );
		this.pagination = directChild( root, 'e-carousel__pagination' );
		this.controls = directChild( root, 'e-carousel__autoplay-controls' );
		this.index = 0;
		this.timer = null;
		this.paused = false;
		this.init();
	}

	Carousel.prototype.type = function () {
		return this.settings.transition_type || 'slide';
	};

	Carousel.prototype.speed = function () {
		return 'none' === this.type() ? 0 : Math.max( 0, parseInt( this.settings.transition_speed, 10 ) || 600 );
	};

	// Slides visible at once, measured from the rendered slide width.
	Carousel.prototype.perView = function () {
		if ( 'fade' === this.type() || ! this.slides.length ) {
			return 1;
		}
		var width = this.slides[ 0 ].getBoundingClientRect().width;
		var full = this.viewport.getBoundingClientRect().width;
		if ( ! width ) {
			return 1;
		}
		return Math.max( 1, Math.round( full / width ) );
	};

	// Slides advanced per step for the current breakpoint.
	Carousel.prototype.perScroll = function () {
		if ( 'fade' === this.type() ) {
			return 1;
		}
		var value = this.settings.slides_to_scroll;
		if ( value && 'object' === typeof value ) {
			var device = document.body.getAttribute( 'data-elementor-device-mode' ) || 'desktop';
			var order = [ 'mobile', 'mobile_extra', 'tablet', 'tablet_extra', 'laptop', 'desktop', 'widescreen' ];
			var start = order.indexOf( device );
			var found = null;
			for ( var i = Math.max( 0, start ); i < order.length && null === found; i++ ) {
				if ( 'desktop' === device && 'widescreen' === order[ i ] ) {
					break;
				}
				if ( null !== value[ order[ i ] ] && undefined !== value[ order[ i ] ] ) {
					found = value[ order[ i ] ];
				}
			}
			value = null === found ? value.desktop : found;
		}
		return Math.max( 1, parseInt( value, 10 ) || 1 );
	};

	Carousel.prototype.positions = function () {
		var last = Math.max( 0, this.slides.length - this.perView() );
		var step = this.perScroll();
		var list = [];
		for ( var i = 0; i < last; i += step ) {
			list.push( i );
		}
		list.push( last );
		return list;
	};

	Carousel.prototype.init = function () {
		var self = this;
		this.root.classList.add( 'e-carousel--ready' );
		this.track.style.willChange = 'transform';
		this.slides.forEach( function ( slide, i ) {
			slide.setAttribute( 'aria-label', format( self.labels.slide_position || '%1$d of %2$d', i + 1, self.slides.length ) );
		} );
		if ( 'fade' === this.type() ) {
			this.slides.forEach( function ( slide, i ) {
				slide.style.transition = 'opacity ' + self.speed() + 'ms ease';
				slide.style.opacity = 0 === i ? '1' : '0';
			} );
		}
		this.buildDots();
		if ( this.prev ) {
			this.prev.addEventListener( 'click', function () {
				self.interact();
				self.step( -1 );
			} );
		}
		if ( this.next ) {
			this.next.addEventListener( 'click', function () {
				self.interact();
				self.step( 1 );
			} );
		}
		this.bindDrag();
		this.bindAutoplay();
		window.addEventListener( 'resize', function () {
			self.buildDots();
			self.go( self.index, true );
		} );
		this.go( 0, true );
	};

	Carousel.prototype.buildDots = function () {
		if ( ! this.pagination ) {
			return;
		}
		var self = this;
		if ( ! this.dotPrototype ) {
			this.dotPrototype = this.pagination.querySelector( '.e-carousel__dot' );
			if ( ! this.dotPrototype ) {
				return;
			}
			this.dotPrototype.parentNode.removeChild( this.dotPrototype );
		}
		this.pagination.innerHTML = '';
		this.dots = this.positions().map( function ( position, i ) {
			var dot = self.dotPrototype.cloneNode( true );
			dot.removeAttribute( 'id' );
			dot.setAttribute( 'aria-label', format( self.labels.go_to_slide || 'Go to slide %d', i + 1 ) );
			dot.addEventListener( 'click', function () {
				self.interact();
				self.go( position );
			} );
			self.pagination.appendChild( dot );
			return dot;
		} );
	};

	Carousel.prototype.step = function ( direction ) {
		var positions = this.positions();
		var current = 0;
		for ( var i = 0; i < positions.length; i++ ) {
			if ( positions[ i ] <= this.index ) {
				current = i;
			}
		}
		var target = current + direction;
		if ( target < 0 || target >= positions.length ) {
			if ( ! this.settings.loop ) {
				return;
			}
			target = target < 0 ? positions.length - 1 : 0;
		}
		this.go( positions[ target ] );
	};

	Carousel.prototype.offsetOf = function ( index ) {
		var slide = this.slides[ index ];
		var first = this.slides[ 0 ];
		if ( ! slide || ! first ) {
			return 0;
		}
		return slide.offsetLeft - first.offsetLeft;
	};

	Carousel.prototype.go = function ( index, instant ) {
		var positions = this.positions();
		var last = positions[ positions.length - 1 ];
		this.index = Math.max( 0, Math.min( index, last ) );
		var duration = instant ? 0 : this.speed();
		var self = this;

		if ( 'fade' === this.type() ) {
			this.slides.forEach( function ( slide, i ) {
				slide.style.opacity = i === self.index ? '1' : '0';
				slide.style.transform = 'translateX(' + ( -self.offsetOf( i ) ) + 'px)';
			} );
		} else {
			var rtl = 'rtl' === getComputedStyle( this.root ).direction;
			var offset = this.offsetOf( this.index );
			this.track.style.transition = duration ? 'transform ' + duration + 'ms ease' : 'none';
			this.track.style.transform = 'translateX(' + ( rtl ? 1 : -1 ) * Math.abs( offset ) + 'px)';
		}

		var perView = this.perView();
		this.slides.forEach( function ( slide, i ) {
			var visible = i >= self.index && i < self.index + perView;
			slide.setAttribute( 'aria-hidden', visible ? 'false' : 'true' );
			if ( 'inert' in slide ) {
				slide.inert = ! visible;
			}
		} );

		var atStart = 0 === this.index;
		var atEnd = this.index >= last;
		this.setDisabled( this.prev, atStart && ! this.settings.loop );
		this.setDisabled( this.next, atEnd && ! this.settings.loop );

		if ( this.dots ) {
			this.dots.forEach( function ( dot, i ) {
				var active = positions[ i ] === self.index;
				dot.classList.toggle( STATE_SELECTED, active );
				if ( active ) {
					dot.setAttribute( 'aria-current', 'true' );
				} else {
					dot.removeAttribute( 'aria-current' );
				}
			} );
		}
	};

	Carousel.prototype.setDisabled = function ( button, disabled ) {
		if ( ! button ) {
			return;
		}
		button.classList.toggle( STATE_DISABLED, disabled );
		if ( disabled ) {
			button.setAttribute( 'aria-disabled', 'true' );
		} else {
			button.removeAttribute( 'aria-disabled' );
		}
	};

	Carousel.prototype.bindDrag = function () {
		var self = this;
		var startX = null;
		this.viewport.addEventListener( 'pointerdown', function ( event ) {
			startX = event.clientX;
		} );
		this.viewport.addEventListener( 'pointerup', function ( event ) {
			if ( null === startX ) {
				return;
			}
			var delta = event.clientX - startX;
			startX = null;
			if ( Math.abs( delta ) < 40 ) {
				return;
			}
			var rtl = 'rtl' === getComputedStyle( self.root ).direction;
			self.interact();
			self.step( ( delta < 0 ) !== rtl ? 1 : -1 );
		} );
		this.viewport.addEventListener( 'keydown', function ( event ) {
			if ( 'ArrowLeft' === event.key || 'ArrowRight' === event.key ) {
				self.interact();
				self.step( 'ArrowRight' === event.key ? 1 : -1 );
			}
		} );
	};

	Carousel.prototype.interact = function () {
		if ( this.settings.autoplay && false !== this.settings.pause_on_interaction ) {
			this.pause();
		}
	};

	Carousel.prototype.bindAutoplay = function () {
		var self = this;
		if ( ! this.settings.autoplay || reducedMotion() ) {
			this.root.classList.remove( 'e-carousel--autoplay-playing', 'e-carousel--autoplay-paused' );
			return;
		}
		if ( false !== this.settings.pause_on_hover ) {
			this.root.addEventListener( 'mouseenter', function () {
				self.hovered = true;
				self.stopTimer();
			} );
			this.root.addEventListener( 'mouseleave', function () {
				self.hovered = false;
				self.startTimer();
			} );
		}
		if ( this.controls ) {
			var play = directChild( this.controls, 'e-carousel__autoplay-play' );
			var pause = directChild( this.controls, 'e-carousel__autoplay-pause' );
			if ( play ) {
				play.addEventListener( 'click', function () {
					self.play();
					if ( pause ) {
						pause.focus();
					}
				} );
			}
			if ( pause ) {
				pause.addEventListener( 'click', function () {
					self.pause();
					if ( play ) {
						play.focus();
					}
				} );
			}
		}
		this.play();
	};

	Carousel.prototype.setState = function ( playing ) {
		if ( ! this.settings.show_autoplay_button ) {
			return;
		}
		this.root.classList.toggle( 'e-carousel--autoplay-playing', playing );
		this.root.classList.toggle( 'e-carousel--autoplay-paused', ! playing );
	};

	Carousel.prototype.play = function () {
		this.paused = false;
		this.setState( true );
		this.startTimer();
	};

	Carousel.prototype.pause = function () {
		this.paused = true;
		this.setState( false );
		this.stopTimer();
	};

	Carousel.prototype.startTimer = function () {
		var self = this;
		this.stopTimer();
		if ( this.paused || this.hovered ) {
			return;
		}
		this.timer = window.setInterval( function () {
			var positions = self.positions();
			if ( self.index >= positions[ positions.length - 1 ] ) {
				self.go( 0 );
			} else {
				self.step( 1 );
			}
		}, Math.max( 100, parseInt( this.settings.autoplay_delay, 10 ) || 5000 ) );
	};

	Carousel.prototype.stopTimer = function () {
		if ( this.timer ) {
			window.clearInterval( this.timer );
			this.timer = null;
		}
	};

	function start( scope ) {
		var list = ( scope || document ).querySelectorAll( '.e-carousel' );
		Array.prototype.forEach.call( list, function ( root ) {
			if ( root.obCarousel || root.closest( '.elementor-edit-mode' ) ) {
				return;
			}
			root.obCarousel = new Carousel( root );
		} );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', function () {
			start();
		} );
	} else {
		start();
	}
}() );
