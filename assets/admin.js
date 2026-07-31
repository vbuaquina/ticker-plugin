jQuery(document).ready(function ($) {

	/* ---------------------------------------------------------------
	 * Color pickers with opacity/alpha support
	 * ------------------------------------------------------------- */

	function hexToRgb(hex) {
		hex = (hex || '').replace('#', '');

		if (hex.length === 3) {
			hex = hex.split('').map(function (c) { return c + c; }).join('');
		}

		var num = parseInt(hex, 16) || 0;

		return {
			r: (num >> 16) & 255,
			g: (num >> 8) & 255,
			b: num & 255
		};
	}

	function rgbToHex(r, g, b) {
		return '#' + [r, g, b].map(function (v) {
			return ('0' + v.toString(16)).slice(-2);
		}).join('');
	}

	function parseColorValue(value) {
		value = (value || '').trim();

		if (!value) {
			return { hex: '', alpha: 100 };
		}

		if (value.charAt(0) === '#') {
			return { hex: value, alpha: 100 };
		}

		var match = value.match(/rgba?\(\s*([\d.]+)\s*,\s*([\d.]+)\s*,\s*([\d.]+)\s*(?:,\s*([\d.]+)\s*)?\)/);

		if (match) {
			var hex = rgbToHex(
				parseInt(match[1], 10),
				parseInt(match[2], 10),
				parseInt(match[3], 10)
			);
			var alpha = match[4] !== undefined ? Math.round(parseFloat(match[4]) * 100) : 100;

			return { hex: hex, alpha: alpha };
		}

		return { hex: '', alpha: 100 };
	}

	function combineColorValue(hex, alpha) {
		if (!hex) {
			return '';
		}

		if (alpha >= 100) {
			return hex;
		}

		var rgb = hexToRgb(hex);

		return 'rgba(' + rgb.r + ',' + rgb.g + ',' + rgb.b + ',' + (alpha / 100) + ')';
	}

	function initColorControls() {
		$('.fpt-color-control').each(function () {
			var $control = $(this);

			if ($control.data('fpt-initialized')) {
				return;
			}
			$control.data('fpt-initialized', true);

			var $hidden = $control.find('.fpt-color-value');
			var $picker = $control.find('.fpt-color-picker');
			var $range = $control.find('.fpt-alpha-range');
			var $rangeVal = $control.find('.fpt-alpha-value');

			var parsed = parseColorValue($hidden.val());
			var currentHex = parsed.hex;

			$range.val(parsed.alpha);
			$rangeVal.text(parsed.alpha + '%');

			if (currentHex) {
				$picker.val(currentHex);
			}

			$picker.wpColorPicker({
				defaultColor: currentHex || false,
				change: function (event, ui) {
					currentHex = ui.color.toString();
					$hidden.val(combineColorValue(currentHex, parseInt($range.val(), 10)));
				},
				clear: function () {
					currentHex = '';
					$hidden.val('');
				}
			});

			$range.on('input change', function () {
				var alpha = parseInt($(this).val(), 10);
				$rangeVal.text(alpha + '%');

				if (currentHex) {
					$hidden.val(combineColorValue(currentHex, alpha));
				}
			});
		});
	}

	initColorControls();

	/* ---------------------------------------------------------------
	 * Toggle "Select Pages" row based on display mode
	 * ------------------------------------------------------------- */

	function toggleSpecificPages() {
		var mode = $('input.fpt-display-mode:checked').val();
		$('.fpt-specific-pages-row').toggle(mode === 'specific');
	}
	$(document).on('change', 'input.fpt-display-mode', toggleSpecificPages);
	toggleSpecificPages();

	/* ---------------------------------------------------------------
	 * Items repeater
	 * ------------------------------------------------------------- */

	var nextIndex = (window.FivePintsTickerAdmin && FivePintsTickerAdmin.nextIndex) || 0;

	function updateItemCount() {
		$('#fpt-items-count').text($('#fpt-items-repeater .fpt-item-row').length);
	}

	// Add a new item row from the hidden template
	$('#fpt-add-row').on('click', function () {
		var template = $('#fpt-row-template').html();
		var index = nextIndex++;
		var html = template.replace(/__INDEX__/g, index);

		$('#fpt-items-repeater').append(html);
		initColorControls();
		updateItemCount();
	});

	// Remove a row
	$(document).on('click', '.fpt-remove-row', function () {
		$(this).closest('.fpt-item-row').remove();
		updateItemCount();
	});

});
