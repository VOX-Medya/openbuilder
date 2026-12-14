/**
 * Display conditions of a theme template, edited without leaving the editor.
 *
 * Opens from the "Edit conditions" button in the template's settings and from the "Display Conditions" entry of
 * the Publish menu (like Elementor Pro), and on the first publish of a template that has no conditions yet or is
 * still a draft: that save is held back, the dialog asks where the template shows and, once confirmed, the save
 * continues. Uses the rule picker of the Theme Builder screen (conditions-picker.js) and the same REST routes.
 *
 * Popups have more to ask (triggers and advanced rules), so every entry point first offers the document to the
 * delegates registered through `openBuilderTemplateConditions.api.addDelegate()`; popup-publish.js is one.
 */
( function () {
	'use strict';

	const config = window.openBuilderTemplateConditions || {};
	const apiFetch = window.wp && window.wp.apiFetch;

	if ( ! apiFetch || ! window.openBuilderRulePicker || ! config.conditions || ! config.conditions.general ) {
		return;
	}

	const { __, sprintf } = window.wp.i18n;
	const ns = '/' + ( config.restNamespace || 'openbuilder/v1' );

	function el( tag, attrs, children ) {
		const node = document.createElement( tag );
		Object.entries( attrs || {} ).forEach( ( [ key, value ] ) => {
			if ( 'text' === key ) {
				node.textContent = value;
			} else if ( value !== false && value !== null && value !== undefined ) {
				node.setAttribute( key, true === value ? '' : value );
			}
		} );
		( children || [] ).forEach( ( child ) => child && node.appendChild( child ) );
		return node;
	}

	const picker = window.openBuilderRulePicker( config.conditions, {
		search: ( condition, text ) => apiFetch( { path: ns + '/conditions/objects?condition=' + encodeURIComponent( condition ) + '&search=' + encodeURIComponent( text ) } ),
		label: ( condition, id ) => apiFetch( { path: ns + '/conditions/label?condition=' + encodeURIComponent( condition ) + '&id=' + encodeURIComponent( id ) } ),
		removeIcon: () => el( 'i', { class: 'eicon-trash-o', 'aria-hidden': 'true' } ),
	} );

	let dialog = null;
	let list = null;
	let notice = null;
	let saveButton = null;
	let currentId = 0;
	let opener = null;
	// Publish mode: the dialog was opened by a held-back save and its primary button continues that save.
	let publishMode = false;
	let conditionsSaved = false;
	// Per document: the conditions count the editor knows of, and whether the owner already confirmed the first publish.
	const known = {};
	// Other dialogs that take over the entry points for the documents they handle: { applies( id ), open( { id, publish } ) }.
	const delegates = [];

	function delegateFor( id ) {
		return delegates.find( ( delegate ) => delegate.applies( id ) ) || null;
	}

	function toast( message ) {
		const editor = window.elementor;
		if ( editor && editor.notifications && editor.notifications.showToast ) {
			editor.notifications.showToast( { message } );
		}
	}

	function errorMessage( error ) {
		return ( error && error.message ) || __( 'Something went wrong. Please try again.', 'openbuilder' );
	}

	function documentId() {
		const editor = window.elementor || {};
		try {
			return parseInt( editor.documents.getCurrent().id, 10 ) || 0;
		} catch ( error ) {
			return parseInt( ( editor.config && editor.config.document && editor.config.document.id ) || 0, 10 ) || 0;
		}
	}

	function documentInfo( id ) {
		const editor = window.elementor || {};
		let document = null;
		try {
			document = id ? editor.documents.get( id ) : editor.documents.getCurrent();
		} catch ( error ) {
			document = null;
		}
		const info = document && document.config && document.config.ob_theme_builder;
		if ( ! info || ! info.location ) {
			return null;
		}
		const key = String( document.id );
		if ( ! known[ key ] ) {
			known[ key ] = { confirmed: false, count: parseInt( info.conditions, 10 ) || 0 };
		}
		return { id: parseInt( document.id, 10 ) || 0, location: info.location, state: known[ key ] };
	}

	function isDraft() {
		try {
			return 'draft' === window.elementor.settings.page.model.get( 'post_status' );
		} catch ( error ) {
			return false;
		}
	}

	function publishLabel() {
		return isDraft() ? __( 'Publish', 'openbuilder' ) : __( 'Update', 'openbuilder' );
	}

	function setPrimaryLabel() {
		saveButton.textContent = publishMode ? publishLabel() : __( 'Save', 'openbuilder' );
	}

	// Continues the save that was held back. `force` skips the interception, so it cannot loop.
	function continueSave() {
		const info = documentInfo( currentId );
		if ( info ) {
			info.state.confirmed = true;
		}
		dialog.close();
		if ( window.$e && window.$e.run ) {
			window.$e.run( 'document/save/default', { force: true } );
		}
	}

	function save() {
		if ( publishMode && conditionsSaved ) {
			continueSave();
			return;
		}
		saveButton.disabled = true;
		apiFetch( {
			path: ns + '/templates/' + currentId + '/conditions',
			method: 'POST',
			data: { conditions: picker.read( list ) },
		} )
			.then( ( result ) => {
				const info = documentInfo( currentId );
				if ( info ) {
					info.state.count = ( result.conditions || [] ).length;
				}
				if ( publishMode ) {
					conditionsSaved = true;
				}
				if ( result.conflicts && result.conflicts.length ) {
					notice.textContent = sprintf(
						/* translators: %s: template names. */
						__( 'Saved. These templates use the same condition, so the more specific one wins: %s', 'openbuilder' ),
						result.conflicts.map( ( item ) => item.template_title ).join( ', ' )
					);
					if ( publishMode ) {
						notice.textContent += ' ' + __( 'Select the button again to continue.', 'openbuilder' );
					}
					notice.hidden = false;
					return;
				}
				if ( publishMode ) {
					continueSave();
					return;
				}
				dialog.close();
				toast( __( 'Conditions saved.', 'openbuilder' ) );
			} )
			.catch( ( error ) => {
				notice.textContent = errorMessage( error );
				notice.hidden = false;
			} )
			.finally( () => {
				saveButton.disabled = false;
			} );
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

		dialog = el( 'dialog', { class: 'ob-editor-conditions', 'aria-labelledby': 'ob-editor-conditions-title' }, [
			el( 'header', { class: 'ob-editor-conditions__head' }, [
				el( 'h2', { id: 'ob-editor-conditions-title', text: __( 'Where should this template show?', 'openbuilder' ) } ),
			] ),
			el( 'div', { class: 'ob-editor-conditions__body' }, [ list, add, notice ] ),
			el( 'footer', { class: 'ob-editor-conditions__foot' }, [ cancel, saveButton ] ),
		] );

		add.addEventListener( 'click', () => picker.renderRule( picker.parse( 'include/general' ), list ) );
		cancel.addEventListener( 'click', () => dialog.close() );
		// The editor's own Escape shortcut swallows the native cancel, so Escape closes the dialog here, like Cancel.
		dialog.addEventListener( 'keydown', ( event ) => {
			if ( 'Escape' === event.key ) {
				event.preventDefault();
				event.stopPropagation();
				dialog.close();
			}
		} );
		dialog.addEventListener( 'cancel', ( event ) => {
			event.preventDefault();
			dialog.close();
		} );
		// Focus goes back to the button that opened the dialog.
		dialog.addEventListener( 'close', () => {
			if ( opener && opener.isConnected && opener.focus ) {
				opener.focus();
			}
			opener = null;
			publishMode = false;
		} );
		saveButton.addEventListener( 'click', save );
		// Any change after a save with conflicts means the conditions have to be saved again before publishing.
		[ 'input', 'change', 'click' ].forEach( ( name ) => list.addEventListener( name, () => {
			conditionsSaved = false;
		} ) );
		document.body.appendChild( dialog );
	}

	function open( options ) {
		const publish = !! ( options && options.publish );
		const id = ( options && options.id ) || documentId();
		const delegate = id ? delegateFor( id ) : null;
		if ( delegate ) {
			delegate.open( { id, publish } );
			return;
		}
		build();
		currentId = id;
		if ( ! currentId || dialog.open ) {
			return;
		}
		publishMode = publish;
		conditionsSaved = false;
		setPrimaryLabel();
		opener = document.activeElement && document.activeElement !== document.body ? document.activeElement : null;
		list.textContent = '';
		notice.hidden = true;
		apiFetch( { path: ns + '/templates/' + currentId + '/conditions' } )
			.then( ( result ) => {
				const saved = ( result.conditions || [] ).filter( Boolean );
				( saved.length ? saved : [ 'include/general' ] ).forEach( ( string ) => picker.render( string, list ) );
				dialog.showModal();
			} )
			.catch( ( error ) => {
				publishMode = false;
				toast( errorMessage( error ) );
			} );
	}

	// Publish menu entry. The V2 app bar keeps its menus in packages that can load after this script.
	let menuRegistered = false;

	function registerMenuEntry() {
		if ( menuRegistered ) {
			return true;
		}
		const v2 = window.elementorV2 || {};
		const menu = v2.editorAppBar && v2.editorAppBar.documentOptionsMenu;
		if ( ! menu || ! menu.registerAction ) {
			return false;
		}
		const documents = v2.editorDocuments || {};
		const icons = v2.icons || {};
		const Icon = icons.HierarchyIcon || icons.SettingsIcon;
		if ( ! Icon ) {
			return false;
		}
		menu.registerAction( {
			id: 'openbuilder-display-conditions',
			priority: 10,
			useProps: function useDisplayConditionsProps() {
				// Reading the active document through the hook re-renders the entry when the document changes.
				const active = documents.__useActiveDocument ? documents.__useActiveDocument() : null;
				const info = documentInfo( active ? active.id : 0 );
				return {
					icon: Icon,
					title: __( 'Display Conditions', 'openbuilder' ),
					visible: !! info,
					onClick: () => open( { id: info ? info.id : 0 } ),
				};
			},
		} );
		menuRegistered = true;
		return true;
	}

	// First publish: like Elementor Pro, the save of a template with a location is held back while it has no
	// conditions or is still a draft, so the owner picks where it shows first.
	function registerSaveHook() {
		const editor = window.elementor;
		const hookData = window.$e && window.$e.modules && window.$e.modules.hookData;
		if ( ! editor || ! hookData || ! hookData.Dependency || ! window.$e.hooks || ! window.$e.hooks.registerDataDependency ) {
			return false;
		}
		const ShowConditions = class extends hookData.Dependency {
			getCommand() {
				return 'document/save/default';
			}

			getId() {
				return 'openbuilder-theme-builder-show-conditions';
			}

			getConditions( args ) {
				if ( args && args.force ) {
					return false;
				}
				const info = documentInfo( args && args.document ? args.document.id : 0 );
				if ( ! info ) {
					return false;
				}
				return ! info.state.confirmed && ( ! info.state.count || isDraft() );
			}

			apply( args ) {
				const info = documentInfo( args && args.document ? args.document.id : 0 );
				open( { id: info ? info.id : 0, publish: true } );
				// Returning false stops this save; the dialog continues it with `force` once confirmed.
				return false;
			}
		};
		new ShowConditions().register();
		return true;
	}


	let bound = false;

	function bind() {
		const editor = window.elementor;
		if ( ! bound && editor && editor.channels && editor.channels.editor ) {
			bound = true;
			// The settings button passes no options; keep it opening in settings mode.
			editor.channels.editor.on( 'openbuilder:conditions:open', () => open() );
			registerSaveHook();
			if ( ! registerMenuEntry() ) {
				// The app bar package may not be there yet; try again when the editor has started.
				window.addEventListener( 'elementor/editor/init', registerMenuEntry, { once: true } );
				window.setTimeout( registerMenuEntry, 3000 );
			}
		}
	}

	if ( window.elementor && window.elementor.channels && window.elementor.channels.editor ) {
		bind();
	} else {
		window.addEventListener( 'elementor:init', bind );
		if ( window.jQuery ) {
			window.jQuery( window ).on( 'elementor:init', bind );
		}
	}

	// For tests and for other scripts that want to open the dialog.
	window.openBuilderTemplateConditions.open = open;

	// For dialogs that take over the entry points (popup-publish.js).
	window.openBuilderTemplateConditions.api = {
		el,
		picker,
		apiFetch,
		toast,
		errorMessage,
		isDraft,
		publishLabel,
		documentInfo,
		addDelegate: ( delegate ) => delegates.push( delegate ),
		// The owner has chosen where the document shows: later saves go through without asking again.
		confirm: ( id, count ) => {
			const info = documentInfo( id );
			if ( info ) {
				info.state.confirmed = true;
				info.state.count = count;
			}
		},
		// Continues the save that was held back; `force` skips the interception, so it cannot loop.
		continueSave: () => {
			if ( window.$e && window.$e.run ) {
				window.$e.run( 'document/save/default', { force: true } );
			}
		},
	};
}() );
