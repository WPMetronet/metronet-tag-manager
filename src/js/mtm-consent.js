(function () {
	'use strict';

	var cfg = window.mtmConsent || {};
	var allowed = {
		analytics_storage: true,
		ad_storage: true,
		ad_user_data: true,
		ad_personalization: true,
		functionality_storage: true,
		personalization_storage: true,
		security_storage: true
	};

	function granted(flag) {
		return flag ? 'granted' : 'denied';
	}

	function normalizeState(state) {
		var out = { security_storage: 'granted' };
		if (!state || typeof state !== 'object') {
			return out;
		}
		Object.keys(allowed).forEach(function (key) {
			if (typeof state[key] === 'undefined') {
				return;
			}
			out[key] = (state[key] === 'granted' || state[key] === true || state[key] === 1 || state[key] === '1') ? 'granted' : 'denied';
		});
		return out;
	}

	function updateConsent(states) {
		window.dataLayer = window.dataLayer || [];
		window.gtag = window.gtag || function () { window.dataLayer.push(arguments); };
		window.gtag('consent', 'update', normalizeState(states));
	}

	window.mtmUpdateConsent = function (state) {
		updateConsent(state || {});
	};

	function mapWpConsent() {
		if (!cfg.sendUpdates) {
			return;
		}
		if (!window.wp_consent_type && typeof window.wp_has_consent !== 'function') {
			return;
		}
		var analytics = false;
		var marketing = false;
		var preferences = false;
		try {
			analytics = window.wp_has_consent ? window.wp_has_consent('statistics') || window.wp_has_consent('statistics-anonymous') : false;
			marketing = window.wp_has_consent ? window.wp_has_consent('marketing') : false;
			preferences = window.wp_has_consent ? window.wp_has_consent('preferences') : false;
		} catch (e) {
			return;
		}
		updateConsent({
			analytics_storage: granted(analytics),
			ad_storage: granted(marketing),
			ad_user_data: granted(marketing),
			ad_personalization: granted(marketing),
			functionality_storage: granted(preferences),
			personalization_storage: granted(preferences),
			security_storage: 'granted'
		});
	}

	function groupList() {
		var raw = window.OnetrustActiveGroups || '';
		return String(raw).split(',').map(function (item) { return item.trim(); }).filter(Boolean);
	}

	function mapOneTrust() {
		if (!cfg.sendUpdates) {
			return;
		}
		var groups = groupList();
		var ids = cfg.oneTrust || {};
		var analytics = groups.indexOf(ids.analytics || 'C0002') !== -1;
		var functional = groups.indexOf(ids.functional || 'C0003') !== -1;
		var ads = groups.indexOf(ids.ads || 'C0004') !== -1;
		updateConsent({
			analytics_storage: granted(analytics),
			functionality_storage: granted(functional),
			personalization_storage: granted(functional),
			ad_storage: granted(ads),
			ad_user_data: granted(ads),
			ad_personalization: granted(ads),
			security_storage: 'granted'
		});
	}

	function mapCookiebot() {
		if (!cfg.sendUpdates || !window.Cookiebot || !window.Cookiebot.consent) {
			return;
		}
		var consent = window.Cookiebot.consent;
		updateConsent({
			analytics_storage: granted(!!consent.statistics),
			functionality_storage: granted(!!consent.preferences),
			personalization_storage: granted(!!consent.preferences),
			ad_storage: granted(!!consent.marketing),
			ad_user_data: granted(!!consent.marketing),
			ad_personalization: granted(!!consent.marketing),
			security_storage: 'granted'
		});
	}

	function mapCookieYes(event) {
		if (!cfg.sendUpdates) {
			return;
		}
		var detail = (event && event.detail) || {};
		var accepted = detail.accepted || [];
		var has = function (name) {
			return accepted.indexOf(name) !== -1;
		};
		if (!accepted.length && typeof window.getCkyConsent === 'function') {
			try {
				var current = window.getCkyConsent();
				if (current && current.categories) {
					has = function (name) { return !!current.categories[name]; };
				}
			} catch (e) {}
		}
		updateConsent({
			analytics_storage: granted(has('analytics')),
			functionality_storage: granted(has('functional')),
			personalization_storage: granted(has('functional')),
			ad_storage: granted(has('advertisement')),
			ad_user_data: granted(has('advertisement')),
			ad_personalization: granted(has('advertisement')),
			security_storage: 'granted'
		});
	}

	function bindPlatform(platform) {
		if (platform === 'onetrust' || platform === 'auto') {
			window.addEventListener('OneTrustGroupsUpdated', mapOneTrust);
			if (window.OnetrustActiveGroups) {
				mapOneTrust();
			}
		}
		if (platform === 'cookiebot' || platform === 'auto') {
			window.addEventListener('CookiebotOnAccept', mapCookiebot);
			window.addEventListener('CookiebotOnDecline', mapCookiebot);
			if (window.Cookiebot && window.Cookiebot.consent) {
				mapCookiebot();
			}
		}
		if (platform === 'cookieyes' || platform === 'auto') {
			document.addEventListener('cookieyes_consent_update', mapCookieYes);
		}
		if (platform === 'complianz' || platform === 'wp_consent_api' || platform === 'auto') {
			document.addEventListener('wp_listen_for_consent_change', mapWpConsent);
			document.addEventListener('cmplz_status_change', mapWpConsent);
			if (cfg.wpConsentApi) {
				mapWpConsent();
			}
		}
		if (platform === 'custom' && cfg.customEvent) {
			document.addEventListener(cfg.customEvent, function (event) {
				if (!cfg.sendUpdates) {
					return;
				}
				var detail = event && event.detail ? event.detail : {};
				updateConsent(detail.consent || detail);
			});
			window.addEventListener(cfg.customEvent, function (event) {
				if (!cfg.sendUpdates) {
					return;
				}
				var detail = event && event.detail ? event.detail : {};
				updateConsent(detail.consent || detail);
			});
		}
	}

	bindPlatform(cfg.platform || 'auto');
})();
