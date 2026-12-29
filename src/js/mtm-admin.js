(function ($) {
	'use strict';

	function toggleCmpFields() {
		var platform = $('#consent_cmp').val() || 'auto';
		$('.mtm-cmp-fields').hide();
		if (platform === 'onetrust' || platform === 'auto') {
			$('.mtm-cmp-onetrust').show();
		}
		if (platform === 'custom') {
			$('.mtm-cmp-custom').show();
		}
	}

	$(function () {
		toggleCmpFields();
		$('#consent_cmp').on('change', toggleCmpFields);

		$('#mtm-ai-scan').on('click', function (event) {
			event.preventDefault();
			var $out = $('#mtm-ai-scan-result');
			$out.text(window.mtmAdminUi.scanning);
			$.post(window.mtmAdminUi.ajaxUrl, {
				action: 'mtm_ai_scan',
				_ajax_nonce: window.mtmAdminUi.scanNonce
			}).done(function (response) {
				$out.text(JSON.stringify(response.data || response, null, 2));
			}).fail(function (xhr) {
				$out.text((xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message) || 'Scan failed.');
			});
		});

		$('#mtm-ai-suggest').on('click', function (event) {
			event.preventDefault();
			var $out = $('#mtm-ai-suggest-result');
			$out.text(window.mtmAdminUi.suggesting);
			$.post(window.mtmAdminUi.ajaxUrl, {
				action: 'mtm_ai_suggest',
				_ajax_nonce: window.mtmAdminUi.suggestNonce,
				request: $('#mtm-ai-request').val()
			}).done(function (response) {
				$out.text(JSON.stringify(response.data || response, null, 2));
				if (response.success) {
					$('#mtm-ai-download').show();
				}
			}).fail(function (xhr) {
				$out.text((xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message) || 'Suggestion failed.');
			});
		});
	});
})(jQuery);
