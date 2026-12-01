(function ($) {
	'use strict';

	function optionLabelToName(text) {
		return String(text || '')
			.replace(/\s*\([^)]*\)\s*$/, '')
			.trim();
	}

	function syncFormName(panel, model) {
		var id = model.getSetting('form_id') || '';
		var name = '';

		if (id) {
			var $select = panel.$el.find('[data-setting="form_id"]');
			var selected = $select.find('option:selected').text();
			name = optionLabelToName(selected);
			if (name === '— Select a form —' || !name) {
				name = '';
			}
		}

		if (model.getSetting('form_name') !== name) {
			model.setSetting('form_name', name);
		}
	}

	elementor.hooks.addAction(
		'panel/open_editor/widget/calcopolis_form',
		function (panel, model) {
			syncFormName(panel, model);
			panel.$el.off('change.calcopolisFormName', '[data-setting="form_id"]');
			panel.$el.on('change.calcopolisFormName', '[data-setting="form_id"]', function () {
				syncFormName(panel, model);
			});
		}
	);
})(jQuery);
