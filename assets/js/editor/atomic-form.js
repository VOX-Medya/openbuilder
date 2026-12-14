/**
 * Atomic form fields: copies get new field IDs and their labels are relinked, so two fields
 * never share an ID inside a form. Runs after create, duplicate, paste and import, like
 * Elementor Pro's atomic form editor script.
 */
( function () {
	'use strict';

	// With Elementor Pro in the editor, Pro handles this itself.
	if ( window.elementorPro ) {
		return;
	}

	const LABEL_WIDGET_TYPE = 'e-form-label';
	const HONEYPOT_WIDGET_TYPE = 'e-form-honeypot';
	const SKIP_CREATE_FOR = [ 'document/elements/move', 'document/elements/duplicate', 'document/elements/paste', 'document/elements/import' ];
	const NON_FIELD_FORM_WIDGETS = new Set( [ 'e-form', LABEL_WIDGET_TYPE, 'e-form-submit-button' ] );

	function getAtomicFormFieldTypes() {
		const widgets = ( window.elementor && window.elementor.config && window.elementor.config.widgets ) || {};
		return Object.keys( widgets ).filter( ( type ) => type.startsWith( 'e-form' ) && ! NON_FIELD_FORM_WIDGETS.has( type ) );
	}

	function getElementChildren( model ) {
		const children = model.get( 'elements' );
		return [ model, ...( ( children && children.models ) || [] ).flatMap( getElementChildren ) ];
	}

	function isAtomicFormInput( model ) {
		return getAtomicFormFieldTypes().includes( model.get( 'widgetType' ) );
	}

	function isLabel( model ) {
		return LABEL_WIDGET_TYPE === model.get( 'widgetType' );
	}

	function getSettingsJson( model ) {
		const container = window.elementor.getContainer( model.get( 'id' ) );
		if ( container && container.settings && container.settings.toJSON ) {
			return container.settings.toJSON();
		}
		const settings = model.get( 'settings' );
		return ( settings && settings.toJSON && settings.toJSON() ) || {};
	}

	function updateSettings( model, settings ) {
		const container = window.elementor.getContainer( model.get( 'id' ) );
		if ( container ) {
			window.$e.internal( 'document/elements/set-settings', { container, settings } );
			return;
		}
		const modelSettings = model.get( 'settings' );
		if ( modelSettings ) {
			modelSettings.set( settings );
		}
	}

	function newCssId( widgetType ) {
		return widgetType + '-' + window.elementorCommon.helpers.getUniqueId();
	}

	function regenerateInputCssId( model, keepHoneypotIds ) {
		const current = getSettingsJson( model )._cssid;
		const oldCssId = current && current.value;

		// A honeypot id is derived from its element ID when empty, so a copy only drops the old one.
		if ( HONEYPOT_WIDGET_TYPE === model.get( 'widgetType' ) ) {
			if ( oldCssId && ! keepHoneypotIds ) {
				updateSettings( model, { _cssid: null } );
			}
			return null;
		}

		const created = newCssId( model.get( 'widgetType' ) );
		updateSettings( model, { _cssid: { $$type: 'string', value: created } } );
		return oldCssId ? { oldCssId, newCssId: created } : null;
	}

	function relinkLabel( model, idMap ) {
		const link = getSettingsJson( model )[ 'input-id' ];
		const currentInputId = link && link.value;
		if ( ! currentInputId || ! idMap.has( currentInputId ) ) {
			return;
		}
		updateSettings( model, { 'input-id': { $$type: 'string', value: idMap.get( currentInputId ) } } );
	}

	/**
	 * Gives the field elements of the containers new IDs and points the labels among them at the
	 * new IDs. The containers of one operation share one map, so a label and its input that were
	 * copied side by side stay linked; a label copied without its input keeps pointing at the
	 * original field on purpose.
	 */
	function regenerateCssIds( containers, { recursive = true, keepHoneypotIds = false } = {} ) {
		const models = containers.flatMap( ( container ) => ( recursive ? getElementChildren( container.model ) : [ container.model ] ) );
		const idMap = new Map();

		models.filter( isAtomicFormInput ).forEach( ( model ) => {
			const result = regenerateInputCssId( model, keepHoneypotIds );
			if ( result ) {
				idMap.set( result.oldCssId, result.newCssId );
			}
		} );

		if ( idMap.size ) {
			models.filter( isLabel ).forEach( ( model ) => relinkLabel( model, idMap ) );
		}
	}

	function toContainers( result ) {
		return ( Array.isArray( result ) ? result : [ result ] ).filter( Boolean );
	}

	function init() {
		if ( ! window.$e || ! window.$e.modules || ! window.$e.modules.hookData || ! window.elementorModules ) {
			return;
		}
		const After = window.$e.modules.hookData.After;

		class CreateElement extends After {
			getCommand() {
				return 'document/elements/create';
			}
			getId() {
				return 'regenerate-cssid--document/elements/create';
			}
			apply( args, result ) {
				// Move, duplicate, paste and import are create underneath. A move keeps the field ID; the
				// others get theirs in one go afterwards, which needs the copied ID to match the labels.
				if ( SKIP_CREATE_FOR.some( ( command ) => window.$e.commands.currentTrace.includes( command ) ) ) {
					return;
				}
				regenerateCssIds( toContainers( result ), { recursive: false, keepHoneypotIds: true } );
			}
		}

		class DuplicateElement extends After {
			getCommand() {
				return 'document/elements/duplicate';
			}
			getId() {
				return 'regenerate-cssid--document/elements/duplicate';
			}
			apply( args, result ) {
				regenerateCssIds( toContainers( result ) );
			}
		}

		class PasteElement extends After {
			getCommand() {
				return 'document/elements/paste';
			}
			getId() {
				return 'regenerate-cssid--document/elements/paste';
			}
			apply( args, result ) {
				regenerateCssIds( toContainers( result ) );
			}
		}

		class ImportElement extends After {
			getCommand() {
				return 'document/elements/import';
			}
			getId() {
				return 'regenerate-cssid--document/elements/import';
			}
			apply( args, result ) {
				regenerateCssIds( toContainers( result ) );
			}
		}

		const hooks = { CreateElement, DuplicateElement, PasteElement, ImportElement };

		class Component extends window.$e.modules.ComponentBase {
			getNamespace() {
				return 'document/openbuilder-atomic-form';
			}
			defaultHooks() {
				return this.importHooks( hooks );
			}
		}

		window.$e.components.register( new Component() );
	}

	class Module extends window.elementorModules.editor.utils.Module {
		onInit() {
			init();
		}
	}

	if ( window.elementorModules && window.elementorModules.editor && window.elementorModules.editor.utils ) {
		new Module();
	}
}() );
