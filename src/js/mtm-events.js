(function () {
	'use strict';

	var cfg = window.mtmEvents || {};

	function push(payload) {
		window.dataLayer = window.dataLayer || [];
		window.dataLayer.push(payload);
	}

	function textOf(el) {
		if (!el) {
			return '';
		}
		var text = (el.innerText || el.textContent || '').replace(/\s+/g, ' ').trim();
		return text.slice(0, 80);
	}

	function extensionOf(url) {
		try {
			var path = (new URL(url, window.location.href)).pathname || '';
			var match = path.toLowerCase().match(/\.([a-z0-9]{2,5})$/);
			return match ? match[1] : '';
		} catch (e) {
			return '';
		}
	}

	function fileNameOf(url) {
		try {
			var path = (new URL(url, window.location.href)).pathname || '';
			var parts = path.split('/');
			return parts.pop() || '';
		} catch (e) {
			return '';
		}
	}

	function isOutbound(url) {
		try {
			var parsed = new URL(url, window.location.href);
			if (parsed.protocol !== 'http:' && parsed.protocol !== 'https:') {
				return false;
			}
			return cfg.homeHost && parsed.host && parsed.host !== cfg.homeHost;
		} catch (e) {
			return false;
		}
	}

	document.addEventListener('click', function (event) {
		var link = event.target && event.target.closest ? event.target.closest('a') : null;
		if (!link || !link.href) {
			return;
		}
		var href = link.getAttribute('href') || '';
		if (cfg.phone && href.indexOf('tel:') === 0) {
			push({ event: 'phone_click', link_url: href });
			return;
		}
		if (cfg.email && href.indexOf('mailto:') === 0) {
			push({ event: 'email_click', link_url: href.split('?')[0] });
			return;
		}
		if (cfg.downloads) {
			var ext = extensionOf(link.href);
			if (ext && cfg.extensions && cfg.extensions.indexOf(ext) !== -1) {
				push({
					event: 'file_download',
					file_url: link.href,
					file_name: fileNameOf(link.href),
					file_extension: ext
				});
				return;
			}
		}
		if (cfg.outbound && isOutbound(link.href)) {
			push({
				event: 'outbound_click',
				link_url: link.href,
				link_text: textOf(link)
			});
		}
	}, true);

	if (!cfg.forms) {
		return;
	}

	document.addEventListener('wpcf7mailsent', function (event) {
		var detail = event.detail || {};
		var formId = detail.contactFormId || (detail.apiResponse && detail.apiResponse.contact_form_id) || '';
		var title = '';
		if (event.target && event.target.getAttribute) {
			title = event.target.getAttribute('aria-label') || '';
		}
		push({
			event: 'form_submit',
			form_plugin: 'contact-form-7',
			form_id: String(formId),
			form_name: title
		});
	});

	if (window.jQuery) {
		window.jQuery(document).on('wpformsAjaxSubmitSuccess', function (event, data) {
			var formId = '';
			if (data && data.form_id) {
				formId = data.form_id;
			}
			push({
				event: 'form_submit',
				form_plugin: 'wpforms',
				form_id: String(formId),
				form_name: ''
			});
		});
	}

	document.addEventListener('wpformsAjaxSubmitSuccess', function (event) {
		var form = event.target;
		var formId = form && form.getAttribute ? (form.getAttribute('data-formid') || '') : '';
		push({
			event: 'form_submit',
			form_plugin: 'wpforms',
			form_id: String(formId),
			form_name: ''
		});
	});

	if (window.jQuery) {
		window.jQuery(document).on('gform_confirmation_loaded', function (event, formId) {
			push({
				event: 'form_submit',
				form_plugin: 'gravity-forms',
				form_id: String(formId || ''),
				form_name: ''
			});
		});
	}
})();
