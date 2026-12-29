# Metronet Tag Manager

Metronet Tag Manager is a WordPress plugin that adds Google Tag Manager (GTM) to a site and lets you send dataLayer variables to GTM for each post, page, or archive.

* WordPress.org: https://wordpress.org/plugins/metronet-tag-manager/
* MetroNet website: [https://wpmetronet.com](https://wpmetronet.com)
* Owner: [Ruskin Consulting](https://ruskinconsulting.com)
* Maintainer: [Leon Hitchens](https://leonhitchens.com)
* Source: https://github.com/WPMetronet/metronet-tag-manager
* Current release: 2.0.0

Metronet Tag Manager is owned by Ruskin Consulting and updated and maintained by Leon Hitchens.

## Features

* Enter a GTM Container ID, or keep pasting custom head and body snippets.
* Load GTM from your own server-side tagging domain.
* Set global dataLayer variables for posts, pages, and custom post types, and override them on a single post.
* Set separate dataLayer variables for archives, the home page, and other views.
* Use built-in placeholders: %post_title%, %author_name%, %wordcount%, %logged_in%, %page_id%, %post_date%, %post_type%, %category%, %tags%, %post_id%, %permalink%, and %language%.
* Add your own placeholders with a filter (see "Filtering variables" below).
* Add a dataLayer event, ID, or class to a link from the classic editor or the block editor.
* Turn on automatic events for Contact Form 7, WPForms, Gravity Forms, outbound links, downloads, phone links, and email links. Form field values are not sent.
* Send WooCommerce GA4 ecommerce events when WooCommerce is active.
* Download a GTM container JSON file for the events you enabled.
* Set Google Consent Mode v2 defaults, wait_for_update, and optional region defaults.
* Tie Consent Mode to OneTrust, Cookiebot, CookieYes, Complianz, WP Consent API, or a custom CMP.
* Skip GTM for logged-in users, selected roles, mobile devices, staging sites, or a single post.
* Export and import settings as JSON. API keys are not included.
* Run a local health check from settings or WordPress Site Health.
* Use an optional AI assistant with your own OpenAI, Anthropic, or Gemini key.
* Let MCP clients read tracking setup through the WordPress Abilities API. Secrets are not returned.
* Manage settings for a Multisite network from the network admin.

## Installation

1. Install from Plugins, Add New in WordPress, or upload the plugin folder to `/wp-content/plugins/`.
2. Activate the plugin.
3. Open Settings, Metronet Tag Manager. On Multisite with network activation, use Network Admin, Settings.
4. Enter your Container ID or paste your GTM snippets and save.
5. If your theme does not call `wp_body_open()`, add `<?php wp_body_open(); ?>` right after the `<body>` tag so the noscript snippet prints in the right place.

## Filtering variables

If a variable value is wrapped in percentage signs, the plugin runs a filter named `gtm_` plus the text inside the signs.

```php
add_filter( 'gtm_replace_test', 'my_gtm_replace_test', 10, 3 );
function my_gtm_replace_test( $total_match, $match, $post_id ) {
    return 'replaced with content';
}
```

The filter gets three arguments: the full placeholder (for example `%replace_test%`), the name inside it (`replace_test`), and the queried object ID.

## Repository layout

* `src/` is the plugin as shipped to WordPress.org. The deploy workflow uploads this folder.
* `src/includes/` holds the 2.0 modules.
* `resources/` holds the block editor source (JS and SCSS). `npm run production` builds it into `src/js/gutenberg/` and `src/css/` with Laravel Mix.
* `tests/` holds PHPUnit tests that do not need a full WordPress install.
* `versions/` holds copies of older release folders (1.5.5 and 1.6).
* `.github/workflows/deploy.yml` deploys to WordPress.org when a tag is pushed.

## Development

```bash
nvm use            # Node version from .nvmrc
npm install
npm run production # builds the block editor assets
phpunit -c phpunit.xml.dist
```

The Mix build currently needs webpack 5.87.0. Later webpack 5 releases removed `webpack/lib/SizeFormatHelpers`, which Laravel Mix 6 still loads. `package.json` pins webpack and asks Yarn to resolve nested webpack copies to the same version.

See [AGENTS.md](AGENTS.md) for coding rules, security rules, and release steps.

## Security

Please do not open public issues for security problems. Report them privately to the maintainers through [wpmetronet.com](https://wpmetronet.com/contact-us/).

## License

GPLv2 or later. See `src/LICENSE`.
