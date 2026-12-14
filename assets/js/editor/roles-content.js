/* Content-only editor controls. Server validation remains authoritative. */
(function ($) {
	'use strict';
	// Elementor may announce elementor:init before this script runs (a preloaded document opens at once),
	// so run as well when the editor already has its document, once.
	function onEditorInit( callback ) {
		var done = false;
		function run() {
			if ( ! done ) {
				done = true;
				callback();
			}
		}
		window.jQuery( window ).on( 'elementor:init', run );
		if ( window.elementor && window.elementor.documents && window.elementor.documents.getCurrent && window.elementor.documents.getCurrent() ) {
			run();
		}
	}

	onEditorInit(function () {
		if (elementor.userCan('design')) {
			return;
		}
		const isContent = function (control) {
			return control && control.tab === 'content' &&
				!Object.keys(control.selectors || {}).length &&
				!Object.keys(control.selectors_dictionary || {}).length &&
				!control.prefix_class && !control.hide_in_content_only;
		};
		elementor.hooks.addFilter('elements/widget/controls/common', function (controls) {
			const content = {};
			Object.keys(controls).forEach(function (key) {
				if (isContent(controls[key])) {
					content[key] = controls[key];
				}
			});
			return content;
		});
		const style = document.createElement('style');
		style.textContent = '.elementor-panel-navigation-tab[data-tab="style"], ' +
			'.elementor-panel-navigation-tab[data-tab="advanced"] { display: none !important; }';
		document.head.appendChild(style);
		// Elementor data dependencies cancel commands before they modify models.
		if (!window.$e || !$e.modules.hookData) {
			return;
		}
		['create', 'delete', 'move', 'duplicate', 'empty', 'import', 'paste',
			'paste-area', 'paste-style', 'paste-interactions', 'reset-style', 'reset-settings'].forEach(function (action) {
			class ContentOnlyDependency extends $e.modules.hookData.Dependency {
				getCommand() { return 'document/elements/' + action; }
				getId() { return 'openbuilder-content-only-' + action; }
				apply() { return false; }
			}
			new ContentOnlyDependency().register();
		});
		class ContentSettingsDependency extends $e.modules.hookData.Dependency {
			getCommand() { return 'document/elements/settings'; }
			getId() { return 'openbuilder-content-only-settings'; }
			apply(args) {
				const containers = args.containers || [args.container];
				return containers.every(function (container) {
					const controls = container && container.settings && container.settings.controls;
					return controls && Object.keys(args.settings || {}).every(function (key) {
						if (key === '__dynamic__') {
							return Object.keys(args.settings[key] || {}).every(function (name) {
								return isContent(controls[name]);
							});
						}
						return isContent(controls[key]);
					});
				});
			}
		}
		new ContentSettingsDependency().register();
	});
})(jQuery);
