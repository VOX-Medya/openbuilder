/**
 * Global widgets in the editor: "Save as a global" in a widget's context menu, the Global tab of the
 * elements panel and inserting a saved global widget. Same behaviour, command names and data command as
 * Elementor Pro's global-widget module ($e namespace `document/global`, endpoint `global-widget/templates`).
 * Editing a global widget in one place and unlinking an instance are not part of this file yet.
 */
( function () {
	'use strict';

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
					if ( 'global' === container.model.get( 'widgetType' ) ) {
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
					widgetType: container.model.get( 'widgetType' ),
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
				return this.importCommands( { Link } );
			}

			defaultData() {
				return this.importCommands( { Templates } );
			}

			defaultHooks() {
				return this.importHooks( { LoadTemplates } );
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

	window.jQuery( window ).on( 'elementor:init', init );
	window.jQuery( window ).on( 'elementor:init-components', initComponents );
}() );
