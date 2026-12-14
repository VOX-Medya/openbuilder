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

function popups() {
	const calls = [];
	const documentTarget = new Target();
	const popup = {
		getModal: () => ( {} ),
		showModal: () => calls.push( 'show' ),
		disable: () => calls.push( 'disable' ),
		modal: { isVisible: () => false, hide: () => calls.push( 'hide' ) },
	};
	const chain = { on: () => chain, closest: () => chain, data: () => 5 };
	const jquery = () => chain;
	const sandbox = { console, setTimeout: ( fn ) => fn(), Date, Array, Math };
	sandbox.window = sandbox;
	sandbox.elementorFrontend = { documentsManager: { documents: { 5: popup } } };
	sandbox.document = documentTarget;
	sandbox.jQuery = jquery;
	load( 'popups.js', Object.assign( sandbox, { jQuery: jquery } ) );

	const send = ( results, extra ) => documentTarget.dispatch( 'elementor/atomic-form/submit-success', {
		target: {},
		detail: Object.assign( { response: { success: true, data: { data: { actionResults: results } } } }, extra ),
	} );

	send( [ { type: 'email', status: 'success' }, { type: 'popup', status: 'success', popup: { action: 'open', id: 5 } } ] );
	const opened = calls.splice( 0 );
	send( [ { type: 'popup', status: 'success', popup: { action: 'close', do_not_show_again: true } } ] );
	const closed = calls.splice( 0 );
	send( [ { type: 'popup', status: 'failed', popup: { action: 'open', id: 5 } } ] );
	const failed = calls.splice( 0 );
	send( [ { type: 'popup', status: 'success', popup: { action: 'open', id: 5 } } ], { agentInvoked: true } );
	const agent = calls.splice( 0 );
	send( [ { type: 'email', status: 'success' } ] );
	const none = calls.splice( 0 );

	report.popups = { opened, closed, failed, agent, none };
}

function editor() {
	const toasts = [];
	const initHandlers = [];
	let activated = null;
	const answer = { value: null };
	const settings = { get: () => '', on: () => {}, set: () => {} };
	const model = { get: ( key ) => ( 'widgetType' === key ? 'form' : settings ), };
	const jquery = ( target ) => ( {
		on: ( type, handler ) => {
			if ( 'elementor:init' === type ) {
				initHandlers.push( handler );
			}
		},
	} );
	jquery.post = () => {
		const request = {
			done: ( callback ) => {
				callback( answer.value );
				return request;
			},
			fail: () => request,
		};
		return request;
	};
	jquery.extend = Object.assign;
	const sandbox = { console, Math, Array, Object, String };
	sandbox.window = sandbox;
	sandbox.obFormsEditor = { ajaxUrl: 'x', action: 'a', nonce: 'n', services: { drip: { list: 'drip_account', source: 'src', key: 'k', map: 'm' } } };
	sandbox.elementor = {
		modules: {},
		notifications: { showToast: ( options ) => toasts.push( options.message ) },
		addControlView: () => {},
		channels: { editor: { on: ( name, handler ) => { activated = handler; } } },
	};
	sandbox.jQuery = jquery;
	load( 'forms-editor.js', sandbox );
	initHandlers.forEach( ( handler ) => handler() );

	const open = ( value ) => {
		answer.value = value;
		activated( 'section_drip', { getOption: () => ( { getEditModel: () => model } ) } );
	};
	open( { success: false, data: { message: 'HTTP 401 API Key Invalid' } } );
	open( { success: true, data: { lists: {}, fields: [] } } );
	report.editor = { toasts };
}

( async () => {
	await recaptcha();
	popups();
	editor();
	process.stdout.write( JSON.stringify( report ) );
} )().catch( ( error ) => {
	process.stderr.write( String( error && error.stack ? error.stack : error ) );
	process.exit( 1 );
} );
