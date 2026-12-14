/**
 * OpenBuilder Notes: pins and threads on pages and in the editor preview.
 *
 * Plain JavaScript, no dependencies. It talks to `elementor/v1/notes`; the server decides who
 * may see and change every note. All text from the server is shown with `textContent`.
 */
( function () {
	'use strict';

	var cfg = window.openbuilderNotes;
	if ( ! cfg || ! cfg.restUrl || window.openbuilderNotesApp ) {
		return;
	}

	var t = cfg.i18n || {};
	var ID_PATTERN = /^[a-z0-9]{7,9}$/;
	var STORE_KEY = 'openbuilderNotes.active';

	var state = {
		active: false,
		adding: true,
		showResolved: false,
		threads: [],
		summary: null,
		openId: null,
		composer: null,
		pins: {},
	};

	var root, bar, layer, live, listPanel, popover, toggleButton, addButton;
	var lastFocus = null;
	var layoutQueued = false;

	/* ------------------------------------------------------------------ helpers. */

	function el( tag, props, children ) {
		var node = document.createElement( tag );
		var key;
		props = props || {};
		for ( key in props ) {
			if ( ! Object.prototype.hasOwnProperty.call( props, key ) ) {
				continue;
			}
			if ( 'text' === key ) {
				node.textContent = props[ key ];
			} else if ( 'class' === key ) {
				node.className = props[ key ];
			} else {
				node.setAttribute( key, props[ key ] );
			}
		}
		( children || [] ).forEach( function ( child ) {
			if ( child ) {
				node.appendChild( child );
			}
		} );
		return node;
	}

	/** Notes are stored with HTML entities encoded; this gives the plain text back. */
	function decode( text ) {
		var area = document.createElement( 'textarea' );
		area.innerHTML = String( text || '' );
		return area.value;
	}

	function say( message ) {
		if ( live ) {
			live.textContent = '';
			window.setTimeout( function () {
				live.textContent = message;
			}, 30 );
		}
	}

	function url( path, query ) {
		var base = cfg.restUrl.replace( /\/$/, '' ) + ( path || '' );
		var parts = [];
		Object.keys( query || {} ).forEach( function ( key ) {
			parts.push( encodeURIComponent( key ) + '=' + encodeURIComponent( query[ key ] ) );
		} );
		if ( ! parts.length ) {
			return base;
		}
		return base + ( base.indexOf( '?' ) > -1 ? '&' : '?' ) + parts.join( '&' );
	}

	function api( method, path, body, query ) {
		var options = {
			method: method,
			credentials: 'same-origin',
			headers: { 'X-WP-Nonce': cfg.nonce },
		};
		if ( body ) {
			options.headers[ 'Content-Type' ] = 'application/json';
			options.body = JSON.stringify( body );
		}
		return fetch( url( path, query ), options ).then( function ( response ) {
			return response.text().then( function ( text ) {
				var data = null;
				try {
					data = text ? JSON.parse( text ) : null;
				} catch ( e ) {
					data = null;
				}
				if ( ! response.ok ) {
					var error = new Error( ( data && data.message ) || 'HTTP ' + response.status );
					error.status = response.status;
					throw error;
				}
				return data;
			} );
		} );
	}

	function mentions( text ) {
		var found = [];
		var re = /(^|\s)@([A-Za-z0-9_.-]+)/g;
		var match;
		while ( ( match = re.exec( text ) ) ) {
			if ( found.indexOf( match[ 2 ] ) < 0 ) {
				found.push( match[ 2 ] );
			}
		}
		return found;
	}

	function when( value ) {
		var date = new Date( value );
		return isNaN( date.getTime() ) ? '' : date.toLocaleString();
	}

	function avatar( author ) {
		var src = author && author.avatar_urls && ( author.avatar_urls[ 24 ] || author.avatar_urls[ 48 ] );
		var img = el( 'img', { class: 'obn-avatar', alt: '', width: '24', height: '24' } );
		if ( src && /^https?:\/\//i.test( src ) ) {
			img.setAttribute( 'src', src );
		}
		return img;
	}

	function authorName( note ) {
		if ( note.author && note.author.name ) {
			return note.author.name;
		}
		return note.author_display_name || '';
	}

	function threadById( id ) {
		var i;
		for ( i = 0; i < state.threads.length; i++ ) {
			if ( state.threads[ i ].id === id ) {
				return state.threads[ i ];
			}
		}
		return null;
	}

	/* ------------------------------------------------------------------ anchoring. */

	function elementById( id ) {
		var nodes = document.querySelectorAll( '[data-id="' + id + '"]' );
		var i;
		for ( i = 0; i < nodes.length; i++ ) {
			if ( ! nodes[ i ].closest( '.obn-root' ) && nodes[ i ].classList.contains( 'elementor-element' ) ) {
				return nodes[ i ];
			}
		}
		return null;
	}

	function documentIdOf( node ) {
		var holder = node.closest( '[data-elementor-id]' );
		return holder ? parseInt( holder.getAttribute( 'data-elementor-id' ), 10 ) : 0;
	}

	/** The element a click belongs to: the one under it, else the top-level one nearest to it. */
	function anchorFor( target, clientY ) {
		var node = target && target.closest ? target.closest( '.elementor-element[data-id]' ) : null;
		if ( node && ID_PATTERN.test( node.getAttribute( 'data-id' ) ) ) {
			return node;
		}

		var tops = Array.prototype.filter.call( document.querySelectorAll( '.elementor-element[data-id]' ), function ( item ) {
			return ID_PATTERN.test( item.getAttribute( 'data-id' ) ) &&
				! item.parentElement.closest( '.elementor-element[data-id]' ) &&
				item.getBoundingClientRect().height > 0;
		} );
		var best = null;
		var bestDistance = Infinity;
		tops.forEach( function ( item ) {
			var rect = item.getBoundingClientRect();
			var distance = clientY < rect.top ? rect.top - clientY : Math.max( 0, clientY - rect.bottom );
			if ( distance < bestDistance ) {
				best = item;
				bestDistance = distance;
			}
		} );
		return best;
	}

	function position( note ) {
		var node = elementById( note.element_id );
		var pos = note.position || { x: 0, y: 0 };
		if ( ! node ) {
			return null;
		}
		var rect = node.getBoundingClientRect();
		if ( ! rect.width && ! rect.height ) {
			return null;
		}
		return {
			left: rect.left + window.pageXOffset + ( Number( pos.x ) / 100 ) * rect.width,
			top: rect.top + window.pageYOffset + ( Number( pos.y ) / 100 ) * rect.height,
		};
	}

	function percent( value ) {
		return Math.round( Math.min( 100, Math.max( 0, value ) ) * 100 ) / 100;
	}

	/* ------------------------------------------------------------------ pins. */

	function visible( thread ) {
		return state.showResolved || ! thread.is_resolved;
	}

	function pinLabel( thread, index ) {
		var parts = [ t.noteLabel + ' ' + ( index + 1 ), authorName( thread ), decode( thread.content ).slice( 0, 60 ) ];
		if ( thread.is_resolved ) {
			parts.push( t.resolved );
		}
		if ( ! thread.is_read || thread.unread_replies_count > 0 ) {
			parts.push( t.unread );
		}
		return parts.filter( Boolean ).join( ', ' );
	}

	function renderPins() {
		Object.keys( state.pins ).forEach( function ( key ) {
			if ( state.pins[ key ].parentNode ) {
				state.pins[ key ].parentNode.removeChild( state.pins[ key ] );
			}
		} );
		state.pins = {};
		if ( state.draftPin && state.draftPin.parentNode ) {
			state.draftPin.parentNode.removeChild( state.draftPin );
		}
		state.draftPin = null;

		if ( ! state.active ) {
			return;
		}

		state.threads.forEach( function ( thread, index ) {
			if ( ! visible( thread ) ) {
				return;
			}
			var pin = el( 'button', {
				type: 'button',
				class: 'obn-pin' + ( thread.is_resolved ? ' is-resolved' : '' ) + ( ! thread.is_read || thread.unread_replies_count > 0 ? ' is-unread' : '' ) + ( thread.is_public ? '' : ' is-private' ),
				'aria-label': pinLabel( thread, index ),
				'aria-haspopup': 'dialog',
				'aria-expanded': state.openId === thread.id ? 'true' : 'false',
				'data-note-id': String( thread.id ),
				text: String( index + 1 ),
			} );
			pin.addEventListener( 'click', function ( event ) {
				event.preventDefault();
				event.stopPropagation();
				openThread( thread.id, pin );
			} );
			state.pins[ thread.id ] = pin;
			layer.appendChild( pin );
		} );

		if ( state.composer ) {
			var draft = el( 'span', { class: 'obn-pin is-draft', 'aria-hidden': 'true', text: '+' } );
			state.composer.pin = draft;
			state.draftPin = draft;
			layer.appendChild( draft );
		}

		layout();
	}

	function place( node, point ) {
		node.style.left = Math.round( point.left ) + 'px';
		node.style.top = Math.round( point.top ) + 'px';
	}

	function layout() {
		layoutQueued = false;
		if ( ! state.active ) {
			return;
		}
		state.threads.forEach( function ( thread ) {
			var pin = state.pins[ thread.id ];
			if ( ! pin ) {
				return;
			}
			var point = position( thread );
			pin.hidden = ! point;
			if ( point ) {
				place( pin, point );
			}
		} );
		if ( state.composer && state.composer.pin ) {
			var spot = position( state.composer );
			state.composer.pin.hidden = ! spot;
			if ( spot ) {
				place( state.composer.pin, spot );
			}
		}
		positionPopover();
	}

	function queueLayout() {
		if ( ! layoutQueued ) {
			layoutQueued = true;
			window.requestAnimationFrame( layout );
		}
	}

	/* ------------------------------------------------------------------ popover (thread and composer). */

	function closePopover( restoreFocus ) {
		if ( popover && popover.parentNode ) {
			popover.parentNode.removeChild( popover );
		}
		popover = null;
		state.openId = null;
		state.composer = null;
		if ( restoreFocus && lastFocus && document.body.contains( lastFocus ) ) {
			lastFocus.focus();
		}
		Object.keys( state.pins ).forEach( function ( key ) {
			state.pins[ key ].setAttribute( 'aria-expanded', 'false' );
		} );
		if ( state.active ) {
			renderPins();
		}
	}

	function positionPopover() {
		if ( ! popover ) {
			return;
		}
		var point = null;
		if ( state.composer ) {
			point = position( state.composer );
		} else if ( state.openId ) {
			point = position( threadById( state.openId ) || {} );
		}
		if ( ! point ) {
			point = { left: window.pageXOffset + 24, top: window.pageYOffset + 24 };
		}
		var width = popover.offsetWidth || 320;
		var left = point.left + 18;
		var maxLeft = window.pageXOffset + document.documentElement.clientWidth - width - 8;
		left = Math.max( window.pageXOffset + 8, Math.min( left, maxLeft ) );
		place( popover, { left: left, top: Math.max( window.pageYOffset + 8, point.top - 12 ) } );
	}

	function makePopover( label ) {
		if ( popover && popover.parentNode ) {
			popover.parentNode.removeChild( popover );
		}
		popover = el( 'div', { class: 'obn-popover', role: 'dialog', 'aria-label': label, tabindex: '-1' } );
		popover.addEventListener( 'keydown', function ( event ) {
			if ( 'Escape' === event.key ) {
				event.stopPropagation();
				closePopover( true );
			}
		} );
		layer.appendChild( popover );
		return popover;
	}

	function textarea( label, placeholder ) {
		return el( 'textarea', { class: 'obn-text', rows: '3', 'aria-label': label, placeholder: placeholder, maxlength: '20000' } );
	}

	function button( text, className, handler ) {
		var node = el( 'button', { type: 'button', class: 'obn-button ' + ( className || '' ), text: text } );
		node.addEventListener( 'click', handler );
		return node;
	}

	function onCtrlEnter( area, submit ) {
		area.addEventListener( 'keydown', function ( event ) {
			if ( 'Enter' === event.key && ( event.ctrlKey || event.metaKey ) ) {
				event.preventDefault();
				submit();
			}
		} );
	}

	/** Composer for a new thread. */
	function openComposer( anchor, clientX, clientY ) {
		var rect = anchor.getBoundingClientRect();
		var holder = documentIdOf( anchor );
		if ( ! holder ) {
			say( t.noElement );
			return;
		}

		lastFocus = document.activeElement;
		state.openId = null;
		state.composer = {
			element_id: anchor.getAttribute( 'data-id' ),
			post_id: holder,
			position: {
				x: percent( ( ( clientX - rect.left ) / ( rect.width || 1 ) ) * 100 ),
				y: percent( ( ( clientY - rect.top ) / ( rect.height || 1 ) ) * 100 ),
			},
		};
		renderPins();

		var box = makePopover( t.newNote );
		var area = textarea( t.newNote, t.writeNote );
		var priv = el( 'input', { type: 'checkbox', id: 'obn-private' } );
		var errorLine = el( 'p', { class: 'obn-error', role: 'alert' } );

		function save() {
			var content = area.value.trim();
			if ( ! content ) {
				area.focus();
				return;
			}
			var body = {
				post_id: state.composer.post_id,
				element_id: state.composer.element_id,
				content: content,
				position: state.composer.position,
				route_url: cfg.route.url,
				route_title: cfg.route.title,
				mentioned_usernames: mentions( content ),
				is_public: ! priv.checked,
			};
			if ( cfg.route.post_id ) {
				body.route_post_id = cfg.route.post_id;
			}
			api( 'POST', '', body ).then( function ( data ) {
				var thread = data.data;
				state.threads.push( thread );
				state.composer = null;
				say( t.saved );
				closePopover( false );
				openThread( thread.id, null );
			} ).catch( function () {
				errorLine.textContent = t.saveError;
			} );
		}

		onCtrlEnter( area, save );
		box.appendChild( el( 'h2', { class: 'obn-title', text: t.newNote } ) );
		box.appendChild( area );
		box.appendChild( el( 'label', { class: 'obn-check', for: 'obn-private' }, [ priv, el( 'span', { text: t.onlyMe } ) ] ) );
		box.appendChild( errorLine );
		box.appendChild( el( 'div', { class: 'obn-actions' }, [
			button( t.save, 'is-primary', save ),
			button( t.cancel, '', function () {
				closePopover( true );
			} ),
		] ) );
		positionPopover();
		area.focus();
	}

	function markRead( thread ) {
		var ids = [ thread.id ];
		( thread.replies || [] ).forEach( function ( reply ) {
			if ( ! reply.is_read ) {
				ids.push( reply.id );
			}
		} );
		if ( thread.is_read && ! thread.unread_replies_count ) {
			return;
		}
		api( 'POST', '/read-status', { ids: ids } ).then( function () {
			thread.is_read = true;
			thread.unread_replies_count = 0;
			renderPins();
		} ).catch( function () {} );
	}

	function noteBlock( note ) {
		return el( 'div', { class: 'obn-note' }, [
			el( 'div', { class: 'obn-meta' }, [
				avatar( note.author ),
				el( 'strong', { text: authorName( note ) } ),
				el( 'time', { text: when( note.created_at ), datetime: String( note.created_at || '' ) } ),
			] ),
			el( 'p', { class: 'obn-content', text: decode( note.content ) } ),
		] );
	}

	/** Opens a thread: loads it with its replies and what the user may do with it. */
	function openThread( id, opener ) {
		lastFocus = opener || lastFocus || document.activeElement;
		state.composer = null;
		state.openId = id;

		api( 'GET', '/' + id ).then( function ( data ) {
			var thread = data.data;
			var known = threadById( id );
			if ( known ) {
				Object.keys( thread ).forEach( function ( key ) {
					known[ key ] = thread[ key ];
				} );
			}
			renderThread( known || thread );
			markRead( known || thread );
			renderPins();
		} ).catch( function () {
			state.openId = null;
			say( t.loadError );
		} );
	}

	function renderThread( thread ) {
		var box = makePopover( t.noteLabel + ' ' + authorName( thread ) );
		var can = thread.user_can || {};
		var errorLine = el( 'p', { class: 'obn-error', role: 'alert' } );
		var head = el( 'div', { class: 'obn-head' }, [
			el( 'h2', { class: 'obn-title', text: t.noteLabel + ( thread.is_resolved ? ' (' + t.resolved + ')' : '' ) + ( thread.is_public ? '' : ' (' + t.private + ')' ) } ),
			button( t.close, 'is-quiet', function () {
				closePopover( true );
			} ),
		] );
		head.lastChild.setAttribute( 'aria-label', t.close );
		head.lastChild.textContent = '×';

		box.appendChild( head );
		box.appendChild( noteBlock( thread ) );

		var replies = el( 'ul', { class: 'obn-replies', 'aria-label': t.replies } );
		( thread.replies || [] ).forEach( function ( reply ) {
			var item = el( 'li', {}, [ noteBlock( reply ) ] );
			if ( reply.user_can && reply.user_can.delete ) {
				item.appendChild( deleteButton( reply, false ) );
			}
			replies.appendChild( item );
		} );
		box.appendChild( replies );

		if ( cfg.canCreate ) {
			var area = textarea( t.writeReply, t.writeReply );
			var send = function () {
				var content = area.value.trim();
				if ( ! content ) {
					area.focus();
					return;
				}
				api( 'POST', '', {
					parent_id: thread.id,
					post_id: thread.post_id,
					element_id: thread.element_id,
					content: content,
					position: thread.position || { x: 0, y: 0 },
					mentioned_usernames: mentions( content ),
				} ).then( function () {
					say( t.saved );
					openThread( thread.id, lastFocus );
				} ).catch( function () {
					errorLine.textContent = t.saveError;
				} );
			};
			onCtrlEnter( area, send );
			box.appendChild( area );
			box.appendChild( el( 'div', { class: 'obn-actions' }, [ button( t.reply, 'is-primary', send ) ] ) );
		}

		var actions = el( 'div', { class: 'obn-actions' } );
		if ( can.edit ) {
			actions.appendChild( button( thread.is_resolved ? t.reopen : t.resolve, '', function () {
				api( 'PATCH', '/' + thread.id, { is_resolved: ! thread.is_resolved } ).then( function () {
					thread.is_resolved = ! thread.is_resolved;
					say( thread.is_resolved ? t.resolved : t.reopen );
					if ( thread.is_resolved && ! state.showResolved ) {
						closePopover( true );
					} else {
						openThread( thread.id, lastFocus );
					}
				} ).catch( function () {
					errorLine.textContent = t.saveError;
				} );
			} ) );
		}
		if ( can.delete ) {
			actions.appendChild( deleteButton( thread, true ) );
		}
		box.appendChild( errorLine );
		box.appendChild( actions );

		positionPopover();
		box.focus();
	}

	function deleteButton( note, isThread ) {
		var armed = false;
		var node = button( t.delete, 'is-danger', function () {
			if ( ! armed ) {
				armed = true;
				node.textContent = t.confirmDelete;
				return;
			}
			api( 'DELETE', '/' + note.id ).then( function () {
				say( t.deleted );
				if ( isThread ) {
					state.threads = state.threads.filter( function ( item ) {
						return item.id !== note.id;
					} );
					closePopover( true );
				} else {
					openThread( state.openId, lastFocus );
				}
			} ).catch( function () {
				say( t.saveError );
			} );
		} );
		return node;
	}

	/* ------------------------------------------------------------------ list panel (navigation between notes and pages). */

	function closeList() {
		if ( listPanel && listPanel.parentNode ) {
			listPanel.parentNode.removeChild( listPanel );
		}
		listPanel = null;
	}

	function openList() {
		closeList();
		listPanel = el( 'div', { class: 'obn-list', role: 'dialog', 'aria-label': t.allNotes, tabindex: '-1' } );
		listPanel.addEventListener( 'keydown', function ( event ) {
			if ( 'Escape' === event.key ) {
				closeList();
				allButton.focus();
			}
		} );

		var close = button( '×', 'is-quiet', function () {
			closeList();
			allButton.focus();
		} );
		close.setAttribute( 'aria-label', t.close );
		listPanel.appendChild( el( 'div', { class: 'obn-head' }, [ el( 'h2', { class: 'obn-title', text: t.allNotes } ), close ] ) );

		listPanel.appendChild( el( 'h3', { text: t.thisPage } ) );
		var here = el( 'ul', {} );
		state.threads.forEach( function ( thread, index ) {
			var link = el( 'button', { type: 'button', class: 'obn-link', text: ( index + 1 ) + '. ' + decode( thread.content ).slice( 0, 70 ) } );
			link.addEventListener( 'click', function () {
				var node = elementById( thread.element_id );
				if ( ! node ) {
					say( t.hidden );
					return;
				}
				if ( thread.is_resolved ) {
					state.showResolved = true;
				}
				node.scrollIntoView( { block: 'center' } );
				closeList();
				renderPins();
				openThread( thread.id, link );
			} );
			var item = el( 'li', {}, [ link ] );
			if ( thread.is_resolved ) {
				item.appendChild( el( 'span', { class: 'obn-tag', text: t.resolved } ) );
			}
			here.appendChild( item );
		} );
		listPanel.appendChild( state.threads.length ? here : el( 'p', { text: t.noNotes } ) );

		listPanel.appendChild( el( 'h3', { text: t.otherPages } ) );
		var others = el( 'ul', {} );
		( state.summary || [] ).forEach( function ( row ) {
			if ( row.url === cfg.route.url ) {
				return;
			}
			var href = row.full_url || '';
			if ( ! /^https?:\/\//i.test( href ) ) {
				return;
			}
			others.appendChild( el( 'li', {}, [
				el( 'a', { href: href, text: ( row.title || row.url || href ) + ' (' + row.notes_count + ')' } ),
			] ) );
		} );
		listPanel.appendChild( others.children.length ? others : el( 'p', { text: t.noOther } ) );

		root.appendChild( listPanel );
		listPanel.focus();
	}

	/* ------------------------------------------------------------------ toolbar and mode. */

	var allButton;

	function buildBar() {
		bar = el( 'div', { class: 'obn-bar', role: 'toolbar', 'aria-label': t.toolbar } );

		if ( cfg.canCreate ) {
			addButton = button( t.addNote, 'is-toggle', function () {
				state.adding = ! state.adding;
				addButton.setAttribute( 'aria-pressed', state.adding ? 'true' : 'false' );
				document.documentElement.classList.toggle( 'obn-adding', state.adding );
			} );
			addButton.setAttribute( 'aria-pressed', 'true' );
			bar.appendChild( addButton );
		}

		var resolved = el( 'input', { type: 'checkbox', id: 'obn-resolved' } );
		resolved.addEventListener( 'change', function () {
			state.showResolved = resolved.checked;
			renderPins();
		} );
		bar.appendChild( el( 'label', { class: 'obn-check', for: 'obn-resolved' }, [ resolved, el( 'span', { text: t.showResolved } ) ] ) );

		allButton = button( t.allNotes, '', function () {
			if ( listPanel ) {
				closeList();
				return;
			}
			loadSummary().then( openList );
		} );
		bar.appendChild( allButton );

		bar.appendChild( button( t.turnOff, 'is-quiet', function () {
			setActive( false );
			if ( toggleButton ) {
				toggleButton.focus();
			}
		} ) );
	}

	function loadThreads() {
		return api( 'GET', '', null, { route_url: cfg.route.url, parent_id: 0, order_by: 'created_at', order: 'asc' } ).then( function ( data ) {
			state.threads = ( data && data.data ) || [];
			renderPins();
		} ).catch( function () {
			say( t.loadError );
		} );
	}

	function loadSummary() {
		return api( 'GET', '/summary' ).then( function ( data ) {
			state.summary = ( data && data.data ) || [];
		} ).catch( function () {
			state.summary = [];
		} );
	}

	// In the editor preview the editor's main menu holds the Notes entry and shows whether Notes is on.
	function inEditorMenu() {
		try {
			return window.parent !== window && !! window.parent.openbuilderNotesInMenu;
		} catch ( e ) {
			return false;
		}
	}

	function tellEditor() {
		if ( ! inEditorMenu() ) {
			return;
		}
		try {
			window.parent.dispatchEvent( new window.parent.CustomEvent( 'openbuilder-notes:state', { detail: { active: state.active } } ) );
		} catch ( e ) {}
	}

	function setActive( on, silent ) {
		state.active = on;
		tellEditor();
		try {
			window.sessionStorage.setItem( STORE_KEY, on ? '1' : '0' );
		} catch ( e ) {}

		document.documentElement.classList.toggle( 'obn-active', on );
		document.documentElement.classList.toggle( 'obn-adding', on && state.adding && cfg.canCreate );

		var adminNode = document.querySelector( '#wp-admin-bar-openbuilder_notes > a' );
		if ( adminNode ) {
			adminNode.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
		}
		if ( toggleButton ) {
			toggleButton.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
		}

		if ( on ) {
			if ( ! bar ) {
				buildBar();
			}
			root.appendChild( bar );
			if ( ! silent ) {
				say( t.notesOn );
			}
			return loadThreads();
		}

		closePopover( false );
		closeList();
		if ( bar && bar.parentNode ) {
			bar.parentNode.removeChild( bar );
		}
		renderPins();
		if ( ! silent ) {
			say( t.notesOff );
		}
		return Promise.resolve();
	}

	function toggle() {
		return setActive( ! state.active );
	}

	/* ------------------------------------------------------------------ page events. */

	function onPageClick( event ) {
		if ( ! state.active || ! state.adding || ! cfg.canCreate ) {
			return;
		}
		if ( event.target.closest && event.target.closest( '.obn-root, .obn-layer, #wpadminbar' ) ) {
			return;
		}
		if ( 0 !== event.button ) {
			return;
		}
		event.preventDefault();
		event.stopPropagation();
		event.stopImmediatePropagation();

		var anchor = anchorFor( event.target, event.clientY );
		if ( ! anchor ) {
			say( t.noElement );
			return;
		}
		openComposer( anchor, event.clientX, event.clientY );
	}

	function hashCommand() {
		var hash = decodeURIComponent( window.location.hash || '' );
		var prefix = '#e:run:notes/open?';
		if ( 0 !== hash.indexOf( prefix ) ) {
			return null;
		}
		try {
			var args = JSON.parse( hash.slice( prefix.length ) );
			return args && args.id ? parseInt( args.id, 10 ) : null;
		} catch ( e ) {
			return null;
		}
	}

	function openFromHash() {
		var id = hashCommand();
		if ( ! id ) {
			return;
		}
		setActive( true, true ).then( function () {
			if ( threadById( id ) ) {
				var thread = threadById( id );
				var node = elementById( thread.element_id );
				if ( thread.is_resolved ) {
					state.showResolved = true;
					renderPins();
				}
				if ( node ) {
					node.scrollIntoView( { block: 'center' } );
				}
				openThread( id, null );
			}
		} );
	}

	function init() {
		root = el( 'div', { class: 'obn-root' } );
		layer = el( 'div', { class: 'obn-layer' } );
		live = el( 'div', { class: 'obn-live', role: 'status', 'aria-live': 'polite' } );
		root.appendChild( live );
		document.body.appendChild( root );
		document.body.appendChild( layer );
		if ( cfg.rtl ) {
			root.setAttribute( 'dir', 'rtl' );
		}

		// The admin bar item when there is one, the editor's main menu in the editor preview, else a floating button.
		var adminNode = document.querySelector( '#wp-admin-bar-openbuilder_notes > a' );
		if ( inEditorMenu() ) {
			toggleButton = null;
		} else if ( adminNode ) {
			adminNode.setAttribute( 'role', 'button' );
			adminNode.setAttribute( 'aria-pressed', 'false' );
			adminNode.addEventListener( 'click', function ( event ) {
				event.preventDefault();
				toggleButton = adminNode;
				toggle();
			} );
			toggleButton = adminNode;
		} else {
			toggleButton = button( t.notes, 'obn-toggle', toggle );
			toggleButton.setAttribute( 'aria-pressed', 'false' );
			root.appendChild( toggleButton );
		}

		window.addEventListener( 'click', onPageClick, true );
		window.addEventListener( 'resize', queueLayout );
		window.addEventListener( 'load', queueLayout );
		window.addEventListener( 'hashchange', openFromHash );
		if ( window.ResizeObserver ) {
			new window.ResizeObserver( queueLayout ).observe( document.documentElement );
		}
		document.addEventListener( 'keydown', function ( event ) {
			if ( 'Escape' === event.key && state.active && ( popover || listPanel ) ) {
				closePopover( true );
				closeList();
			}
		} );

		var stored = null;
		try {
			stored = window.sessionStorage.getItem( STORE_KEY );
		} catch ( e ) {}

		if ( hashCommand() ) {
			openFromHash();
		} else if ( '1' === stored ) {
			setActive( true, true );
		}
		tellEditor();
	}

	window.openbuilderNotesApp = { toggle: toggle, state: state, reload: loadThreads };

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}() );
