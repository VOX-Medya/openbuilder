/**
 * Atomic form Mailchimp controls: the API key notice, the audience select, the groups chips and the field
 * mapping of the "Mailchimp" section. The same control types, prop shapes and editor request
 * (`pro_atomic_form_mailchimp_data`) as Elementor Pro, which registers its own when it is active.
 *
 * Also removes a custom API key from the copied element JSON, so a key typed on one form does not travel with
 * copy and paste.
 */
( function () {
	'use strict';

	if ( window.elementorPro ) {
		return;
	}

	const v2 = window.elementorV2 || {};
	const panel = v2.editorEditingPanel;
	const controls = v2.editorControls;
	const props = v2.editorProps;
	const elements = v2.editorElements;
	const adapters = v2.editorV1Adapters;
	const ui = v2.ui;
	const editorUi = v2.editorUi;
	const query = v2.query;
	const React = window.React;
	const i18n = window.wp && window.wp.i18n;

	if ( ! panel || ! panel.controlsRegistry || ! controls || ! props || ! elements || ! adapters || ! ui || ! query || ! React ) {
		return;
	}

	const el = React.createElement;
	const __ = i18n && i18n.__ ? i18n.__ : ( text ) => text;
	const TEXT_DOMAIN = 'openbuilder';

	const CONTROL_TYPE = {
		NOTICE: 'mailchimp-api-key-notice',
		AUDIENCE: 'mailchimp-audience',
		GROUPS: 'mailchimp-groups',
		FIELDS_MAP: 'mailchimp-fields-map',
	};
	const SETTING = {
		SOURCE: 'mailchimp-api-key-source',
		KEY: 'mailchimp-api-key',
		AUDIENCE: 'mailchimp-audience',
		GROUPS: 'mailchimp-groups',
		FIELDS_MAP: 'mailchimp-fields-map',
	};
	const AJAX_ACTION = 'pro_atomic_form_mailchimp_data';
	const KEY_STATUS_RESOURCE = 'api-key-status';
	const STALE_TIME = 60 * 1000;
	const NO_ITEMS = [];
	const EMAIL_TYPE = 'email';
	const MENU_PROPS = { MenuListProps: { sx: { maxHeight: '160px' } } };

	const fieldsMapUtil = props.createArrayPropUtils( props.keyValuePropTypeUtil.key, props.keyValuePropTypeUtil.schema, 'options' );

	function requestMailchimpData( data ) {
		return new Promise( ( resolve, reject ) => {
			const ajax = window.elementorCommon && window.elementorCommon.ajax;
			if ( ! ajax || ! ajax.addRequest ) {
				reject( new Error( __( 'Mailchimp data is unavailable.', TEXT_DOMAIN ) ) );
				return;
			}
			ajax.addRequest(
				AJAX_ACTION,
				{
					data,
					success: ( response ) => resolve( response ),
					error: ( error ) => reject( new Error( 'string' === typeof error && error ? error : __( 'Could not load Mailchimp data.', TEXT_DOMAIN ) ) ),
				},
				true
			);
		} );
	}

	function useDebouncedValue( value, delay ) {
		const state = React.useState( value );
		React.useEffect( () => {
			const timeout = setTimeout( () => state[ 1 ]( value ), delay );
			return () => clearTimeout( timeout );
		}, [ value, delay ] );
		return state[ 0 ];
	}

	function useMailchimpKeyStatus( initialHasGlobalKey ) {
		const result = query.useQuery( {
			queryKey: [ 'mailchimp', KEY_STATUS_RESOURCE ],
			queryFn: () => requestMailchimpData( { resource: KEY_STATUS_RESOURCE } ),
			refetchOnWindowFocus: true,
			retry: false,
			placeholderData: undefined === initialHasGlobalKey ? undefined : { has_global_key: initialHasGlobalKey },
		} );
		return { hasGlobalKey: !! ( result.data && result.data.has_global_key ), isLoading: result.isLoading };
	}

	function useMailchimpApiKey( initialHasGlobalKey ) {
		const settings = panel.useElement().settings;
		const status = useMailchimpKeyStatus( initialHasGlobalKey );
		const source = props.stringPropTypeUtil.extract( settings[ SETTING.SOURCE ] ) || 'default';
		const customKey = ( props.stringPropTypeUtil.extract( settings[ SETTING.KEY ] ) || '' ).trim();
		const isCustom = 'custom' === source;
		return {
			source,
			customKey,
			isCustom,
			isKeyAvailable: isCustom ? '' !== customKey : status.hasGlobalKey,
			hasAnyKey: status.hasGlobalKey || '' !== customKey,
			isKeyStatusLoading: status.isLoading,
			isLoading: ! isCustom && status.isLoading,
		};
	}

	function useMailchimpData( resource ) {
		const settings = panel.useElement().settings;
		const key = useMailchimpApiKey();
		const debouncedKey = useDebouncedValue( key.customKey, 500 );
		const isAudience = SETTING.AUDIENCE === resource;
		const audience = isAudience ? '' : props.stringPropTypeUtil.extract( settings[ SETTING.AUDIENCE ] ) || '';
		const apiKey = key.isCustom ? debouncedKey : '';
		const isKeyPending = key.isCustom && key.customKey !== debouncedKey;
		const enabled = key.isKeyAvailable && ! isKeyPending && ( isAudience || '' !== audience );
		const result = query.useQuery( {
			queryKey: [ 'mailchimp', resource, key.source, apiKey, audience ],
			queryFn: () =>
				requestMailchimpData( {
					resource,
					[ SETTING.SOURCE ]: key.source,
					[ SETTING.KEY ]: apiKey,
					[ SETTING.AUDIENCE ]: audience,
				} ),
			enabled,
			staleTime: STALE_TIME,
			refetchOnWindowFocus: false,
			retry: false,
		} );
		return {
			data: enabled ? result.data || NO_ITEMS : NO_ITEMS,
			isLoading: key.isKeyStatusLoading || isKeyPending || result.isLoading,
			error: enabled ? result.error : null,
		};
	}

	// Changing the audience clears what belongs to the old one, in one undo step.
	const AUDIENCE_SCOPED = [ SETTING.GROUPS, SETTING.FIELDS_MAP ];
	const TOUCHED = [ SETTING.AUDIENCE ].concat( AUDIENCE_SCOPED );
	const changeAudience = adapters.undoable(
		{
			do: ( args ) => {
				const previous = elements.getElementSettings( args.elementId, TOUCHED );
				const next = { [ SETTING.AUDIENCE ]: args.audience ? props.stringPropTypeUtil.create( args.audience ) : null };
				AUDIENCE_SCOPED.forEach( ( name ) => {
					next[ name ] = null;
				} );
				elements.updateElementSettings( { id: args.elementId, props: next, withHistory: false } );
				if ( v2.editorDocuments && v2.editorDocuments.setDocumentModifiedStatus ) {
					v2.editorDocuments.setDocumentModifiedStatus( true );
				}
				return previous;
			},
			undo: ( args, previous ) => {
				const restored = {};
				TOUCHED.forEach( ( name ) => {
					restored[ name ] = previous && undefined !== previous[ name ] ? previous[ name ] : null;
				} );
				elements.updateElementSettings( { id: args.elementId, props: restored, withHistory: false } );
			},
		},
		{
			title: ( args ) => elements.getElementLabel( args.elementId ),
			subtitle: __( '%s edited', TEXT_DOMAIN ).replace( '%s', __( 'Audience', TEXT_DOMAIN ) ),
		}
	);

	function audienceHelperText( state ) {
		if ( state.isLoading ) {
			return null;
		}
		if ( ! state.isKeyAvailable ) {
			return { severity: 'error', message: __( '`api_key` is required.', TEXT_DOMAIN ) };
		}
		if ( state.error ) {
			return { severity: 'error', message: state.error.message };
		}
		if ( state.isAudienceNotFound ) {
			return { severity: 'warning', message: __( 'Audience not found for this key.', TEXT_DOMAIN ) };
		}
		return null;
	}

	const NoticeControl = controls.createControl( ( properties ) => {
		const noticeProps = Object.assign( {}, properties );
		const initial = noticeProps.hasGlobalApiKey;
		delete noticeProps.hasGlobalApiKey;
		const key = useMailchimpApiKey( initial );
		const Notice = panel.controlsRegistry.get( 'notice' );
		if ( key.hasAnyKey || key.isKeyStatusLoading || ! Notice ) {
			return null;
		}
		return el( Notice, noticeProps );
	} );

	const AudienceControl = controls.createControl( ( properties ) => {
		const element = panel.useElement().element;
		const bound = controls.useBoundProp( props.stringPropTypeUtil );
		const key = useMailchimpApiKey();
		const result = useMailchimpData( SETTING.AUDIENCE );
		const value = bound.value;
		const isLoading = key.isKeyStatusLoading || result.isLoading;
		const selected = result.data.find( ( option ) => option.value === value );
		const helper = audienceHelperText( {
			isLoading,
			isKeyAvailable: key.isKeyAvailable,
			error: result.error,
			isAudienceNotFound: ! isLoading && ! result.error && key.isKeyAvailable && !! value && ! selected,
		} );
		const helperId = element.id + '-mailchimp-audience-helper-text';
		const isError = helper && 'error' === helper.severity;

		const select = el(
			ui.Select,
			{
				sx: { overflow: 'hidden' },
				displayEmpty: true,
				size: 'tiny',
				MenuProps: MENU_PROPS,
				'aria-label': __( 'Audience', TEXT_DOMAIN ),
				error: !! isError,
				SelectDisplayProps: { 'aria-describedby': helper ? helperId : undefined, 'aria-invalid': isError || undefined },
				renderValue: () => ( isLoading ? el( ui.CircularProgress, { size: 12, 'aria-label': __( 'Loading audiences', TEXT_DOMAIN ) } ) : ( selected ? selected.label : value ) || '' ),
				value: value || '',
				onChange: ( event ) => {
					const audience = event.target.value || null;
					if ( audience !== value ) {
						changeAudience( { elementId: element.id, audience } );
					}
				},
				disabled: bound.disabled || isLoading || ! key.isKeyAvailable || ! result.data.length,
				fullWidth: true,
			},
			result.data.map( ( option ) => el( editorUi.MenuListItem, { key: option.value, value: option.value }, option.label ) ),
			value && ! selected ? el( editorUi.MenuListItem, { value, sx: { display: 'none' } }, value ) : null
		);

		return el(
			ui.Stack,
			{ gap: 0.5 },
			el( panel.ControlTypeContainer, { layout: 'two-columns' }, properties.label ? el( panel.ControlLabel, null, properties.label ) : null, el( controls.ControlActions, null, select ) ),
			helper
				? el(
					ui.FormHelperText,
					{ id: helperId, role: isError ? 'alert' : 'status', error: !! isError, sx: 'warning' === helper.severity ? { color: 'warning.main' } : undefined },
					helper.message
				)
				: null
		);
	} );

	const GroupsControl = controls.createControl( () => {
		const result = useMailchimpData( SETTING.GROUPS );
		return el( controls.ChipsControl, { options: result.data } );
	} );

	/* --------------------------------------------------------------- Field mapping */

	const LABEL_WIDGET = 'e-form-label';
	const MAPPABLE = [ 'e-form-input', 'e-form-textarea', 'e-form-checkbox', 'e-form-radio-button', 'e-form-date-picker', 'e-form-time-picker', 'e-form-select', 'e-form-file-upload', 'e-form-hidden' ];
	const GROUPED = [ 'e-form-checkbox', 'e-form-radio-button' ];
	const FIELD_TYPE = {
		'e-form-textarea': 'textarea',
		'e-form-checkbox': 'checkbox',
		'e-form-radio-button': 'radio',
		'e-form-date-picker': 'date',
		'e-form-time-picker': 'time',
		'e-form-select': 'select',
		'e-form-file-upload': 'file',
		'e-form-hidden': 'hidden',
	};

	function readString( value ) {
		const text = props.stringPropTypeUtil.extract( value );
		return 'string' === typeof text ? text : '';
	}

	function stripHtml( value ) {
		return String( value ).replace( /<[^>]*>/g, '' ).trim();
	}

	function readLabelText( text ) {
		const value = text && text.value;
		if ( 'string' === typeof value ) {
			return stripHtml( value );
		}
		const content = value && value.content;
		return stripHtml( 'string' === typeof content ? content : readString( content ) );
	}

	function setting( container, widgetType, name ) {
		const stored = container.settings && container.settings.get ? container.settings.get( name ) : null;
		if ( null !== stored && undefined !== stored ) {
			return stored;
		}
		const cache = elements.getWidgetsCache();
		const schema = cache && cache[ widgetType ] && cache[ widgetType ].atomic_props_schema;
		return schema && schema[ name ] && undefined !== schema[ name ].default ? schema[ name ].default : null;
	}

	function visit( container, visitor ) {
		if ( ! container.children || ! container.children.forEach ) {
			return;
		}
		container.children.forEach( ( child ) => {
			visitor( child );
			visit( child, visitor );
		} );
	}

	function collectFormFields( formId ) {
		const form = elements.getContainer( formId );
		if ( ! form ) {
			return [];
		}
		const labels = new Map();
		const entries = [];
		visit( form, ( container ) => {
			const widgetType = container.model.get( 'widgetType' );
			if ( LABEL_WIDGET === widgetType ) {
				const inputId = readString( setting( container, widgetType, 'input-id' ) );
				const text = readLabelText( setting( container, widgetType, 'text' ) );
				if ( inputId && text && ! labels.has( inputId ) ) {
					labels.set( inputId, text );
				}
				return;
			}
			if ( widgetType && MAPPABLE.indexOf( widgetType ) > -1 ) {
				entries.push( {
					elementId: container.id,
					widgetType,
					storedCssid: readString( container.settings && container.settings.get ? container.settings.get( '_cssid' ) : '' ),
					name: readString( setting( container, widgetType, 'name' ) ),
					type: 'e-form-input' === widgetType ? readString( setting( container, widgetType, 'type' ) ) || 'text' : FIELD_TYPE[ widgetType ] || 'text',
					ownLabel: readString( setting( container, widgetType, 'label' ) ),
				} );
			}
		} );

		const fields = [];
		const byGroup = new Map();
		const ids = new Set();
		const counts = new Map();
		entries.forEach( ( entry ) => {
			const number = ( counts.get( entry.widgetType ) || 0 ) + 1;
			counts.set( entry.widgetType, number );
			const id = entry.storedCssid || entry.elementId;
			const aliases = [ entry.storedCssid, entry.elementId ].filter( Boolean );
			const groupName = GROUPED.indexOf( entry.widgetType ) > -1 ? entry.name : '';
			const group = groupName ? byGroup.get( groupName ) : undefined;
			if ( group ) {
				aliases.forEach( ( alias ) => {
					if ( group.aliases.indexOf( alias ) < 0 ) {
						group.aliases.push( alias );
					}
				} );
				return;
			}
			if ( ids.has( id ) ) {
				return;
			}
			let label = groupName || entry.ownLabel || ( entry.storedCssid && labels.get( entry.storedCssid ) ) || entry.name || entry.storedCssid;
			if ( ! label ) {
				const cache = elements.getWidgetsCache();
				const title = cache && cache[ entry.widgetType ] && cache[ entry.widgetType ].title;
				label = title ? title + ' ' + number : entry.elementId;
			}
			const field = { id, type: entry.type, label, aliases };
			ids.add( id );
			fields.push( field );
			if ( groupName ) {
				byGroup.set( groupName, field );
			}
		} );
		return fields;
	}

	const MUTATING_COMMANDS = [ 'document/elements/create', 'document/elements/delete', 'document/elements/move', 'document/elements/settings', 'document/elements/set-settings', 'document/history/undo', 'document/history/redo' ];

	function useFormFields( formId ) {
		const state = React.useState( () => collectFormFields( formId ) );
		const formFields = state[ 0 ];
		const setFormFields = state[ 1 ];
		React.useEffect( () => {
			const refresh = () => {
				const next = collectFormFields( formId );
				setFormFields( ( current ) => ( JSON.stringify( current ) === JSON.stringify( next ) ? current : next ) );
			};
			refresh();
			return adapters.__privateListenTo( MUTATING_COMMANDS.map( ( command ) => adapters.commandEndEvent( command ) ), refresh );
		}, [ formId ] );
		return formFields;
	}

	function selectedField( options, savedId ) {
		if ( ! savedId ) {
			return '';
		}
		const found = options.find( ( option ) => option.id === savedId ) || options.find( ( option ) => option.aliases.indexOf( savedId ) > -1 );
		return found ? found.id : '';
	}

	const FieldsMapControl = controls.createControl( () => {
		const element = panel.useElement().element;
		const bound = controls.useBoundProp( fieldsMapUtil );
		const key = useMailchimpApiKey();
		const result = useMailchimpData( SETTING.FIELDS_MAP );
		const formFields = useFormFields( element.id );

		if ( result.isLoading ) {
			return el( ui.Box, { role: 'status' }, el( ui.CircularProgress, { size: 12, 'aria-label': __( 'Loading fields', TEXT_DOMAIN ) } ) );
		}
		if ( result.error ) {
			return el( ui.FormHelperText, { error: true, role: 'alert' }, result.error.message );
		}
		if ( ! key.isKeyAvailable ) {
			return null;
		}
		if ( ! result.data.length ) {
			return el( ui.FormHelperText, { role: 'status' }, __( 'This audience has no fields to map.', TEXT_DOMAIN ) );
		}

		const saved = {};
		( bound.value || [] ).forEach( ( item ) => {
			const pair = props.keyValuePropTypeUtil.extract( item ) || {};
			saved[ readString( pair.key ) ] = readString( pair.value );
		} );
		const optionsFor = ( remote ) => formFields.filter( ( field ) => EMAIL_TYPE !== remote.remote_type || EMAIL_TYPE === field.type );
		const update = ( remoteId, formFieldId ) => {
			const next = Object.assign( {}, saved, { [ remoteId ]: formFieldId } );
			bound.setValue(
				result.data
					.filter( ( remote ) => selectedField( optionsFor( remote ), next[ remote.remote_id ] ) )
					.map( ( remote ) => props.keyValuePropTypeUtil.create( { key: props.stringPropTypeUtil.create( remote.remote_id ), value: props.stringPropTypeUtil.create( next[ remote.remote_id ] ) } ) )
			);
		};

		return el(
			ui.Stack,
			{ gap: 1 },
			result.data.map( ( remote ) => {
				const options = optionsFor( remote );
				const labelId = element.id + '-mailchimp-field-' + remote.remote_id + '-label';
				return el(
					ui.Grid,
					{ container: true, alignItems: 'center', key: remote.remote_id },
					el( ui.Grid, { item: true, xs: 6 }, el( controls.ControlFormLabel, { id: labelId }, remote.remote_label, remote.remote_required ? el( 'span', { 'aria-hidden': 'true' }, ' *' ) : null ) ),
					el(
						ui.Grid,
						{ item: true, xs: 6 },
						el(
							ui.Select,
							{
								size: 'tiny',
								fullWidth: true,
								displayEmpty: true,
								SelectDisplayProps: { 'aria-labelledby': labelId, 'aria-required': remote.remote_required || undefined },
								value: selectedField( options, saved[ remote.remote_id ] ),
								onChange: ( event ) => update( remote.remote_id, event.target.value ),
							},
							el( ui.MenuItem, { value: '' }, __( 'None', TEXT_DOMAIN ) ),
							options.map( ( option ) => el( ui.MenuItem, { key: option.id, value: option.id }, option.label ) )
						)
					)
				);
			} )
		);
	} );

	/* ------------------------------------------------ Custom key stays off the clipboard */

	function hasCustomKey( element ) {
		const stored = element && element.settings ? element.settings[ SETTING.KEY ] : null;
		const value = stored && 'object' === typeof stored ? stored.value : stored;
		return ( 'string' === typeof value && '' !== value.trim() ) || !! ( element && element.elements && element.elements.some( hasCustomKey ) );
	}

	function withoutCustomKey( element ) {
		const copy = Object.assign( {}, element );
		if ( element.settings ) {
			copy.settings = Object.assign( {}, element.settings );
			delete copy.settings[ SETTING.KEY ];
		}
		if ( element.elements ) {
			copy.elements = element.elements.map( withoutCustomKey );
		}
		return copy;
	}

	function copyToClipboard( text ) {
		const area = document.createElement( 'textarea' );
		area.value = text;
		document.body.appendChild( area );
		area.select();
		let copied = false;
		try {
			copied = document.execCommand( 'copy' );
		} catch ( error ) {
			copied = false;
		}
		document.body.removeChild( area );
		if ( ! copied && navigator.clipboard ) {
			navigator.clipboard.writeText( text ).catch( () => {} );
		}
	}

	function removeKeyOnCopy() {
		adapters.registerDataHook( 'after', 'document/elements/copy', ( args, result ) => {
			if ( false === result ) {
				return;
			}
			const storageKey = args.storageKey || 'clipboard';
			const storage = window.elementorCommon && window.elementorCommon.storage;
			const data = storage ? storage.get( storageKey ) : null;
			if ( ! data || ! data.elements || ! data.elements.some( hasCustomKey ) ) {
				return;
			}
			const clean = Object.assign( {}, data, { elements: data.elements.map( withoutCustomKey ) } );
			// The editor's own paste reads this storage; the system clipboard gets the same clean copy.
			if ( storage.set ) {
				storage.set( storageKey, clean );
			}
			copyToClipboard( JSON.stringify( clean ) );
		} );
	}

	const registry = panel.controlsRegistry;
	registry.register( CONTROL_TYPE.NOTICE, NoticeControl, 'custom', props.stringPropTypeUtil );
	registry.register( CONTROL_TYPE.AUDIENCE, AudienceControl, 'custom', props.stringPropTypeUtil );
	registry.register( CONTROL_TYPE.GROUPS, GroupsControl, 'full', props.stringArrayPropTypeUtil );
	registry.register( CONTROL_TYPE.FIELDS_MAP, FieldsMapControl, 'full', fieldsMapUtil );
	removeKeyOnCopy();
}() );
