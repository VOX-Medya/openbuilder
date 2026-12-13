#!/usr/bin/env node
/**
 * Builds the right-to-left copies of the widget stylesheets (widget-x.css -> widget-x-rtl.css).
 *
 * Usage: node tools/derive-rtl.mjs <node_modules dir that has postcss> <reference css dir>
 *
 * The reference folder is the assets/css folder of the add-on whose saved pages OpenBuilder
 * renders; it holds widget-x.min.css and widget-x-rtl.min.css, plus a templates/ folder.
 * Its RTL build mirrors only some rules, so a generic mirroring tool gives a different
 * layout. For each of our stylesheets this script finds the rules whose declarations differ
 * between the reference LTR and RTL files (same media query, same selector) and applies
 * that change to our rule when our rule matches the reference LTR rule. A stylesheet gets
 * an RTL copy only when something changes; Registry::register_styles() falls back to the
 * LTR file otherwise. Rules that match nothing are reported, so a change in our CSS that
 * the reference does not know about shows up instead of being guessed.
 */
import { readFileSync, writeFileSync, readdirSync, existsSync, unlinkSync } from 'node:fs';
import { join, dirname, resolve, basename } from 'node:path';
import { fileURLToPath } from 'node:url';
import { createRequire } from 'node:module';

const [ , , modulesDir, refDir ] = process.argv;
if ( ! modulesDir || ! refDir ) {
	console.error( 'Usage: node tools/derive-rtl.mjs <node_modules dir with postcss> <reference css dir>' );
	process.exit( 1 );
}
const require = createRequire( join( resolve( modulesDir ), 'noop.js' ) );
const postcss = require( 'postcss' );

const ws = ( s ) => s.replace( /\s+/g, ' ' ).trim();
const selectorKey = ( rule ) => ws( rule.selector ).split( ',' ).map( ( s ) => s.trim() ).join( ',' );
const declKey = ( rule ) => rule.nodes.filter( ( n ) => 'decl' === n.type )
	.map( ( d ) => `${ d.prop.toLowerCase() }:${ ws( d.value ) }${ d.important ? '!important' : '' }` ).join( ';' );

/**
 * Media/supports chain of a rule, e.g. "@media (max-width:767px)|".
 *
 * @param {import('postcss').Rule} rule Rule.
 * @return {string} Context key.
 */
function context( rule ) {
	const parts = [];
	for ( let p = rule.parent; p && 'root' !== p.type; p = p.parent ) {
		if ( 'atrule' === p.type ) {
			parts.unshift( `@${ p.name.toLowerCase() } ${ ws( p.params ) }|` );
		}
	}
	return parts.join( '' );
}

/**
 * Rules of a stylesheet as [ key, declarations, rule ] in source order (keyframes skipped).
 *
 * @param {string} css Stylesheet.
 * @return {Array} Rules.
 */
function rules( css ) {
	const out = [];
	postcss.parse( css ).walkRules( ( rule ) => {
		if ( rule.parent && 'atrule' === rule.parent.type && /keyframes$/i.test( rule.parent.name ) ) {
			return;
		}
		out.push( [ context( rule ) + selectorKey( rule ), declKey( rule ), rule ] );
	} );
	return out;
}

/**
 * Reference changes: key -> list of { ltr, rtl } declaration sets, in source order.
 *
 * @param {string} ltrFile Reference LTR stylesheet.
 * @param {string} rtlFile Reference RTL stylesheet.
 * @return {Map} Changes.
 */
function changes( ltrFile, rtlFile ) {
	const ltr = rules( readFileSync( ltrFile, 'utf8' ) );
	const rtl = rules( readFileSync( rtlFile, 'utf8' ) );
	const byKey = new Map();
	for ( const [ key, decls, rule ] of rtl ) {
		byKey.set( key, ( byKey.get( key ) || [] ).concat( [ { decls, rule } ] ) );
	}
	const out = new Map();
	for ( const [ key, decls ] of ltr ) {
		const list = byKey.get( key );
		if ( ! list || ! list.length ) {
			throw new Error( `${ basename( rtlFile ) }: no RTL rule for ${ key }` );
		}
		const target = list.shift();
		if ( target.decls !== decls ) {
			out.set( key, ( out.get( key ) || [] ).concat( [ { ltr: decls, rtl: target.rule } ] ) );
		}
	}
	return out;
}

const cssRoot = join( dirname( fileURLToPath( import.meta.url ) ), '..', 'assets', 'css', 'widgets' );
let built = 0;
let unmatched = 0;
for ( const sub of [ '', 'templates' ] ) {
	const dir = join( cssRoot, sub );
	const names = readdirSync( dir );
	// Skips the .min.css copies tools/build-assets.mjs writes next to a source (run `npm run build` after this script).
	const generatedMin = ( f ) => f.endsWith( '.min.css' ) && names.includes( f.replace( /\.min\.css$/, '.css' ) );
	for ( const name of names.filter( ( f ) => f.endsWith( '.css' ) && ! /-rtl(\.min)?\.css$/.test( f ) && ! generatedMin( f ) ) ) {
		const file = join( dir, name );
		const rtlFile = file.replace( /(\.min)?\.css$/, '-rtl$1.css' );
		const base = name.replace( /(\.min)?\.css$/, '' );
		const refLtr = join( refDir, sub, `${ base }.min.css` );
		const refRtl = join( refDir, sub, `${ base }-rtl.min.css` );
		if ( existsSync( rtlFile ) ) {
			unlinkSync( rtlFile );
		}
		if ( ! existsSync( refLtr ) || ! existsSync( refRtl ) ) {
			continue;
		}
		const todo = changes( refLtr, refRtl );
		if ( ! todo.size ) {
			continue;
		}
		const root = postcss.parse( readFileSync( file, 'utf8' ) );
		let applied = 0;
		root.walkRules( ( rule ) => {
			const key = context( rule ) + selectorKey( rule );
			const list = todo.get( key );
			if ( ! list ) {
				return;
			}
			const i = list.findIndex( ( c ) => c.ltr === declKey( rule ) );
			if ( -1 === i ) {
				return;
			}
			const [ change ] = list.splice( i, 1 );
			rule.removeAll();
			change.rtl.each( ( node ) => {
				if ( 'decl' === node.type ) {
					rule.append( node.clone( { raws: { before: '\n\t', between: ': ' } } ) );
				}
			} );
			rule.raws.semicolon = true;
			rule.raws.after = '\n';
			applied++;
		} );
		const left = [ ...todo.values() ].reduce( ( n, l ) => n + l.length, 0 );
		if ( left ) {
			unmatched += left;
			console.warn( `${ join( sub, name ) }: ${ left } reference RTL change(s) matched no rule` );
		}
		const header = `/* Right-to-left copy of ${ name }, generated by tools/derive-rtl.mjs. Do not edit. */\n`;
		writeFileSync( rtlFile, header + root.toString() );
		console.log( `${ join( sub, basename( rtlFile ) ) }: ${ applied } rule(s) changed` );
		built++;
	}
}
console.log( `built ${ built } RTL stylesheet(s)` );
process.exit( unmatched ? 1 : 0 );
