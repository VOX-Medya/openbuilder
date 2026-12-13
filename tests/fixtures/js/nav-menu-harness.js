/**
 * Runs the menu widget anchor watcher against small stand-ins for the browser and prints a JSON report.
 * Usage: node nav-menu-harness.js <assets/js/frontend dir>
 */
'use strict';

const fs = require( 'fs' );
const path = require( 'path' );
const vm = require( 'vm' );

const dir = process.argv[ 2 ];
const observers = [];

class FakeObserver {
	constructor( callback, options ) {
		this.callback = callback;
		this.options = options;
		this.targets = [];
		this.disconnected = false;
		observers.push( this );
	}

	observe( target ) {
		this.targets.push( target );
	}

	disconnect() {
		this.disconnected = true;
	}
}

function link( hash, pathname ) {
	const attrs = {};
	return {
		hash,
		pathname,
		classes: {},
		setAttribute: ( name, value ) => {
			attrs[ name ] = value;
		},
		attrs,
	};
}

const links = [ link( '#two', '/page/' ), link( '#missing', '/page/' ), link( '#other', '/elsewhere/' ), link( '', '/page/' ) ];
const targets = { '#two': { offsetHeight: 300 } };
const resizeListeners = [];

function $( subject ) {
	return {
		toggleClass: ( name, on ) => {
			subject.classes[ name ] = !! on;
		},
	};
}

let handler = null;
const sandbox = {
	console,
	decodeURIComponent,
	jQuery: $,
	innerHeight: 800,
	IntersectionObserver: FakeObserver,
	location: { pathname: '/page/' },
	openBuilderFrontend: { addHandler: ( name, factory ) => ( handler = factory ) },
	elementorFrontend: { isEditMode: () => false },
	elementorModules: { frontend: { handlers: { Base: { extend: ( proto ) => proto, prototype: {} } } } },
	addEventListener: ( type, fn ) => resizeListeners.push( fn ),
	removeEventListener: () => {},
	document: { querySelector: ( selector ) => targets[ selector ] || null },
};
sandbox.window = sandbox;
vm.runInNewContext( fs.readFileSync( path.join( dir, 'site-nav-menu.js' ), 'utf8' ), sandbox, { filename: 'site-nav-menu.js' } );

const widget = handler();
const instance = Object.assign( Object.create( widget ), {
	elements: { $anchorLinks: { each: ( fn ) => links.forEach( ( item ) => fn.call( item ) ) } },
} );
instance.watchAnchors();

const report = { observers: observers.length, options: observers[ 0 ] && observers[ 0 ].options, observed: observers[ 0 ] && observers[ 0 ].targets.length };
observers[ 0 ].callback( [ { isIntersecting: true } ] );
report.entered = { active: links[ 0 ].classes[ 'elementor-item-active' ], current: links[ 0 ].attrs[ 'aria-current' ] };
observers[ 0 ].callback( [ { isIntersecting: false } ] );
report.left = { active: links[ 0 ].classes[ 'elementor-item-active' ], current: links[ 0 ].attrs[ 'aria-current' ] };

targets[ '#two' ].offsetHeight = 700;
instance.watchAnchors();
report.rewatched = { first_disconnected: observers[ 0 ].disconnected, margin: observers[ 1 ].options.rootMargin };

sandbox.elementorFrontend.isEditMode = () => true;
instance.watchAnchors();
report.editor_observers = observers.length;

console.log( JSON.stringify( report ) );
