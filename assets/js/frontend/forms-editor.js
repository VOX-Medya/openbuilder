/**
 * OpenBuilder forms: editor helpers.
 *
 * - Shows the "fields_map" control of mailing list actions as a repeater.
 * - Gives new form fields a unique ID (custom_id), so their inputs get a name.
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

	$( window ).on( 'elementor:init', function () {
		var elementor = window.elementor;

		if ( elementor.modules && elementor.modules.controls && elementor.modules.controls.Repeater ) {
			elementor.addControlView( 'fields_map', elementor.modules.controls.Repeater );
		}

		elementor.channels.editor.on( 'section:activated', function ( sectionName, editor ) {
			var model = editor.getOption( 'editedElementView' ).getEditModel();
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
