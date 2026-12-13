#!/usr/bin/env node
/**
 * Builds the complete MX Icons library (npm package mx-icons, MIT) into
 * OpenBuilder, for Elementor's icon picker.
 *
 * Usage: node tools/build-mx-icons.mjs <mx-icons-dist-components-dir> <out-dir>
 *
 * The compiled mx-icons components are tiny React render functions. Instead of
 * running React, this script evaluates each component with a stub JSX runtime
 * (the same approach as tools/build-icons.mjs) and serialises the resulting
 * element tree to standalone SVG files. The security rules (element/attribute
 * allowlists, URL checks), the inherited-fill materialisation and the per-icon
 * ID namespacing are ported from the standalone "MX Icons for Elementor"
 * plugin's scripts/generator-lib.mjs, so pages built with that plugin render
 * identically. The build fails loudly on anything unexpected.
 *
 * Output:
 *   <out-dir>/icons/<variant>/<slug>.svg   one file per family/variant
 *   <out-dir>/manifests/<variant>.json     { "icons": [ slug, ... ] }, sorted
 *   <out-dir>/libraries.php                variant => label + count summary
 */
import { readFileSync, writeFileSync, existsSync, mkdirSync, readdirSync, rmSync } from 'node:fs';
import { join, dirname, resolve } from 'node:path';

const [ , , componentsDirArg, outDirArg ] = process.argv;
if ( ! componentsDirArg || ! outDirArg ) {
	console.error( 'Usage: node build-mx-icons.mjs <mx-icons-dist-components-dir> <out-dir>' );
	process.exit( 1 );
}

const componentsRoot = resolve( componentsDirArg );
const outputRoot = resolve( outDirArg );

if ( ! existsSync( componentsRoot ) ) {
	console.error( `Components directory not found: ${ componentsRoot }` );
	process.exit( 1 );
}

/**
 * Stops the build on any unsafe or unexpected input.
 *
 * @param {string} message Error message.
 */
const fail = ( message ) => {
	console.error( `build-mx-icons: ${ message }` );
	process.exit( 1 );
};

/*
 * Security rules ported from the standalone plugin's generator-lib.mjs.
 */
const SAFE_ELEMENTS = new Set( [ 'path', 'circle', 'rect', 'line', 'polyline', 'polygon', 'ellipse', 'g', 'defs', 'clipPath', 'mask', 'linearGradient', 'radialGradient', 'stop', 'use' ] );
const GRAPHICAL_ELEMENTS = new Set( [ 'path', 'circle', 'rect', 'line', 'polyline', 'polygon', 'ellipse', 'use' ] );
const ATTRIBUTE_MAP = { className: 'class', clipPath: 'clip-path', clipRule: 'clip-rule', fillOpacity: 'fill-opacity', fillRule: 'fill-rule', floodColor: 'flood-color', floodOpacity: 'flood-opacity', gradientTransform: 'gradientTransform', gradientUnits: 'gradientUnits', markerEnd: 'marker-end', markerMid: 'marker-mid', markerStart: 'marker-start', preserveAspectRatio: 'preserveAspectRatio', stopColor: 'stop-color', stopOpacity: 'stop-opacity', strokeDasharray: 'stroke-dasharray', strokeDashoffset: 'stroke-dashoffset', strokeLinecap: 'stroke-linecap', strokeLinejoin: 'stroke-linejoin', strokeMiterlimit: 'stroke-miterlimit', strokeOpacity: 'stroke-opacity', strokeWidth: 'stroke-width', vectorEffect: 'vector-effect', viewBox: 'viewBox', xlinkHref: 'xlink:href' };
const SAFE_ATTRIBUTES = new Set( [ 'id', 'class', 'd', 'fill', 'stroke', 'opacity', 'fill-opacity', 'fill-rule', 'stroke-opacity', 'stroke-width', 'stroke-linecap', 'stroke-linejoin', 'stroke-miterlimit', 'stroke-dasharray', 'stroke-dashoffset', 'clip-rule', 'clip-path', 'mask', 'transform', 'vector-effect', 'x', 'y', 'x1', 'y1', 'x2', 'y2', 'cx', 'cy', 'r', 'rx', 'ry', 'width', 'height', 'points', 'pathLength', 'offset', 'stop-color', 'stop-opacity', 'gradientUnits', 'gradientTransform', 'fx', 'fy', 'fr', 'href', 'xlink:href', 'preserveAspectRatio' ] );

// React-specific props that never become SVG attributes; the root <svg> gets
// fixed width/height/xmlns values instead.
const REACT_PROPS = new Set( [ 'children', 'key', 'ref', 'className', 'style', 'size', 'color' ] );
const ROOT_SKIP = new Set( [ ...REACT_PROPS, 'width', 'height', 'xmlns' ] );

/**
 * Validates a slug-shaped identifier.
 *
 * @param {string} value Value to check.
 * @param {string} label Label used in the error message.
 * @return {string} The validated value.
 */
function validateSlug( value, label = 'slug' ) {
	if ( ! /^[a-z0-9]+(?:-[a-z0-9]+)*$/.test( value ) ) {
		fail( `Invalid ${ label }: ${ value }` );
	}
	return value;
}

/**
 * Maps a React attribute name to its SVG name.
 *
 * @param {string} name React attribute name.
 * @return {string} SVG attribute name.
 */
function svgAttributeName( name ) {
	if ( ATTRIBUTE_MAP[ name ] ) {
		return ATTRIBUTE_MAP[ name ];
	}
	if ( name.startsWith( 'data-' ) || name.startsWith( 'aria-' ) ) {
		return name;
	}
	return name.replace( /[A-Z]/g, ( letter ) => '-' + letter.toLowerCase() );
}

/**
 * Accepts only literal attribute values, like the standalone generator.
 *
 * @param {*}    value   Raw value from the evaluated component.
 * @param {string} context Error context.
 * @return {string} Serialisable attribute value.
 */
function attributeValue( value, context ) {
	if ( typeof value === 'string' || typeof value === 'number' || typeof value === 'boolean' ) {
		return String( value );
	}
	return fail( `Unsupported attribute value in ${ context }: ${ typeof value }` );
}

/**
 * Rejects event handlers, unknown attributes and unsafe URLs.
 *
 * @param {string} name    SVG attribute name.
 * @param {string} value   Attribute value.
 * @param {string} context Error context.
 */
function assertSafeAttribute( name, value, context ) {
	if ( /^on/i.test( name ) ) {
		fail( `Unsafe event attribute ${ name } in ${ context }` );
	}
	if ( ! SAFE_ATTRIBUTES.has( name ) ) {
		fail( `Unsupported SVG attribute ${ name } in ${ context }` );
	}
	const text = String( value );
	if ( /javascript\s*:/i.test( text ) ) {
		fail( `Unsafe javascript URL in ${ context }` );
	}
	if ( /url\s*\(/i.test( text ) && ! /^url\(#[A-Za-z0-9_.:-]+\)$/.test( text ) ) {
		fail( `Unsafe external URL reference in ${ context }: ${ text }` );
	}
	if ( ( name === 'href' || name === 'xlink:href' ) && text !== '' && ! text.startsWith( '#' ) ) {
		fail( `Unsafe href in ${ context }: ${ text }` );
	}
}

/**
 * Escapes text for XML attribute values and element content.
 *
 * @param {string} value Raw text.
 * @return {string} Escaped text.
 */
function escapeXml( value ) {
	return String( value ).replace( /&/g, '&amp;' ).replace( /"/g, '&quot;' ).replace( /</g, '&lt;' ).replace( />/g, '&gt;' );
}

/*
 * Stub JSX runtime: captures the element tree as plain objects, no React.
 */
const jsx = ( type, props ) => ( { type, props: props || {} } );

/**
 * Strips ESM syntax the stub runtime does not need.
 *
 * @param {string} source Module source.
 * @return {string} Runnable source.
 */
const stripModule = ( source ) => source
	.replace( /^import .*$/gm, '' )
	.replace( /\/\* @__PURE__ \*\//g, '' )
	.replace( /export\s*\{[^}]*\};?/g, '' );

/**
 * Finds the first function declaration name in a module.
 *
 * @param {string} source Module source.
 * @return {string|null} Function name.
 */
const firstFunctionName = ( source ) => ( source.match( /function\s+(\w+)\s*\(/ ) || [] )[ 1 ];

/**
 * Evaluates dist/Icon.js so components render against the real wrapper.
 *
 * @return {Function} The Icon component.
 */
function loadIconWrapper() {
	const file = join( dirname( componentsRoot ), 'Icon.js' );
	if ( ! existsSync( file ) ) {
		fail( `Missing Icon wrapper: ${ file }` );
	}
	const source = stripModule( readFileSync( file, 'utf8' ) );
	const functionName = firstFunctionName( source );
	if ( ! functionName ) {
		fail( `No component function found in ${ file }` );
	}
	const factory = new Function( 'jsx', `${ source }\nreturn ${ functionName };` ); // eslint-disable-line no-new-func
	return factory( jsx );
}

const iconWrapper = loadIconWrapper();
const wrapperRoot = iconWrapper( {} );
if ( ! wrapperRoot || wrapperRoot.type !== 'svg' || ! wrapperRoot.props.viewBox || ! wrapperRoot.props.fill ) {
	fail( 'Unable to discover viewBox and fill from the Icon wrapper' );
}

/**
 * Reads a family index.js and returns its variant descriptors.
 *
 * The compiled `variants` array can contain empty slots (sparse holes) for
 * variants the family does not ship; those are skipped. Every named import is
 * evaluated with the component's file path in place of the real module, so a
 * descriptor always points at a file inside the family folder.
 *
 * @param {string} familyDir Family directory.
 * @param {string} slug      Family slug (the directory name).
 * @return {Array<{slug: string, variant: string, componentPath: string}>} Descriptors.
 */
function discoverFamily( familyDir, slug ) {
	validateSlug( slug, 'component directory' );
	const indexPath = join( familyDir, 'index.js' );
	if ( ! existsSync( indexPath ) ) {
		fail( `Missing family index.js for ${ slug }` );
	}

	let source = readFileSync( indexPath, 'utf8' );
	const imports = new Map();
	source = source.replace( /^import\s+([\w$]+)\s+from\s+"([^"]+)";[ \t]*$/gm, ( match, name, file ) => {
		if ( ! file.startsWith( './' ) || file.includes( '..' ) ) {
			fail( `Invalid component import for ${ slug }: ${ file }` );
		}
		imports.set( name, join( familyDir, file ) );
		return '';
	} );
	source = stripModule( source );

	const names = [ ...imports.keys() ];
	const paths = names.map( ( name ) => imports.get( name ) );
	const importPaths = new Set( paths );
	let variants;
	try {
		const factory = new Function( ...names, `${ source }\nreturn variants;` ); // eslint-disable-line no-new-func
		variants = factory( ...paths );
	} catch ( error ) {
		fail( `Cannot evaluate the variants array of ${ slug }: ${ error.message }` );
	}
	if ( ! Array.isArray( variants ) ) {
		fail( `Missing static exported variants array for ${ slug }` );
	}

	const descriptors = [];
	const seen = new Set();
	for ( const entry of variants ) {
		if ( entry == null ) {
			continue; // Empty slot: the family does not ship this variant.
		}
		if ( typeof entry !== 'object' ) {
			fail( `Invalid variants entry for ${ slug }` );
		}
		if ( entry.variant === undefined ) {
			fail( `Variant must be a string for ${ slug }` );
		}
		const variant = validateSlug( String( entry.variant ), `variant of ${ slug }` );
		if ( seen.has( variant ) ) {
			fail( `Duplicate variant ${ variant } in ${ slug }` );
		}
		seen.add( variant );

		// entry.Component is the local import binding, which the evaluation
		// above bound to the component's file path.
		const componentPath = entry.Component;
		if ( typeof componentPath !== 'string' || ! importPaths.has( componentPath ) ) {
			fail( `Unknown variant component for ${ slug }/${ variant }` );
		}
		if ( typeof entry.componentName !== 'string' ) {
			fail( `Variant component name must be a string for ${ slug }/${ variant }` );
		}
		if ( ! existsSync( componentPath ) ) {
			fail( `Missing component source for ${ slug }/${ variant }: ${ componentPath }` );
		}
		descriptors.push( { slug, variant, componentPath } );
	}

	if ( ! descriptors.length ) {
		fail( `No exported variants discovered for ${ slug }` );
	}
	return descriptors;
}

/**
 * Converts one evaluated child element to a safe node tree.
 *
 * @param {Object} node    Stub element ({ type, props }).
 * @param {string} context Error context.
 * @return {{name: string, attrs: Object, children: Array}} Safe node.
 */
function convertElement( node, context ) {
	const name = node.type;
	if ( typeof name !== 'string' || ! SAFE_ELEMENTS.has( name ) ) {
		fail( `Unsafe or unsupported SVG element <${ name }> in ${ context }` );
	}

	const attrs = {};
	for ( const [ rawName, rawValue ] of Object.entries( node.props || {} ) ) {
		if ( REACT_PROPS.has( rawName ) ) {
			continue; // React bookkeeping, not an SVG attribute.
		}
		const value = attributeValue( rawValue, `${ context } <${ name }> ${ rawName }` );
		const attributeName = svgAttributeName( rawName );
		assertSafeAttribute( attributeName, value, context );
		attrs[ attributeName ] = value;
	}

	return { name, attrs, children: childNodes( ( node.props || {} ).children, context ) };
}

/**
 * Converts evaluated children to safe nodes. Text children are dropped: in
 * SVG, character data outside <text> elements never renders, and <text> is
 * rejected by the element allowlist, so stray strings (a quirk of a handful
 * of upstream icons) are inert. Non-whitespace text still warns loudly.
 *
 * @param {*}    children Evaluated children (node, array, string or nothing).
 * @param {string} context Error context.
 * @return {Array} Safe nodes.
 */
function childNodes( children, context ) {
	const nodes = [];
	const push = ( item ) => {
		if ( item === null || item === undefined || item === false || item === true ) {
			return; // React renders nothing for these.
		}
		if ( Array.isArray( item ) ) {
			item.forEach( push );
			return;
		}
		if ( typeof item === 'string' ) {
			if ( item.trim() !== '' ) {
				console.error( `build-mx-icons: dropping SVG text in ${ context }: ${ JSON.stringify( item ) }` );
			}
			return;
		}
		if ( typeof item !== 'object' || item.type === undefined ) {
			fail( `Unsupported SVG child in ${ context }: ${ typeof item }` );
		}
		nodes.push( convertElement( item, context ) );
	};
	push( children );
	return nodes;
}

/**
 * Pushes the inherited fill down to graphical elements without their own,
 * so the standalone SVG keeps the artwork's look outside the <svg> root.
 *
 * @param {Array}  nodes          Safe nodes.
 * @param {string} inheritedFill Fill inherited from the parent.
 */
function materializeInheritedFill( nodes, inheritedFill ) {
	for ( const node of nodes ) {
		let effective = inheritedFill;
		if ( Object.hasOwn( node.attrs, 'fill' ) ) {
			effective = String( node.attrs.fill );
		} else if ( GRAPHICAL_ELEMENTS.has( node.name ) && inheritedFill !== undefined && inheritedFill !== null && inheritedFill !== '' ) {
			node.attrs.fill = inheritedFill;
			effective = inheritedFill;
		}
		materializeInheritedFill( node.children, effective );
	}
}

/**
 * Namespaces every id as mx-<variant>-<slug>-<id> and rewrites local
 * url(#id) / href="#id" references to match.
 *
 * @param {Array}  nodes    Safe nodes.
 * @param {string} namespace Per-icon namespace.
 * @param {string} context  Error context.
 * @return {number} Number of ids namespaced.
 */
function namespaceIds( nodes, namespace, context ) {
	const map = new Map();
	const collect = ( items ) => {
		for ( const node of items ) {
			if ( Object.hasOwn( node.attrs, 'id' ) ) {
				const id = String( node.attrs.id );
				if ( ! /^[A-Za-z_][A-Za-z0-9_.:-]*$/.test( id ) ) {
					fail( `Invalid SVG id ${ id } in ${ context }` );
				}
				if ( map.has( id ) ) {
					fail( `Duplicate SVG id ${ id } in ${ context }` );
				}
				map.set( id, `${ namespace }-${ id.replace( /[^A-Za-z0-9_.:-]/g, '-' ) }` );
			}
			collect( node.children );
		}
	};
	collect( nodes );

	const rewrite = ( items ) => {
		for ( const node of items ) {
			if ( Object.hasOwn( node.attrs, 'id' ) ) {
				node.attrs.id = map.get( String( node.attrs.id ) );
			}
			for ( const [ key, raw ] of Object.entries( node.attrs ) ) {
				let value = String( raw );
				value = value.replace( /url\(#([A-Za-z0-9_.:-]+)\)/g, ( match, id ) => {
					if ( ! map.has( id ) ) {
						fail( `Missing local SVG reference #${ id } in ${ context }` );
					}
					return `url(#${ map.get( id ) })`;
				} );
				if ( ( key === 'href' || key === 'xlink:href' ) && value.startsWith( '#' ) ) {
					const id = value.slice( 1 );
					if ( ! map.has( id ) ) {
						fail( `Missing local SVG href #${ id } in ${ context }` );
					}
					value = `#${ map.get( id ) }`;
				}
				node.attrs[ key ] = value;
			}
			rewrite( node.children );
		}
	};
	rewrite( nodes );

	return map.size;
}

/**
 * Serialises a safe node; attributes are sorted for stable output.
 *
 * @param {Object} node Safe node.
 * @return {string} SVG markup.
 */
function serializeNode( node ) {
	const attrs = Object.keys( node.attrs ).sort().map( ( name ) => `${ name }="${ escapeXml( node.attrs[ name ] ) }"` ).join( ' ' );
	const open = attrs ? `<${ node.name } ${ attrs }>` : `<${ node.name }>`;
	return `${ open }${ node.children.map( serializeNode ).join( '' ) }</${ node.name }>`;
}

/**
 * Final text audit of the generated SVG.
 *
 * @param {string} svg     Generated SVG markup.
 * @param {string} context Error context.
 * @return {boolean} True when safe.
 */
function auditSvgText( svg, context ) {
	const forbidden = [ /<script\b/i, /<foreignObject\b/i, /\son[a-z]+\s*=/i, /javascript\s*:/i, /(?:href|xlink:href)="(?:https?:)?\/\//i, /url\((?!#)/i ];
	for ( const pattern of forbidden ) {
		if ( pattern.test( svg ) ) {
			fail( `Forbidden SVG construct in ${ context }: ${ pattern }` );
		}
	}
	if ( ! /^<svg\s[^>]+>/.test( svg.trim() ) ) {
		fail( `Invalid SVG root in ${ context }` );
	}
	if ( ! /\bviewBox="[^"]+"/.test( svg ) ) {
		fail( `Missing viewBox in ${ context }` );
	}
	return true;
}

/**
 * Evaluates one component and converts it to a standalone SVG file body.
 *
 * @param {string}   componentPath Component file inside the family folder.
 * @param {string}   slug          Icon slug (family name).
 * @param {string}   variant       Variant slug.
 * @param {Function} wrapper       Evaluated Icon component.
 * @return {{svg: string, idCount: number}} Generated SVG and id count.
 */
function convertComponent( componentPath, slug, variant, wrapper ) {
	const context = `${ variant }/${ slug }`;
	const source = stripModule( readFileSync( componentPath, 'utf8' ) );
	const functionName = firstFunctionName( source );
	if ( ! functionName ) {
		fail( `No component function found in ${ componentPath }` );
	}
	const factory = new Function( 'jsx', 'jsxs', 'Icon', `${ source }\nreturn ${ functionName };` ); // eslint-disable-line no-new-func
	const Component = factory( jsx, jsx, wrapper );

	// Evaluate the component and resolve the Icon wrapper to its <svg> root.
	let node = Component( {} );
	for ( let depth = 0; node && typeof node.type === 'function' && depth < 8; depth++ ) {
		node = node.type( node.props );
	}
	if ( ! node || node.type !== 'svg' ) {
		fail( `No <svg> root found in ${ componentPath }` );
	}

	const rootProps = node.props || {};
	const rootAttributes = {};
	for ( const [ rawName, rawValue ] of Object.entries( rootProps ) ) {
		if ( ROOT_SKIP.has( rawName ) ) {
			continue; // Fixed output values or React bookkeeping.
		}
		const value = attributeValue( rawValue, `${ context } root ${ rawName }` );
		const name = svgAttributeName( rawName );
		if ( name === 'viewBox' ) {
			rootAttributes.viewBox = value;
			continue;
		}
		assertSafeAttribute( name, value, context );
		rootAttributes[ name ] = value;
	}
	if ( ! rootAttributes.viewBox ) {
		fail( `Missing viewBox in ${ context }` );
	}
	if ( ! Object.hasOwn( rootAttributes, 'fill' ) ) {
		rootAttributes.fill = wrapperRoot.props.fill;
	}

	const nodes = childNodes( rootProps.children, context );
	if ( ! nodes.length ) {
		fail( `No SVG children found in ${ context }` );
	}

	materializeInheritedFill( nodes, rootAttributes.fill );
	const idCount = namespaceIds( nodes, `mx-${ variant }-${ slug }`, context );

	const svgAttributes = {
		viewBox: rootAttributes.viewBox,
		xmlns: 'http://www.w3.org/2000/svg',
		width: '1em',
		height: '1em',
		fill: rootAttributes.fill,
		'aria-hidden': 'true',
		focusable: 'false',
	};
	for ( const [ name, value ] of Object.entries( rootAttributes ) ) {
		if ( name === 'viewBox' || name === 'fill' ) {
			continue;
		}
		if ( SAFE_ATTRIBUTES.has( name ) ) {
			svgAttributes[ name ] = value;
		}
	}
	const order = [ 'viewBox', 'xmlns', 'width', 'height', 'fill', 'aria-hidden', 'focusable' ];
	const attributeText = order
		.filter( ( name ) => Object.hasOwn( svgAttributes, name ) )
		.map( ( name ) => `${ name }="${ escapeXml( svgAttributes[ name ] ) }" ` )
		.join( '' )
		.trimEnd();
	const svg = `<svg ${ attributeText }>${ nodes.map( serializeNode ).join( '' ) }</svg>\n`;
	auditSvgText( svg, context );

	return { svg, idCount };
}

/**
 * Counts the component files (everything except index.js) in the package.
 *
 * @return {number} Component file count.
 */
function countComponentFiles() {
	let total = 0;
	for ( const entry of readdirSync( componentsRoot, { withFileTypes: true } ) ) {
		if ( ! entry.isDirectory() ) {
			continue;
		}
		for ( const file of readdirSync( join( componentsRoot, entry.name ) ) ) {
			if ( file.endsWith( '.js' ) && file !== 'index.js' ) {
				total += 1;
			}
		}
	}
	return total;
}

/**
 * Title-cases a variant slug for the library label.
 *
 * @param {string} variant Variant slug.
 * @return {string} Label.
 */
const titleCaseVariant = ( variant ) => variant.split( '-' ).map( ( part ) => part.charAt( 0 ).toUpperCase() + part.slice( 1 ) ).join( ' ' );

const families = readdirSync( componentsRoot, { withFileTypes: true } )
	.filter( ( entry ) => entry.isDirectory() )
	.map( ( entry ) => entry.name )
	.sort( ( a, b ) => a.localeCompare( b, 'en' ) );
if ( ! families.length ) {
	fail( `No icon families found in ${ componentsRoot }` );
}

const iconsRoot = join( outputRoot, 'icons' );
const manifestsRoot = join( outputRoot, 'manifests' );
rmSync( iconsRoot, { recursive: true, force: true } );
rmSync( manifestsRoot, { recursive: true, force: true } );
mkdirSync( iconsRoot, { recursive: true } );
mkdirSync( manifestsRoot, { recursive: true } );

const byVariant = new Map();
const pairs = new Set();
const madeDirs = new Set();
let idsNamespaced = 0;

for ( const slug of families ) {
	for ( const descriptor of discoverFamily( join( componentsRoot, slug ), slug ) ) {
		const pair = `${ descriptor.variant }/${ descriptor.slug }`;
		if ( pairs.has( pair ) ) {
			fail( `Duplicate variant/slug pair: ${ pair }` );
		}
		pairs.add( pair );

		const { svg, idCount } = convertComponent( descriptor.componentPath, descriptor.slug, descriptor.variant, iconWrapper );
		idsNamespaced += idCount;

		const dir = join( iconsRoot, descriptor.variant );
		if ( ! madeDirs.has( dir ) ) {
			mkdirSync( dir, { recursive: true } );
			madeDirs.add( dir );
		}
		writeFileSync( join( dir, `${ descriptor.slug }.svg` ), svg, 'utf8' );

		if ( ! byVariant.has( descriptor.variant ) ) {
			byVariant.set( descriptor.variant, [] );
		}
		byVariant.get( descriptor.variant ).push( descriptor.slug );
	}
}

const componentFileCount = countComponentFiles();
if ( pairs.size !== componentFileCount ) {
	fail( `Generated ${ pairs.size } icons but found ${ componentFileCount } variant components` );
}

const variantNames = [ ...byVariant.keys() ].sort( ( a, b ) => a.localeCompare( b, 'en' ) );
const variantCounts = {};
const phpRows = [];
for ( const variant of variantNames ) {
	const icons = byVariant.get( variant ).sort( ( a, b ) => a.localeCompare( b, 'en' ) );
	if ( new Set( icons ).size !== icons.length ) {
		fail( `Duplicate slugs in ${ variant } manifest` );
	}
	variantCounts[ variant ] = icons.length;
	writeFileSync( join( manifestsRoot, `${ variant }.json` ), `${ JSON.stringify( { icons }, null, 2 ) }\n`, 'utf8' );
	phpRows.push( `\t'${ variant }' => array( 'label' => '${ titleCaseVariant( variant ) }', 'count' => ${ icons.length } ),` );
}

writeFileSync(
	join( outputRoot, 'libraries.php' ),
	`<?php\n/**\n * Auto-generated by tools/build-mx-icons.mjs from the mx-icons npm package (MIT licence, see THIRD-PARTY.md). Do not edit.\n */\n\nif ( ! defined( 'ABSPATH' ) ) {\n\texit;\n}\n\nreturn array(\n${ phpRows.join( '\n' ) }\n);\n`,
	'utf8'
);

console.log( `Built ${ pairs.size } MX icon variants across ${ variantNames.length } libraries and ${ families.length } families into ${ outputRoot } (${ idsNamespaced } internal ids namespaced).` );
for ( const variant of variantNames ) {
	console.log( `  ${ variant }: ${ variantCounts[ variant ] }` );
}
