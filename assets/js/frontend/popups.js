/**
 * OpenBuilder popups.
 *
 * Popup templates are printed hidden in the footer with their settings in
 * `data-elementor-settings`. This script turns each one into a modal (Elementor's
 * dialog "lightbox" widget, id `elementor-popup-modal-{id}`, which the popup CSS
 * targets), checks the timing rules, starts the triggers and handles the
 * `popup:open` / `popup:close` link actions and the form "Popup" action.
 *
 * Visitor counters are kept in Elementor's front end storage under the keys
 * existing popups already use (`pageViews`, `sessions`, `popup_{id}_times`...),
 * so counts carry over.
 */
( function ( $, window, document ) {
	'use strict';

	var pageStart = Date.now();
	var popped = false; // A popup was shown on this page (for "only one popup per page").

	function frontend() {
		return window.elementorFrontend;
	}

	function i18n( key, fallback ) {
		var config = window.OpenBuilderFrontendConfig || {};
		return ( config.i18n && config.i18n[ key ] ) || fallback;
	}

	/* ---------- Storage (same format as Elementor's front end storage) ---------- */

	var store = {
		area: function ( session ) {
			try {
				return session ? window.sessionStorage : window.localStorage;
			} catch ( e ) {
				return null;
			}
		},

		read: function ( session ) {
			var area = this.area( session );
			var data = {};
			if ( area ) {
				try {
					data = JSON.parse( area.getItem( 'elementor' ) ) || {};
				} catch ( e ) {
					data = {};
				}
			}
			if ( ! data.__expiration ) {
				data.__expiration = {};
			}
			return data;
		},

		write: function ( data, session ) {
			var area = this.area( session );
			if ( area ) {
				try {
					area.setItem( 'elementor', JSON.stringify( data ) );
				} catch ( e ) {}
			}
		},

		get: function ( key, options ) {
			options = options || {};
			var fe = frontend();
			if ( fe && fe.storage && 'function' === typeof fe.storage.get ) {
				return fe.storage.get( key, options );
			}
			var data = this.read( options.session );
			var expires = data.__expiration[ key ];
			if ( expires && expires < Date.now() ) {
				delete data[ key ];
				delete data.__expiration[ key ];
				this.write( data, options.session );
			}
			return data[ key ];
		},

		set: function ( key, value, options ) {
			options = options || {};
			var fe = frontend();
			if ( fe && fe.storage && 'function' === typeof fe.storage.set ) {
				fe.storage.set( key, value, options );
				return;
			}
			var data = this.read( options.session );
			data[ key ] = value;
			if ( options.lifetimeInSeconds ) {
				data.__expiration[ key ] = Date.now() + ( options.lifetimeInSeconds * 1000 );
			}
			this.write( data, options.session );
		},
	};

	/* ---------- Visits ---------- */

	function countVisit() {
		var views = store.get( 'pageViews' ) || 0;
		store.set( 'pageViews', views + 1 );

		if ( ! store.get( 'activeSession', { session: true } ) ) {
			store.set( 'activeSession', true, { session: true } );
			store.set( 'sessions', ( store.get( 'sessions' ) || 0 ) + 1 );
		}
	}

	/* ---------- Browser detection (for the "browsers" rule) ---------- */

	function browserFlags() {
		var env = frontend() && frontend().utils && frontend().utils.environment;
		if ( env ) {
			return env;
		}
		var ua = window.navigator.userAgent;
		var isEdge = /Edg(e|A|iOS)?\//.test( ua );
		var isIE = /Trident|MSIE/.test( ua );
		var isFirefox = /Firefox|FxiOS/.test( ua );
		var isChrome = ! isEdge && /Chrome|CriOS/.test( ua ) && ! /OPR\//.test( ua );
		return {
			ie: isIE,
			edge: isEdge,
			firefox: isFirefox,
			chrome: isChrome,
			safari: ! isChrome && ! isEdge && ! isFirefox && /Safari/.test( ua ),
		};
	}

	/* ---------- Timing rules ---------- */

	var periods = {
		day: 86400,
		week: 604800,
		month: 2628288,
	};

	function parseWallTime( value ) {
		if ( ! value ) {
			return null;
		}
		var parts = String( value ).match( /^(\d{4})-(\d{2})-(\d{2})(?:[ T](\d{1,2}):(\d{2})(?::(\d{2}))?)?/ );
		if ( ! parts ) {
			return null;
		}
		return new Date( +parts[ 1 ], parts[ 2 ] - 1, +parts[ 3 ], +( parts[ 4 ] || 0 ), +( parts[ 5 ] || 0 ), +( parts[ 6 ] || 0 ) );
	}

	var timingRules = {
		page_views: function ( settings, popup ) {
			var views = store.get( 'pageViews' ) || 0;
			var start = popup.getStorage( 'page_views_initialPageViews' );
			if ( ! start ) {
				popup.setStorage( 'page_views_initialPageViews', views );
				start = views;
			}
			return views - start >= settings.page_views_views;
		},

		sessions: function ( settings, popup ) {
			var sessions = store.get( 'sessions' ) || 0;
			var start = popup.getStorage( 'sessions_initialSessions' );
			if ( ! start ) {
				popup.setStorage( 'sessions_initialSessions', sessions );
				start = sessions;
			}
			return sessions - start >= settings.sessions_sessions;
		},

		url: function ( settings ) {
			var url = settings.url_url || '';
			var action = settings.url_action;
			var referrer = document.referrer;

			if ( 'regex' === action ) {
				try {
					return new RegExp( url ).test( referrer );
				} catch ( e ) {
					return false;
				}
			}

			var found = -1 !== referrer.indexOf( url );
			return 'hide' === action ? ! found : found;
		},

		sources: function ( settings ) {
			var sources = settings.sources_sources || [];
			if ( 3 <= sources.length ) {
				return true;
			}

			var referrer = document.referrer.replace( /https?:\/\/(?:www\.)?/, '' );
			var host = window.location.host.replace( 'www.', '' );

			if ( 0 === referrer.indexOf( host ) ) {
				return -1 !== sources.indexOf( 'internal' );
			}
			if ( -1 !== sources.indexOf( 'external' ) ) {
				return true;
			}
			if ( -1 !== sources.indexOf( 'search' ) ) {
				return /^(google|yahoo|bing|yandex|baidu)\./.test( referrer );
			}
			return false;
		},

		logged_in: function ( settings ) {
			var user = frontend().config.user;
			if ( ! user ) {
				return true; // Visitor is not logged in.
			}
			if ( 'all' === settings.logged_in_users ) {
				return false;
			}
			var roles = user.roles || [];
			return ! ( settings.logged_in_roles || [] ).some( function ( role ) {
				return -1 !== roles.indexOf( role );
			} );
		},

		devices: function ( settings ) {
			return -1 !== ( settings.devices_devices || [] ).indexOf( frontend().getCurrentDeviceMode() );
		},

		times: function ( settings, popup ) {
			return ( popup.getTimesCount() || 0 ) < settings.times_times;
		},

		browsers: function ( settings ) {
			if ( 'all' === settings.browsers_browsers ) {
				return true;
			}
			var flags = browserFlags();
			return ( settings.browsers_browsers_options || [] ).some( function ( name ) {
				return !! flags[ name ];
			} );
		},

		schedule: function ( settings ) {
			var start = parseWallTime( settings.schedule_start_date );
			var end = parseWallTime( settings.schedule_end_date );
			if ( ! start && ! end ) {
				return true;
			}

			var now = new Date();
			if ( 'site' === settings.schedule_timezone ) {
				// The site's clock when the page was built, moved forward by the time since.
				var server = parseWallTime( settings.schedule_server_datetime );
				if ( server ) {
					now = new Date( server.getTime() + ( Date.now() - pageStart ) );
				}
			}

			return ( ! start || now >= start ) && ( ! end || now <= end );
		},
	};

	function timingAllows( timing, popup ) {
		var allowed = true;
		timing = timing || {};
		$.each( timingRules, function ( name, rule ) {
			if ( timing[ name ] && ! rule( timing, popup ) ) {
				allowed = false;
			}
		} );
		return allowed;
	}

	/* ---------- Triggers ---------- */

	// Each trigger starts watching and returns a function that stops it.
	var triggerTypes = {
		page_load: function ( settings, fire ) {
			var timer = setTimeout( fire, ( parseFloat( settings.page_load_delay ) || 0 ) * 1000 );
			return function () {
				clearTimeout( timer );
			};
		},

		scrolling: function ( settings, fire ) {
			var last = window.scrollY || window.pageYOffset;
			var onScroll = function () {
				var current = window.scrollY || window.pageYOffset;
				var direction = current > last ? 'down' : 'up';
				last = current;

				if ( direction !== settings.scrolling_direction ) {
					return;
				}
				if ( 'up' === direction ) {
					fire();
					return;
				}

				var full = $( document ).height() - window.innerHeight;
				var percent = full > 0 ? ( current / full ) * 100 : 100;
				if ( percent >= settings.scrolling_offset ) {
					fire();
				}
			};
			$( window ).on( 'scroll', onScroll );
			return function () {
				$( window ).off( 'scroll', onScroll );
			};
		},

		scrolling_to: function ( settings, fire ) {
			var $target;
			try {
				$target = $( settings.scrolling_to_selector );
			} catch ( e ) {
				return function () {};
			}
			if ( ! $target.length ) {
				return function () {};
			}

			if ( 'IntersectionObserver' in window ) {
				var observer = new window.IntersectionObserver( function ( entries ) {
					entries.forEach( function ( entry ) {
						if ( entry.isIntersecting ) {
							fire();
						}
					} );
				} );
				observer.observe( $target[ 0 ] );
				return function () {
					observer.disconnect();
				};
			}

			var check = function () {
				var rect = $target[ 0 ].getBoundingClientRect();
				if ( rect.top < window.innerHeight && rect.bottom > 0 ) {
					fire();
				}
			};
			$( window ).on( 'scroll', check );
			check();
			return function () {
				$( window ).off( 'scroll', check );
			};
		},

		click: function ( settings, fire ) {
			var clicks = 0;
			var needed = parseInt( settings.click_times, 10 ) || 1;
			var onClick = function () {
				clicks++;
				if ( clicks >= needed ) {
					fire();
				}
			};
			$( document.body ).on( 'click', onClick );
			return function () {
				$( document.body ).off( 'click', onClick );
			};
		},

		inactivity: function ( settings, fire ) {
			var timer = null;
			var events = 'keydown mousemove mousedown scroll touchstart wheel';
			var restart = function () {
				clearTimeout( timer );
				timer = setTimeout( fire, ( parseFloat( settings.inactivity_time ) || 0 ) * 1000 );
			};
			$( document ).on( events, restart );
			restart();
			return function () {
				clearTimeout( timer );
				$( document ).off( events, restart );
			};
		},

		exit_intent: function ( settings, fire ) {
			var onLeave = function ( event ) {
				if ( event.clientY <= 0 ) {
					fire();
				}
			};
			$( document ).on( 'mouseleave', onLeave );
			return function () {
				$( document ).off( 'mouseleave', onLeave );
			};
		},

		adblock_detection: function ( settings, fire ) {
			var timer = setTimeout( function () {
				var bait = document.createElement( 'div' );
				bait.className = 'adsbox ad-banner ad-placement pub_300x250 text-ad textAd';
				bait.setAttribute( 'aria-hidden', 'true' );
				bait.style.cssText = 'position:absolute;left:-9999px;top:-9999px;width:1px;height:1px;';
				bait.innerHTML = '&nbsp;';
				document.body.appendChild( bait );

				setTimeout( function () {
					var style = window.getComputedStyle ? window.getComputedStyle( bait ) : null;
					var blocked = ! bait.offsetHeight || ! bait.parentNode || ( style && ( 'none' === style.display || 'hidden' === style.visibility ) );
					if ( bait.parentNode ) {
						bait.parentNode.removeChild( bait );
					}
					if ( blocked ) {
						fire();
					}
				}, 100 );
			}, ( parseFloat( settings.adblock_detection_delay ) || 0 ) * 1000 );
			return function () {
				clearTimeout( timer );
			};
		},
	};

	function startTriggers( triggers, fire ) {
		var stops = [];
		var stopAll = function () {
			while ( stops.length ) {
				stops.pop()();
			}
		};
		var once = function () {
			stopAll();
			fire();
		};

		$.each( triggerTypes, function ( name, start ) {
			if ( triggers && triggers[ name ] ) {
				stops.push( start( triggers, once ) );
			}
		} );

		return stopAll;
	}

	/* ---------- Dialog library ---------- */

	var dialogReady = null;

	function loadDialog() {
		if ( window.DialogsManager ) {
			return $.Deferred().resolve().promise();
		}
		if ( dialogReady ) {
			return dialogReady;
		}

		var deferred = $.Deferred();
		var fe = frontend();
		var loader = fe && fe.utils && fe.utils.assetsLoader;
		var fallback = function () {
			var config = window.elementorFrontendConfig || {};
			var base = config.urls && config.urls.assets;
			if ( ! base ) {
				deferred.reject();
				return;
			}
			var script = document.createElement( 'script' );
			script.src = base + 'lib/dialog/dialog.min.js';
			script.onload = function () {
				deferred.resolve();
			};
			script.onerror = function () {
				deferred.reject();
			};
			document.body.appendChild( script );
		};

		if ( loader && 'function' === typeof loader.load ) {
			try {
				Promise.resolve( loader.load( 'script', 'dialog' ) ).then(
					function () {
						if ( window.DialogsManager ) {
							deferred.resolve();
						} else {
							fallback();
						}
					},
					fallback
				);
			} catch ( e ) {
				fallback();
			}
		} else {
			fallback();
		}

		dialogReady = deferred.promise();
		return dialogReady;
	}

	/* ---------- Close icon ---------- */

	function closeIcon() {
		var fe = frontend();
		var features = ( fe && fe.config && fe.config.experimentalFeatures ) || {};
		if ( features.e_font_icon_svg ) {
			return '<svg aria-hidden="true" class="e-font-icon-svg e-eicon-close" viewBox="0 0 1000 1000" xmlns="http://www.w3.org/2000/svg"><path d="M742 167L500 408 258 167C246 154 233 150 217 150 196 150 179 158 167 167 154 179 150 196 150 212 150 229 154 242 171 254L408 500 167 742C138 771 138 800 167 829 196 858 225 858 254 829L496 587 738 829C750 842 767 846 783 846 800 846 817 842 829 829 842 817 846 804 846 783 846 767 842 750 829 737L588 500 833 258C863 229 863 200 833 171 804 137 775 137 742 167Z"></path></svg>';
		}
		return '<i class="eicon-close"></i>';
	}

	/* ---------- Keyboard focus ---------- */

	var focusable = 'a[href], area[href], button, input:not([type="hidden"]), select, textarea, iframe, details > summary:first-of-type, [tabindex]:not([tabindex="-1"]), [contenteditable="true"]';

	function findFocusable( $content, wrapper ) {
		var $items;
		// Like Pro, prefer jQuery UI's :focusable when it is loaded.
		if ( $.expr && $.expr.pseudos && $.expr.pseudos.focusable ) {
			$items = $content.find( ':focusable' );
		} else {
			$items = $content.find( focusable ).not( '[disabled]' ).filter( ':visible' );
		}
		// Tab skips negative tabindex, and the fallback wrapper is never a boundary.
		return $items.not( '[tabindex^="-"]' ).filter( function () {
			return this !== wrapper;
		} );
	}

	/*
	 * Same behaviour as Elementor Pro's modal keyboard handler: Tab wraps between
	 * the first and last focusable element of the widget content, focus moves to
	 * the first one after 250 ms (after the entrance animation ends, if there is
	 * one) and returns to the element that was active before the popup opened
	 * when it closes. Only the most recently opened popup reacts to Tab.
	 */
	var focusDelay = 250;
	var keyboardStack = [];

	function keyboardHandler( config ) {
		var first = null;
		var last = null;
		var items = [];
		var trigger = null;
		var timers = [];
		var animationDone = false;
		var ns = '.obPopupFocus' + config.id;
		var $win = $( window );
		var self;

		function later( callback, delay ) {
			timers.push( setTimeout( callback, delay ) );
		}

		function clearTimers() {
			timers.forEach( clearTimeout );
			timers = [];
		}

		function setFocusTo( element ) {
			later( function () {
				// A popup opened since then owns the focus.
				if ( keyboardStack[ keyboardStack.length - 1 ] !== self ) {
					return;
				}
				if ( element && element.focus ) {
					element.focus();
				}
			}, focusDelay );
		}

		function collect() {
			var $items = findFocusable( config.$content, config.$wrapper[ 0 ] );
			items = $items.toArray();
			first = $items.length ? $items[ 0 ] : null;
			last = $items.length ? $items[ $items.length - 1 ] : null;
		}

		function changeFocus() {
			collect();
			if ( first ) {
				setFocusTo( first );
			} else {
				config.$wrapper.attr( 'tabindex', '0' );
				setFocusTo( config.$wrapper[ 0 ] );
			}
		}

		function onAnimation( event ) {
			if ( event && event.target !== config.$content[ 0 ] ) {
				return;
			}
			if ( animationDone ) {
				return;
			}
			animationDone = true;
			config.$content.off( 'animationend' + ns + ' animationcancel' + ns );
			changeFocus();
		}

		function onKeyDown( event ) {
			if ( 'Tab' !== event.key && 9 !== event.keyCode ) {
				return;
			}
			if ( keyboardStack[ keyboardStack.length - 1 ] !== self ) {
				return;
			}
			// Elements can appear later (close button delay), so look again.
			collect();
			if ( first && '0' === config.$wrapper.attr( 'tabindex' ) ) {
				config.$wrapper.removeAttr( 'tabindex' );
			}
			if ( ! first ) {
				event.preventDefault();
				return;
			}
			var active = document.activeElement;
			if ( -1 === items.indexOf( active ) && $.contains( config.$content[ 0 ], active ) ) {
				// Focus sits on something Tab cannot reach again (the fallback wrapper).
				setFocusTo( event.shiftKey ? last : first );
				event.preventDefault();
				return;
			}
			if ( event.shiftKey ) {
				if ( active === first ) {
					setFocusTo( last );
					event.preventDefault();
				}
			} else if ( active === last ) {
				setFocusTo( first );
				event.preventDefault();
			}
		}

		self = {
			open: function ( previous ) {
				clearTimers();
				trigger = previous || null;
				animationDone = false;
				collect();
				if ( config.afterAnimation ) {
					config.$content.off( 'animationend' + ns + ' animationcancel' + ns ).on( 'animationend' + ns + ' animationcancel' + ns, onAnimation );
					// No animation event arrives when animations are disabled.
					later( onAnimation, config.duration * 1000 + 100 );
				} else {
					changeFocus();
				}
				keyboardStack = keyboardStack.filter( function ( item ) {
					return item !== self;
				} );
				keyboardStack.push( self );
				$win.off( 'keydown' + ns ).on( 'keydown' + ns, onKeyDown );
			},
			close: function () {
				clearTimers();
				$win.off( 'keydown' + ns );
				config.$content.off( 'animationend' + ns + ' animationcancel' + ns );
				keyboardStack = keyboardStack.filter( function ( item ) {
					return item !== self;
				} );
				if ( trigger && trigger.focus ) {
					// Not tracked: this one has to run after the handler is gone.
					setTimeout( function () {
						trigger.focus();
					}, focusDelay );
				}
			},
		};

		return self;
	}

	/* ---------- Popup document ---------- */

	function createPopupClass() {
		var Base = window.elementorModules.frontend.Document;

		// A native subclass works whether the base is a class or a constructor function.
		return class extends Base {
			bindEvents() {
				var selector = this.getDocumentSettings( 'open_selector' );
				if ( selector ) {
					var self = this;
					$( document.body ).on( 'click', selector, function ( event ) {
						event.preventDefault();
						self.showModal( event );
					} );
				}
			}

			runElementsHandlers() {
				// Widgets start when the popup opens (see showModal), not while hidden.
				if ( this.isEdit || this.handlersAllowed ) {
					super.runElementsHandlers( ...arguments );
				}
			}

			onInit() {
				super.onInit( ...arguments );

				var self = this;
				this.closeTimer = null;

				if ( this.isEdit ) {
					loadDialog().done( function () {
						self.showModal();
					} );
					return;
				}

				this.$element.show().remove();
				this.elementHTML = this.$element[ 0 ].outerHTML;

				var fe = frontend();
				if ( fe.isEditMode() ) {
					return;
				}

				if ( fe.isWPPreviewMode() && fe.config.post && +fe.config.post.id === +this.getSettings( 'id' ) ) {
					loadDialog().done( function () {
						self.showModal();
					} );
					return;
				}

				if ( timingAllows( this.getDocumentSettings( 'timing' ), this ) ) {
					this.stopTriggers = startTriggers( this.getDocumentSettings( 'triggers' ), function () {
						self.showModal( null, true );
					} );
				}
			}

			onSettingsChange( model ) {
				var changed = Object.keys( model.changed || {} )[ 0 ] || '';
				if ( -1 !== changed.indexOf( 'entrance_animation' ) ) {
					this.setEntranceAnimation();
				}
				if ( 'exit_animation' === changed ) {
					this.setExitAnimation();
				}
				if ( 'close_button_position' === changed ) {
					this.placeCloseButton();
				}
			}

			getStorage( key, options ) {
				return store.get( 'popup_' + this.getSettings( 'id' ) + '_' + key, options );
			}

			setStorage( key, value, options ) {
				store.set( 'popup_' + this.getSettings( 'id' ) + '_' + key, value, options );
			}

			// Same keys and locations as Elementor Pro, so visitor counts carry over.
			timesPeriod() {
				return ( this.getDocumentSettings( 'timing' ) || {} ).times_period || '';
			}

			timesKey() {
				return 'popup-' + this.getSettings( 'id' ) + '-impressions-count';
			}

			getTimesCount() {
				try {
					var period = this.timesPeriod();
					if ( ! period ) {
						return this.getStorage( 'times' );
					}
					if ( 'session' === period ) {
						return parseInt( window.sessionStorage.getItem( this.timesKey() ), 10 ) || 0;
					}
					return parseInt( store.get( this.timesKey() ), 10 ) || 0;
				} catch ( e ) {
					return 0;
				}
			}

			countTimes() {
				// Never let a storage problem stop the popup from opening or closing.
				try {
					var period = this.timesPeriod();
					// Pro always keeps the persisting counter, also next to a period counter.
					try {
						this.setStorage( 'times', ( parseInt( this.getStorage( 'times' ), 10 ) || 0 ) + 1 );
					} catch ( e ) {}
					if ( ! period ) {
						return;
					}
					var count = this.getTimesCount() || 0;
					if ( this.isEdit || frontend().isWPPreviewMode() ) {
						// Preview must not use up the visitor's period counters, as in Pro.
						return;
					} else if ( 'session' === period ) {
						window.sessionStorage.setItem( this.timesKey(), count + 1 );
					} else if ( count || ! periods[ period ] ) {
						// Keep the period that started with the first impression.
						store.set( this.timesKey(), count + 1 );
					} else {
						store.set( this.timesKey(), count + 1, { lifetimeInSeconds: periods[ period ] } );
					}
				} catch ( e ) {}
			}

			disable() {
				this.setStorage( 'disable', true );
			}

			getModal() {
				if ( ! this.modal ) {
					this.modal = this.createModal();
				}
				return this.modal;
			}

			createModal() {
				var self = this;
				var fe = frontend();
				var settings = this.getDocumentSettings();
				var id = this.getSettings( 'id' );
				var className = 'elementor-popup-modal';

				if ( settings.classes ) {
					className += ' ' + settings.classes;
				}

				var notify = function ( type ) {
					var name = 'elementor/popup/' + type;
					$( document ).trigger( name, [ id, self ] );
					if ( 'function' === typeof window.CustomEvent ) {
						window.dispatchEvent( new window.CustomEvent( name, { detail: { id: id, instance: self } } ) );
					}
				};

				var modal = fe.getDialogsManager().createWidget( 'lightbox', {
					id: 'elementor-popup-modal-' + id,
					className: className,
					closeButton: true,
					closeButtonClass: 'eicon-close',
					closeButtonOptions: {
						iconElement: closeIcon(),
						attributes: {
							role: 'button',
							tabindex: 0,
							'aria-label': i18n( 'popupClose', 'Close' ),
						},
					},
					preventScroll: ! this.isEdit && !! settings.prevent_scroll,
					onShow: function () {
						notify( 'show' );
					},
					onHide: function () {
						notify( 'hide' );
						if ( self.keyboard ) {
							self.keyboard.close();
							self.keyboard = null;
						}
					},
					effects: {
						hide: function () {
							var timing = self.getDocumentSettings( 'timing' ) || {};
							if ( timing.times && 'close' === timing.times_count ) {
								self.countTimes();
							}
							self.setExitAnimation();
						},
						show: 'show',
					},
					hide: {
						auto: ! this.isEdit && !! settings.close_automatically,
						autoDelay: ( parseFloat( settings.close_automatically ) || 0 ) * 1000,
						onBackgroundClick: ! this.isEdit && ! settings.prevent_close_on_background_click,
						onOutsideClick: ! this.isEdit && ! settings.prevent_close_on_background_click,
						onEscKeyPress: ! this.isEdit && ! settings.prevent_close_on_esc_key,
						ignore: '.flatpickr-calendar',
					},
					position: {
						enable: false,
					},
				} );

				modal.getElements( 'widgetContent' ).addClass( 'animated' );

				this.modal = modal;
				this.placeCloseButton();

				return modal;
			}

			placeCloseButton() {
				var modal = this.getModal();
				var outside = 'outside' === this.getDocumentSettings( 'close_button_position' );
				modal.getElements( 'closeButton' ).prependTo( modal.getElements( outside ? 'widget' : 'widgetContent' ) );
			}

			showModal( event, automatic ) {
				var self = this;
				var fe = frontend();
				var settings = this.getDocumentSettings();

				if ( ! this.isEdit && ! fe.isWPPreviewMode() ) {
					if ( this.getStorage( 'disable' ) ) {
						return;
					}
					if ( automatic && popped && settings.avoid_multiple_popups ) {
						return;
					}
				}

				loadDialog().done( function () {
					self.openModal( settings );
				} );
			}

			openModal( settings ) {
				var fe = frontend();

				if ( ! this.isEdit ) {
					// A fresh copy each time, so widgets start clean.
					this.$element = $( this.elementHTML );
					this.elements.$elements = this.$element.find( this.getSettings( 'selectors.elements' ) );
				}

				var modal = this.getModal();
				var $close = modal.getElements( 'closeButton' );

				if ( this.exitTimer ) {
					// Reopened while the exit animation was still running.
					clearTimeout( this.exitTimer );
					this.exitTimer = null;
					if ( this.exitClass ) {
						modal.getElements( 'widgetContent' ).removeClass( this.exitClass + ' reverse' );
					}
				}

				this.lastFocus = document.activeElement;
				modal.setMessage( this.$element ).show();

				if ( ! this.isEdit ) {
					if ( settings.close_button_delay ) {
						$close.hide();
						clearTimeout( this.closeTimer );
						this.closeTimer = setTimeout( function () {
							$close.show();
						}, settings.close_button_delay * 1000 );
					}

					this.handlersAllowed = true;
					this.runElementsHandlers();
					this.handlersAllowed = false;

					if ( 'yes' === settings.a11y_navigation ) {
						var entrance = fe.getCurrentDeviceSetting( settings, 'entrance_animation' );
						var entranceDuration = settings.entrance_animation_duration ? Number( settings.entrance_animation_duration.size ) : 0;
						if ( this.keyboard ) {
							this.keyboard.close();
						}
						this.keyboard = keyboardHandler( {
							id: this.getSettings( 'id' ),
							$content: modal.getElements( 'widgetContent' ),
							$wrapper: this.$element,
							afterAnimation: !! entrance && 'none' !== entrance && !! entranceDuration,
							duration: entranceDuration,
						} );
						this.keyboard.open( this.lastFocus );
					}
				}

				this.setEntranceAnimation();

				var timing = settings.timing || {};
				if ( ! ( timing.times && 'close' === timing.times_count ) ) {
					this.countTimes();
				}

				popped = true;
				fe.popupPopped = true;
			}

			setEntranceAnimation() {
				var $content = this.getModal().getElements( 'widgetContent' );
				var settings = this.getDocumentSettings();
				var animation = frontend().getCurrentDeviceSetting( settings, 'entrance_animation' );

				if ( this.currentAnimation ) {
					$content.removeClass( this.currentAnimation );
				}
				this.currentAnimation = animation;

				if ( ! animation ) {
					return;
				}

				var duration = settings.entrance_animation_duration ? settings.entrance_animation_duration.size : 0;
				$content.addClass( animation );
				setTimeout( function () {
					$content.removeClass( animation );
				}, duration * 1000 );
			}

			setExitAnimation() {
				var self = this;
				var modal = this.getModal();
				var settings = this.getDocumentSettings();
				var $content = modal.getElements( 'widgetContent' );
				var animation = frontend().getCurrentDeviceSetting( settings, 'exit_animation' );
				var duration = animation && settings.entrance_animation_duration ? settings.entrance_animation_duration.size : 0;

				if ( this.exitTimer ) {
					clearTimeout( this.exitTimer );
					if ( this.exitClass ) {
						$content.removeClass( this.exitClass + ' reverse' );
					}
				}
				this.exitClass = animation;
				this.exitTimer = setTimeout( function () {
					self.exitTimer = null;
					if ( animation ) {
						$content.removeClass( animation + ' reverse' );
					}
					if ( ! self.isEdit ) {
						self.$element.remove();
						modal.getElements( 'widget' ).hide();
					}
				}, duration * 1000 );

				if ( animation ) {
					$content.addClass( animation + ' reverse' );
				}
			}
		};
	}

	/* ---------- Actions: links and forms ---------- */

	function getPopup( id ) {
		var manager = frontend().documentsManager;
		return manager && manager.documents ? manager.documents[ id ] : null;
	}

	function showPopup( settings, event ) {
		var popup = getPopup( settings.id );
		if ( ! popup || ! popup.getModal ) {
			return;
		}
		if ( settings.toggle && popup.modal && popup.modal.isVisible() ) {
			popup.modal.hide();
			return;
		}
		popup.showModal( event );
	}

	function closePopup( settings, event ) {
		var id = event && event.target ? $( event.target ).closest( '[data-elementor-type="popup"]' ).data( 'elementorId' ) : null;
		var popup = id ? getPopup( id ) : null;
		if ( ! popup || ! popup.modal ) {
			return;
		}
		popup.modal.hide();
		if ( settings.do_not_show_again ) {
			popup.disable();
		}
	}

	function addUrlActions() {
		var urlActions = frontend().utils && frontend().utils.urlActions;
		if ( ! urlActions || urlActions.obPopups ) {
			return;
		}
		urlActions.obPopups = true;
		urlActions.addAction( 'popup:open', showPopup );
		urlActions.addAction( 'popup:close', closePopup );
	}

	// Form widget "Popup" action (the response carries `popup`).
	$( document ).on( 'submit_success', '.elementor-form', function ( event, data ) {
		if ( ! data || ! data.popup ) {
			return;
		}
		if ( 'open' === data.popup.action ) {
			showPopup( data.popup, event );
			return;
		}
		setTimeout( function () {
			closePopup( data.popup, event );
		}, 1000 );
	} );

	// Atomic form "Popup" action: Elementor's atomic form script dispatches a native
	// event on the form, and the result of each action sits in response.data.data.actionResults.
	function atomicPopupSettings( response ) {
		var data = response && response.data && response.data.data;
		var results = data && Array.isArray( data.actionResults ) ? data.actionResults : [];
		for ( var i = 0; i < results.length; i++ ) {
			if ( results[ i ] && 'popup' === results[ i ].type && 'success' === results[ i ].status && results[ i ].popup ) {
				return results[ i ].popup;
			}
		}
		return null;
	}

	document.addEventListener( 'elementor/atomic-form/submit-success', function ( event ) {
		var detail = event.detail || {};
		var popup = detail.agentInvoked ? null : atomicPopupSettings( detail.response );
		if ( ! popup ) {
			return;
		}
		if ( 'open' === popup.action ) {
			showPopup( popup, event );
			return;
		}
		setTimeout( function () {
			closePopup( popup, event );
		}, 1000 );
	} );

	/* ---------- Start ---------- */

	function setup() {
		var fe = frontend();
		if ( ! fe || ! window.elementorModules || ! window.elementorModules.frontend || ! window.elementorModules.frontend.Document ) {
			return;
		}
		// elementorFrontend.init() creates the hooks on DOM ready, after this footer script ran.
		// It fires elementor/frontend/init right after, before the documents manager is built.
		if ( ! fe.hooks ) {
			$( window ).one( 'elementor/frontend/init', setup );
			return;
		}

		var PopupDocument = createPopupClass();

		fe.hooks.addAction( 'elementor/frontend/documents-manager/init-classes', function ( manager ) {
			manager.addDocumentClass( 'popup', PopupDocument );
		} );

		if ( fe.utils && fe.utils.urlActions ) {
			addUrlActions();
		}
		if ( 'function' === typeof fe.on ) {
			fe.on( 'components:init', addUrlActions );
		}
		$( window ).on( 'elementor/frontend/init', addUrlActions );

		if ( ! fe.isEditMode() && ! fe.isWPPreviewMode() ) {
			countVisit();
		}

		window.openBuilderPopups = {
			show: showPopup,
			close: closePopup,
		};
	}

	setup();
}( jQuery, window, document ) );
