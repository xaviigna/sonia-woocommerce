(function ($) {
	'use strict';

	var data = window.soniaWcSv;
	if (!$ || !data) {
		return;
	}

	function textInput(field) {
		return $('<input type="text" class="input-text">').attr({
			id: field.attr('id'),
			name: field.attr('name'),
			autocomplete: 'address-level2'
		});
	}

	function municipalitySelect(field, department, current) {
		var options = data.municipios[department] || [];
		var select = $('<select class="select" data-sonia-sv="1"></select>').attr({
			id: field.attr('id'),
			name: field.attr('name'),
			autocomplete: 'address-level2'
		});

		select.append($('<option value=""></option>').text(department ? data.placeholder : data.pickDepartment));
		options.forEach(function (name) {
			select.append($('<option></option>').attr('value', name).text(name));
		});
		select.val(options.indexOf(current) >= 0 ? current : '');

		return select;
	}

	function sync(prefix) {
		var field = $('#' + prefix + '_city');
		if (!field.length) {
			return;
		}

		var isSv = $('#' + prefix + '_country').val() === 'SV';
		var isSelect = field.is('select[data-sonia-sv]');

		if (!isSv) {
			if (isSelect) {
				field.replaceWith(textInput(field));
			}
			return;
		}

		var department = data.departments[$('#' + prefix + '_state').val()] || '';
		field.replaceWith(municipalitySelect(field, department, field.val()));
	}

	function syncAll() {
		sync('billing');
		sync('shipping');
	}

	$(document.body).on('country_to_state_changed', syncAll);
	$(document.body).on('change', '#billing_state, #shipping_state', function () {
		sync(this.id.replace('_state', ''));
	});
	$(syncAll);
})(window.jQuery);
