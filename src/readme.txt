=== Metronet Tag Manager ===
Contributors: leonhitchens, ruskinconsulting
Tags: google tag manager, gtm, datalayer, analytics, consent mode
Requires at least: 5.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.6.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Add Google Tag Manager to WordPress and set dataLayer variables for each post, page, or archive.

== Description ==

Metronet Tag Manager adds your Google Tag Manager (GTM) container to a WordPress site and lets you send dataLayer variables to it without editing theme files for each page.

This plugin lets you:

* Paste the GTM head and body snippets once, in Settings.
* Add as many dataLayer variables as you need, for the whole site or for one post or page.
* Start with built-in placeholders: %post_title%, %author_name%, %wordcount%, %logged_in%, %page_id%, %post_date%, %post_type%, %category%, %tags%, %post_id%, %permalink%, and %language%.
* Set separate dataLayer variables for archives, the home page, and other views that are not posts or pages.
* Add a dataLayer event to a link with the GTM button in the classic editor, and set a custom ID or class on that link.
* Set Google Consent Mode v2 defaults before the GTM snippet loads.
* Export and import plugin settings as a JSON file.
* Skip GTM for logged-in users or for mobile devices.
* Load GTM on the WordPress login page.
* Manage tags across a WordPress Multisite network from the network admin.

Metronet Tag Manager is owned by [Ruskin Consulting](https://ruskinconsulting.com) and updated and maintained by [Leon Hitchens](https://leonhitchens.com). The MetroNet website is [https://wpmetronet.com](https://wpmetronet.com).

= Block editor =

The plugin adds a link format to the block editor so you can attach a dataLayer event, ID, or class to a link. Version 1.6.1 loads the rebuilt editor script, so the DataLayer Push Button block appears in the inserter.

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
4. Paste your GTM head snippet and body snippet, then save.
5. If your theme does not call `wp_body_open()`, add it right after the `<body>` tag.

== Frequently Asked Questions ==

= What is Google Tag Manager? =

See the [Google Tag Manager help pages](https://support.google.com/tagmanager/).

= What are dataLayer variables? =

The dataLayer is a list of values that Google Tag Manager reads. You can use those values in GTM triggers and variables. See the [dataLayer developer guide](https://developers.google.com/tag-platform/tag-manager/datalayer).

= Can I use dynamic values? =

Yes. Use a placeholder such as %post_title%, or add your own with a filter. See "Filtering variables" above.

= Does the plugin support Consent Mode? =

Yes. Turn on Consent Mode v2 in the settings and choose the default state for each consent type. The defaults print before the GTM snippet. A consent banner or CMP still needs to send the consent update when a visitor makes a choice.

= Does the plugin work on Multisite? =

Yes. When the plugin is network activated, its settings are managed from the network admin.

== Screenshots ==

1. Google Tag Manager account dashboard
2. Google Tag Manager workspace
3. Recommended Google Tag Manager snippet
4. Google Tag Manager snippet inside the plugin

== Changelog ==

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

= 1.5.4 =
* Released 2019-07-16
* Adding GTM dataLayer on search pages.

= 1.5.3 =
* Released 2019-07-16
* Added Beaver Builder compatibility.

= 1.5.2 =
* Released 2019-05-24
* Updating documentation.
* Adding option to hide GTM data layer settings on posts/pages.

= 1.5.1 =
* Released 2019-05-21
* Added support for WordPress 5.2's wp_body_open tag.

= 1.5.0 =
* Released 2018-11-24
* Added Gutenberg inline option for setting a dataLayer variable

= 1.3.0 =
* Released 2018-07-25
* Fixed a bug when saving and outputting Google Tag Manager snippets where an ampersand HTML entity was added to the output.

= 1.2.9 =
* Released 2018-04-24
* Fixed serious security issue. Please Update.

= 1.2.7 =
* Released 2017-11-15
* Fixing issues in the admin where HTML elements were escaped accidentally.

= 1.2.3 =
* Updated 2017-08-10
* Adding style element support

= 1.2.1 =
* Updated 2017-05-02
* Code cleanup and remediation by 10up

= 1.2.0 =
* Updated 2016-11-08
* Able to adhere to the new tag recommendations of inserting tag markup in the header and also after the body tag

= 1.1.0 =
* Updated 2016-04-08
* Improved sanitization for custom values
* Added support for CloudFlare arguments in GTM code
* Prevent non-filtered custom value from being outputted in the dataLayer

= 1.0 =
* Initial release.

== Upgrade Notice ==

= 1.6.1 =
Security and bug-fix release. Fixes dataLayer script escaping, the PHP 8 REST error, and block editor loading. Recommended for all users.
