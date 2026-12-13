/**
 * Editor support for OpenBuilder's nested widgets: mega menu, nested carousel
 * and off-canvas.
 *
 * Elementor only builds child containers (and the drop zones inside them) for
 * widget types that are registered as nested element types in the editor. This
 * script registers the three types, places each child container in the right
 * slot of the widget markup and fills the off-canvas action tag's widget list.
 *
 * @package OpenBuilder
 */
( function ( $ ) {
	'use strict';

	var registered = false;
	var OFF_CANVAS_EVENT = 'openbuilder/off-canvas/action';

	function canRegister() {
		return !! (
			window.elementor &&
			elementor.elementsManager &&
			elementor.modules &&
			elementor.modules.elements &&
			elementor.modules.elements.types &&
			elementor.modules.elements.types.NestedElementBase &&
			window.$e &&
			$e.components.get( 'nested-elements' ) &&
			$e.components.get( 'nested-elements' ).exports &&
			$e.components.get( 'nested-elements' ).exports.NestedView
		);
	}

	/**
	 * Mega menu view: every child container goes into its own item's dropdown
	 * slot instead of being appended at the end of the widget.
	 */
	function createMegaMenuView( NestedView ) {
		return class extends NestedView {
			filter( child, index ) {
				child.attributes.dataIndex = index + 1;
				child.attributes.widgetId = child.id;
				return true;
			}

			onAddChild( childView ) {
				var menu = childView._parent.$el.find( '.e-n-menu' )[ 0 ];
				var widgetNumber = menu ? menu.dataset.widgetNumber : '';
				var index = childView.model.attributes.dataIndex;
				var title = childView._parent.$el.find( '.e-n-menu-item-title[data-tab-index="' + index + '"]' );

				childView.$el.attr( {
					id: 'e-n-menu-content-' + widgetNumber + index,
					role: 'menu',
					'aria-labelledby': title.attr( 'id' ),
					'data-tab-index': index,
				} );
			}

			getChildViewContainer( containerView, childView ) {
				var defaults = this.model.config.defaults || {};

				if ( childView !== undefined && childView._index !== undefined && defaults.child_container_placeholder_selector ) {
					return containerView.$el.find( defaults.child_container_placeholder_selector )[ childView._index ];
				}
				if ( defaults.elements_placeholder_selector ) {
					return containerView.$el.find( defaults.elements_placeholder_selector );
				}
				return super.getChildViewContainer( containerView, childView );
			}

			attachBuffer( compositeView, buffer ) {
				var $container = this.getChildViewContainer( compositeView );
				var config = this.model.config || {};
				var slotClass = config.defaults && config.defaults.child_container_placeholder_selector;

				if ( config.support_improved_repeaters && slotClass ) {
					this.moveChildrenIntoSlots( $container[ 0 ], slotClass.replace( /^\./, '' ), buffer );
					return;
				}
				$container.append( buffer );
			}

			/**
			 * Puts the buffered child containers one by one into the item slots,
			 * in document order.
			 */
			moveChildrenIntoSlots( wrapper, slotClass, buffer ) {
				if ( ! wrapper ) {
					return;
				}
				Array.prototype.slice.call( wrapper.children ).forEach( function ( child ) {
					if ( ! child.classList || ! child.classList.contains( slotClass ) ) {
						this.moveChildrenIntoSlots( child, slotClass, buffer );
						return;
					}
					if ( ! buffer.childNodes.length ) {
						return;
					}
					child.appendChild( buffer.childNodes[ 0 ] );
				}, this );
			}
		};
	}

	/**
	 * Empty state of an off-canvas without content: a plus button that opens
	 * the widget panel.
	 */
	function offCanvasEmptyView() {
		var React = window.React;
		return React.createElement(
			'div',
			{ className: 'elementor-first-add' },
			React.createElement( 'div', {
				className: 'elementor-icon eicon-plus',
				onClick: function () {
					$e.route( 'panel/elements/categories' );
				},
			} )
		);
	}

	function register() {
		if ( registered || ! canRegister() ) {
			return;
		}
		registered = true;

		var Base = elementor.modules.elements.types.NestedElementBase;
		var MegaMenuView = createMegaMenuView( $e.components.get( 'nested-elements' ).exports.NestedView );

		class MegaMenu extends Base {
			getType() {
				return 'mega-menu';
			}

			getView() {
				return MegaMenuView;
			}
		}

		class NestedCarousel extends Base {
			getType() {
				return 'nested-carousel';
			}
		}

		class OffCanvas extends Base {
			getType() {
				return 'off-canvas';
			}

			getEmptyView() {
				return offCanvasEmptyView;
			}
		}

		// getElementTypeClass() falls back to the generic widget type, so it
		// cannot tell whether a type is registered; register all three.
		[ new MegaMenu(), new NestedCarousel(), new OffCanvas() ].forEach( function ( type ) {
			elementor.elementsManager.registerElementType( type );
		} );

		listenToPanel();
	}

	/**
	 * Off-canvas widgets of the document being edited: id => name.
	 */
	function offCanvasOptions() {
		var options = { '': window.wp && wp.i18n ? wp.i18n.__( 'Choose an off-canvas', 'openbuilder' ) : 'Choose an off-canvas' };
		var contents = elementor.$previewContents && elementor.$previewContents[ 0 ];

		if ( ! contents ) {
			return options;
		}
		var selector = '[data-elementor-id="' + elementor.config.document.id + '"] .elementor-widget-off-canvas';
		Array.prototype.forEach.call( contents.querySelectorAll( selector ), function ( node ) {
			var panel = node.querySelector( '.e-off-canvas' );
			var id = node.dataset.id;
			if ( id ) {
				options[ id ] = ( panel && panel.getAttribute( 'aria-label' ) ) || id;
			}
		} );
		return options;
	}

	function editedModel() {
		var page = elementor.getPanelView().getCurrentPageView();
		var view = page && page.getOption && page.getOption( 'editedElementView' );
		return view ? view.getEditModel() : null;
	}

	function listenToPanel() {
		// The off-canvas action tag lists the off-canvas widgets of the page.
		elementor.listenTo( elementor.channels.editor, 'all', function ( eventName, view ) {
			if ( 'string' !== typeof eventName || ! /:off-canvas:settings:activated$/.test( eventName ) || ! view || ! view.collection ) {
				return;
			}
			var control = view.collection.findWhere( { name: 'off_canvas' } );
			if ( ! control ) {
				return;
			}
			control.set( { options: offCanvasOptions() } );
			var child = view.children && view.children.findByModel( control );
			if ( child ) {
				child.render();
			}
		} );

		// Opening the off-canvas layout section shows the panel in the preview.
		elementor.channels.editor.on( 'editor:widget:off-canvas:section_layout:activated', function () {
			var model = editedModel();
			var frame = elementor.$preview && elementor.$preview[ 0 ];
			if ( ! model || ! frame || ! frame.contentWindow || ! frame.contentWindow.jQuery ) {
				return;
			}
			frame.contentWindow.jQuery( frame.contentWindow ).trigger( OFF_CANVAS_EVENT, [ 'open', model.get( 'id' ) ] );
		} );

		// A new mega menu starts at full width, like its saved default.
		elementor.channels.editor.on( 'editor:widget:mega-menu:section_layout:activated', function () {
			var page = elementor.getPanelView().getCurrentPageView();
			var control = page && page.getControlViewByName && page.getControlViewByName( 'content_width' );
			if ( control && [ '', 'full', 'boxed' ].indexOf( control.getControlValue() ) !== -1 ) {
				control.setValue( 'full_width' );
				control.applySavedValue();
			}
		} );
	}

	$( window ).on( 'elementor/nested-element-type-loaded', register );
	$( window ).on( 'elementor:init', register );
	register();
}( jQuery ) );
