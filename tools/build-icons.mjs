#!/usr/bin/env node
/**
 * Builds the OpenBuilder icon sprite from the mx-icons npm package (MIT).
 *
 * Usage: node tools/build-icons.mjs <path-to-mx-icons/dist/components> <icons.txt> <out-dir>
 *
 * The mx-icons components are tiny React render functions. Instead of running React,
 * this script evaluates each component with a stub JSX runtime that returns plain
 * objects, then serialises them to SVG <symbol> elements. Only icons listed in
 * icons.txt are bundled, so the plugin ships a few kilobytes instead of 29 MB.
 */
import { readFileSync, writeFileSync, existsSync, mkdirSync } from 'node:fs';
import { join } from 'node:path';

const [ , , componentsDir, listFile, outDir ] = process.argv;
if ( ! componentsDir || ! listFile || ! outDir ) {
	console.error( 'Usage: node build-icons.mjs <components-dir> <icons.txt> <out-dir>' );
	process.exit( 1 );
}

const toPascal = ( slug ) => slug.split( '-' ).map( ( p ) => p.charAt( 0 ).toUpperCase() + p.slice( 1 ) ).join( '' );
const toKebab = ( key ) => key.replace( /[A-Z]/g, ( m ) => '-' + m.toLowerCase() );
const esc = ( v ) => String( v ).replace( /&/g, '&amp;' ).replace( /"/g, '&quot;' ).replace( /</g, '&lt;' );

const jsx = ( type, props ) => ( { type, props: props || {} } );
const IconStub = ( props ) => ( { type: '__icon', props } );

function serialise( node ) {
	if ( node === null || node === undefined || node === false ) {
		return '';
	}
	if ( Array.isArray( node ) ) {
		return node.map( serialise ).join( '' );
	}
	if ( typeof node === 'string' ) {
		return esc( node );
	}
	if ( typeof node.type === 'function' ) {
		return serialise( node.type( node.props ) );
	}
	if ( node.type === '__icon' ) {
		return serialise( node.props.children );
	}
	const { children, ...attrs } = node.props;
	const attrString = Object.entries( attrs )
		.filter( ( [ k ] ) => ! [ 'className', 'style', 'size', 'color' ].includes( k ) )
		.map( ( [ k, v ] ) => ` ${ toKebab( k ) }="${ esc( v ) }"` )
		.join( '' );
	return `<${ node.type }${ attrString }>${ serialise( children ) }</${ node.type }>`;
}

function loadComponent( file ) {
	let src = readFileSync( file, 'utf8' );
	src = src
		.replace( /^import .*$/gm, '' )
		.replace( /\/\* @__PURE__ \*\//g, '' )
		.replace( /export\s*{[^}]*};?/g, '' );
	const fnName = ( src.match( /function\s+(\w+)\s*\(/ ) || [] )[ 1 ];
	// eslint-disable-next-line no-new-func
	const factory = new Function( 'jsx', 'jsxs', 'Icon', `${ src }\nreturn ${ fnName };` );
	return factory( jsx, jsx, IconStub );
}

const wanted = readFileSync( listFile, 'utf8' )
	.split( '\n' )
	.map( ( l ) => l.replace( /#.*/, '' ).trim() )
	.filter( Boolean );

const symbols = [];
const manifest = {};
for ( const line of wanted ) {
	// Format: "<alias> <mx-slug> <Variant>", e.g. "dashboard category Bulk".
	const [ alias, slug, variant = 'Linear' ] = line.split( /\s+/ );
	const file = join( componentsDir, slug, `${ toPascal( slug ) }${ variant }.js` );
	if ( ! existsSync( file ) ) {
		console.error( `Missing icon: ${ slug } (${ variant })` );
		process.exitCode = 1;
		continue;
	}
	const Component = loadComponent( file );
	const inner = serialise( Component( {} ) );
	const fill = variant === 'Bold' || variant === 'Bulk' ? ' fill="currentColor"' : ' fill="none"';
	symbols.push( `<symbol id="ob-icon-${ alias }" viewBox="0 0 24 24"${ fill }>${ inner.replace( /#292D32/gi, 'currentColor' ) }</symbol>` );
	manifest[ alias ] = { source: slug, variant };
}

mkdirSync( outDir, { recursive: true } );
writeFileSync(
	join( outDir, 'mx-icons.svg' ),
	`<svg xmlns="http://www.w3.org/2000/svg" style="display:none" aria-hidden="true"><!-- Icons from mx-icons (MIT), see THIRD-PARTY.md -->${ symbols.join( '' ) }</svg>\n`
);
writeFileSync( join( outDir, 'manifest.json' ), JSON.stringify( manifest, null, '\t' ) + '\n' );
console.log( `Built ${ symbols.length } icons.` );
