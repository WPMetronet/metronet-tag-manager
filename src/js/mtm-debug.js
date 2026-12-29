(function () {
	'use strict';

	window.dataLayer = window.dataLayer || [];
	var originalPush = window.dataLayer.push.bind(window.dataLayer);
	var rows = [];

	function render() {
		var body = document.getElementById('mtm-debug-body');
		if (!body) {
			return;
		}
		body.innerHTML = '';
		rows.slice().reverse().forEach(function (row) {
			var item = document.createElement('pre');
			item.textContent = row;
			body.appendChild(item);
		});
	}

	function record(args) {
		try {
			rows.push(JSON.stringify(args.length === 1 ? args[0] : Array.prototype.slice.call(args), null, 2));
		} catch (e) {
			rows.push(String(args[0]));
		}
		if (rows.length > 100) {
			rows.shift();
		}
		render();
	}

	window.dataLayer.forEach(function (entry) {
		record([entry]);
	});

	window.dataLayer.push = function () {
		record(arguments);
		return originalPush.apply(window.dataLayer, arguments);
	};

	function mount() {
		if (document.getElementById('mtm-debug-panel')) {
			return;
		}
		var panel = document.createElement('div');
		panel.id = 'mtm-debug-panel';
		panel.innerHTML = '<div class="mtm-debug-head"><strong>MetroNet dataLayer</strong><button type="button" id="mtm-debug-toggle">Hide</button></div><div id="mtm-debug-body"></div>';
		document.body.appendChild(panel);
		document.getElementById('mtm-debug-toggle').addEventListener('click', function () {
			panel.classList.toggle('is-collapsed');
			this.textContent = panel.classList.contains('is-collapsed') ? 'Show' : 'Hide';
		});
		render();
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', mount);
	} else {
		mount();
	}
})();
