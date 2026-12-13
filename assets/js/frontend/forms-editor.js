/**
 * OpenBuilder forms: editor helpers.
 *
 * - Shows the "fields_map" control of mailing list actions as a repeater.
 * - Gives new form fields a unique ID (custom_id), so their inputs get a name.
 * - Loads lists, groups, tags and fields of a mailing service when its section is opened.
 */
( function ( $, window ) {
	'use strict';

	function uniqueId( items ) {
		var used = {};
		items.each( function ( model ) {
			used[ model.get( 'custom_id' ) ] = true;
		} );
		var id;
		do {
			id = 'field_' + Math.random().toString( 36 ).substr( 2, 7 );
		} while ( used[ id ] );
		return id;
	}

	var config = window.obFormsEditor || {};
	var __ = ( window.wp && window.wp.i18n && window.wp.i18n.__ ) ? window.wp.i18n.__ : function ( text ) {
		return text;
	};

	function text( value ) {
		return 'string' === typeof value || 'number' === typeof value ? String( value ) : '';
	}

	// Puts the options into a select control that is on screen, keeping its saved value.
	function setOptions( editor, name, options, multiple ) {
		var view = name && editor.getControlViewByName ? editor.getControlViewByName( name ) : null;
		if ( ! view || ! options || Array.isArray( options ) ) {
			return;
		}
		view.model.set( 'options', multiple ? options : $.extend( { '': __( 'Select...', 'openbuilder' ) }, options ) );
		view.render();
	}

	// Adds a row for each field of the service that has none yet; the email row points at the form's email field.
	function fillMap( settings, name, fields ) {
		var rows = name ? settings.get( name ) : null;
		if ( ! rows || 'function' !== typeof rows.add || ! Array.isArray( fields ) ) {
			return;
		}
		var emailField = '';
		var formFields = settings.get( 'form_fields' );
		if ( formFields && formFields.each ) {
			formFields.each( function ( field ) {
				if ( ! emailField && 'email' === field.get( 'field_type' ) ) {
					emailField = text( field.get( 'custom_id' ) );
				}
			} );
		}
		fields.forEach( function ( field ) {
			var id = text( field.remote_id );
			if ( ! id || rows.findWhere( { remote_id: id } ) ) {
				return;
			}
			rows.add( {
				remote_id: id,
				remote_label: text( field.remote_label ),
				remote_type: text( field.remote_type ),
				remote_required: !! field.remote_required,
				local_id: 'email' === id ? emailField : ''
			} );
		} );
	}

	// Shows why a service could not be read, the way Elementor reports editor errors.
	function showError( response ) {
		var data = response && response.data;
		var message = text( data && data.message ) || text( response && response.message ) || __( 'The list could not be loaded.', 'openbuilder' );
		var notifications = window.elementor && window.elementor.notifications;
		if ( notifications && 'function' === typeof notifications.showToast ) {
			notifications.showToast( { message: message } );
		}
	}

	function loadService( service, editor, model ) {
		var keys = config.services[ service ];
		var settings = model.get( 'settings' );
		var list = keys.multiple ? '' : text( settings.get( keys.list ) );

		$.post( config.ajaxUrl, {
			action: config.action,
			nonce: config.nonce,
			service: service,
			source: keys.source ? text( settings.get( keys.source ) ) : 'default',
			key: keys.key ? text( settings.get( keys.key ) ) : '',
			url: keys.url ? text( settings.get( keys.url ) ) : '',
			list: list
		} ).done( function ( response ) {
			if ( ! response || ! response.success || ! response.data ) {
				showError( response );
				return;
			}
			setOptions( editor, keys.list, response.data.lists, !! keys.multiple );
			setOptions( editor, keys.groups, response.data.groups, true );
			setOptions( editor, keys.tags, response.data.tags, true );
			fillMap( settings, keys.map, response.data.fields );
		} ).fail( function ( xhr ) {
			showError( xhr && xhr.responseJSON );
		} );

		// A Mailchimp audience has its own fields and groups: read them again when another one is picked.
		if ( keys.groups && ! settings.obListWatched ) {
			settings.obListWatched = true;
			settings.on( 'change:' + keys.list, function () {
				loadService( service, editor, model );
			} );
		}
	}

	$( window ).on( 'elementor:init', function () {
		var elementor = window.elementor;

		if ( elementor.modules && elementor.modules.controls && elementor.modules.controls.Repeater ) {
			elementor.addControlView( 'fields_map', elementor.modules.controls.Repeater );
		}

		elementor.channels.editor.on( 'section:activated', function ( sectionName, editor ) {
			var model = editor.getOption( 'editedElementView' ).getEditModel();
			if ( 'form' === model.get( 'widgetType' ) && 0 === sectionName.indexOf( 'section_' ) && config.services && config.services[ sectionName.substr( 8 ) ] ) {
				loadService( sectionName.substr( 8 ), editor, model );
				return;
			}
			if ( 'form' !== model.get( 'widgetType' ) || 'section_form_fields' !== sectionName ) {
				return;
			}
			var fields = model.get( 'settings' ).get( 'form_fields' );
			if ( ! fields || fields.obWatched ) {
				return;
			}
			fields.obWatched = true;
			fields.on( 'add', function ( item ) {
				if ( ! item.get( 'custom_id' ) ) {
					item.set( 'custom_id', uniqueId( fields ) );
				}
			} );
		} );
	} );
}( jQuery, window ) );
