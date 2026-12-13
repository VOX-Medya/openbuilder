/**
 * "Apply & Preview" of a theme template's Preview Settings: saves the template, then reloads the preview
 * so dynamic widgets show the chosen post, term or author. Same event as Elementor Pro.
 */
( function () {
	'use strict';

	// With Elementor Pro in the editor, Pro handles this event itself.
	if ( window.elementorPro ) {
		return;
	}

	function applyPreview() {
		const editor = window.elementor;
		if ( ! editor || ! window.$e ) {
			return;
		}
		window.$e.run( 'document/save/auto', {
			force: true,
			onSuccess: () => {
				if ( editor.dynamicTags && editor.dynamicTags.cleanCache ) {
					editor.dynamicTags.cleanCache();
				}
				if ( editor.config.initial_document.id === editor.documents.getCurrentId() ) {
					editor.reloadPreview();
				} else {
					window.$e.internal( 'editor/documents/attach-preview' );
				}
			},
		} );
	}

	function bind() {
		const editor = window.elementor;
		if ( editor && editor.channels && editor.channels.editor ) {
			editor.channels.editor.on( 'elementorThemeBuilder:ApplyPreview', applyPreview );
		}
	}

	if ( window.elementor && window.elementor.channels && window.elementor.channels.editor ) {
		bind();
	} else {
		window.addEventListener( 'elementor:init', bind );
		if ( window.jQuery ) {
			window.jQuery( window ).on( 'elementor:init', bind );
		}
	}
}() );
