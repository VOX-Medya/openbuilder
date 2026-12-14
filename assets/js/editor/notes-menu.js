/**
 * OpenBuilder Notes in the editor: a "Notes" entry in the app bar's main menu (top left), as with the premium
 * add-on, instead of a floating button over the preview. The entry toggles the Notes interface of the preview.
 */
( function () {
	'use strict';

	var __ = window.wp && window.wp.i18n ? window.wp.i18n.__ : function ( text ) {
		return text;
	};
	var v2 = window.elementorV2 || {};
	var menu = v2.editorAppBar && v2.editorAppBar.mainMenu;
	var icons = v2.icons || {};
	var Icon = icons.MessageIcon || icons.InfoCircleIcon;
	var React = window.React;

	if ( ! menu || ! menu.registerAction || ! Icon || ! React ) {
		// No app bar (older Elementor): the preview keeps its floating button.
		return;
	}

	// The preview leaves out its floating button when this is set.
	window.openbuilderNotesInMenu = true;

	var active = false;
	var listeners = [];

	function notesApp() {
		var frame = document.getElementById( 'elementor-preview-iframe' );
		try {
			return frame && frame.contentWindow ? frame.contentWindow.openbuilderNotesApp : null;
		} catch ( e ) {
			return null;
		}
	}

	// The preview reports whether Notes is on, also after it reloads for another document.
	window.addEventListener( 'openbuilder-notes:state', function ( event ) {
		active = !! ( event.detail && event.detail.active );
		listeners.forEach( function ( listener ) {
			listener( active );
		} );
	} );

	menu.registerAction( {
		id: 'openbuilder-toggle-notes',
		group: 'default',
		priority: 20,
		useProps: function useNotesProps() {
			var pair = React.useState( active );
			var setOn = pair[ 1 ];

			React.useEffect( function () {
				listeners.push( setOn );
				setOn( active );
				return function () {
					listeners = listeners.filter( function ( listener ) {
						return listener !== setOn;
					} );
				};
			}, [] );

			return {
				title: __( 'Notes', 'openbuilder' ),
				icon: Icon,
				selected: pair[ 0 ],
				onClick: function () {
					var app = notesApp();
					if ( app ) {
						app.toggle();
					}
				},
			};
		},
	} );
}() );
