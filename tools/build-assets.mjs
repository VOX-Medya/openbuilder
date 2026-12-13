#!/usr/bin/env node
/**
 * Writes a minified sibling (name.min.js / name.min.css) next to every OpenBuilder script and
 * stylesheet that WordPress loads by URL. OpenBuilder\Support\Assets::src() serves the .min file
 * unless SCRIPT_DEBUG is on.
 *
 * Usage: npm run build   (esbuild is a dev dependency; run `npm install` once)
 *
 * What is built:   assets/js/**.js, assets/css/*.css, assets/css/widgets/*.css
 * What is left:    existing *.min.* files (shipped minified copies), assets/lib (vendored libraries
 *                  with their own .min files), assets/mx-icons (icon data), and
 *                  assets/css/widgets/templates (read from disk by Elementor, never loaded by URL).
 * The output is deterministic: the same sources always give the same bytes.
 */
import { readFileSync, writeFileSync, readdirSync, statSync } from 'node:fs';
import { join, dirname, relative, sep } from 'node:path';
import { fileURLToPath } from 'node:url';
import { transform } from 'esbuild';

const root = join( dirname( fileURLToPath( import.meta.url ) ), '..' );
const assets = join( root, 'assets' );

/**
 * Files of one folder with an extension, sorted by name; sub-folders only when recursive.
 *
 * @param {string}  dir       Absolute folder.
 * @param {string}  ext       Extension with the dot.
 * @param {boolean} recursive Whether to descend into sub-folders.
 * @return {string[]} Absolute paths.
 */
function list( dir, ext, recursive ) {
	const found = [];
	for ( const name of readdirSync( dir ).sort() ) {
		const path = join( dir, name );
		if ( statSync( path ).isDirectory() ) {
			if ( recursive ) {
				found.push( ...list( path, ext, true ) );
			}
		} else if ( name.endsWith( ext ) && ! name.endsWith( '.min' + ext ) ) {
			found.push( path );
		}
	}
	return found;
}

const jobs = [
	...list( join( assets, 'js' ), '.js', true ).map( ( file ) => ( { file, kind: 'js' } ) ),
	...list( join( assets, 'css' ), '.css', false ).map( ( file ) => ( { file, kind: 'css' } ) ),
	...list( join( assets, 'css', 'widgets' ), '.css', false ).map( ( file ) => ( { file, kind: 'css' } ) ),
];

const options = {
	js: { loader: 'js', minify: true, target: 'es2017', legalComments: 'inline' },
	css: { loader: 'css', minify: true, target: [ 'chrome80', 'firefox78', 'safari13', 'edge88' ], legalComments: 'inline' },
};

const totals = { js: [ 0, 0, 0 ], css: [ 0, 0, 0 ] };
let failed = 0;
for ( const { file, kind } of jobs ) {
	const rel = relative( root, file ).split( sep ).join( '/' );
	const source = readFileSync( file, 'utf8' );
	try {
		const { code } = await transform( source, { ...options[ kind ], sourcefile: rel } );
		writeFileSync( file.replace( /\.(js|css)$/, '.min.$1' ), code );
		const t = totals[ kind ];
		t[ 0 ]++;
		t[ 1 ] += Buffer.byteLength( source );
		t[ 2 ] += Buffer.byteLength( code );
	} catch ( error ) {
		failed++;
		console.error( `FAILED ${ rel }: ${ error.message }` );
	}
}

const kb = ( bytes ) => ( bytes / 1024 ).toFixed( 1 ) + ' KB';
let before = 0;
let after = 0;
for ( const kind of [ 'js', 'css' ] ) {
	const [ count, from, to ] = totals[ kind ];
	before += from;
	after += to;
	console.log( `${ kind.padEnd( 3 ) } ${ String( count ).padStart( 3 ) } files  ${ kb( from ).padStart( 9 ) } -> ${ kb( to ).padStart( 9 ) }` );
}
console.log( `all ${ String( jobs.length - failed ).padStart( 3 ) } files  ${ kb( before ).padStart( 9 ) } -> ${ kb( after ).padStart( 9 ) }  (${ ( 100 * ( 1 - after / before ) ).toFixed( 1 ) }% smaller)` );
if ( failed ) {
	process.exit( 1 );
}
