#!/usr/bin/env node
/**
 * Builds the Lucide, Tabler and Phosphor icon sets for Elementor's icon picker
 * from the pinned npm packages in node_modules.
 *
 * Usage: npm run build:icon-sets   (or: node tools/build-icon-sets.mjs)
 *
 * Output, for each set, in assets/icon-sets/<set>/:
 *   icons/<variant>/<slug>.svg   one minified SVG per icon
 *   manifests/<variant>.json     { "icons": [ slug, ... ] }, the list Elementor's fetchJson reads
 *   libraries.php                set metadata: package, version, licence, variants with label and count
 *   LICENSE                      the package's own licence file, copied verbatim
 *
 * Each SVG is parsed with a strict allowlist (elements, attributes, colours) and written
 * again from the parsed tree: comments, the licence comment, class and the root width and
 * height go, whitespace is collapsed, viewBox, fill and the stroke attributes stay, and
 * every colour is currentColor (or none). The build fails loudly on anything unexpected.
 *
 * Stroke sets (Lucide, Tabler outline) keep their fill="none" and stroke attributes on a
 * <g> inside the root instead of on the root: Elementor's colour controls set a CSS
 * `fill` on `.elementor-icon svg`, which beats a presentation attribute on the same
 * element and would fill every outline shape. An attribute on the <g> is not touched.
 *
 * The output is deterministic: the output folders are removed first, names are sorted
 * by code point, attributes in a fixed order, files are written with LF line endings,
 * and nothing depends on the time or the machine.
 */
import { readFileSync, writeFileSync, existsSync, mkdirSync, readdirSync, rmSync, copyFileSync } from 'node:fs';
import { join, dirname } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = join( dirname( fileURLToPath( import.meta.url ) ), '..' );
const modules = join( root, 'node_modules' );
const outputRoot = join( root, 'assets', 'icon-sets' );

/**
 * The sets, their packages and the variants built from each.
 * `suffix` is removed from the file name to get the slug (Phosphor names fill icons "<slug>-fill.svg").
 */
const SETS = [
	{
		set: 'lucide',
		label: 'Lucide',
		pkg: 'lucide-static',
		variants: [ { variant: 'lucide', label: 'Lucide', dir: 'icons', suffix: '' } ],
	},
	{
		set: 'tabler',
		label: 'Tabler',
		pkg: '@tabler/icons',
		variants: [
			{ variant: 'tabler-outline', label: 'Outline', dir: 'icons/outline', suffix: '' },
			{ variant: 'tabler-filled', label: 'Filled', dir: 'icons/filled', suffix: '' },
		],
	},
	{
		set: 'phosphor',
		label: 'Phosphor',
		pkg: '@phosphor-icons/core',
		variants: [
			{ variant: 'phosphor-regular', label: 'Regular', dir: 'assets/regular', suffix: '' },
			{ variant: 'phosphor-fill', label: 'Fill', dir: 'assets/fill', suffix: '-fill' },
		],
	},
];

/**
 * Stops the build.
 *
 * @param {string} message Error message.
 */
const fail = ( message ) => {
	console.error( `build-icon-sets: ${ message }` );
	process.exit( 1 );
};

const SLUG = /^[a-z0-9]+(?:-[a-z0-9]+)*$/;
const SHAPES = new Set( [ 'path', 'circle', 'rect', 'line', 'polyline', 'polygon', 'ellipse' ] );
const ELEMENTS = new Set( [ 'svg', 'g', ...SHAPES ] );
// Paint and stroke attributes: kept on the root (fill sets) or moved to the <g> (stroke sets).
const PRESENTATION = [ 'fill', 'fill-opacity', 'fill-rule', 'clip-rule', 'opacity', 'stroke', 'stroke-width', 'stroke-linecap', 'stroke-linejoin', 'stroke-miterlimit', 'stroke-dasharray', 'stroke-dashoffset', 'stroke-opacity' ];
const GEOMETRY = [ 'd', 'x', 'y', 'x1', 'y1', 'x2', 'y2', 'cx', 'cy', 'r', 'rx', 'ry', 'width', 'height', 'points', 'pathLength', 'transform', 'vector-effect' ];
const CHILD_ATTRIBUTES = new Set( [ ...GEOMETRY, ...PRESENTATION ] );
const ROOT_ATTRIBUTES = new Set( [ 'xmlns', 'viewBox', ...PRESENTATION ] );
// Dropped on purpose: styling hooks and the fixed pixel size of the root.
const ROOT_DROPPED = new Set( [ 'class', 'width', 'height' ] );
const CHILD_DROPPED = new Set( [ 'class' ] );
const COLOR_ATTRIBUTES = new Set( [ 'fill', 'stroke' ] );
const SVG_NS = 'http://www.w3.org/2000/svg';
// Tabler's invisible 24x24 bounding box, present in every Tabler icon.
const TABLER_BOX = { stroke: 'none', d: 'M0 0h24v24H0z', fill: 'none' };

/**
 * Code-point order, independent of the machine's locale.
 *
 * @param {string} a First.
 * @param {string} b Second.
 * @return {number} Sort order.
 */
const byCodePoint = ( a, b ) => ( a < b ? -1 : ( a > b ? 1 : 0 ) );

/**
 * Collapses whitespace in an attribute value.
 *
 * @param {string} value Raw value.
 * @return {string} Clean value.
 */
const clean = ( value ) => value.replace( /\s+/g, ' ' ).trim();

/**
 * Escapes an attribute value.
 *
 * @param {string} value Raw value.
 * @return {string} Escaped value.
 */
const escapeXml = ( value ) => String( value ).replace( /&/g, '&amp;' ).replace( /"/g, '&quot;' ).replace( /</g, '&lt;' ).replace( />/g, '&gt;' );

/**
 * Decodes the few entities an attribute value may carry.
 *
 * @param {string} value Raw value.
 * @param {string} context Error context.
 * @return {string} Decoded value.
 */
function decodeEntities( value, context ) {
	if ( /&(?!(?:#x[0-9a-fA-F]+|#[0-9]+|amp|quot|apos|lt|gt);)/.test( value ) ) {
		fail( `Stray "&" in an attribute of ${ context }` );
	}
	return value.replace( /&(#x[0-9a-fA-F]+|#[0-9]+|amp|quot|apos|lt|gt);/g, ( match, entity ) => {
		const named = { amp: '&', quot: '"', apos: "'", lt: '<', gt: '>' };
		if ( named[ entity ] ) {
			return named[ entity ];
		}
		const code = 'x' === entity[ 1 ] ? parseInt( entity.slice( 2 ), 16 ) : parseInt( entity.slice( 1 ), 10 );
		return String.fromCodePoint( code );
	} );
}

/**
 * Parses one SVG file into a tree of { name, attrs, children }.
 *
 * Only elements and attributes are accepted: comments and the XML declaration are
 * dropped, text other than whitespace, CDATA, doctypes and processing instructions fail.
 *
 * @param {string} source  File contents.
 * @param {string} context Error context.
 * @return {{name: string, attrs: Object, children: Array}} Root node.
 */
function parseSvg( source, context ) {
	let text = source.replace( /^﻿/, '' ).replace( /<!--[\s\S]*?-->/g, '' ).replace( /^\s*<\?xml[^?]*\?>/, '' );
	if ( /<!|<\?|<!\[CDATA\[/.test( text ) ) {
		fail( `Unsupported markup (doctype, CDATA or processing instruction) in ${ context }` );
	}
	text = text.trim();

	const tag = /<(\/?)([A-Za-z][A-Za-z0-9:-]*)((?:\s+[A-Za-z_:][A-Za-z0-9_.:-]*\s*=\s*(?:"[^"]*"|'[^']*'))*)\s*(\/?)>/g;
	const attribute = /([A-Za-z_:][A-Za-z0-9_.:-]*)\s*=\s*(?:"([^"]*)"|'([^']*)')/g;
	const stack = [];
	let rootNode = null;
	let last = 0;
	let match;

	while ( null !== ( match = tag.exec( text ) ) ) {
		if ( '' !== text.slice( last, match.index ).trim() ) {
			fail( `Unexpected text in ${ context }: ${ JSON.stringify( text.slice( last, match.index ).trim().slice( 0, 40 ) ) }` );
		}
		last = tag.lastIndex;
		const [ , closing, name, rawAttributes, selfClosing ] = match;

		if ( closing ) {
			const open = stack.pop();
			if ( ! open || open.name !== name || rawAttributes.trim() || selfClosing ) {
				fail( `Mismatched </${ name }> in ${ context }` );
			}
			continue;
		}

		const attrs = {};
		let attributeMatch;
		attribute.lastIndex = 0;
		while ( null !== ( attributeMatch = attribute.exec( rawAttributes ) ) ) {
			const attributeName = attributeMatch[ 1 ];
			if ( Object.hasOwn( attrs, attributeName ) ) {
				fail( `Duplicate attribute ${ attributeName } in ${ context }` );
			}
			const value = undefined !== attributeMatch[ 2 ] ? attributeMatch[ 2 ] : attributeMatch[ 3 ];
			attrs[ attributeName ] = decodeEntities( value, context );
		}

		const node = { name, attrs, children: [] };
		if ( stack.length ) {
			stack[ stack.length - 1 ].children.push( node );
		} else if ( rootNode ) {
			fail( `More than one root element in ${ context }` );
		} else {
			rootNode = node;
		}
		if ( ! selfClosing ) {
			stack.push( node );
		}
	}

	if ( '' !== text.slice( last ).trim() ) {
		fail( `Unexpected trailing text in ${ context }` );
	}
	if ( stack.length || ! rootNode ) {
		fail( `Unclosed or missing elements in ${ context }` );
	}
	if ( 'svg' !== rootNode.name ) {
		fail( `Root element is <${ rootNode.name }>, not <svg>, in ${ context }` );
	}
	return rootNode;
}

/**
 * Checks one attribute value and normalises colours to currentColor.
 *
 * @param {string} name    Attribute name.
 * @param {string} value   Attribute value.
 * @param {string} context Error context.
 * @return {string} Clean value.
 */
function checkValue( name, value, context ) {
	const text = clean( value );
	if ( /^on/i.test( name ) || /javascript\s*:/i.test( text ) || /url\s*\(/i.test( text ) || /[<>]/.test( text ) ) {
		fail( `Unsafe attribute ${ name }="${ text }" in ${ context }` );
	}
	if ( COLOR_ATTRIBUTES.has( name ) ) {
		if ( 'none' === text ) {
			return text;
		}
		if ( 'currentcolor' === text.toLowerCase() ) {
			return 'currentColor';
		}
		fail( `Colour other than currentColor or none (${ name }="${ text }") in ${ context }` );
	}
	return text;
}

/**
 * Cleans the children of a node against the allowlists.
 *
 * @param {Array}  children Parsed children.
 * @param {string} context  Error context.
 * @return {Array} Clean children.
 */
function cleanChildren( children, context ) {
	const result = [];
	for ( const node of children ) {
		if ( ! ELEMENTS.has( node.name ) || 'svg' === node.name ) {
			fail( `Unsupported element <${ node.name }> in ${ context }` );
		}
		const attrs = {};
		for ( const [ name, value ] of Object.entries( node.attrs ) ) {
			if ( CHILD_DROPPED.has( name ) ) {
				continue;
			}
			if ( ! CHILD_ATTRIBUTES.has( name ) ) {
				fail( `Unsupported attribute ${ name } on <${ node.name }> in ${ context }` );
			}
			attrs[ name ] = checkValue( name, value, context );
		}
		const isBox = 'path' === node.name && ! node.children.length && 3 === Object.keys( attrs ).length && Object.entries( TABLER_BOX ).every( ( [ key, value ] ) => attrs[ key ] === value );
		if ( isBox ) {
			continue; // Invisible bounding box: nothing to draw.
		}
		if ( SHAPES.has( node.name ) && node.children.length ) {
			fail( `<${ node.name }> with children in ${ context }` );
		}
		result.push( { name: node.name, attrs, children: cleanChildren( node.children, context ) } );
	}
	return result;
}

/**
 * Serialises attributes: the given names first, in that order, then the rest sorted.
 *
 * @param {Object}   attrs Attributes.
 * @param {string[]} first Names to put first.
 * @return {string} Attribute text with a leading space, or ''.
 */
function attributeText( attrs, first = [] ) {
	const names = [ ...first.filter( ( name ) => Object.hasOwn( attrs, name ) ), ...Object.keys( attrs ).filter( ( name ) => ! first.includes( name ) ).sort( byCodePoint ) ];
	return names.map( ( name ) => ` ${ name }="${ escapeXml( attrs[ name ] ) }"` ).join( '' );
}

/**
 * Serialises one node; empty elements are self-closed.
 *
 * @param {Object} node Clean node.
 * @return {string} Markup.
 */
function serialize( node ) {
	const open = `<${ node.name }${ attributeText( node.attrs, [ 'd', 'points' ] ) }`;
	return node.children.length ? `${ open }>${ node.children.map( serialize ).join( '' ) }</${ node.name }>` : `${ open }/>`;
}

/**
 * Converts one source SVG to the minified output.
 *
 * @param {string} source  File contents.
 * @param {string} context Error context.
 * @return {{svg: string, stroke: boolean}} Output markup and whether the icon is drawn with strokes.
 */
function convert( source, context ) {
	const parsed = parseSvg( source, context );
	const rootAttrs = {};
	for ( const [ name, value ] of Object.entries( parsed.attrs ) ) {
		if ( ROOT_DROPPED.has( name ) ) {
			continue;
		}
		if ( ! ROOT_ATTRIBUTES.has( name ) ) {
			fail( `Unsupported root attribute ${ name } in ${ context }` );
		}
		rootAttrs[ name ] = 'xmlns' === name ? clean( value ) : checkValue( name, value, context );
	}
	if ( SVG_NS !== rootAttrs.xmlns ) {
		fail( `Missing or unexpected xmlns in ${ context }` );
	}
	if ( ! /^-?[\d.]+ -?[\d.]+ [\d.]+ [\d.]+$/.test( rootAttrs.viewBox || '' ) ) {
		fail( `Missing or invalid viewBox in ${ context }` );
	}

	const children = cleanChildren( parsed.children, context );
	if ( ! children.length ) {
		fail( `Nothing to draw in ${ context }` );
	}

	const paint = {};
	for ( const name of PRESENTATION ) {
		if ( Object.hasOwn( rootAttrs, name ) ) {
			paint[ name ] = rootAttrs[ name ];
		}
	}
	const stroke = 'none' === paint.fill;
	if ( ! Object.hasOwn( paint, 'fill' ) ) {
		paint.fill = 'currentColor'; // An SVG without a fill paints black.
	}

	let svg;
	if ( stroke ) {
		const group = { name: 'g', attrs: paint, children };
		svg = `<svg${ attributeText( { xmlns: rootAttrs.xmlns, viewBox: rootAttrs.viewBox }, [ 'xmlns', 'viewBox' ] ) }>${ serialize( group ) }</svg>`;
	} else {
		svg = `<svg${ attributeText( { xmlns: rootAttrs.xmlns, viewBox: rootAttrs.viewBox, ...paint }, [ 'xmlns', 'viewBox' ] ) }>${ children.map( serialize ).join( '' ) }</svg>`;
	}

	const forbidden = [ /<script/i, /<foreignObject/i, /\son[a-z]+=/i, /javascript:/i, /url\(/i, /href=/i, /<style/i, /style=/i ];
	for ( const pattern of forbidden ) {
		if ( pattern.test( svg ) ) {
			fail( `Forbidden construct ${ pattern } in ${ context }` );
		}
	}
	if ( /(?:fill|stroke)="(?!none"|currentColor")/.test( svg ) ) {
		fail( `Colour other than currentColor left in ${ context }` );
	}

	return { svg: `${ svg }\n`, stroke };
}

/**
 * Formats a PHP array literal the way the WordPress coding standard wants it:
 * one item per line, arrows aligned.
 *
 * @param {Array<[string, *]>} entries Key/value pairs (values: string, number or nested entries).
 * @param {number}             depth   Indentation depth.
 * @return {string} PHP code.
 */
function phpArray( entries, depth = 1 ) {
	const indent = '\t'.repeat( depth );
	const width = Math.max( ...entries.map( ( [ key ] ) => key.length + 2 ) );
	const lines = entries.map( ( [ key, value ] ) => {
		const quoted = `'${ key }'`;
		let code;
		if ( Array.isArray( value ) ) {
			code = phpArray( value, depth + 1 );
		} else if ( 'number' === typeof value ) {
			code = String( value );
		} else {
			code = `'${ String( value ).replace( /\\/g, '\\\\' ).replace( /'/g, "\\'" ) }'`;
		}
		return `${ indent }${ quoted.padEnd( width ) } => ${ code },`;
	} );
	return `array(\n${ lines.join( '\n' ) }\n${ '\t'.repeat( depth - 1 ) })`;
}

const summary = [];

for ( const definition of SETS ) {
	const packageDir = join( modules, ...definition.pkg.split( '/' ) );
	const manifestFile = join( packageDir, 'package.json' );
	if ( ! existsSync( manifestFile ) ) {
		fail( `${ definition.pkg } is not installed: run npm install` );
	}
	const packageJson = JSON.parse( readFileSync( manifestFile, 'utf8' ) );
	const version = String( packageJson.version || '' );
	const license = String( packageJson.license || '' );
	if ( ! /^\d+\.\d+\.\d+$/.test( version ) || ! /^[A-Za-z0-9.-]+$/.test( license ) ) {
		fail( `Unexpected version or licence in ${ manifestFile }` );
	}
	const licenseFile = join( packageDir, 'LICENSE' );
	if ( ! existsSync( licenseFile ) ) {
		fail( `Missing licence file ${ licenseFile }` );
	}

	const setDir = join( outputRoot, definition.set );
	rmSync( setDir, { recursive: true, force: true } );
	mkdirSync( join( setDir, 'manifests' ), { recursive: true } );
	copyFileSync( licenseFile, join( setDir, 'LICENSE' ) );

	const variantEntries = [];
	const slugsByVariant = {};
	for ( const variant of definition.variants ) {
		if ( ! SLUG.test( variant.variant ) ) {
			fail( `Invalid variant name ${ variant.variant }` );
		}
		const sourceDir = join( packageDir, ...variant.dir.split( '/' ) );
		const files = readdirSync( sourceDir ).filter( ( file ) => file.endsWith( '.svg' ) ).sort( byCodePoint );
		if ( ! files.length ) {
			fail( `No SVG files in ${ sourceDir }` );
		}
		const targetDir = join( setDir, 'icons', variant.variant );
		mkdirSync( targetDir, { recursive: true } );

		const slugs = [];
		let strokeCount = 0;
		for ( const file of files ) {
			const base = file.slice( 0, -'.svg'.length );
			if ( variant.suffix && ! base.endsWith( variant.suffix ) ) {
				fail( `${ variant.dir }/${ file } does not end with ${ variant.suffix }.svg` );
			}
			const slug = variant.suffix ? base.slice( 0, -variant.suffix.length ) : base;
			if ( ! SLUG.test( slug ) ) {
				fail( `Invalid icon name ${ variant.dir }/${ file }` );
			}
			const { svg, stroke } = convert( readFileSync( join( sourceDir, file ), 'utf8' ), `${ variant.variant }/${ slug }` );
			strokeCount += stroke ? 1 : 0;
			writeFileSync( join( targetDir, `${ slug }.svg` ), svg, 'utf8' );
			slugs.push( slug );
		}
		if ( new Set( slugs ).size !== slugs.length ) {
			fail( `Duplicate icon names in ${ variant.variant }` );
		}
		if ( 0 !== strokeCount && slugs.length !== strokeCount ) {
			fail( `${ variant.variant } mixes stroke and fill icons (${ strokeCount } of ${ slugs.length } drawn with strokes)` );
		}
		slugs.sort( byCodePoint );
		slugsByVariant[ variant.variant ] = slugs;
		writeFileSync( join( setDir, 'manifests', `${ variant.variant }.json` ), `${ JSON.stringify( { icons: slugs } ) }\n`, 'utf8' );
		variantEntries.push( [ variant.variant, [ [ 'label', variant.label ], [ 'count', slugs.length ], [ 'style', strokeCount ? 'stroke' : 'fill' ] ] ] );
		summary.push( `  ${ variant.variant }: ${ slugs.length }` );
	}

	// Phosphor's fill weight must name the same icons as the regular weight.
	if ( 'phosphor' === definition.set && JSON.stringify( slugsByVariant[ 'phosphor-regular' ] ) !== JSON.stringify( slugsByVariant[ 'phosphor-fill' ] ) ) {
		fail( 'Phosphor regular and fill do not list the same icons' );
	}

	const php = [
		'<?php',
		'/**',
		` * ${ definition.label } icon set metadata, generated by tools/build-icon-sets.mjs from the npm`,
		` * package "${ definition.pkg }" ${ version } (${ license } licence, see LICENSE). Do not edit.`,
		' *',
		' * @package OpenBuilder',
		' */',
		'',
		"if ( ! defined( 'ABSPATH' ) ) {",
		'\texit;',
		'}',
		'',
		`return ${ phpArray( [
			[ 'set', definition.set ],
			[ 'label', definition.label ],
			[ 'package', definition.pkg ],
			[ 'version', version ],
			[ 'license', license ],
			[ 'variants', variantEntries ],
		] ) };`,
		'',
	].join( '\n' );
	writeFileSync( join( setDir, 'libraries.php' ), php, 'utf8' );
}

console.log( `Built the icon sets into ${ outputRoot }:` );
console.log( summary.join( '\n' ) );
