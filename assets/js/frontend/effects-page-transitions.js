/**
 * OpenBuilder page transitions.
 *
 * Defines the <e-page-transition> element printed after <body>: an overlay that
 * covers the page while it loads (optionally with a preloader), animates away
 * once the page is ready and animates back in before following a link.
 *
 * Attributes: preloader-type (animation|icon|image), preloader-icon,
 * preloader-image-url, preloader-animation-type, exclude (regex of URLs that
 * are not animated). Styling comes from CSS variables set in Site Settings:
 * --e-page-transition-entrance-animation, --e-page-transition-exit-animation,
 * --e-page-transition-animation-duration and --e-preloader-*.
 */
( function ( window, document ) {
	'use strict';

	if ( ! window.customElements || window.customElements.get( 'e-page-transition' ) ) {
		return;
	}

	var NAME = 'e-page-transition';
	var CLASS_ENTERING = NAME + '--entering';
	var CLASS_ENTERED = NAME + '--entered';
	var CLASS_EXITING = NAME + '--exiting';
	var CLASS_DONE = NAME + '--done';

	function frames( name, from, to ) {
		return '@keyframes ' + NAME + '-' + name + '{from{' + from + '}to{' + to + '}}';
	}

	// Overlay animations: "out" uncovers the page, "in" covers it.
	// White like the premium add-on's overlay when no background colour is printed for it (the kit's
	// background type may be saved empty); the kit's ".elementor-kit-N e-page-transition" rule wins otherwise.
	var OVERLAY_CSS = [
		NAME + '{position:fixed;inset:0;z-index:99999;display:flex;align-items:center;justify-content:center;pointer-events:none;background:#fff}',
		NAME + '.' + CLASS_ENTERING + '{pointer-events:auto}',
		// Longhands, never the shorthand: with an unset variable `none 1500ms forwards`
		// makes Chrome read `forwards` as the animation name and the overlay never ends.
		NAME + '.' + CLASS_ENTERED + '{animation-name:var(--e-page-transition-entrance-animation,none);animation-duration:var(--e-page-transition-animation-duration,1500ms);animation-fill-mode:forwards}',
		NAME + '.' + CLASS_EXITING + '{pointer-events:auto;animation-name:var(--e-page-transition-exit-animation,none);animation-duration:var(--e-page-transition-animation-duration,1500ms);animation-fill-mode:forwards}',
		NAME + '.' + CLASS_DONE + '{display:none}',
		frames( 'fade-out', 'opacity:1', 'opacity:0' ),
		frames( 'fade-out-down', 'opacity:1;transform:none', 'opacity:0;transform:translateY(100%)' ),
		frames( 'fade-out-up', 'opacity:1;transform:none', 'opacity:0;transform:translateY(-100%)' ),
		frames( 'fade-out-right', 'opacity:1;transform:none', 'opacity:0;transform:translateX(100%)' ),
		frames( 'fade-out-left', 'opacity:1;transform:none', 'opacity:0;transform:translateX(-100%)' ),
		frames( 'zoom-out', 'opacity:1;transform:scale(1)', 'opacity:0;transform:scale(.3)' ),
		frames( 'slide-out-down', 'transform:none', 'transform:translateY(100%)' ),
		frames( 'slide-out-up', 'transform:none', 'transform:translateY(-100%)' ),
		frames( 'slide-out-right', 'transform:none', 'transform:translateX(100%)' ),
		frames( 'slide-out-left', 'transform:none', 'transform:translateX(-100%)' ),
		frames( 'fade-in', 'opacity:0', 'opacity:1' ),
		frames( 'fade-in-down', 'opacity:0;transform:translateY(-100%)', 'opacity:1;transform:none' ),
		frames( 'fade-in-up', 'opacity:0;transform:translateY(100%)', 'opacity:1;transform:none' ),
		frames( 'fade-in-right', 'opacity:0;transform:translateX(-100%)', 'opacity:1;transform:none' ),
		frames( 'fade-in-left', 'opacity:0;transform:translateX(100%)', 'opacity:1;transform:none' ),
		frames( 'zoom-in', 'opacity:0;transform:scale(.3)', 'opacity:1;transform:scale(1)' ),
		frames( 'slide-in-down', 'transform:translateY(-100%)', 'transform:none' ),
		frames( 'slide-in-up', 'transform:translateY(100%)', 'transform:none' ),
		frames( 'slide-in-right', 'transform:translateX(-100%)', 'transform:none' ),
		frames( 'slide-in-left', 'transform:translateX(100%)', 'transform:none' ),
	].join( '' );

	// Preloader styles live in the shadow root so their keyframes stay private.
	var PRELOADER_CSS = [
		// The reveal ("show") sits on .preloader and the icon/image movement on the .moving child, so one
		// never replaces the other. The kit's variables are inherited from the page; defaults are var() fallbacks
		// below, never declarations on :host, which would override what the kit sets.
		'.preloader{display:flex;align-items:center;justify-content:center;color:var(--e-preloader-color);opacity:0;animation:show 1ms var(--e-preloader-delay) forwards}',
		'.moving{display:flex;align-items:center;justify-content:center}',
		'.icon[hidden]{display:none}',
		':host(.' + CLASS_ENTERED + ') .preloader,:host(.' + CLASS_DONE + ') .preloader{display:none}',
		'::slotted(*),.icon{width:var(--e-preloader-size);height:var(--e-preloader-size);font-size:var(--e-preloader-size);fill:var(--e-preloader-color);color:var(--e-preloader-color);transform:rotate(var(--e-preloader-rotate,0deg))}',
		'.moving{animation-name:var(--e-preloader-animation,none);animation-duration:var(--e-preloader-animation-duration);animation-timing-function:linear;animation-iteration-count:infinite}',
		'img{display:block;width:var(--e-preloader-width,auto);max-width:var(--e-preloader-max-width,100%);opacity:var(--e-preloader-opacity,1)}',
		'.loader{position:relative;width:var(--e-preloader-size);height:var(--e-preloader-size);font-size:var(--e-preloader-size)}',
		'.loader span{position:absolute;box-sizing:border-box}',
		'.circle span,.circle-dashed span,.spinners span,.nested-spinners span,.opposing-nested-spinners span,.opposing-nested-rings span{inset:0;border-radius:50%;border:.1em solid transparent}',
		'.circle span{border-color:currentColor;border-top-color:transparent;animation:eicon-spin var(--e-preloader-animation-duration) linear infinite}',
		'.circle-dashed span{border:.1em dashed currentColor;animation:eicon-spin var(--e-preloader-animation-duration) linear infinite}',
		'.spinners span{border-top-color:currentColor;animation:eicon-spin var(--e-preloader-animation-duration) linear infinite}',
		'.spinners span:nth-child(2){animation-delay:calc(var(--e-preloader-animation-duration) / -3)}',
		'.nested-spinners span{border-top-color:currentColor;animation:eicon-spin var(--e-preloader-animation-duration) linear infinite}',
		'.nested-spinners span:nth-child(2){inset:.2em;animation-duration:calc(var(--e-preloader-animation-duration) / 1.5)}',
		'.opposing-nested-spinners span{border-top-color:currentColor;animation:eicon-spin var(--e-preloader-animation-duration) linear infinite}',
		'.opposing-nested-spinners span:nth-child(2){inset:.2em;animation-direction:reverse}',
		'.opposing-nested-rings span{border-left-color:currentColor;border-right-color:currentColor;animation:eicon-spin var(--e-preloader-animation-duration) linear infinite}',
		'.opposing-nested-rings span:nth-child(2){inset:.2em;animation-direction:reverse}',
		'.bouncing-dots,.pulsing-dots{display:flex;gap:.15em;width:auto;align-items:center}',
		'.bouncing-dots span,.pulsing-dots span{position:static;width:.25em;height:.25em;border-radius:50%;background:currentColor}',
		'.bouncing-dots span{animation:bounce var(--e-preloader-animation-duration) ease-in-out infinite}',
		'.pulsing-dots span{animation:pulse var(--e-preloader-animation-duration) ease-in-out infinite}',
		'.bouncing-dots span:nth-child(2),.pulsing-dots span:nth-child(2){animation-delay:calc(var(--e-preloader-animation-duration) / 6)}',
		'.bouncing-dots span:nth-child(3),.pulsing-dots span:nth-child(3){animation-delay:calc(var(--e-preloader-animation-duration) / 3)}',
		'.pulse span,.overlap span{inset:0;border-radius:50%;background:currentColor;animation:grow 1.5s ease-out infinite}',
		'.overlap span:nth-child(2){animation-delay:-.75s}',
		'.progress-bar,.two-way-progress-bar,.repeating-bar{width:calc(var(--e-preloader-size) * 5);height:calc(var(--e-preloader-size) / 5);overflow:hidden}',
		'.progress-bar span,.two-way-progress-bar span,.repeating-bar span{top:0;bottom:0;background:currentColor}',
		'.progress-bar span{left:0;animation:fill var(--e-preloader-animation-duration) ease-in-out infinite}',
		'.two-way-progress-bar span{left:50%;transform:translateX(-50%);animation:fill var(--e-preloader-animation-duration) ease-in-out infinite}',
		'.repeating-bar span{width:30%;animation:slide var(--e-preloader-animation-duration) linear infinite}',
		'@keyframes show{to{opacity:1}}',
		'@keyframes eicon-spin{from{transform:rotate(0)}to{transform:rotate(359deg)}}',
		'@keyframes grow{from{transform:scale(0);opacity:1}to{transform:scale(1);opacity:0}}',
		'@keyframes fill{from{width:0}to{width:100%}}',
		'@keyframes slide{from{left:-30%}to{left:100%}}',
		'@keyframes bounce{0%,100%{transform:translateY(0)}40%{transform:translateY(-.5em)}}',
		'@keyframes pulse{0%,100%{transform:scale(1)}50%{transform:scale(1.4)}}',
		'@keyframes flash{0%,50%,100%{opacity:1}25%,75%{opacity:0}}',
		'@keyframes rubberBand{0%,100%{transform:scale(1)}30%{transform:scale(1.25,.75)}40%{transform:scale(.75,1.25)}60%{transform:scale(1.15,.85)}}',
		'@keyframes shake{0%,100%{transform:translateX(0)}20%,60%{transform:translateX(-10%)}40%,80%{transform:translateX(10%)}}',
		'@keyframes headShake{0%,50%,100%{transform:translateX(0)}12%{transform:translateX(-6%) rotateY(-9deg)}37%{transform:translateX(5%) rotateY(7deg)}}',
		'@keyframes swing{20%{transform:rotate(15deg)}40%{transform:rotate(-10deg)}60%{transform:rotate(5deg)}80%{transform:rotate(-5deg)}100%{transform:rotate(0)}}',
		'@keyframes tada{0%,100%{transform:scale(1)}10%,20%{transform:scale(.9) rotate(-3deg)}30%,50%,70%,90%{transform:scale(1.1) rotate(3deg)}40%,60%,80%{transform:scale(1.1) rotate(-3deg)}}',
		'@keyframes wobble{0%,100%{transform:none}15%{transform:translateX(-25%) rotate(-5deg)}30%{transform:translateX(20%) rotate(3deg)}45%{transform:translateX(-15%) rotate(-3deg)}60%{transform:translateX(10%) rotate(2deg)}}',
		'@keyframes jello{0%,11%,100%{transform:none}22%{transform:skew(-12deg,-12deg)}33%{transform:skew(6deg,6deg)}44%{transform:skew(-3deg,-3deg)}}',
	].join( '' )
		.replace( /var\(--e-preloader-color\)/g, 'var(--e-preloader-color,#fff)' )
		.replace( /var\(--e-preloader-size\)/g, 'var(--e-preloader-size,20px)' )
		.replace( /var\(--e-preloader-animation-duration\)/g, 'var(--e-preloader-animation-duration,1500ms)' )
		.replace( /var\(--e-preloader-delay\)/g, 'var(--e-preloader-delay,0ms)' );

	var LOADER_SPANS = {
		'bouncing-dots': 3,
		'pulsing-dots': 3,
		spinners: 2,
		'nested-spinners': 2,
		'opposing-nested-spinners': 2,
		'opposing-nested-rings': 2,
		overlap: 2,
	};

	function addOverlayStyles() {
		if ( document.getElementById( 'ob-page-transition-css' ) ) {
			return;
		}
		var style = document.createElement( 'style' );
		style.id = 'ob-page-transition-css';
		style.textContent = OVERLAY_CSS;
		( document.head || document.documentElement ).appendChild( style );
	}

	/**
	 * First entry of a computed comma separated list.
	 *
	 * @param {string} value Computed value.
	 * @return {string} First entry.
	 */
	function first( value ) {
		return String( value || '' ).split( ',' )[ 0 ].trim();
	}

	/**
	 * Parses a computed time ("1.5s", "1500ms", "-200ms") into milliseconds.
	 *
	 * @param {string} value Computed time, or a list of them (the first counts).
	 * @return {number} Milliseconds, 0 when unparsable.
	 */
	function toMs( value ) {
		var entry = first( value );
		var number = parseFloat( entry );
		if ( isNaN( number ) ) {
			return 0;
		}
		return /ms$/.test( entry ) ? number : number * 1000;
	}

	/**
	 * How long the host's first animation runs: its delay plus duration times iteration count. An infinite
	 * count counts as one run, like Elementor Pro, which waits for the duration only: an animation that never
	 * ends must not hold the page back.
	 *
	 * @param {CSSStyleDeclaration} style Computed style of the overlay.
	 * @return {number} Milliseconds, never negative.
	 */
	function animationSpan( style ) {
		var count = parseFloat( first( style.animationIterationCount ) );
		if ( ! isFinite( count ) || count < 0 ) {
			count = 1;
		}
		return Math.max( 0, toMs( style.animationDelay ) + toMs( style.animationDuration ) * count );
	}

	/**
	 * Name of the overlay's first animation when it really runs one, otherwise ''. An unset or empty
	 * variable, "none" or a keyword mistaken for a name all mean "no animation", so callers can finish at
	 * once instead of waiting for an animationend that never fires.
	 *
	 * @param {Element} element  Overlay.
	 * @param {string}  variable Custom property that names the animation.
	 * @return {string} Animation name, or '' when none plays.
	 */
	function animationName( element, variable ) {
		var style = window.getComputedStyle( element );
		var name = first( style.animationName );
		if ( ! name || 'none' === name || 'forwards' === name || 'both' === name || 'backwards' === name ) {
			return '';
		}
		if ( ! style.getPropertyValue( variable ).trim() ) {
			return '';
		}
		if ( toMs( style.animationDuration ) <= 0 || 0 === parseFloat( first( style.animationIterationCount ) ) ) {
			return '';
		}
		return name;
	}

	/**
	 * Links Elementor Pro never animates: a "#" or "#fragment" anywhere in the address (the bare "#" too), same
	 * pattern as its page-transitions script.
	 */
	var FRAGMENT = /.*#[\w\-/$.+()*@?~!&',;=:%]*$/;
	// Shop links that act on the cart or the account instead of showing a page.
	var SHOP_LINK = /\?(add-to-cart|remove_item|undo_item|product-page|elementor_wc_logout)=/;

	var VAR_ENTRANCE = '--' + NAME + '-entrance-animation';
	var VAR_EXIT = '--' + NAME + '-exit-animation';
	// Extra time on top of the animation before it is treated as stuck.
	var SAFETY_MARGIN = 400;
	var PRELOADER_ATTRIBUTES = [ 'preloader-type', 'preloader-icon', 'preloader-image-url', 'preloader-animation-type' ];

	class PageTransition extends window.HTMLElement {
		constructor() {
			super();
			this.onClick = this.onClick.bind( this );
			this.onPageShow = this.onPageShow.bind( this );
			this.onAnimationEnd = this.onAnimationEnd.bind( this );
			this.onLoad = this.onLoad.bind( this );
			// Whether an exit has started and not been undone: a second activation is ignored meanwhile.
			this.busy = false;
			// Name of the animation the pending enter or exit waits for.
			this.expected = '';
		}

		static get observedAttributes() {
			return PRELOADER_ATTRIBUTES;
		}

		/**
		 * The inline icon printed with the page belongs to the setting the page was printed with: another value
		 * hides it, the printed value brings it back. A value equal to the printed one never touches it.
		 *
		 * @param {string} value New preloader-icon value.
		 */
		swapPrintedIcon( value ) {
			if ( value === this.printedIcon ) {
				if ( this.printedNodes ) {
					while ( this.firstChild ) {
						this.removeChild( this.firstChild );
					}
					for ( var i = 0; i < this.printedNodes.length; i++ ) {
						this.appendChild( this.printedNodes[ i ] );
					}
				}
				return;
			}
			if ( ! this.printedNodes ) {
				this.printedNodes = Array.prototype.slice.call( this.childNodes );
			}
			while ( this.firstChild ) {
				this.removeChild( this.firstChild );
			}
		}

		attributeChangedCallback( name, oldValue, newValue ) {
			// The editor changes the preloader attributes live; markup is rebuilt only once connected.
			if ( ! this.shadowRoot ) {
				return;
			}
			if ( 'preloader-icon' === name && oldValue !== newValue ) {
				this.swapPrintedIcon( newValue || '' );
			}
			this.render();
		}

		connectedCallback() {
			var initial = ! this.shadowRoot;
			if ( initial ) {
				// The icon setting the page was printed with; its inline icon (if any) is only valid for that value.
				this.printedIcon = this.getAttribute( 'preloader-icon' ) || '';
				addOverlayStyles();
				// Manual slot assignment where supported: only the icon element goes into the slot, never the whitespace around it.
				this.attachShadow( { mode: 'open', slotAssignment: 'manual' } );
				this.manual = 'manual' === this.shadowRoot.slotAssignment;
				new window.MutationObserver( this.syncIcon.bind( this ) ).observe( this, { childList: true } );
				this.render();
				this.addEventListener( 'animationend', this.onAnimationEnd );
			}
			// Same function references: a moved element gets its page listeners back, never twice.
			document.addEventListener( 'click', this.onClick );
			window.addEventListener( 'pageshow', this.onPageShow );

			// Also after a move: the lifecycle work that depends on the page state starts again. Timers of an
			// exit or entrance in progress are kept (see disconnectedCallback), so nothing is restarted for those.
			if ( this.classList.contains( CLASS_ENTERING ) && ! this.busy ) {
				if ( 'complete' === document.readyState ) {
					this.enter();
				} else {
					window.addEventListener( 'load', this.onLoad );
				}
			} else if ( this.classList.contains( CLASS_ENTERED ) && initial ) {
				// Editor preview prints the element already entered: settle it so
				// it does not cover the canvas when there is nothing to animate.
				this.settle();
			}
		}

		/**
		 * The page finished loading: uncover it, unless a link was already followed.
		 */
		onLoad() {
			window.removeEventListener( 'load', this.onLoad );
			if ( ! this.busy && this.classList.contains( CLASS_ENTERING ) ) {
				this.enter();
			}
		}

		/**
		 * Finishes the entered state at once when nothing animates, otherwise
		 * after the animation plus a safety margin if animationend never fires.
		 */
		settle() {
			var self = this;
			clearTimeout( this.enterTimer );
			this.expected = animationName( this, VAR_ENTRANCE );
			if ( ! this.expected ) {
				this.finish();
				return;
			}
			var limit = animationSpan( window.getComputedStyle( this ) ) + SAFETY_MARGIN;
			this.enterTimer = setTimeout( function () {
				if ( self.classList.contains( CLASS_ENTERED ) ) {
					self.finish();
				}
			}, limit );
		}

		disconnectedCallback() {
			document.removeEventListener( 'click', this.onClick );
			window.removeEventListener( 'pageshow', this.onPageShow );
			window.removeEventListener( 'load', this.onLoad );
			// The enter and exit timers stay: an element moved in the DOM must still finish, and a navigation
			// already started by a click must not be lost when the element is removed.
		}

		/**
		 * Builds the preloader in the shadow root.
		 */
		render() {
			var type = this.getAttribute( 'preloader-type' );
			var root = this.shadowRoot;
			var html = '<style>' + PRELOADER_CSS + '</style>';

			if ( 'icon' === type ) {
				var icon = this.getAttribute( 'preloader-icon' ) || '';
				html += '<div class="preloader" part="preloader"><div class="moving"><slot></slot>' + ( icon ? '<i class="icon ' + this.escape( icon ) + '" aria-hidden="true"></i>' : '' ) + '</div></div>';
			} else if ( 'image' === type ) {
				var url = this.getAttribute( 'preloader-image-url' );
				html += url ? '<div class="preloader" part="preloader"><div class="moving"><img src="' + this.escape( url ) + '" alt=""></div></div>' : '';
			} else if ( 'animation' === type ) {
				var loader = this.getAttribute( 'preloader-animation-type' ) || 'circle';
				var spans = new Array( ( LOADER_SPANS[ loader ] || 1 ) + 1 ).join( '<span></span>' );
				html += '<div class="preloader" part="preloader"><div class="loader ' + this.escape( loader ) + '">' + spans + '</div></div>';
			}

			root.innerHTML = html;
			root.querySelector( 'slot' ) && root.querySelector( 'slot' ).addEventListener( 'slotchange', this.syncIcon.bind( this ) );
			this.syncIcon();

			// Icon fonts load from the page, so give the shadow root their styles.
			if ( 'icon' === type && ! this.children.length ) {
				document.querySelectorAll( 'link[rel="stylesheet"][id*="font-awesome"], link[rel="stylesheet"][id*="elementor-icons"]' ).forEach( function ( link ) {
					root.appendChild( link.cloneNode() );
				} );
			}
		}

		/**
		 * Shows the icon printed with the page when there is one, otherwise the fallback built from the attribute.
		 * Only elements count: whitespace text around the printed icon never hides the fallback.
		 */
		syncIcon() {
			var root = this.shadowRoot;
			var slot = root && root.querySelector( 'slot' );
			if ( ! slot ) {
				return;
			}
			if ( this.manual && 'function' === typeof slot.assign ) {
				slot.assign.apply( slot, this.children.length ? [ this.children[ 0 ] ] : [] );
			}
			var fallback = root.querySelector( 'i.icon' );
			if ( fallback ) {
				fallback.hidden = slot.assignedElements().length > 0;
			}
		}

		escape( text ) {
			return String( text ).replace( /[&<>"']/g, function ( char ) {
				return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ char ];
			} );
		}

		/**
		 * Uncovers the page.
		 */
		enter() {
			window.removeEventListener( 'load', this.onLoad );
			this.busy = false;
			this.classList.remove( CLASS_ENTERING, CLASS_EXITING );
			this.classList.add( CLASS_ENTERED );
			this.settle();
		}

		finish() {
			clearTimeout( this.enterTimer );
			this.busy = false;
			this.classList.remove( CLASS_ENTERED, CLASS_ENTERING );
			this.classList.add( CLASS_DONE );
		}

		/**
		 * Covers the page, then calls back.
		 *
		 * @param {Function} done Callback.
		 */
		exit( done ) {
			// A page still loading must not be uncovered by its late load event.
			window.removeEventListener( 'load', this.onLoad );
			clearTimeout( this.enterTimer );
			clearTimeout( this.exitTimer );
			this.busy = true;
			this.classList.remove( CLASS_DONE, CLASS_ENTERED, CLASS_ENTERING );
			this.classList.add( CLASS_EXITING );
			this.expected = animationName( this, VAR_EXIT );
			if ( ! this.expected ) {
				this.pendingExit = null;
				done();
				return;
			}
			var self = this;
			this.pendingExit = done;
			var limit = animationSpan( window.getComputedStyle( this ) ) + SAFETY_MARGIN;
			this.exitTimer = setTimeout( function () {
				self.runPendingExit();
			}, limit );
		}

		runPendingExit() {
			clearTimeout( this.exitTimer );
			var done = this.pendingExit;
			this.pendingExit = null;
			if ( done ) {
				done();
			}
		}

		/**
		 * Whether an animationend event is the end of the animation being waited for: raised by the overlay
		 * itself (not a child, not its ::before/::after) and carrying that animation's name.
		 *
		 * @param {AnimationEvent} event Event.
		 * @return {boolean}
		 */
		isExpected( event ) {
			return event.target === this && ! event.pseudoElement && ( ! this.expected || event.animationName === this.expected );
		}

		onAnimationEnd( event ) {
			if ( ! this.isExpected( event ) ) {
				return;
			}
			if ( this.classList.contains( CLASS_ENTERED ) ) {
				this.finish();
			} else if ( this.classList.contains( CLASS_EXITING ) && this.pendingExit ) {
				this.runPendingExit();
			}
		}

		onPageShow( event ) {
			if ( event.persisted ) {
				clearTimeout( this.exitTimer );
				clearTimeout( this.enterTimer );
				window.removeEventListener( 'load', this.onLoad );
				this.pendingExit = null;
				this.busy = false;
				this.classList.remove( CLASS_EXITING, CLASS_ENTERING, CLASS_ENTERED );
				this.classList.add( CLASS_DONE );
			}
		}

		/**
		 * Whether a click on a link should play the exit animation. Follows Elementor Pro's filters: no
		 * animation for links with a fragment (including a bare "#"), without an address, to another tab,
		 * to another site, that open a popup or a lightbox, shop cart actions, ones that opt out, or
		 * ones that match the exclude pattern. Never in the editor preview: there Elementor keeps links from
		 * leaving the page, and the transition would load the link after all.
		 *
		 * @param {MouseEvent}        event Click.
		 * @param {HTMLAnchorElement} link  Link.
		 * @return {boolean} Whether to animate.
		 */
		shouldAnimate( event, link ) {
			if ( document.body.classList.contains( 'elementor-editor-active' ) || ( window.elementorFrontend && window.elementorFrontend.isEditMode && window.elementorFrontend.isEditMode() ) ) {
				return false;
			}
			if ( event.defaultPrevented || 0 !== event.button || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey ) {
				return false;
			}
			if ( ! link.getAttribute( 'href' ) || FRAGMENT.test( link.href ) ) {
				return false;
			}
			// Never a page load: any fragment of this very document, whatever characters it holds ("#tab[2]", "#a|b", "#").
			if ( ( link.hash || /#$/.test( link.href ) ) && link.origin === window.location.origin && link.pathname === window.location.pathname && link.search === window.location.search ) {
				return false;
			}
			if ( Object.prototype.hasOwnProperty.call( link.dataset, 'eDisablePageTransition' ) ) {
				return false;
			}
			if ( ( link.target && '_self' !== link.target ) || link.hasAttribute( 'download' ) || 'yes' === link.getAttribute( 'data-elementor-open-lightbox' ) ) {
				return false;
			}
			if ( 'true' === link.getAttribute( 'aria-haspopup' ) && 'false' === link.getAttribute( 'aria-expanded' ) ) {
				return false;
			}
			if ( link.origin !== window.location.origin || ! /^https?:$/.test( link.protocol ) ) {
				return false;
			}
			if ( SHOP_LINK.test( link.href ) || ( link.parentElement && link.parentElement.classList.contains( 'woocommerce-MyAccount-navigation-link' ) ) ) {
				return false;
			}
			var exclude = this.getAttribute( 'exclude' );
			if ( exclude ) {
				try {
					if ( new RegExp( exclude ).test( link.href ) ) {
						return false;
					}
				} catch ( e ) {
					return false;
				}
			}
			return true;
		}

		onClick( event ) {
			var link = event.target && event.target.closest ? event.target.closest( 'a[href]' ) : null;
			if ( ! link || ! this.shouldAnimate( event, link ) ) {
				return;
			}
			event.preventDefault();
			if ( this.busy ) {
				// Already leaving (or previewing): the first activation decides, a second one does nothing.
				return;
			}
			var href = link.href;
			this.exit( function () {
				window.location.href = href;
			} );
		}

		/**
		 * Plays the transition once, for the editor's preview buttons.
		 */
		animate() {
			var self = this;
			if ( this.busy ) {
				return;
			}
			// Like Elementor Pro's preview: the preloader (after its own delay) shows for 1500 ms before the page returns.
			var delay = toMs( window.getComputedStyle( this ).getPropertyValue( '--e-preloader-delay' ) ) + 1500;
			this.exit( function () {
				self.previewTimer = setTimeout( function () {
					self.enter();
				}, delay );
			} );
		}
	}

	window.customElements.define( NAME, PageTransition );
}( window, document ) );
