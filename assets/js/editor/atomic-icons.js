/**
 * Atomic icon picker: lists the uploaded icon libraries (Fontello, IcoMoon, Fontastic) in Elementor's icon library
 * and shows a saved custom icon, as Pro's atomic custom icons do. Icons come from the OpenBuilder REST route as
 * sanitized inline SVG; Elementor sanitizes it once more before it draws it.
 *
 * With a Font Awesome Pro kit configured by the owner, a Font Awesome Pro icon the kit can draw in this browser is
 * stored once (geometry only) so it also renders on the frontend. Nothing is fetched from Font Awesome by this
 * script and no Font Awesome Pro data is bundled.
 */
( function () {
	'use strict';

	// With Elementor Pro in the editor, Pro registers its own providers.
	if ( window.elementorPro ) {
		return;
	}

	const settings = window.openBuilderAtomicIcons || {};
	const controls = window.elementorV2 && window.elementorV2.editorControls;
	const React = window.React;

	if ( ! controls || typeof controls.registerIconLibraryProvider !== 'function' || ! React || ! settings.restUrl ) {
		return;
	}

	const PAGE_SIZE = 250;
	const MAX_PAGES = 100;
	const FAILURE_RETRY_MS = 30000;
	const ICON_SIZE = 512;
	const FA_PREFIXES = { 'fa-solid': 'fas', 'fa-regular': 'far', 'fa-light': 'fal', 'fa-brands': 'fab' };

	const iconMaps = new Map();
	const singleIcons = new Map();
	let libraryList = null;
	let libraryRequest = null;

	function config() {
		const common = window.elementorCommon;
		return ( common && common.config && common.config.fontAwesome && common.config.fontAwesome.v7 ) || {};
	}

	function librariesEnabled() {
		return true === config().customIconLibrariesEnabled;
	}

	function renderingEnabled() {
		return librariesEnabled() || true === config().customIconRenderingEnabled;
	}

	function packNames() {
		const packs = config().customIconPacks;
		return packs && typeof packs === 'object' ? Object.keys( packs ) : [];
	}

	function libraryPrefix( name ) {
		const libraries = window.elementor && window.elementor.config && window.elementor.config.icons && window.elementor.config.icons.libraries;
		const found = Array.isArray( libraries ) ? libraries.find( ( item ) => item && String( item.name ) === name ) : null;
		return found && typeof found.prefix === 'string' ? found.prefix : '';
	}

	function endpoint( path, params ) {
		const query = Object.keys( params )
			.map( ( key ) => encodeURIComponent( key ) + '=' + encodeURIComponent( params[ key ] ) )
			.join( '&' );
		const base = settings.restUrl + path;
		return base + ( base.indexOf( '?' ) === -1 ? '?' : '&' ) + query;
	}

	function request( path, params, body ) {
		const options = {
			method: body ? 'POST' : 'GET',
			credentials: 'same-origin',
			headers: { 'X-WP-Nonce': settings.nonce || '' },
		};
		if ( body ) {
			options.headers[ 'Content-Type' ] = 'application/json';
			options.body = JSON.stringify( body );
		}
		return window.fetch( endpoint( path, params ), options ).then( ( response ) => {
			if ( ! response.ok ) {
				throw new Error( 'HTTP ' + response.status );
			}
			return response.json();
		} );
	}

	function cached( map, key, load ) {
		const hit = map.get( key );
		if ( hit && ( null === hit.failedAt || Date.now() - hit.failedAt < FAILURE_RETRY_MS ) ) {
			return hit.promise;
		}
		const entry = { failedAt: null, promise: null };
		entry.promise = load( () => {
			entry.failedAt = Date.now();
		} );
		map.set( key, entry );
		return entry.promise;
	}

	function loadIconMap( library ) {
		return cached( iconMaps, library, async ( onFailure ) => {
			const icons = {};
			try {
				for ( let page = 0; page < MAX_PAGES; page++ ) {
					const result = await request( 'custom-icon-svg', { library, offset: page * PAGE_SIZE, limit: PAGE_SIZE } );
					Object.keys( ( result && result.icons ) || {} ).forEach( ( key ) => {
						if ( typeof result.icons[ key ] === 'string' && result.icons[ key ] !== '' ) {
							icons[ key ] = result.icons[ key ];
						}
					} );
					if ( ! result || true !== result.truncated ) {
						break;
					}
				}
			} catch ( error ) {
				onFailure();
			}
			return icons;
		} );
	}

	function iconName( prefix, value ) {
		const parts = value.trim().split( /\s+/ );
		const last = parts.length ? parts[ parts.length - 1 ] : value;
		return prefix && last.indexOf( prefix ) === 0 ? last.slice( prefix.length ) : last;
	}

	function loadLibraries() {
		if ( libraryList ) {
			return Promise.resolve( libraryList );
		}
		if ( ! libraryRequest ) {
			libraryRequest = Promise.all(
				packNames().map( async ( library ) => {
					const map = await loadIconMap( library );
					const prefix = libraryPrefix( library );
					return Object.keys( map ).map( ( value ) => {
						const name = iconName( prefix, value );
						return {
							id: library + ':' + name,
							name,
							label: name.replace( /-/g, ' ' ),
							library,
							value,
							aliases: [],
							width: ICON_SIZE,
							height: ICON_SIZE,
							paths: [],
							glyphClass: value,
							svgMarkup: map[ value ],
						};
					} );
				} )
			).then( ( lists ) => {
				libraryList = lists.reduce( ( all, list ) => all.concat( list ), [] );
				return libraryList;
			} );
		}
		return libraryRequest;
	}

	function useCustomIcons( enabled ) {
		const active = enabled && librariesEnabled();
		const [ state, setState ] = React.useState( () => ( { data: libraryList || [], loading: active && ! libraryList } ) );
		React.useEffect( () => {
			if ( ! active || libraryList ) {
				return undefined;
			}
			let live = true;
			loadLibraries().then( ( data ) => live && setState( { data, loading: false } ), () => live && setState( { data: [], loading: false } ) );
			return () => {
				live = false;
			};
		}, [ active ] );
		return { data: state.data, isLoading: state.loading };
	}

	function resolveCustomSvg( library, value ) {
		if ( ! renderingEnabled() || packNames().indexOf( String( library ) ) === -1 ) {
			return Promise.resolve( null );
		}
		if ( librariesEnabled() ) {
			return loadIconMap( String( library ) ).then( ( map ) => ( typeof map[ value ] === 'string' && map[ value ] !== '' ? map[ value ] : null ) );
		}
		return cached( singleIcons, library + '\0' + value, async ( onFailure ) => {
			try {
				const result = await request( 'custom-icon-svg', { library, value } );
				return result && typeof result.html === 'string' && result.html !== '' ? result.html : null;
			} catch ( error ) {
				onFailure();
				return null;
			}
		} );
	}

	// Font Awesome Pro: only icons the owner's own kit can draw here, only when the owner configured a kit.
	function kitGeometry( library, value ) {
		const kit = window.FontAwesome;
		const prefix = FA_PREFIXES[ library ];
		const match = /^fa-[a-z]+ fa-([a-z0-9-]+)$/.exec( value );
		if ( ! kit || ! prefix || ! match ) {
			return null;
		}
		let definition = null;
		try {
			definition = typeof kit.findIconDefinition === 'function' ? kit.findIconDefinition( { prefix, iconName: match[ 1 ] } ) : null;
			if ( ! definition && typeof kit.icon === 'function' ) {
				const rendered = kit.icon( { prefix, iconName: match[ 1 ] } );
				definition = rendered && rendered.icon ? rendered : null;
			}
		} catch ( error ) {
			return null;
		}
		const data = definition && definition.icon;
		if ( ! Array.isArray( data ) || typeof data[ 4 ] !== 'string' ) {
			return null;
		}
		return { width: Number( data[ 0 ] ), height: Number( data[ 1 ] ), paths: [ data[ 4 ] ] };
	}

	function resolveFontAwesomePro( library, value ) {
		if ( true !== ( config().fontAwesomePro || {} ).enabled || ! FA_PREFIXES[ library ] ) {
			return Promise.resolve( null );
		}
		return cached( singleIcons, 'fa\0' + library + '\0' + value, async ( onFailure ) => {
			try {
				const result = await request( 'font-awesome-pro-icon', { library, value } );
				if ( result && typeof result.html === 'string' && result.html !== '' ) {
					return result.html;
				}
				const geometry = settings.canStore ? kitGeometry( library, value ) : null;
				if ( ! geometry ) {
					return null;
				}
				await request( 'font-awesome-pro-icon', {}, Object.assign( { library, value }, geometry ) );
				const stored = await request( 'font-awesome-pro-icon', { library, value } );
				return stored && typeof stored.html === 'string' && stored.html !== '' ? stored.html : null;
			} catch ( error ) {
				onFailure();
				return null;
			}
		} );
	}

	const noIcons = { data: [], isLoading: false };

	controls.registerIconLibraryProvider( {
		id: 'openbuilder-custom-icon-libraries',
		useIcons: useCustomIcons,
		resolveSvg: resolveCustomSvg,
	} );

	if ( typeof controls.resolveProviderIconPreviewSvg === 'function' ) {
		controls.registerIconLibraryProvider( {
			id: 'openbuilder-font-awesome-pro',
			useIcons: () => noIcons,
			resolveSvg: resolveFontAwesomePro,
			resolvePreviewSvg: resolveFontAwesomePro,
		} );
	}

	// The upload button of the picker opens the Custom Icons screen.
	const inject = controls.injectIntoIconLibraryUploadAction;
	const UploadButton = controls.IconLibraryUploadButton;
	if ( typeof inject === 'function' && UploadButton ) {
		inject( {
			id: 'openbuilder-custom-icons-upload-action',
			component: function UploadAction() {
				const url = config().customIconLibrariesUploadUrl;
				return url ? React.createElement( UploadButton, { onClick: () => window.open( url, '_blank', 'noopener' ) } ) : null;
			},
		} );
	}
}() );
