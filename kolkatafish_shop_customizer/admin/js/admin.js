(function () {
	'use strict';

	var $ = jQuery;

	function showNotice(msg) {
		if (typeof msg !== 'string' || msg === '') return;
		alert(msg);
	}

	$(document).ready(function () {
		$('.kolkatafish-rule-form').on('submit', function (e) {
			var pincode = $('#pincode').val();
			if (!/^\d{3,10}$/.test(pincode)) {
				showNotice('Pincode must contain only digits (3-10 characters).');
				e.preventDefault();
				return;
			}
		});

		$('.wp-list-table .button-small').on('click', function () {
			if ($(this).text().trim() === 'Delete') {
				return confirm('Are you sure you want to delete this rule?');
			}
			return true;
		});

		// Media Uploader for Thermal Print Logo & QR Code in Settings
		$(document).on('click', '.kolkatafish-upload-image-btn', function (e) {
			e.preventDefault();
			var button = $(this);
			var targetSelector = button.data('target');
			var previewSelector = button.data('preview');
			var title = button.data('title') || 'Select Image';

			if (typeof wp !== 'undefined' && wp.media) {
				var frame = wp.media({
					title: title,
					button: { text: 'Use this image' },
					multiple: false
				});

				frame.on('select', function () {
					var attachment = frame.state().get('selection').first().toJSON();
					if (targetSelector) {
						$(targetSelector).val(attachment.url).trigger('change');
					}
					if (previewSelector) {
						$(previewSelector).attr('src', attachment.url).show();
					}
				});

				frame.open();
			}
		});

		// Popup window for single order thermal print from Orders List or Meta Box
		$(document).on('click', '.wc-action-button-kolkatafish_thermal_print, .wc-action-button-kolkatafish-thermal-print, .kolkatafish_thermal_print, .kolkatafish-thermal-print, a.kolkatafish-thermal-print-popup', function (e) {
			e.preventDefault();
			var printUrl = $(this).attr('href');
			if (printUrl) {
				var win = window.open(printUrl, 'kolkatafish_thermal_print', 'width=450,height=750,scrollbars=yes,resizable=yes');
				if (win) {
					win.focus();
				}
			}
		});

		// Bulk Action: Intercept click on Apply button when Print Thermal Invoices is selected
		$(document).on('click', '#doaction, #doaction2', function (e) {
			var isTop = $(this).attr('id') === 'doaction';
			var selectedAction = isTop ? $('#bulk-action-selector-top').val() : $('#bulk-action-selector-bottom').val();

			if (selectedAction === 'kolkatafish_bulk_thermal_print') {
				e.preventDefault();
				e.stopImmediatePropagation();

				// Gather all selected order IDs (supports HPOS name="id[]" and Legacy CPT name="post[]")
				var orderIds = [];
				$('input[name="id[]"]:checked, input[name="post[]"]:checked').each(function () {
					var val = $(this).val();
					if (val) {
						orderIds.push(val);
					}
				});

				if (orderIds.length === 0) {
					alert('Please select at least one order to print.');
					return false;
				}

				var baseUrl = (typeof kolkatafishSCAdmin !== 'undefined' && kolkatafishSCAdmin.print_url)
					? kolkatafishSCAdmin.print_url
					: 'admin-post.php?action=kolkatafish_sc_print_thermal';

				var printUrl = baseUrl + '&order_ids=' + orderIds.join(',');
				var win = window.open(printUrl, 'kolkatafish_thermal_print', 'width=450,height=750,scrollbars=yes,resizable=yes');
				if (win) {
					win.focus();
				}
				return false;
			}
		});

	});
})();
