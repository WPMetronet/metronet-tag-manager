(function () {
	'use strict';

	var cfg = window.mtmWoo || {};

	function push(payload) {
		window.dataLayer = window.dataLayer || [];
		window.dataLayer.push({ ecommerce: null });
		window.dataLayer.push(payload);
	}

	function readCookie(name) {
		var parts = ('; ' + document.cookie).split('; ' + name + '=');
		if (parts.length === 2) {
			return decodeURIComponent(parts.pop().split(';').shift());
		}
		return '';
	}

	function clearCookie(name) {
		document.cookie = name + '=; expires=Thu, 01 Jan 1970 00:00:00 GMT; path=/';
	}

	if (cfg.events && cfg.events.length) {
		cfg.events.forEach(function (eventPayload) {
			push(eventPayload);
		});
	}

	var queued = readCookie('mtm_add_to_cart');
	if (queued) {
		try {
			push(JSON.parse(queued));
		} catch (e) {}
		clearCookie('mtm_add_to_cart');
	}

	function itemFromButton(button) {
		var id = button.getAttribute('data-product_id') || button.getAttribute('data-product_sku') || '';
		var name = button.getAttribute('aria-label') || button.getAttribute('data-product_name') || '';
		var qty = parseInt(button.getAttribute('data-quantity') || '1', 10) || 1;
		return {
			item_id: String(id),
			item_name: name.slice(0, 120),
			quantity: qty
		};
	}

	if (window.jQuery) {
		window.jQuery(document.body).on('added_to_cart', function (event, fragments, cartHash, button) {
			var item = button && button.length ? itemFromButton(button.get(0)) : { item_id: '', item_name: '', quantity: 1 };
			push({
				event: 'add_to_cart',
				ecommerce: {
					currency: cfg.currency || 'USD',
					items: [item]
				}
			});
		});
		window.jQuery(document.body).on('removed_from_cart', function () {
			push({
				event: 'remove_from_cart',
				ecommerce: {
					currency: cfg.currency || 'USD',
					items: []
				}
			});
		});
	}

	document.body.addEventListener('wc-blocks_added_to_cart', function (event) {
		var detail = event.detail || {};
		var product = detail.product || detail;
		push({
			event: 'add_to_cart',
			ecommerce: {
				currency: cfg.currency || 'USD',
				items: [{
					item_id: String(product.id || product.sku || ''),
					item_name: String(product.name || '').slice(0, 120),
					quantity: parseInt(product.quantity || 1, 10) || 1
				}]
			}
		});
	});

	document.body.addEventListener('wc-blocks_removed_from_cart', function (event) {
		var detail = event.detail || {};
		var product = detail.product || detail;
		push({
			event: 'remove_from_cart',
			ecommerce: {
				currency: cfg.currency || 'USD',
				items: [{
					item_id: String(product.id || product.sku || ''),
					item_name: String(product.name || '').slice(0, 120),
					quantity: parseInt(product.quantity || 1, 10) || 1
				}]
			}
		});
	});
})();
