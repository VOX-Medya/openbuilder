/**
 * Global widgets in the editor: "Save as a global" in a widget's context menu, the Global tab of the
 * elements panel and inserting a saved global widget. Same behaviour, command names and data command as
 * Elementor Pro's global-widget module ($e namespace `document/global`, endpoint `global-widget/templates`).
 * Editing a global widget in one place (every change to an instance updates the other instances at once, and
 * the shared template is saved with the page), the locked panel page of an instance and unlinking one instance
 * mirror Pro's `document/global` commands: `unlink`, the internal `save-templates` and the settings hooks.
 */
( function () {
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


	// With Elementor Pro in the editor, Pro handles global widgets itself.
	if ( window.elementorPro ) {
		return;
	}

	const settings = window.openBuilderGlobalWidgets || {};
	const i18n = window.wp && window.wp.i18n ? window.wp.i18n : { __: ( text ) => text };
	const __ = i18n.__;
	const CACHE_ROOT = 'document/global/global-widget/templates/';

	/**
	 * The module: panel collection, element models and the editor hooks.
	 */
	const globalWidgets = {
		settings,
		panelWidgets: null,

		cacheKey( id ) {
			return CACHE_ROOT + id;
		},

		/**
		 * The real widget type of a global widget template (an instance saved on the server reads `global`).
		 *
		 * @param {number|string} id    Template ID.
		 * @param {string}        [own] Widget type the instance reports.
		 * @return {string|undefined} Widget type.
		 */
		templateWidgetType( id, own ) {
			const listed = settings.widget_templates && settings.widget_templates[ id ];
			if ( listed && listed.widgetType ) {
				return listed.widgetType;
			}
			const component = window.$e.components.get( 'document/global' );
			const cached = component ? window.$e.data.getCache( component, this.cacheKey( id ) ) : null;
			if ( cached && cached.widgetType && 'global' !== cached.widgetType ) {
				return cached.widgetType;
			}
			return 'global' !== own ? own : undefined;
		},

		addGlobalWidget( templateId, templateData ) {
			return this.panelWidgets.add( this.createGlobalModel( templateId, templateData ) );
		},

		createGlobalModel( templateId, templateData ) {
			const widget = window.elementor.widgetsCache[ templateData.widgetType ] || {};
			const data = Object.assign( {}, templateData, {
				id: templateId,
				categories: [],
				icon: widget.icon,
				widgetType: templateData.widgetType,
				custom: { templateID: templateId },
			} );
			const model = new window.elementor.modules.elements.models.Element( data );
			model.set( 'id', templateId );
			return model;
		},

		/**
		 * Instances (elements with a `templateID`) get their own view and model.
		 */
		setWidgetType() {
			const hooks = window.elementor.hooks;
			hooks.addFilter( 'element/view', ( DefaultView, model ) => {
				return model.get( 'templateID' ) ? globalWidgets.getView() : DefaultView;
			} );
			hooks.addFilter( 'element/model', ( DefaultModel, attrs ) => {
				return attrs.templateID ? globalWidgets.getModel() : DefaultModel;
			} );
		},

		getView() {
			if ( ! this.View ) {
				const WidgetView = window.elementor.modules.elements.views.Widget;
				this.View = class extends WidgetView {
					className() {
						return super.className() + ' elementor-global-widget elementor-global-' + this.model.get( 'templateID' );
					}

					addInlineEditingAttributes() {}

					unlink() {
						window.$e.run( 'document/global/unlink', { container: this.getContainer() } );
					}

					onEditRequest() {
						window.$e.route( 'panel/editor/global', { view: this } );
					}

					getContextMenuGroups() {
						return super.getContextMenuGroups().filter( ( group ) => 'save' !== group.name );
					}

					getContainer() {
						if ( this.container ) {
							return this.container;
						}
						const container = super.getContainer();
						container.label = container.label + ' (' + __( 'global', 'openbuilder' ) + ')';
						return container;
					}

					render() {
						super.render();
						setTimeout( this.removeInlineAddingAttributes.bind( this ) );
					}

					// The server renders the original widget, which adds inline editing markup the instance must not have.
					removeInlineAddingAttributes() {
						const node = this.el.querySelector( '.elementor-inline-editing' );
						if ( node ) {
							node.classList.remove( 'elementor-inline-editing' );
						}
					}
				};
			}
			return this.View;
		},

		getModel() {
			if ( ! this.Model ) {
				const ElementModel = window.elementor.modules.elements.models.Element;
				this.Model = class extends ElementModel {
					initialize( ...args ) {
						// A saved instance reports `global`: the editor works with the real widget type (its controls),
						// like an instance linked in this session. The server turns it back into `global` on save.
						if ( 'global' === this.get( 'widgetType' ) ) {
							const type = globalWidgets.templateWidgetType( this.get( 'templateID' ) ) || this.get( 'originalWidgetType' );
							if ( type && 'global' !== type ) {
								this.set( 'widgetType', type, { silent: true } );
							}
						}
						super.initialize( ...args );
					}

					initSettings() {
						if ( window.$e.commands.is( 'document/elements/create' ) ) {
							this.initSettingsFromTemplate();
							return;
						}
						super.initSettings();
					}

					initEditSettings() {
						super.initEditSettings();
						this.get( 'editSettings' ).set( 'editTab', 'global' );
					}

					initSettingsFromTemplate() {
						const id = this.get( 'templateID' );
						const component = window.$e.components.get( 'document/global' );
						const data = window.$e.data.getCache( component, globalWidgets.cacheKey( id ) ) || this.attributes;
						const model = globalWidgets.createGlobalModel( id, data );
						this.set( 'settings', model.get( 'settings' ) );
						window.elementorFrontend.config.elements.data[ this.cid ] = this.get( 'settings' );
					}
				};
			}
			return this.Model;
		},

		/**
		 * Whether the current user may change the shared definition of a template.
		 *
		 * @param {number|string} id Template ID.
		 * @return {boolean} True if the user may.
		 */
		canEditTemplate( id ) {
			const ids = settings.editable_ids;
			return ! Array.isArray( ids ) || ids.map( Number ).includes( parseInt( id ) );
		},

		/**
		 * The locked panel page of an instance: Edit (selects it for real editing) and Unlink.
		 */
		addPanelPage() {
			const Marionette = window.Marionette;
			const PanelPage = Marionette.ItemView.extend( {
				id: 'elementor-panel-global-widget',
				template: '#tmpl-elementor-panel-global-widget',
				ui: {
					editButton: '#elementor-global-widget-locked-edit .elementor-button',
					unlinkButton: '#elementor-global-widget-locked-unlink .elementor-button',
					loading: '#elementor-global-widget-loading',
				},
				events: {
					'click @ui.editButton': 'onEditButtonClick',
					'click @ui.unlinkButton': 'onUnlinkButtonClick',
				},
				initialize() {
					let dialog;
					this.getUnlinkDialog = () => {
						if ( ! dialog ) {
							dialog = this.buildUnlinkDialog();
						}
						return dialog;
					};
				},
				onRender() {
					const view = this.getOption( 'editedView' );
					if ( view && ! globalWidgets.canEditTemplate( view.model.get( 'templateID' ) ) ) {
						this.$el.find( '#elementor-global-widget-locked-edit' ).remove();
					}
				},
				buildUnlinkDialog() {
					const self = this;
					return window.elementorCommon.dialogsManager.createWidget( 'confirm', {
						id: 'elementor-global-widget-unlink-dialog',
						headerMessage: __( 'Unlink Widget', 'openbuilder' ),
						message: __( "This will make the widget stop being global. It'll be reverted into being just a regular widget.", 'openbuilder' ),
						position: { my: 'center center', at: 'center center' },
						strings: {
							confirm: __( 'Unlink', 'openbuilder' ),
							cancel: __( 'Cancel', 'openbuilder' ),
						},
						onConfirm() {
							self.getOption( 'editedView' ).unlink();
						},
					} );
				},
				onEditButtonClick() {
					window.$e.run( 'document/elements/select', { container: this.getOption( 'editedView' ).getContainer() } );
				},
				onUnlinkButtonClick() {
					this.getUnlinkDialog().show();
				},
			} );
			window.elementor.getPanelView().addPage( 'globalWidget', { view: PanelPage } );
		},

		onPreviewLoaded( isFirst ) {
			if ( ! isFirst ) {
				return;
			}
			this.addPanelPage();
			window.$e.routes.register( 'panel/editor', 'global', ( args ) => {
				window.elementor.getPanelView().setPage( 'globalWidget', __( 'Global Editing', 'openbuilder' ), { editedView: args.view } );
			} );
		},

		registerTemplateType() {
			window.elementor.templates.registerTemplateType( 'widget', {
				showInLibrary: false,
				saveDialog: {
					title: __( 'Save your widget as a global widget', 'openbuilder' ),
					description: __( "You'll be able to add this global widget to multiple areas on your site, and edit it from one single place.", 'openbuilder' ),
				},
				prepareSavedData( data ) {
					data.widgetType = data.content[ 0 ].widgetType;
					return data;
				},
				ajaxParams: { success: globalWidgets.onWidgetTemplateSaved.bind( globalWidgets ) },
			} );
		},

		/**
		 * Turns the widget's "Save as a global" (a locked promotion in free Elementor) into a working action.
		 */
		setWidgetContextMenuSaveAction() {
			window.elementor.hooks.addFilter( 'elements/widget/contextMenuGroups', ( groups, widget ) => {
				const saveGroup = groups.find( ( group ) => 'save' === group.name );
				const saveAction = saveGroup && saveGroup.actions.find( ( action ) => 'save' === action.name );
				if ( ! saveAction ) {
					return groups;
				}
				const wasEnabled = saveAction.isEnabled;
				saveAction.isEnabled = () => {
					const canDesign = ! window.elementor.userCan || window.elementor.userCan( 'design' );
					return !! settings.can_create && canDesign && ( ! wasEnabled || wasEnabled() );
				};
				saveAction.callback = widget.save.bind( widget );
				delete saveAction.shortcut;
				delete saveAction.promotionURL;
				return groups;
			} );
		},

		/**
		 * The "Global" tab of the elements panel lists the saved global widgets.
		 */
		filterRegionViews( regionViews ) {
			const views = window.elementor.modules.layouts.panel.pages.elements.views;
			const NoTemplates = views.Global.extend( {
				template: '#tmpl-elementor-panel-global-widget-no-templates',
				id: 'elementor-panel-global-widget-no-templates',
				className: 'elementor-nerd-box elementor-panel-nerd-box e-responsive-panel-stretch',
			} );
			const TemplatesView = views.Elements.extend( {
				id: 'elementor-global-templates',
				getEmptyView() {
					return this.collection.length ? null : NoTemplates;
				},
				onFilterEmpty() {},
			} );
			Object.assign( regionViews.global, { view: TemplatesView, options: { collection: this.panelWidgets } } );
			return regionViews;
		},

		/**
		 * After the template is saved: close the dialog and swap the widget for a linked instance.
		 *
		 * @param {Object} data Saved template.
		 */
		onWidgetTemplateSaved( data ) {
			const elementor = window.elementor;
			elementor.templates.layout.hideModal();
			const container = elementor.getContainer( elementor.templates.layout.modalContent.currentView.model.id );
			window.$e.run( 'document/global/link', { container, data } );
		},
	};

	window.openBuilderGlobalWidgets = globalWidgets;

	/* Commands, data command and hooks of the `document/global` component. */
	function buildComponent() {
		const $e = window.$e;

		/**
		 * Replaces the widget by an instance linked to the saved template. Undoable.
		 */
		class Link extends $e.modules.editor.document.CommandHistoryBase {
			validateArgs( args ) {
				this.requireContainer( args );
				this.requireArgumentConstructor( 'data', Object, args );
				const { containers = [ args.container ] } = args;
				containers.forEach( ( container ) => {
					if ( 'global' === container.model.get( 'widgetType' ) || container.model.get( 'templateID' ) ) {
						throw Error( `Invalid container, id: '${ container.id }' is already global.` );
					}
				} );
			}

			getHistory( args ) {
				const { data } = args;
				return {
					title: window.elementor.widgetsCache[ data.widgetType ].title,
					subTitle: data.title,
					type: __( 'Linked to Global', 'openbuilder' ),
				};
			}

			apply( args ) {
				const { data, containers = [ args.container ] } = args;
				containers.forEach( ( container ) => {
					const widgetModel = container.model;
					const index = widgetModel.collection.indexOf( widgetModel );
					data.elType = data.type;
					data.settings = widgetModel.get( 'settings' ).attributes;
					data.widgetType = widgetModel.get( 'widgetType' );
					const attributes = globalWidgets.addGlobalWidget( data.template_id, data ).attributes;
					$e.data.setCache( this.component, globalWidgets.cacheKey( data.template_id ), {}, data );
					$e.run( 'document/elements/create', {
						container: container.parent,
						model: {
							id: window.elementorCommon.helpers.getUniqueId(),
							elType: attributes.elType,
							widgetType: attributes.widgetType,
							templateID: data.template_id,
						},
						options: { at: index },
					} );
					$e.run( 'document/elements/delete', { container } );
				} );
				$e.route( 'panel/elements/global' );
			}
		}

		/**
		 * Turns an instance back into a regular widget that keeps its current settings. Undoable.
		 */
		class Unlink extends $e.modules.editor.document.CommandHistoryBase {
			validateArgs( args ) {
				this.requireContainer( args );
			}

			getHistory( args ) {
				const { containers = [ args.container ] } = args;
				return {
					title: window.elementor.helpers.getModelLabel( containers[ 0 ].model ),
					type: __( 'Unlink Widget', 'openbuilder' ),
				};
			}

			apply( args ) {
				const { containers = [ args.container ] } = args;
				// The instance already holds the settings it shows (including edits not saved yet).
				containers.forEach( ( container ) => {
					const model = container.model;
					const id = model.get( 'templateID' );
					const cached = $e.data.getCache( this.component, globalWidgets.cacheKey( id ) ) || {};
					const original = model.get( 'originalWidgetType' );
					const widgetType = globalWidgets.templateWidgetType( id, model.get( 'widgetType' ) ) || original || cached.widgetType;
					const helpers = window.elementorCommon.helpers;

					$e.run( 'document/elements/create', {
						container: container.parent,
						model: {
							id: helpers.getUniqueId(),
							elType: 'widget',
							widgetType,
							settings: helpers.cloneObject( model.get( 'settings' ).attributes ),
							defaultEditSettings: helpers.cloneObject( model.get( 'editSettings' ).attributes ),
						},
						options: { at: model.collection.indexOf( model ), edit: true },
					} );
					$e.run( 'document/elements/delete', { container } );
					this.keepPendingChangeOfTemplate( id, container );
				} );
			}

			/**
			 * An unsaved shared edit made on the unlinked instance must still be saved from another instance
			 * of the same template (the unlinked container is gone); without one there is nothing left to save.
			 *
			 * @param {number|string}                  id      Template ID.
			 * @param {elementorModules.editor.Container} removed The unlinked container.
			 */
			keepPendingChangeOfTemplate( id, removed ) {
				const changed = this.component.changedContainersId;
				if ( changed[ id ] !== removed.id ) {
					return;
				}
				let other = null;
				window.elementor.getPreviewContainer().forEachChildrenRecursive( ( container ) => {
					if ( ! other && container !== removed && parseInt( container.model.get( 'templateID' ) ) === parseInt( id ) ) {
						other = container;
					}
				} );
				if ( other ) {
					changed[ id ] = other.id;
				} else {
					delete changed[ id ];
				}
			}
		}

		/**
		 * Internal command `document/global/save-templates`: saves the shared definition of every global widget
		 * changed since the last save (the template element is rebuilt from the instance that was edited).
		 */
		class SaveTemplates extends $e.modules.CommandInternalBase {
			apply() {
				const models = this.getCurrentTemplatesModels( this.component.changedContainersId );
				if ( ! models.length ) {
					// Nothing the user may save (for instance a template of another author).
					this.component.changedContainersId = {};
					return undefined;
				}
				return new Promise( ( resolve, reject ) => {
					window.elementorCommon.ajax.addRequest( 'update_templates', {
						data: {
							templates: models.map( ( model ) => ( {
								id: model.get( 'id' ),
								content: JSON.stringify( [ model.toJSON() ] ),
								source: 'local',
								type: 'widget',
							} ) ),
						},
						error: reject,
						success: () => {
							// The cache must hold what was saved, or the next instance would start from older data.
							this.component.changedContainersId = {};
							models.forEach( ( model ) => {
								$e.data.setCache( this.component, globalWidgets.cacheKey( model.id ), {}, { settings: model.get( 'settings' ) } );
							} );
							resolve( models );
						},
					} );
				} );
			}

			getCurrentTemplatesModels( changedContainersId ) {
				const models = [];
				Object.entries( changedContainersId ).forEach( ( [ templateID, containerId ] ) => {
					const container = window.elementor.getContainer( containerId );
					if ( ! container || ! globalWidgets.canEditTemplate( templateID ) ) {
						return;
					}
					const cached = $e.data.getCache( this.component, globalWidgets.cacheKey( templateID ) ) || {};
					models.push( new window.Backbone.Model( {
						id: templateID,
						elType: 'widget',
						widgetType: globalWidgets.templateWidgetType( templateID, container.model.get( 'widgetType' ) ) || cached.widgetType || container.model.get( 'originalWidgetType' ),
						settings: container.settings.toJSON( { remove: 'default' } ),
						templateID,
					} ) );
				} );
				return models;
			}
		}

		/**
		 * Data command `document/global/templates`: the template elements from `global-widget/templates`.
		 */
		class Templates extends $e.modules.CommandData {
			static getEndpointFormat() {
				return 'global-widget/templates';
			}

			onAfterApply( args = {}, result ) {
				$e.data.deleteCache( this.component, 'document/global/global-widget/templates', args.query );
				Object.entries( result.data ).forEach( ( [ templateID, data ] ) => {
					$e.data.setCache( this.component, globalWidgets.cacheKey( templateID ), {}, data );
				} );
			}
		}

		/**
		 * Remembers which global widget instance changed last, so the template can be saved from it and
		 * the other instances follow.
		 */
		class PrepareUpdate extends $e.modules.hookData.After {
			getConditions( args ) {
				const { containers = [ args.container ] } = args;
				return containers.some( ( container ) => container.renderer && container.renderer.model && container.renderer.model.get( 'templateID' ) );
			}

			apply( args ) {
				const { containers = [ args.container ] } = args;
				const component = $e.components.get( 'document/global' );
				const changed = containers.filter( ( container ) => container.renderer && container.renderer.model && container.renderer.model.get( 'templateID' ) );
				component.lastChangedContainers = changed.map( ( container ) => container.renderer );
				changed.forEach( ( container ) => {
					component.changedContainersId[ container.renderer.model.get( 'templateID' ) ] = container.renderer.id;
				} );
			}
		}

		class PrepareUpdateElementSetSettings extends PrepareUpdate {
			getCommand() {
				return 'document/elements/set-settings';
			}

			getId() {
				return 'openbuilder-global-widget-prepare-update-element-set-settings';
			}
		}

		class PrepareUpdateRepeaterInsert extends PrepareUpdate {
			getCommand() {
				return 'document/repeater/insert';
			}

			getId() {
				return 'openbuilder-global-widget-prepare-update-repeater-insert';
			}
		}

		class PrepareUpdateRepeaterRemove extends PrepareUpdate {
			getCommand() {
				return 'document/repeater/remove';
			}

			getId() {
				return 'openbuilder-global-widget-prepare-update-repeater-remove';
			}
		}

		/**
		 * After the history item of a change is closed: the other instances of the template follow it.
		 */
		class DoUpdate extends $e.modules.hookData.After {
			getCommand() {
				return 'document/history/end-log';
			}

			getId() {
				return 'openbuilder-global-widget-do-update';
			}

			getConditions() {
				return $e.components.get( 'document/global' ).lastChangedContainers;
			}

			apply() {
				const component = $e.components.get( 'document/global' );
				component.lastChangedContainers.forEach( ( container ) => component.updateGlobalsRecursive( container ) );
				component.lastChangedContainers = null;
			}
		}

		/**
		 * Undo and redo run `set-settings` with history off: the other instances follow those too.
		 */
		class HistoryUpdate extends $e.modules.hookUI.After {
			getCommand() {
				return 'document/elements/set-settings';
			}

			getId() {
				return 'openbuilder-global-widget-history-update';
			}

			getContainerType() {
				return 'widget';
			}

			getConditions( args ) {
				const { containers = [ args.container ] } = args;
				return ! window.elementor.documents.getCurrent().history.getActive() && containers.some( ( container ) => container.model.get( 'templateID' ) );
			}

			apply( args ) {
				const { containers = [ args.container ] } = args;
				containers.forEach( ( container ) => $e.components.get( 'document/global' ).updateGlobalsRecursive( container ) );
			}
		}

		/**
		 * After a page is saved as published or private: saves the changed shared definitions. Drafts leave the
		 * shared template alone. A failed template save keeps the changes pending, so the next save tries again.
		 */
		class SaveTemplatesAfterSave extends $e.modules.hookData.After {
			getCommand() {
				return 'document/save/save';
			}

			getId() {
				return 'openbuilder-global-widget-save-templates';
			}

			getConditions( args ) {
				if ( ! Object.keys( $e.components.get( 'document/global' ).changedContainersId ).length ) {
					return false;
				}
				const { document = window.elementor.documents.getCurrent() } = args;
				return document.config.panel.has_elements && args.status && -1 !== [ 'private', 'publish' ].indexOf( args.status );
			}

			apply() {
				return Promise.resolve( $e.internal( 'document/global/save-templates' ) ).catch( ( error ) => {
					const message = error && error.message ? error.message : __( 'The global widget could not be saved.', 'openbuilder' );
					window.elementor.notifications.showToast( { message } );
					// The page itself is saved, the shared template is not: keep Update enabled so the next save retries.
					$e.internal( 'document/save/set-is-modified', { status: true } );
				} );
			}
		}

		/**
		 * Once, after the first preview: lists every available global widget in the panel and caches the
		 * ones the page already uses. The others load when the Global tab opens.
		 */
		class LoadTemplates extends $e.modules.hookData.After {
			initialize() {
				setTimeout( () => {
					this.component = $e.components.get( 'document/global' );
				} );
			}

			getCommand() {
				return 'editor/documents/attach-preview';
			}

			getId() {
				return 'openbuilder-global-widget-load-templates';
			}

			getConditions() {
				return ! LoadTemplates.calledOnce;
			}

			apply() {
				LoadTemplates.calledOnce = true;
				Object.entries( settings.widget_templates || {} ).forEach( ( [ id, data ] ) => {
					globalWidgets.addGlobalWidget( id, data );
					this.addTemplateToCache( id );
				} );
			}

			addTemplateToCache( id ) {
				const container = window.elementor.getPreviewContainer().children.findRecursive( ( item ) => parseInt( item.model.get( 'templateID' ) ) === parseInt( id ) );
				if ( ! container ) {
					this.component.notLoadedTemplatesIds.push( id );
					return;
				}
				$e.data.setCache( this.component, globalWidgets.cacheKey( id ), {}, {
					id: container.model.get( 'templateID' ),
					elType: 'widget',
					widgetType: globalWidgets.templateWidgetType( id, container.model.get( 'widgetType' ) ) || container.model.get( 'widgetType' ),
					settings: container.settings.toJSON( { remove: 'default' } ),
					templateID: container.model.get( 'templateID' ),
				} );
			}
		}
		LoadTemplates.calledOnce = false;

		class Component extends $e.modules.ComponentBase {
			constructor( ...args ) {
				super( ...args );
				// Templates the page does not use: loaded when the Global tab opens.
				this.notLoadedTemplatesIds = [];
				// Instances changed last (for the other instances to follow) and, per template ID, the container
				// to save the template from on the next page save.
				this.lastChangedContainers = null;
				this.changedContainersId = {};
			}

			registerAPI() {
				super.registerAPI();
				$e.routes.on( 'run:after', ( component, route ) => {
					if ( 'panel/elements/global' === route ) {
						this.onRoutePanelElementsGlobal();
					}
				} );
			}

			getNamespace() {
				return 'document/global';
			}

			defaultCommands() {
				return this.importCommands( { Link, Unlink } );
			}

			defaultCommandsInternal() {
				return this.importCommands( { SaveTemplates } );
			}

			defaultData() {
				return this.importCommands( { Templates } );
			}

			defaultHooks() {
				return this.importHooks( {
					LoadTemplates,
					PrepareUpdateElementSetSettings,
					PrepareUpdateRepeaterInsert,
					PrepareUpdateRepeaterRemove,
					DoUpdate,
					HistoryUpdate,
					SaveTemplates: SaveTemplatesAfterSave,
				} );
			}

			/**
			 * Makes every other instance of the edited template take the settings of the edited one. Each
			 * Backbone model is updated (not only the settings), so a change that only lives in an unsaved
			 * draft is not lost on the other instances.
			 *
			 * @param {Object} targetContainer The container that changed.
			 */
			updateGlobalsRecursive( targetContainer ) {
				const modelsToUpdate = [ 'dynamic', 'globals', 'settings' ];
				window.elementor.getPreviewContainer().forEachChildrenRecursive( ( container ) => {
					if ( targetContainer === container || parseInt( container.model.get( 'templateID' ) ) !== parseInt( targetContainer.model.get( 'templateID' ) ) ) {
						return;
					}
					modelsToUpdate.forEach( ( modelName ) => {
						const model = targetContainer[ modelName ];
						if ( model instanceof window.Backbone.Model ) {
							const accordingTo = 'settings' === modelName ? targetContainer.settings.attributes : model.changed;
							Object.entries( accordingTo ).forEach( ( [ key, setting ] ) => {
								container[ modelName ].set( key, setting );
							} );
						}
					} );
					container.render();
				} );
			}

			onRoutePanelElementsGlobal() {
				if ( this.notLoadedTemplatesIds.length ) {
					$e.data.get( 'document/global/templates', { ids: this.notLoadedTemplatesIds } ).then( () => {
						this.notLoadedTemplatesIds = [];
					} );
				}
			}
		}

		return new Component();
	}

	function init() {
		globalWidgets.panelWidgets = new window.Backbone.Collection();
		window.elementor.on( 'panel:init', () => {
			window.elementor.hooks.addFilter( 'panel/elements/regionViews', globalWidgets.filterRegionViews.bind( globalWidgets ) );
		} );
		window.elementor.on( 'preview:loaded', globalWidgets.onPreviewLoaded.bind( globalWidgets ) );
		globalWidgets.registerTemplateType();
		globalWidgets.setWidgetContextMenuSaveAction();
		globalWidgets.setWidgetType();
		initComponents();
	}

	// Elementor announces `elementor/init-components` before `elementor:init`, so the component is registered
	// from whichever comes first that this script still sees.
	function initComponents() {
		if ( window.$e && ! window.$e.components.get( 'document/global' ) ) {
			globalWidgets.component = window.$e.components.register( buildComponent() );
		}
	}

	onEditorInit( init );
	window.jQuery( window ).on( 'elementor:init-components', initComponents );
}() );
