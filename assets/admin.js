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
	 * Collapsible settings cards
	 * ------------------------------------------------------------- */

	function toggleCard($header) {
		var $card = $header.closest('.fpt-card');
		var isCollapsed = $card.hasClass('is-collapsed');

		$card.toggleClass('is-collapsed', !isCollapsed);
		$header.attr('aria-expanded', isCollapsed ? 'true' : 'false');
	}

	$(document).on('click', '.fpt-card-header', function () {
		toggleCard($(this));
	});

	$(document).on('keydown', '.fpt-card-header', function (event) {
		if (event.key === 'Enter' || event.key === ' ') {
			event.preventDefault();
			toggleCard($(this));
		}
	});
	
	/* ---------------------------------------------------------------
	 * Toggle between Text & Icon / Images slide content
	 * ------------------------------------------------------------- */

	function toggleSlideType() {
		var mode = $('input.fpt-slide-type:checked').val();
		$('#fpt-items-repeater').attr('data-slide-type', mode);
		$('.fpt-image-grayscale-row').toggle(mode === 'image');
	}
	$(document).on('change', 'input.fpt-slide-type', toggleSlideType);
	toggleSlideType();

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

	/* ---------------------------------------------------------------
	 * Custom font uploader
	 * ------------------------------------------------------------- */

	var fontFrame;

	$('#fpt-upload-font').on('click', function (e) {
		e.preventDefault();

		if (fontFrame) {
			fontFrame.open();
			return;
		}

		fontFrame = wp.media({
			title: 'Select Font File',
			button: { text: 'Use this font' },
			multiple: false
		});

		fontFrame.on('select', function () {
			var attachment = fontFrame.state().get('selection').first().toJSON();
			var filename = attachment.filename || attachment.url.split('/').pop();

			$('#fpt-custom-font-url').val(attachment.url);
			$('#fpt-font-filename').text(filename);
			$('#fpt-remove-font').show();
			$('#fpt-upload-font').html('<span class="dashicons dashicons-upload"></span> Change Font');
		});

		fontFrame.open();
	});

	$('#fpt-remove-font').on('click', function () {
		$('#fpt-custom-font-url').val('');
		$('#fpt-font-filename').text('No font selected');
		$(this).hide();
		$('#fpt-upload-font').html('<span class="dashicons dashicons-upload"></span> Upload Font');
	});

	/* ---------------------------------------------------------------
	 * Per-item image uploader
	 * ------------------------------------------------------------- */

	$(document).on('click', '.fpt-upload-image-button', function (e) {
		e.preventDefault();

		var $button = $(this);
		var $row = $button.closest('.fpt-item-row');
		var $hidden = $row.find('.fpt-image-url-input');
		var $preview = $row.find('.fpt-image-preview');
		var $removeButton = $row.find('.fpt-remove-image-button');

		var frame = wp.media({
			title: 'Select Image',
			button: { text: 'Use this image' },
			multiple: false,
			library: { type: 'image' }
		});

		frame.on('select', function () {
			var attachment = frame.state().get('selection').first().toJSON();
			var url = attachment.url;

			$hidden.val(url);
			$preview.html('<img src="' + url + '" alt="">').show();
			$removeButton.show();
			$button.html('<span class="dashicons dashicons-format-image"></span> Change Image');
		});

		frame.open();
	});

	$(document).on('click', '.fpt-remove-image-button', function () {
		var $row = $(this).closest('.fpt-item-row');

		$row.find('.fpt-image-url-input').val('');
		$row.find('.fpt-image-preview').hide().empty();
		$(this).hide();
		$row.find('.fpt-upload-image-button').html('<span class="dashicons dashicons-format-image"></span> Upload Image');
	});

});
