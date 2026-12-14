/**
 * OpenBuilder forms: editor helpers.
 *
 * - Shows the "fields_map" control of mailing list actions as a repeater.
 * - Gives new form fields a unique ID (custom_id), so their inputs get a name.
 * - Loads lists, groups, tags and fields of a mailing service when its section is opened.
 * - Gives the preview Pro's two JavaScript extension points for form fields (see applyPreviewHooks()).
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

	// Drops saved choices the service no longer offers (another key or audience was chosen).
	function dropStale( settings, name, options, multiple ) {
		if ( ! name || ! options || Array.isArray( options ) ) {
			return;
		}
		var saved = settings.get( name );
		if ( multiple ) {
			if ( Array.isArray( saved ) ) {
				var kept = saved.filter( function ( id ) {
					return Object.prototype.hasOwnProperty.call( options, id );
				} );
				if ( kept.length !== saved.length ) {
					settings.set( name, kept );
				}
			}
		} else if ( saved && ! Object.prototype.hasOwnProperty.call( options, saved ) ) {
			settings.set( name, '' );
		}
	}

	// Brings the mapping rows in line with the service's fields: rows the service still has keep the
	// form field they point at (and get the service's current label and type), rows it no longer has are
	// removed, fields without a row get one; the email row points at the form's email field.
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
		var known = {};
		fields.forEach( function ( field ) {
			var id = text( field.remote_id );
			if ( id ) {
				known[ id ] = field;
			}
		} );
		// Only rows that came from the service (they carry its label) are checked; a row typed by hand stays.
		rows.models.slice().forEach( function ( row ) {
			if ( row.get( 'remote_label' ) && ! known[ text( row.get( 'remote_id' ) ) ] ) {
				rows.remove( row );
			}
		} );
		fields.forEach( function ( field ) {
			var id = text( field.remote_id );
			if ( ! id ) {
				return;
			}
			var row = rows.findWhere( { remote_id: id } );
			var info = {
				remote_label: text( field.remote_label ),
				remote_type: text( field.remote_type ),
				remote_required: !! field.remote_required
			};
			if ( row ) {
				row.set( info );
				return;
			}
			rows.add( $.extend( { remote_id: id, local_id: 'email' === id ? emailField : '' }, info ) );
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

	// The ID of the document being edited, so the server checks that this very document may be edited.
	function documentId() {
		var elementor = window.elementor || {};
		if ( elementor.documents && 'function' === typeof elementor.documents.getCurrentId ) {
			return elementor.documents.getCurrentId();
		}
		return elementor.config && elementor.config.document ? elementor.config.document.id : '';
	}

	// Whether the panel still shows this element: an answer for another element or a closed panel is dropped.
	function isShown( editor, model ) {
		try {
			return ! editor.isDestroyed && editor.getOption( 'editedElementView' ).getEditModel() === model;
		} catch ( e ) {
			return false;
		}
	}

	function loadService( service, editor, model ) {
		var keys = config.services[ service ];
		var settings = model.get( 'settings' );
		var state = settings.obLoads = settings.obLoads || {};
		var entry = state[ service ] = state[ service ] || { token: 0, xhr: null, timer: null, editor: null };
		var token = ++entry.token;
		entry.editor = editor;

		// A newer choice replaces the request still on its way: only the latest answer is used.
		if ( entry.xhr && 'function' === typeof entry.xhr.abort ) {
			entry.xhr.abort();
		}
		var list = keys.multiple ? '' : text( settings.get( keys.list ) );
		var current = function () {
			return token === entry.token && isShown( entry.editor, model );
		};

		entry.xhr = $.post( config.ajaxUrl, {
			action: config.action,
			nonce: config.nonce,
			post_id: documentId(),
			service: service,
			source: keys.source ? text( settings.get( keys.source ) ) : 'default',
			key: keys.key ? text( settings.get( keys.key ) ) : '',
			url: keys.url ? text( settings.get( keys.url ) ) : '',
			list: list
		} ).done( function ( response ) {
			if ( ! current() ) {
				return;
			}
			if ( ! response || ! response.success || ! response.data ) {
				showError( response );
				return;
			}
			var data = response.data;
			setOptions( editor, keys.list, data.lists, !! keys.multiple );
			setOptions( editor, keys.groups, data.groups, true );
			setOptions( editor, keys.tags, data.tags, true );
			dropStale( settings, keys.list, data.lists, !! keys.multiple );
			dropStale( settings, keys.groups, data.groups, true );
			dropStale( settings, keys.tags, data.tags, true );
			fillMap( settings, keys.map, data.fields );
		} ).fail( function ( xhr, status ) {
			if ( 'abort' !== status && current() ) {
				showError( xhr && xhr.responseJSON );
			}
		} );

		// Another key source, key, address or (Mailchimp) audience: read the service again, once the typing pauses.
		if ( ! entry.watched ) {
			entry.watched = true;
			var events = [ keys.source, keys.key, keys.url, keys.groups ? keys.list : '' ].filter( Boolean ).map( function ( name ) {
				return 'change:' + name;
			} ).join( ' ' );
			settings.on( events, function () {
				entry.token++; // What is on its way was asked for the old values.
				clearTimeout( entry.timer );
				entry.timer = setTimeout( function () {
					if ( isShown( entry.editor, model ) ) {
						loadService( service, entry.editor, model );
					}
				}, 400 );
			} );
		}
	}

	onEditorInit( function () {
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
	// Field types Pro's own preview template draws itself. Any other type goes to the "field/{type}" filter there.
	var PRO_PREVIEW_TYPES = [ 'step', 'html', 'textarea', 'select', 'radio', 'checkbox', 'text', 'email', 'url', 'password', 'number', 'search' ];

	// Types that print no label.
	var NO_LABEL_TYPES = [ 'hidden', 'html', 'step' ];

	/**
	 * Pro draws the form preview from a JavaScript template and lets add-ons change it through two filters:
	 * `elementor_pro/forms/content_template/item` (item, index, settings) for every field, and
	 * `elementor_pro/forms/content_template/field/{type}` ('', item, index, settings) for a type its template does
	 * not know, which returns the field markup. OpenBuilder draws the preview on the server, so the same
	 * filters are applied to the server's markup once it is on screen: a changed label is written into the
	 * field's label, and markup a type filter returns replaces the field's control. Fields are matched to the
	 * form's fields by position. The copy the filters get is not the saved item: they cannot change the form.
	 *
	 * @param {jQuery} $scope The form widget in the preview.
	 */
	function applyPreviewHooks( $scope ) {
		var elementor = window.elementor;
		if ( ! elementor || ! elementor.hooks || ! elementor.getContainer || ! $scope || ! $scope.length ) {
			return;
		}
		// A form outside the edited document (a footer template, say) has no container here, and
		// getContainer() throws for it instead of returning nothing.
		var container;
		try {
			container = elementor.getContainer( $scope.attr( 'data-id' ) );
		} catch ( e ) {
			return;
		}
		if ( ! container || ! container.settings ) {
			return;
		}
		var settings = container.settings.toJSON();
		var fields = Array.isArray( settings.form_fields ) ? settings.form_fields : [];
		var copies = fields.map( function ( item ) {
			return $.extend( {}, item );
		} );
		settings.form_fields = copies;

		var $groups = $scope.find( '.elementor-form-fields-wrapper > .elementor-field-group' ).not( '.elementor-field-type-submit' );

		copies.forEach( function ( copy, i ) {
			var $group = $groups.eq( i );
			if ( ! $group.length ) {
				return;
			}
			var item = elementor.hooks.applyFilters( 'elementor_pro/forms/content_template/item', copy, String( i ), settings );
			if ( ! item || 'object' !== typeof item ) {
				return;
			}

			// The label.
			var label = text( item.field_label );
			if ( label !== text( fields[ i ].field_label ) && NO_LABEL_TYPES.indexOf( text( item.field_type ) ) < 0 ) {
				var $label = $group.children( 'label.elementor-field-label' ).first();
				if ( ! label ) {
					$label.remove();
				} else if ( $label.length ) {
					$label.text( label );
				} else {
					$( '<label class="elementor-field-label"></label>' ).text( label ).prependTo( $group );
				}
			}

			// The control of a type Pro's template does not draw.
			var type = _.escape( text( item.field_type ) );
			if ( PRO_PREVIEW_TYPES.indexOf( type ) >= 0 ) {
				return;
			}
			item.field_type = type;
			item.field_value = _.escape( text( item.field_value ) );
			item.placeholder = _.escape( text( item.placeholder ) );
			var markup = elementor.hooks.applyFilters( 'elementor_pro/forms/content_template/field/' + type, '', item, String( i ), settings );
			if ( markup && 'string' === typeof markup ) {
				$group.children().not( 'label.elementor-field-label' ).remove();
				$group.append( markup );
			}
		} );
	}

	/**
	 * Runs applyPreviewHooks() without letting an error stop Elementor's own preview start-up.
	 *
	 * @param {jQuery} $scope The form widget in the preview.
	 */
	function safeApplyPreviewHooks( $scope ) {
		try {
			applyPreviewHooks( $scope );
		} catch ( e ) {
			if ( window.console && window.console.warn ) {
				window.console.warn( 'OpenBuilder forms preview:', e );
			}
		}
	}

	onEditorInit( function () {
		if ( ! window.elementor || 'function' !== typeof window.elementor.on ) {
			return;
		}
		window.elementor.on( 'preview:loaded', function () {
			var frame = window.elementor.$preview && window.elementor.$preview[ 0 ] ? window.elementor.$preview[ 0 ].contentWindow : null;
			if ( ! frame || ! frame.elementorFrontend ) {
				return;
			}
			frame.elementorFrontend.hooks.addAction( 'frontend/element_ready/form.default', function ( $scope ) {
				safeApplyPreviewHooks( $scope );
			} );
			// Forms that finished loading before this handler existed.
			$( frame.document ).find( '.elementor-widget-form' ).each( function () {
				safeApplyPreviewHooks( $( this ) );
			} );
		} );
	} );
}( jQuery, window ) );
