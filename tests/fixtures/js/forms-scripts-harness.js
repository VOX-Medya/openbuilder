/**
 * Runs the front end form scripts against small stand-ins for the browser and prints a JSON report.
 * Usage: node forms-scripts-harness.js <assets/js/frontend dir>
 */
'use strict';

const fs = require( 'fs' );
const path = require( 'path' );
const vm = require( 'vm' );

const dir = process.argv[ 2 ];
const report = {};

function load( file, sandbox ) {
	vm.runInNewContext( fs.readFileSync( path.join( dir, file ), 'utf8' ), sandbox, { filename: file } );
}

class Target {
	constructor() {
		this.listeners = {};
	}

	addEventListener( type, listener ) {
		( this.listeners[ type ] = this.listeners[ type ] || [] ).push( listener );
	}

	dispatch( type, event ) {
		( this.listeners[ type ] || [] ).forEach( ( listener ) => listener( event ) );
	}
}

async function recaptcha() {
	const form = new Target();
	const attrs = {
		'data-sitekey': 'site-key',
		'data-action': 'atomic_form_submit',
		'data-token-field': 'recaptcha_score_token',
	};
	const holder = {
		getAttribute: ( name ) => ( name in attrs ? attrs[ name ] : null ),
		hasAttribute: ( name ) => name in attrs,
		setAttribute: ( name, value ) => {
			attrs[ name ] = value;
		},
		closest: () => form,
	};
	const sandbox = { console, Promise, Array };
	sandbox.window = sandbox;
	sandbox.document = {
		readyState: 'complete',
		querySelectorAll: () => [ holder ],
		createElement: () => ( {} ),
		head: {
			appendChild: () => {
				sandbox.grecaptcha = {
					enterprise: {
						ready: ( callback ) => callback(),
						render: () => 7,
						execute: ( id, options ) => Promise.resolve( 'token-' + id + '-' + options.action ),
					},
				};
				sandbox.obAtomicRecaptchaReady();
			},
		},
		addEventListener: () => {},
	};
	load( 'forms-atomic-recaptcha.js', sandbox );

	const pending = [];
	form.dispatch( 'elementor/atomic-form/before-submit', { detail: { addFields: ( fields ) => pending.push( fields ) } } );
	report.recaptcha = {
		listeners: Object.keys( form.listeners ),
		fields: await Promise.all( pending ),
	};
}

( async () => {
	await recaptcha();
	process.stdout.write( JSON.stringify( report ) );
} )().catch( ( error ) => {
	process.stderr.write( String( error && error.stack ? error.stack : error ) );
	process.exit( 1 );
} );
