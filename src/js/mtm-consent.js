(function () {
	'use strict';

	function updateConsent(states) {
		window.dataLayer = window.dataLayer || [];
		window.gtag = window.gtag || function () { window.dataLayer.push(arguments); };
		window.gtag('consent', 'update', states);
	}

	function mapWpConsent() {
		if (!window.wp_consent_type && typeof window.wp_has_consent !== 'function') {
			return;
		}
		var analytics = false;
		var marketing = false;
		try {
			analytics = window.wp_has_consent ? window.wp_has_consent('statistics') || window.wp_has_consent('statistics-anonymous') : false;
			marketing = window.wp_has_consent ? window.wp_has_consent('marketing') : false;
		} catch (e) {
			return;
		}
		updateConsent({
			analytics_storage: analytics ? 'granted' : 'denied',
			ad_storage: marketing ? 'granted' : 'denied',
			ad_user_data: marketing ? 'granted' : 'denied',
			ad_personalization: marketing ? 'granted' : 'denied'
		});
	}

	document.addEventListener('wp_listen_for_consent_change', mapWpConsent);
	document.addEventListener('cmplz_status_change', function () {
		// Complianz sends its own Consent Mode updates. This listener is unused
		// when the PHP bridge detects Complianz, and stays as a fallback.
	});
	window.addEventListener('CookiebotOnAccept', function () {});
	document.addEventListener('cookieyes_consent_update', function () {});

	if (window.mtmConsent && window.mtmConsent.wpConsentApi) {
		mapWpConsent();
	}
})();
