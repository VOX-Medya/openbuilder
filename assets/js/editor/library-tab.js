( function ( $ ) {
	'use strict';

	const __ = ( window.wp && window.wp.i18n && window.wp.i18n.__ ) ? window.wp.i18n.__ : function ( text ) { return text; };
	const tabId = 'templates/openbuilder';
	const action = 'openbuilder_library_templates';
	let templates = [];
	let selected = null;
	let pending = false;

	function escapeHtml( value ) {
		return String( value || '' ).replace( /[&<>"']/g, function ( character ) {
			return {
				'&': '&amp;',
				'<': '&lt;',
				'>': '&gt;',
				'"': '&quot;',
				"'": '&#039;',
			}[ character ];
		} );
	}

	function modelFor( template ) {
		return new Backbone.Model( template );
	}

	function templateMatches( template, category, search ) {
		const text = [ template.title, template.category, ...( template.tags || [] ) ].join( ' ' ).toLowerCase();
		return ( ! category || template.category === category ) && ( ! search || text.includes( search.toLowerCase() ) );
	}

	function render() {
		const library = $e.components.get( 'library' );
		const view = library && library.manager && library.manager.layout && library.manager.layout.modalContent.currentView;
		const container = view && view.$childViewContainer;
		if ( ! container || ! container.length ) {
			return;
		}

		const categoryValue = container.find( '.ob-library-category' ).val() || '';
		const searchValue = container.find( '.ob-library-search' ).val() || '';
		const activeFilter = container.find( '.ob-library-search, .ob-library-category' ).filter( function () {
			return this === document.activeElement;
		} );
		const activeFilterClass = activeFilter.hasClass( 'ob-library-search' ) ? '.ob-library-search' : ( activeFilter.length ? '.ob-library-category' : '' );
		const selectionStart = activeFilter.length && activeFilter[ 0 ].selectionStart;
		const selectionEnd = activeFilter.length && activeFilter[ 0 ].selectionEnd;
		const categories = Array.from( new Set( templates.map( ( template ) => template.category ).filter( Boolean ) ) ).sort();
		const options = [ '<option value=""' + ( categoryValue ? '' : ' selected' ) + '>' + escapeHtml( __( 'All categories', 'openbuilder' ) ) + '</option>' ].concat(
			categories.map( ( category ) => '<option value="' + escapeHtml( category ) + '"' + ( category === categoryValue ? ' selected' : '' ) + '>' + escapeHtml( category ) + '</option>' )
		);
		const visible = templates.filter( ( template ) => templateMatches( template, categoryValue, searchValue ) );
		const cards = visible.map( ( template ) => {
			const active = selected && selected.template_id === template.template_id ? ' is-selected' : '';
			const image = template.thumbnail ? '<img src="' + escapeHtml( template.thumbnail ) + '" alt="">' : '';
			return '<button type="button" class="ob-library-card' + active + '" data-template-id="' + escapeHtml( template.template_id ) + '">' +
				image + '<span>' + escapeHtml( template.title ) + '</span></button>';
		} ).join( '' );
		const preview = selected ? '<div class="ob-library-preview"><img src="' + escapeHtml( selected.thumbnail ) + '" alt="' + escapeHtml( selected.title ) + '">' +
			'<div class="ob-library-preview__details"><h2>' + escapeHtml( selected.title ) + '</h2><p>' + escapeHtml( selected.category ) + '</p>' +
			'<button type="button" class="elementor-button elementor-button-success ob-library-insert">' + escapeHtml( __( 'Insert', 'openbuilder' ) ) + '</button></div></div>' :
			'<p class="ob-library-empty">' + escapeHtml( __( 'Choose a template to preview it.', 'openbuilder' ) ) + '</p>';

		container.html(
			'<section class="ob-library-browser" aria-label="' + escapeHtml( __( 'OpenBuilder templates', 'openbuilder' ) ) + '">' +
			'<div class="ob-library-toolbar"><select class="ob-library-category" aria-label="' + escapeHtml( __( 'Filter by category', 'openbuilder' ) ) + '">' + options.join( '' ) + '</select>' +
			'<input class="ob-library-search" type="search" value="' + escapeHtml( searchValue ) + '" placeholder="' + escapeHtml( __( 'Search templates', 'openbuilder' ) ) + '" aria-label="' + escapeHtml( __( 'Search templates', 'openbuilder' ) ) + '"></div>' +
			'<div class="ob-library-content"><div class="ob-library-grid">' + ( cards || '<p class="ob-library-empty">No templates match your filters.</p>' ) + '</div>' +
			'<div class="ob-library-preview-area">' + preview + '</div></div>' +
			( pending ? '<p class="ob-library-status" role="status">Loading templates...</p>' : '' ) +
			'</section>'
		);
		if ( activeFilterClass ) {
			const restoredFilter = container.find( activeFilterClass )[ 0 ];
			restoredFilter.focus();
			if ( '.ob-library-search' === activeFilterClass && null !== selectionStart ) {
				restoredFilter.setSelectionRange( selectionStart, selectionEnd );
			}
		}
	}

	function loadTemplates() {
		if ( pending || templates.length ) {
			render();
			return;
		}
		pending = true;
		render();
		elementorCommon.ajax.addRequest( action, {
			success: function ( result ) {
				templates = Array.isArray( result ) ? result : [];
				pending = false;
				selected = templates[ 0 ] || null;
				render();
			},
			error: function () {
				pending = false;
				const library = $e.components.get( 'library' );
				const view = library && library.manager && library.manager.layout && library.manager.layout.modalContent.currentView;
				const container = view && view.$childViewContainer;
				if ( container && container.length ) {
					container.html( '<p class="ob-library-error" role="alert">Unable to load OpenBuilder templates. Please try again.</p>' );
				}
			},
		} );
	}

	function registerTab() {
		const library = window.$e && $e.components && $e.components.get( 'library' );
		if ( ! library || library.hasTab( tabId ) ) {
			return;
		}

		const originalRenderTab = library.renderTab;
		library.addTab( tabId, { title: 'OpenBuilder', filter: { source: 'openbuilder' } }, 2 );
		library.renderTab = function ( tab, args ) {
			// Elementor's own toolbar and footer banner belong to its tabs; hide them on ours.
			$( '#elementor-template-library-modal' ).toggleClass( 'ob-library-active', tab === tabId );
			if ( tab !== tabId ) {
				return originalRenderTab.call( this, tab, args );
			}
			this.currentTab = tab;
			this.trackLibraryNavigation( tab, 'OpenBuilder' );
			loadTemplates();
		};
	}

	$( function () {
		if ( window.elementor && elementor.on ) {
			elementor.on( 'document:loaded', registerTab );
			registerTab();
		}
	} );

	$( document ).on( 'input change', '.ob-library-search, .ob-library-category', function () {
		render();
	} );

	$( document ).on( 'click', '.ob-library-card', function () {
		const id = $( this ).data( 'template-id' );
		selected = templates.find( ( template ) => template.template_id === id ) || null;
		render();
	} );

	$( document ).on( 'click', '.ob-library-insert', function () {
		if ( ! selected ) {
			return;
		}
		$e.run( 'library/insert-template', { model: modelFor( selected ) } );
	} );
} )( jQuery );
