#!/usr/bin/env node
/**
 * Builds the admin icon sprite (assets/icons/admin-icons.svg) from lucide-static (ISC).
 *
 * Usage: node tools/build-admin-icons.mjs
 *
 * Reads the alias list in tools/admin-icons.txt and turns each Lucide SVG into a
 * <symbol id="ob-icon-ALIAS">. The sprite holds only the listed icons.
 */
import { readFileSync, writeFileSync } from 'node:fs';
import { join, dirname } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = join( dirname( fileURLToPath( import.meta.url ) ), '..' );
const pkg = JSON.parse( readFileSync( join( root, 'node_modules/lucide-static/package.json' ), 'utf8' ) );
const iconsDir = join( root, 'node_modules/lucide-static/icons' );

const lines = readFileSync( join( root, 'tools/admin-icons.txt' ), 'utf8' )
	.split( '\n' )
	.map( ( l ) => l.trim() )
	.filter( ( l ) => l && ! l.startsWith( '#' ) );

const symbols = lines.map( ( line ) => {
	const [ alias, slug ] = line.split( /\s+/ );
	if ( ! /^[a-z0-9-]+$/.test( alias ) || ! /^[a-z0-9-]+$/.test( slug ) ) {
		throw new Error( `Bad line: ${ line }` );
	}
	const svg = readFileSync( join( iconsDir, `${ slug }.svg` ), 'utf8' );
	const inner = svg
		.replace( /<!--[\s\S]*?-->/g, '' )
		.replace( /^[\s\S]*?<svg[^>]*>/, '' )
		.replace( /<\/svg>\s*$/, '' )
		.replace( /\s*\n\s*/g, '' )
		.replace( /\s+\/>/g, '/>' )
		.trim();
	return `<symbol id="ob-icon-${ alias }" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">${ inner }</symbol>`;
} );

const out = `<svg xmlns="http://www.w3.org/2000/svg" style="display:none" aria-hidden="true"><!-- Lucide ${ pkg.version } (ISC), https://lucide.dev. Built by tools/build-admin-icons.mjs. -->${ symbols.join( '' ) }</svg>\n`;
writeFileSync( join( root, 'assets/icons/admin-icons.svg' ), out );
console.log( `admin-icons.svg: ${ symbols.length } icons, ${ out.length } bytes` );
