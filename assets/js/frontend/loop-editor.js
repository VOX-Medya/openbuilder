/**
 * OpenBuilder: editor helpers of the loop widgets.
 *
 * - `template_query` control: the template search field with buttons that
 *   create a loop item template and edit it in the current editor.
 * - Taxonomy filter: lists the loop grids of the page in "Selected element"
 *   and the taxonomies of the chosen grid's post type in "Taxonomy".
 */
( function ( $, window ) {
	'use strict';
	// Elementor may announce elementor:init before this script runs (a preloaded document opens at once),
	// so run as well when the editor already has its document, once.
	function onEditorInit( callback ) {
		var done = false;
		function run() {
			if ( ! done ) {
				done = true;
				callback();
			}
		}
		window.jQuery( window ).on( 'elementor:init', run );
		if ( window.elementor && window.elementor.documents && window.elementor.documents.getCurrent && window.elementor.documents.getCurrent() ) {
			run();
		}
	}


	var config = window.OpenBuilderLoopEditor || {};
	var workflowBusy = false;
	var previewObserver;
	var previewDocument;
	var previewRefreshPending = false;

	/**
	 * Loop grid widgets of the current document, depth first.
	 *
	 * @return {Array} Backbone models.
	 */
	function findLoopGrids() {
		var found = [];
		var walk = function ( collection ) {
			if ( ! collection || ! collection.each ) {
				return;
			}
			collection.each( function ( model ) {
				if ( 'loop-grid' === model.get( 'widgetType' ) ) {
					found.push( model );
				}
				walk( model.get( 'elements' ) );
			} );
		};

		walk( window.elementor.elements );
		return found;
	}

	function gridLabel( model ) {
		var settings = model.get( 'settings' );
		var title = settings && settings.get( '_title' );
		return ( title || 'Loop Grid' ) + ' (#' + model.get( 'id' ) + ')';
	}

	/**
	 * Post type queried by a loop grid; taxonomy loops list every taxonomy.
	 *
	 * @param {Object} model Loop grid model.
	 * @return {string}
	 */
	function gridPostType( model ) {
		var settings = model.get( 'settings' );
		var skin = settings.get( '_skin' ) || 'post';
		if ( 'post_taxonomy' === skin ) {
			return 'any';
		}
		return settings.get( skin + '_query_post_type' ) || 'post';
	}

	function setOptions( panel, controlName, options, model ) {
		var view = panel.getCurrentPageView && panel.getCurrentPageView().getControlViewByName
			? panel.getCurrentPageView().getControlViewByName( controlName )
			: null;
		var control = view ? view.model : null;
		var value = model.get( 'settings' ).get( controlName );

		if ( ! control ) {
			return;
		}
		options = $.extend( { '': control.get( 'options' )[ '' ] || '—' }, options );
		if ( value && ! options[ value ] ) {
			options[ value ] = value;
		}
		control.set( 'options', options );
		view.render();
	}

	function fillTaxonomies( panel, model ) {
		var gridId = model.get( 'settings' ).get( 'selected_element' );
		var grid = findLoopGrids().filter( function ( item ) {
			return item.get( 'id' ) === gridId;
		} )[ 0 ];

		if ( ! grid ) {
			setOptions( panel, 'taxonomy', {}, model );
			return;
		}

		window.elementorCommon.ajax.addRequest( 'openbuilder_loop_taxonomies', {
			data: { post_type: gridPostType( grid ) },
			success: function ( options ) {
				setOptions( panel, 'taxonomy', options || {}, model );
			},
		} );
	}

	function fillFilterControls( panel, model ) {
		var grids = {};

		findLoopGrids().forEach( function ( grid ) {
			grids[ grid.get( 'id' ) ] = gridLabel( grid );
		} );

		setOptions( panel, 'selected_element', grids, model );
		fillTaxonomies( panel, model );
	}

	function showWorkflowError() {
		window.elementorCommon.dialogsManager.createWidget( 'alert', { message: config.error } ).show();
	}

	/** Render editor-only placeholders, including AJAX renders and document switches. */
	function refreshPreview() {
		var elementor = window.elementor;
		var contents = elementor.$previewContents && elementor.$previewContents[ 0 ];
		if ( ! contents || ! contents.body ) {
			return;
		}
		if ( previewDocument !== contents ) {
			if ( previewObserver ) {
				previewObserver.disconnect();
			}
			previewDocument = contents;
			previewObserver = new MutationObserver( function () {
				if ( previewRefreshPending ) {
					return;
				}
				previewRefreshPending = true;
				window.setTimeout( function () {
					previewRefreshPending = false;
					refreshPreview();
				}, 0 );
			} );
			previewObserver.observe( contents.body, { childList: true, subtree: true } );
			$( contents ).on( 'click.obLoop', '.ob-loop-cta__create', function ( event ) {
				event.preventDefault();
				var widget = this.closest( '.elementor-widget' );
				// Let the editor's widget click handler select this widget first.
				window.setTimeout( function () {
					var page = elementor.getPanelView().getCurrentPageView();
					var view = page && page.getOption && page.getOption( 'editedElementView' );
					if ( ! view || view.model.get( 'id' ) !== widget.getAttribute( 'data-id' ) ) {
						return;
					}
					page.activateSection( 'section_layout' )._renderChildren();
					var control = page.getControlViewByName( 'template_id' );
					if ( control && control.createTemplate ) {
						control.createTemplate();
					}
				}, 0 );
			} );
		}
		contents.querySelectorAll( '.e-loop-empty-view__wrapper' ).forEach( function ( wrapper ) {
			if ( wrapper.querySelector( '.ob-loop-cta' ) ) {
				return;
			}
			var widget = wrapper.closest( '.elementor-widget' );
			var type = widget && widget.getAttribute( 'data-widget_type' );
			var name = type && type.split( '.' )[ 0 ];
			if ( [ 'loop-grid', 'loop-carousel' ].indexOf( name ) < 0 ) {
				return;
			}
			wrapper.innerHTML = window.Marionette.Renderer.render( '#tmpl-ob-' + name + '-cta' );
		} );
		var current = elementor.documents.getCurrent();
		var initialId = parseInt( elementor.config.initial_document.id, 10 );
		var isLoop = current && 'loop-item' === current.config.type && parseInt( current.config.id, 10 ) !== initialId;
		contents.querySelectorAll( '.ob-loop-back' ).forEach( function ( handle ) {
			if ( ! isLoop || ! current.$element || handle.parentNode !== current.$element[ 0 ] ) {
				handle.remove();
			}
		} );
		if ( ! isLoop || ! current.$element || ! current.$element.length || current.$element.children( '.ob-loop-back' ).length ) {
			return;
		}
		var button = contents.createElement( 'button' );
		button.type = 'button';
		button.className = 'ob-loop-back elementor-document-save-back-handle';
		var icon = contents.createElement( 'i' );
		icon.className = 'eicon-arrow-left';
		icon.setAttribute( 'aria-hidden', 'true' );
		button.appendChild( icon );
		button.appendChild( contents.createTextNode( ' ' + config.back ) );
		button.addEventListener( 'click', async function ( event ) {
			event.preventDefault();
			event.stopPropagation();
			if ( workflowBusy ) {
				return;
			}
			workflowBusy = true;
			window.$e.internal( 'panel/state-loading' );
			try {
				await window.$e.run( 'editor/documents/switch', { id: initialId, mode: 'save' } );
			} catch ( error ) {
				showWorkflowError();
			} finally {
				workflowBusy = false;
				window.$e.internal( 'panel/state-ready' );
				refreshPreview();
			}
		} );
		current.$element[ 0 ].prepend( button );
	}

	/** The core library owns its tabs; restore them when leaving a loop document. */
	function registerLibraryHooks() {
		var api = window.$e;
		class LoopLibraryOpen extends api.modules.hookUI.After {
			getCommand() { return 'editor/documents/open'; }
			getId() { return 'openbuilder-loop-library-open'; }
			getConditions( args ) {
				var document = window.elementor.documents.get( args.id );
				return document && 'loop-item' === document.config.type;
			}
			apply( args ) {
				var library = api.components.get( 'library' );
				var document = window.elementor.documents.get( args.id );
				var settings = document.config.settings.settings;
				library.addTab( 'templates/loop-items', {
					title: config.loop,
					filter: { source: 'remote', type: 'lb', subtype: settings.source || 'post' },
				}, 0 );
				library.removeTab( 'templates/blocks' );
				library.removeTab( 'templates/pages' );
			}
		}
		class LoopLibraryUnload extends api.modules.hookUI.After {
			getCommand() { return 'editor/documents/unload'; }
			getId() { return 'openbuilder-loop-library-unload'; }
			getConditions( args ) { return args.document && 'loop-item' === args.document.config.type; }
			apply() {
				var library = api.components.get( 'library' );
				library.removeTab( 'templates/loop-items' );
				library.addTab( 'templates/blocks' );
				library.addTab( 'templates/pages' );
			}
		}
		api.hooks.registerUIAfter( new LoopLibraryOpen() );
		api.hooks.registerUIAfter( new LoopLibraryUnload() );
	}

	onEditorInit( function () {
		var elementor = window.elementor;
		var QueryView = elementor.getControlView( 'query' ) || elementor.modules.controls.Select2;

		var TemplateQueryView = QueryView.extend( {
			ui: function () {
				var ui = QueryView.prototype.ui.apply( this, arguments );
				ui.actionButtons = '.elementor-template-query-control-actions [data-action]';
				return ui;
			},

			events: function () {
				var events = QueryView.prototype.events.apply( this, arguments );
				events[ 'click @ui.actionButtons' ] = 'onActionClick';
				return events;
			},

			onActionClick: function ( event ) {
				event.preventDefault();
				this.confirmAction( event.currentTarget.getAttribute( 'data-action' ) );
			},

			createTemplate: function () {
				this.confirmAction( 'new' );
			},

			confirmAction: function ( action ) {
				var self = this;
				if ( workflowBusy || ( 'edit' === action && ! this.getControlValue() ) ) {
					return;
				}
				if ( this.saveDialog ) {
					this.saveDialog.destroy();
				}
				this.saveDialog = window.elementorCommon.dialogsManager.createWidget( 'confirm', {
					headerMessage: config.saveTitle,
					message: config.savePrompt,
					position: { my: 'center center', at: 'center center' },
					strings: { confirm: config.save, cancel: config.discard },
					onConfirm: function () {
						self.performAction( action );
					},
				} );
				this.saveDialog.show();
			},

			performAction: async function ( action ) {
				if ( workflowBusy ) {
					return;
				}
				workflowBusy = true;
				window.$e.internal( 'panel/state-loading' );
				try {
					var id = 'new' === action ? await this.createAndSetTemplate() : this.getControlValue();
					await this.afterAction( action, id );
				} catch ( error ) {
					showWorkflowError();
				} finally {
					workflowBusy = false;
					window.$e.internal( 'panel/state-ready' );
				}
			},

			createAndSetTemplate: async function () {
				var actions = this.model.get( 'actions' );
				var container = this.options.container;
				var settings = container.settings;
				if ( container.args && 'repeater' === container.args.type ) {
					settings = container.renderer.args.settings;
				}
				var template = await window.$e.data.create( 'library/templates', {
					type: actions.new.document_config.type,
					page_settings: { source: settings.get( '_skin' ) || 'post' },
				} );
				var id = parseInt( template.data.template_id, 10 );
				if ( ! id ) {
					throw new Error( 'Missing template ID' );
				}
				this.setValue( id );
				return id;
			},

			switchDocument: async function ( id ) {
				await window.$e.run( 'editor/documents/switch', { id: parseInt( id, 10 ), mode: 'save' } );
				var current = elementor.documents.getCurrent();
				var attributes = current.config.container_attributes;
				if ( attributes && attributes.class ) {
					current.$element.addClass( attributes.class );
				}
				refreshPreview();
			},

			afterAction: function ( action, id ) {
				var actions = this.model.get( 'actions' );
				if ( 'switch_document' === actions[ action ].after_action ) {
					return this.switchDocument( id );
				}
				// Alternate repeater templates retain their configured redirect action.
				window.open( elementor.config.admin_url + 'post.php?action=elementor&post=' + encodeURIComponent( id ), '_blank', 'noopener' );
			},

			onReady: function () {
				QueryView.prototype.onReady.apply( this, arguments );
				this.toggleEdit();
			},

			onBaseInputChange: function () {
				QueryView.prototype.onBaseInputChange.apply( this, arguments );
				this.toggleEdit();
			},

			toggleEdit: function () {
				var hasTemplate = !! this.getControlValue();
				this.$el.find( '[data-action="edit"]' ).toggle( hasTemplate );
				this.$el.find( '[data-action="new"]' ).toggle( ! hasTemplate );
			},
		} );

		elementor.addControlView( 'template_query', TemplateQueryView );
		registerLibraryHooks();
		elementor.on( 'preview:loaded document:loaded', refreshPreview );

		elementor.hooks.addAction( 'panel/open_editor/widget/taxonomy-filter', function ( panel, model ) {
			var settings = model.get( 'settings' );

			fillFilterControls( panel, model );

			if ( model.obLoopFilterBound ) {
				return;
			}
			model.obLoopFilterBound = true;
			settings.on( 'change:selected_element', function () {
				fillTaxonomies( elementor.getPanelView(), model );
			} );
		} );
	} );
}( jQuery, window ) );
