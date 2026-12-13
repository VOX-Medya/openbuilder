/* global jQuery, wp, openbuilderAssets */
(function ($) {
	'use strict';
	var rows = $('#ob-font-rows');
	function renumber() {
		rows.children().each(function (index) {
			$(this).find('[name]').each(function () {
				this.name = this.name.replace(/font_face\[[^\]]*\]/, 'font_face[' + index + ']');
			});
		});
	}
	var template = rows.children().first().clone();
	$('#ob-add-font').on('click', function () {
		var row = template.clone();
		row.find('input').val('');
		row.find(':checkbox').prop('checked', false).val('yes');
		row.find('select').each(function () { this.selectedIndex = 0; });
		rows.append(row);
		renumber();
	});
	rows.on('click', '.ob-remove-font', function () {
		if (rows.children().length > 1) {
			$(this).closest('fieldset').remove();
			renumber();
		} else {
			$(this).closest('fieldset').find('.ob-font-url, .ob-font-id').val('');
		}
	});
	rows.on('click', '.ob-select-font', function () {
		var button = $(this), field = button.closest('.ob-font-file');
		var frame = wp.media({ title: openbuilderAssets.select, multiple: false });
		frame.on('open', function () {
			var uploader = frame.uploader && frame.uploader.uploader;
			if (uploader && uploader.param) {
				uploader.param('openbuilder_font_nonce', openbuilderAssets.nonce);
			}
		});
		frame.on('select', function () {
			var file = frame.state().get('selection').first().toJSON();
			var path = (file.url || '').split(/[?#]/)[0].toLowerCase();
			if (path.slice(-(button.data('ext').length + 1)) === '.' + button.data('ext')) {
				field.find('.ob-font-url').val(file.url);
				field.find('.ob-font-id').val(file.id);
			}
		});
		frame.open();
	});
}(jQuery));
