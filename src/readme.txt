=== Metronet Tag Manager ===
Contributors: leonhitchens, ruskinconsulting
Tags: google tag manager, gtm, datalayer, analytics, consent mode
Requires at least: 5.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 2.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Add Google Tag Manager to WordPress, send dataLayer events, and check tracking from the admin.

== Description ==

Metronet Tag Manager adds your Google Tag Manager (GTM) container to a WordPress site and lets you send dataLayer variables to it without editing theme files for each page.

This plugin lets you:

* Enter a GTM Container ID, or keep pasting custom head and body snippets.
* Load GTM from your own server-side tagging domain.
* Add as many dataLayer variables as you need, for the whole site or for one post or page.
* Start with built-in placeholders: %post_title%, %author_name%, %wordcount%, %logged_in%, %page_id%, %post_date%, %post_type%, %category%, %tags%, %post_id%, %permalink%, and %language%.
* Set separate dataLayer variables for archives, the home page, and other views that are not posts or pages.
* Add a dataLayer event to a link with the GTM button in the classic editor, and set a custom ID or class on that link.
* Turn on automatic events for Contact Form 7, WPForms, Gravity Forms, outbound links, file downloads, phone links, and email links. Form field values are not sent.
* Send WooCommerce GA4 ecommerce events for classic and block cart and checkout pages.
* Download a GTM container JSON file that matches the events you enabled.
* Set Google Consent Mode v2 defaults, wait_for_update, and optional region defaults.
* Tie Consent Mode to a consent platform such as OneTrust, Cookiebot, CookieYes, Complianz, WP Consent API, or a custom CMP.
* Skip GTM for logged-in users, selected roles, mobile devices, staging sites, or a single post.
* Export and import plugin settings as a JSON file. API keys are not included.
* Run a local tracking health check in settings and in WordPress Site Health.
* Use an optional AI assistant with your own OpenAI, Anthropic, or Gemini API key.
* Let MCP clients read tracking setup through the WordPress Abilities API. Secrets and personal data are not returned.
* Manage tags across a WordPress Multisite network from the network admin.

Metronet Tag Manager is owned by [Ruskin Consulting](https://ruskinconsulting.com) and updated and maintained by [Leon Hitchens](https://leonhitchens.com). The MetroNet website is [https://wpmetronet.com](https://wpmetronet.com).

= Block editor =

The plugin adds a link format to the block editor so you can attach a dataLayer event, ID, or class to a link. The DataLayer Push Button block appears in the inserter.

= Theme note =

Google asks for the GTM noscript snippet right after the opening body tag. The plugin prints it there on themes that call `wp_body_open()`, which themes made for WordPress 5.2 and later should do. If your theme does not, add `<?php wp_body_open(); ?>` right after the `<body>` tag.

= Filtering variables =

If you put a value inside percentage signs, such as %replace_test%, you can change it with a filter named gtm_ plus the text between the signs:

`
add_filter( 'gtm_replace_test', 'my_gtm_replace_test', 10, 3 );
function my_gtm_replace_test( $total_match, $match, $post_id ) {
	return 'replaced with content';
}
`

See the [filtering section on GitHub](https://github.com/WPMetronet/metronet-tag-manager#filtering-variables) for more examples.

== Installation ==

1. Install the plugin from Plugins, Add New, or upload the metronet-tag-manager folder to /wp-content/plugins/.
2. Activate the plugin.
3. Go to Settings, Metronet Tag Manager (Network Admin, Settings on Multisite).
4. Enter your Container ID or paste your GTM head snippet and body snippet, then save.
5. If your theme does not call `wp_body_open()`, add it right after the `<body>` tag.

== Frequently Asked Questions ==

= What is Google Tag Manager? =

See the [Google Tag Manager help pages](https://support.google.com/tagmanager/).

= What are dataLayer variables? =

The dataLayer is a list of values that Google Tag Manager reads. You can use those values in GTM triggers and variables. See the [dataLayer developer guide](https://developers.google.com/tag-platform/tag-manager/datalayer).

= Can I use dynamic values? =

Yes. Use a placeholder such as %post_title%, or add your own with a filter. See "Filtering variables" above.

= Does the plugin support Consent Mode? =

Yes. Turn on Consent Mode v2 in the settings and choose the default state for each consent type. The defaults print before the GTM snippet. On the Consent Mode tab you can pick a consent platform, choose whether MetroNet sends updates or the CMP does, and add a CMP ignore attribute to the GTM loader. A consent banner still needs to send the visitor choice. These settings do not by themselves make a site legally compliant.

= Does the plugin work on Multisite? =

Yes. When the plugin is network activated, its settings are managed from the network admin.

= Does the plugin connect to Google Analytics with OAuth? =

No. Version 2.0 does not add Google sign-in or GA4 reports inside WordPress. You can still send events to GTM and download a container file to import in Google Tag Manager.

== External Services ==

This plugin can connect to third-party services only when an administrator turns those features on.

= OpenAI =

When the AI assistant is enabled, the provider is set to OpenAI, and the administrator allows sharing the site scan, the plugin sends the scan and the administrator's tracking request to the OpenAI API. The scan includes plugin file names, detected form and store plugins, post and page counts, the theme name, and the site host. It does not include form field values or visitor data. The administrator's OpenAI API key is sent with the request.

This happens only after the administrator saves an API key and asks for event suggestions.

* Service: https://openai.com/
* Terms: https://openai.com/policies/terms-of-use/
* Privacy: https://openai.com/policies/privacy-policy/

= Anthropic =

When the AI assistant is enabled, the provider is set to Anthropic, and the administrator allows sharing the site scan, the plugin sends the same scan and request to the Anthropic API, with the administrator's API key.

* Service: https://www.anthropic.com/
* Terms: https://www.anthropic.com/legal/commercial-terms
* Privacy: https://www.anthropic.com/legal/privacy

= Google Gemini =

When the AI assistant is enabled, the provider is set to Google Gemini, and the administrator allows sharing the site scan, the plugin sends the same scan and request to the Gemini API, with the administrator's API key.

* Service: https://ai.google.dev/
* Terms: https://ai.google.dev/gemini-api/terms
* Privacy: https://policies.google.com/privacy

= WordPress AI Client =

If the administrator selects the WordPress AI Client, the plugin uses the provider already configured in WordPress. That provider's terms apply.

The plugin does not send data to these AI services unless the assistant is enabled and the administrator runs a suggestion.

== Screenshots ==

1. General settings tab with Container ID, server-side GTM domain, exclusions, and the course callout.
2. Events and DataLayer tab with automatic form and click tracking, GTM container export, and global dataLayer variables.
3. Consent Mode tab with Consent Mode v2 defaults, region settings, and CMP tie-ins including OneTrust, Cookiebot, CookieYes, and Complianz.
4. Optional AI Assistant tab with site scan and plain-English event suggestions using your own API key.
5. Health Check tab showing container status, enabled modules, and tracking diagnostics.
6. Admin-only frontend dataLayer debug panel showing live pushes on the page.

== Changelog ==

= 2.0.0 =
* Released 2026-12-29
* Added an optional Container ID field that prints the standard GTM snippets when custom snippets are empty.
* Added an optional server-side GTM domain field with HTTPS hostname checks.
* Added filterable CSP nonce support for inline scripts.
* Added role exclusions, staging and local skip, a per-post GTM off switch, and an optional gtm.blocklist setting.
* Added Consent Mode wait_for_update, region defaults, and a WP Consent API update bridge that stays off when Complianz or CookieYes already send Consent Mode updates.
* Added Consent Mode CMP tie-in settings for OneTrust, Cookiebot, CookieYes, Complianz, WP Consent API, and custom platforms, plus a mode that leaves updates to the CMP and an option to add the CMP ignore attribute to the GTM loader.
* Removed wording that promised legal compliance from Consent Mode settings.
* Added opt-in form and click events for Contact Form 7, WPForms, Gravity Forms, outbound links, downloads, phone links, and email links.
* Added WooCommerce GA4 ecommerce events for classic and block carts, with purchase deduplication on the order.
* Added a downloadable GTM container JSON file for enabled events.
* Added a Health Check tab, WordPress Site Health tests, and an admin-only dataLayer debug panel.
* Added an optional AI assistant that uses the site owner's API key to scan the site and suggest events.
* Added read-only WordPress Abilities for tracking setup, enabled events, and the health check.
* Rebuilt the settings screen as tabs: General, Events and DataLayer, WooCommerce, Consent Mode, AI Assistant, Health Check, and Import/Export.
* Kept the GA4 and Tag Manager Crash Course with AI card on the plugin settings page.

= 1.6.1 =
* Released 2026-12-29
* Tested up to WordPress 7.2. Requires PHP 7.4.
* Encoded dataLayer values, including placeholder results such as %post_title%, with JSON hex flags so a title cannot break out of the script tag.
* Fixed the per-post variables REST route, which returned HTTP 500 on PHP 8 because validate_callback was set to is_numeric.
* Loaded the block editor script from js/gutenberg/main.js and rebuilt that file so the DataLayer Push Button block appears in the editor.
* Sanitized imported settings with the same rules as the settings form, including GTM snippet kses and granted or denied consent values.
* Required an uploaded JSON file, checked is_uploaded_file, and limited import size to 1 MB.
* Required the network capability for settings export and import on Multisite.
* Kept the GTM noscript snippet after WordPress 7 kses started stripping noscript tags.
* Raised Requires at least to WordPress 5.0 because the plugin uses the block editor and REST API.
* Fixed a PHP warning on search and archive pages when no post object is set.
* Removed the remote dashboard message. The plugin no longer fetches or displays notices from message.wpmetronet.com. get_message() remains as a deprecated no-op.
* Added a course callout on the plugin settings page for the GA4 and Tag Manager Crash Course with AI.
* Added a capability and nonce check to the TinyMCE popup AJAX handler.
* Replaced deprecated seems_utf8() with wp_is_valid_utf8() when that function exists.
* Added direct-access guards, moved the import form out of the settings form, and removed leftover gtm_body_notice user meta and the old notice transient on uninstall.

= 1.6.0 =
* Released 2026-04-24
* Tested up to WordPress 7.0.
* Fixed plugin URI pointing to wrong plugin slug (was metronet-profile-picture, now metronet-tag-manager), resolving false-positive security scanner alerts.
* Added GTM tag output on the WordPress login page, with a new "Enable on login page" toggle in settings.
* Fixed %category% and similar placeholders being incorrectly stripped during sanitization; reworked sanitize_value() to preserve any %placeholder% token regardless of surrounding text.
* Wired up Gutenberg REST API route for reading and saving per-post dataLayer variables (previously register_routes() was empty dead code).
* WPCS 3.0 compliance: renamed getMessage() to get_message(), replaced curl with wp_remote_get(), added $wpdb->prepare() in uninstall.php.
* Added five new built-in dataLayer variable placeholders: %category% (primary category slug), %tags% (comma-separated tag slugs), %post_id% (numeric post ID), %permalink% (canonical URL), %language% (site locale via get_locale()).
* Added Google Consent Mode v2 support: configurable default consent states (analytics_storage, ad_storage, ad_user_data, ad_personalization, functionality_storage, personalization_storage, security_storage) output as a gtag() call before the GTM snippet.
* Added Settings Import/Export: export all plugin settings as a JSON file and re-import them on another site via the admin UI.
* Added Conditional Tag Loading: new checkboxes to exclude GTM from logged-in users and/or mobile devices (uses wp_is_mobile()).
* Added standalone Gutenberg block metronettagmanager/datalayer-push: insert a button anywhere in the block editor; configure the event name, key, and value in the block inspector; renders a frontend button that fires dataLayer.push() on click.

= 1.5.5 =
* Released 2023-06-24
* Adding ability to update header message remotely.

= 1.0 =
* Initial release.

== Upgrade Notice ==

= 2.0.0 =
Adds Container ID setup, automatic events, WooCommerce ecommerce events, a downloadable GTM container, health checks, and an optional AI assistant. Existing snippets and dataLayer variables keep working.

= 1.6.1 =
Security and bug-fix release. Fixes dataLayer script escaping, the PHP 8 REST error, and block editor loading. Recommended for all users.
