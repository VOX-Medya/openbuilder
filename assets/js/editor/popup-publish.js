/**
 * Publish dialog of a popup: Conditions, Triggers and Advanced Rules in one place, like Elementor Pro's publish
 * screen for popups.
 *
 * template-conditions.js hands every entry point (the Publish menu entry, the settings button and the held-back
 * first publish) of a popup to this dialog. It edits a working copy of the three groups the popup already keeps in
 * its Settings panels (`ob_conditions`, `ob_triggers__*`, `ob_timing__*`), so Cancel or Escape discards all three
 * and Save writes all three into the document settings and saves the document once: the editor's own save then
 * stores `_elementor_conditions` and `_elementor_popup_display_settings` together (Editor_Settings::split_on_save),
 * and the panels show the same values afterwards.
 */
( function () {
	'use strict';

	const shared = window.openBuilderTemplateConditions;
	const api = shared && shared.api;

	if ( ! api ) {
		return;
	}

	const { __ } = window.wp.i18n;
	const { el, picker } = api;

	const CONDITIONS = 'ob_conditions';
	const SKIPPED_CONTROLS = [ 'heading', 'section', 'hidden' ];

	// Same tab names and descriptions as Pro's popup publish screen.
	const GROUPS = [
		{
			id: 'triggers',
			prefix: 'ob_triggers__',
			label: __( 'Triggers', 'openbuilder' ),
			description: __( 'What action the user needs to do for the popup to open.', 'openbuilder' ),
		},
		{
			id: 'timing',
			prefix: 'ob_timing__',
			label: __( 'Advanced Rules', 'openbuilder' ),
			description: __( 'Requirements that have to be met for the popup to open.', 'openbuilder' ),
		},
	];

	let dialog = null;
	let tabs = {};
	let panels = {};
	let list = null;
	let notice = null;
	let saveButton = null;
	let opener = null;
	let publishMode = false;
	let currentId = 0;
	let views = [];

	function editor() {
		return window.elementor || {};
	}

	function pageModel() {
		try {
			return editor().settings.page.model;
		} catch ( error ) {
			return null;
		}
	}

	function popupDocument( id ) {
		let document = null;
		try {
			document = editor().documents.getCurrent();
		} catch ( error ) {
			document = null;
		}
		if ( ! document || ! document.config || 'popup' !== document.config.type || ! document.config.displaySettings ) {
			return null;
		}
		return id && parseInt( document.id, 10 ) !== parseInt( id, 10 ) ? null : document;
	}

	function clone( value ) {
		return undefined === value ? value : JSON.parse( JSON.stringify( value ) );
	}

	function controlNames( document, group ) {
		const controls = document.config.displaySettings[ group.id ].controls || {};
		return Object.keys( controls ).filter( ( name ) => ! SKIPPED_CONTROLS.includes( controls[ name ].type ) );
	}

	/**
	 * `ob_conditions` items ({ type, condition: 'name/sub', sub_id }) to the strings the rule picker works with
	 * ('include/name/sub/id'), as stored in `_elementor_conditions`.
	 */
	function conditionStrings( model ) {
		const items = model.get( CONDITIONS );
		const rows = items && items.toJSON ? items.toJSON() : ( items || [] );
		return rows
			.filter( ( item ) => item && item.condition )
			.map( ( item ) => [ 'exclude' === item.type ? 'exclude' : 'include', item.condition, item.sub_id ].filter( Boolean ).join( '/' ) );
	}

	function conditionItems( strings ) {
		return strings.map( ( string ) => {
			const parts = String( string ).split( '/' );
			return {
				_id: Math.random().toString( 36 ).slice( 2, 9 ),
				type: 'exclude' === parts[ 0 ] ? 'exclude' : 'include',
				condition: [ parts[ 1 ] || 'general', parts[ 2 ] ].filter( Boolean ).join( '/' ),
				sub_id: parts[ 3 ] || '',
			};
		} );
	}

	/** Working copy of the three groups, taken from the values the editor holds now. */
	function snapshot( document ) {
		const model = pageModel();
		const copy = { conditions: conditionStrings( model ) };
		GROUPS.forEach( ( group ) => {
			const config = document.config.displaySettings[ group.id ];
			copy[ group.id ] = {};
			controlNames( document, group ).forEach( ( name ) => {
				const value = model.get( group.prefix + name );
				copy[ group.id ][ name ] = clone( undefined === value ? ( config.settings || {} )[ name ] : value );
			} );
		} );
		return copy;
	}

	function destroyViews() {
		views.forEach( ( view ) => view.destroy() );
		views = [];
	}

	let StackClass = null;

	// Pro's display settings view: the rule set is one section that is always open, and its switches toggle the groups.
	function controlsStackClass( ControlsStack ) {
		if ( StackClass ) {
			return StackClass;
		}
		StackClass = class extends ControlsStack {
			constructor( ...args ) {
				super( ...args );
				this.template = window._ && window._.noop ? window._.noop : () => '';
				this.activeTab = 'content';
				this.listenTo( this.model, 'change', this.onModelChange );
			}

			className() {
				return super.className() + ' elementor-popup__display-settings ob-popup-publish__controls';
			}

			onRenderTemplate() {
				this.activateFirstSection();
			}

			// Each group is a heading, its options and the switch that turns it on: wrap them together.
			onRender() {
				let wrapper = null;
				this.children.each( ( child ) => {
					if ( 'heading' !== child.model.get( 'type' ) ) {
						if ( wrapper ) {
							wrapper.appendChild( child.el );
						}
						return;
					}
					wrapper = window.document.createElement( 'div' );
					wrapper.className = 'elementor-popup__display-settings_controls_group';
					wrapper.dataset.group = child.model.get( 'name' ).replace( '_heading', '' );
					child.el.before( wrapper );
					wrapper.appendChild( child.el );
					this.toggleGroup( wrapper );
				} );
			}

			toggleGroup( wrapper ) {
				wrapper.classList.toggle( 'elementor-active', 'yes' === this.model.get( wrapper.dataset.group ) );
			}

			onModelChange() {
				this.el.querySelectorAll( '.elementor-popup__display-settings_controls_group' ).forEach( ( wrapper ) => this.toggleGroup( wrapper ) );
			}
		};
		return StackClass;
	}

	function renderGroup( document, group, values ) {
		const config = document.config.displaySettings[ group.id ];
		const modules = window.elementorModules && window.elementorModules.editor;
		const panel = panels[ group.id ];
		panel.textContent = '';
		panel.appendChild( el( 'p', { class: 'ob-popup-publish__description', text: group.description } ) );

		if ( ! modules || ! modules.views || ! modules.views.ControlsStack || ! modules.elements ) {
			panel.appendChild( el( 'p', { class: 'ob-popup-publish__description', text: __( 'This part of the editor is not available here. Use the popup settings panel instead.', 'openbuilder' ) } ) );
			return;
		}

		const controls = config.controls || {};
		const model = new modules.elements.models.BaseSettings( values, { controls } );
		const Stack = controlsStackClass( modules.views.ControlsStack );
		const view = new Stack( {
			model,
			controls: model.controls,
			name: group.id,
			id: 'ob-popup-publish-' + group.id,
		} );
		view.render();
		panel.appendChild( view.el );
		views.push( view );
		panel.valuesModel = model;
	}

	function selectTab( id, focus ) {
		Object.keys( tabs ).forEach( ( key ) => {
			const active = key === id;
			tabs[ key ].setAttribute( 'aria-selected', active ? 'true' : 'false' );
			tabs[ key ].tabIndex = active ? 0 : -1;
			panels[ key ].hidden = ! active;
		} );
		if ( focus ) {
			tabs[ id ].focus();
		}
	}

	function onTabKey( event ) {
		const keys = Object.keys( tabs );
		const index = keys.indexOf( event.currentTarget.dataset.tab );
		let next = -1;
		if ( 'ArrowRight' === event.key ) {
			next = ( index + 1 ) % keys.length;
		} else if ( 'ArrowLeft' === event.key ) {
			next = ( index - 1 + keys.length ) % keys.length;
		} else if ( 'Home' === event.key ) {
			next = 0;
		} else if ( 'End' === event.key ) {
			next = keys.length - 1;
		}
		if ( next > -1 ) {
			event.preventDefault();
			selectTab( keys[ next ], true );
		}
	}

	function close() {
		if ( dialog.open ) {
			dialog.close();
		}
	}

	/** Writes the working copy into the document settings and saves the document once. */
	function save() {
		const document = popupDocument( currentId );
		const model = pageModel();
		if ( ! document || ! model || ! window.$e ) {
			notice.textContent = __( 'The popup could not be read. Reload the editor and try again.', 'openbuilder' );
			notice.hidden = false;
			return;
		}

		const strings = picker.read( list );
		const settings = {};
		GROUPS.forEach( ( group ) => {
			const values = panels[ group.id ].valuesModel;
			controlNames( document, group ).forEach( ( name ) => {
				const value = values ? values.get( name ) : undefined;
				if ( undefined !== value ) {
					settings[ group.prefix + name ] = clone( value );
				}
			} );
		} );
		settings[ CONDITIONS ] = conditionItems( strings );

		saveButton.disabled = true;
		try {
			window.$e.run( 'document/elements/settings', {
				container: document.container,
				settings,
				options: { external: true },
			} );
		} catch ( error ) {
			saveButton.disabled = false;
			notice.textContent = api.errorMessage( error );
			notice.hidden = false;
			return;
		}
		saveButton.disabled = false;

		api.confirm( currentId, strings.length );
		close();
		api.continueSave();
	}

	function build() {
		if ( dialog ) {
			return;
		}
		list = el( 'ol', { class: 'ob-rules' } );
		notice = el( 'div', { class: 'ob-editor-conditions__notice', role: 'status', hidden: true } );
		saveButton = el( 'button', { type: 'button', class: 'ob-editor-conditions__button ob-editor-conditions__button--primary', text: __( 'Save', 'openbuilder' ) } );

		const add = el( 'button', { type: 'button', class: 'ob-editor-conditions__button', text: __( 'Add a condition', 'openbuilder' ) } );
		const cancel = el( 'button', { type: 'button', class: 'ob-editor-conditions__button', text: __( 'Cancel', 'openbuilder' ) } );

		const all = [
			{ id: 'conditions', label: __( 'Conditions', 'openbuilder' ) },
			...GROUPS,
		];
		const tablist = el( 'div', { class: 'ob-popup-publish__tabs', role: 'tablist', 'aria-label': __( 'Popup publish settings', 'openbuilder' ) } );
		const body = el( 'div', { class: 'ob-editor-conditions__body ob-popup-publish__body' } );
		tabs = {};
		panels = {};
		all.forEach( ( item ) => {
			const tab = el( 'button', {
				type: 'button',
				role: 'tab',
				id: 'ob-popup-publish-tab-' + item.id,
				class: 'ob-popup-publish__tab',
				'aria-controls': 'ob-popup-publish-panel-' + item.id,
				'aria-selected': 'false',
				'data-tab': item.id,
				tabindex: '-1',
				text: item.label,
			} );
			tab.addEventListener( 'click', () => selectTab( item.id, false ) );
			tab.addEventListener( 'keydown', onTabKey );
			tablist.appendChild( tab );
			tabs[ item.id ] = tab;

			const panel = el( 'div', {
				role: 'tabpanel',
				id: 'ob-popup-publish-panel-' + item.id,
				class: 'ob-popup-publish__panel',
				'aria-labelledby': 'ob-popup-publish-tab-' + item.id,
				hidden: true,
			} );
			body.appendChild( panel );
			panels[ item.id ] = panel;
		} );

		panels.conditions.appendChild( el( 'p', { class: 'ob-popup-publish__description', text: __( 'Where do you want to display your popup?', 'openbuilder' ) } ) );
		panels.conditions.appendChild( list );
		panels.conditions.appendChild( add );

		dialog = el( 'dialog', { class: 'ob-editor-conditions ob-popup-publish', 'aria-labelledby': 'ob-popup-publish-title' }, [
			el( 'header', { class: 'ob-editor-conditions__head' }, [
				el( 'h2', { id: 'ob-popup-publish-title', text: __( 'When should this popup show?', 'openbuilder' ) } ),
			] ),
			tablist,
			body,
			notice,
			el( 'footer', { class: 'ob-editor-conditions__foot' }, [ cancel, saveButton ] ),
		] );

		add.addEventListener( 'click', () => picker.renderRule( picker.parse( 'include/general' ), list ) );
		cancel.addEventListener( 'click', close );
		// The editor's own Escape shortcut swallows the native cancel, so Escape closes the dialog here, like Cancel.
		dialog.addEventListener( 'keydown', ( event ) => {
			if ( 'Escape' === event.key ) {
				event.preventDefault();
				event.stopPropagation();
				close();
			}
		} );
		dialog.addEventListener( 'cancel', ( event ) => {
			event.preventDefault();
			close();
		} );
		// Whatever was edited and not saved is dropped with the views; focus goes back to the opening button.
		dialog.addEventListener( 'close', () => {
			destroyViews();
			if ( opener && opener.isConnected && opener.focus ) {
				opener.focus();
			}
			opener = null;
			publishMode = false;
		} );
		saveButton.addEventListener( 'click', save );
		window.document.body.appendChild( dialog );
	}

	function open( options ) {
		const id = options && options.id;
		const document = popupDocument( id );
		build();
		if ( ! document || dialog.open ) {
			return;
		}
		currentId = parseInt( document.id, 10 );
		publishMode = !! ( options && options.publish );
		saveButton.textContent = publishMode ? api.publishLabel() : __( 'Save', 'openbuilder' );
		opener = window.document.activeElement && window.document.activeElement !== window.document.body ? window.document.activeElement : null;
		notice.hidden = true;
		destroyViews();

		const copy = snapshot( document );
		list.textContent = '';
		( copy.conditions.length ? copy.conditions : [ 'include/general' ] ).forEach( ( string ) => picker.render( string, list ) );
		GROUPS.forEach( ( group ) => renderGroup( document, group, copy[ group.id ] ) );
		selectTab( 'conditions', false );
		dialog.showModal();
	}

	api.addDelegate( {
		applies: ( id ) => !! popupDocument( id ),
		open,
	} );

	shared.popupPublish = { open };
}() );
