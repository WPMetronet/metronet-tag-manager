# AGENTS.md

Notes for AI coding agents and people working on Metronet Tag Manager.

## What this is

Metronet Tag Manager is a WordPress plugin that prints the Google Tag Manager snippets and a dataLayer object on the front end. Site owners can enter a Container ID or paste GTM snippets, then define dataLayer variables globally or per post.

* Current version: 2.0.0
* WordPress.org slug: metronet-tag-manager
* Main file: `src/metronet-tag-manager.php`
* Version constant: `METRONET_TAG_MANAGER_VERISON` (the spelling in the constant name is intentional and must stay the same)

## Layout

| Path | Purpose |
| --- | --- |
| `src/metronet-tag-manager.php` | Main plugin class `Metronet_Tag_Manager`: settings save, meta box, front-end output, placeholders, import and export |
| `src/includes/` | 2.0 modules: container, consent and CMP bridges, events, WooCommerce, GTM JSON, health, debug, AI, abilities, admin tabs |
| `src/gutenberg/class-gutenberg.php` | Block editor support: `mtm/link` format, `metronettagmanager/datalayer-push` block, REST routes under `metronet-tag-manager/v1` |
| `src/tinyMCE/` | Classic editor button and its popup |
| `src/js/mtm-settings.js` | Add and remove rows on the settings screen and meta box |
| `src/js/mtm-events.js`, `src/js/mtm-woocommerce.js`, `src/js/mtm-consent.js`, `src/js/mtm-debug.js`, `src/js/mtm-admin.js` | Front-end and settings scripts shipped as source |
| `src/uninstall.php` | Removes plugin options, the AI key, `_gtm_vars` and `_mtm_disable_gtm` post meta, leftover `gtm_body_notice` user meta, and the old notice transient |
| `resources/js/main.js`, `resources/css/gutenberg.scss` | Block editor source |
| `src/js/gutenberg/main.js`, `src/css/gutenberg.css` | Built block editor assets |
| `src/readme.txt` | WordPress.org readme |
| `tests/` | PHPUnit tests for helpers, container JSON, purchase dedupe, secret stripping, and CMP sanitization |
| `versions/` | Copies of older releases, kept for reference |

## Data

* Option `metronet_tag_manager` (site option on network-activated Multisite) holds settings, including the GTM snippets in `code` and `code_head`. New 2.0 keys are merged with defaults so 1.6.x options keep working.
* Consent Mode CMP keys include `consent_cmp`, `consent_update_mode`, `consent_cmp_ignore`, OneTrust category IDs, and custom event or `data-*` attribute names.
* Option `metronet_tag_manager_ai_key` stores the optional AI API key. It is not part of the exported settings array.
* Post meta `_gtm_vars` holds per-post dataLayer variables as an array of `name` and `value` pairs.
* Post meta `_mtm_disable_gtm` turns GTM off on one post or page.
* Order meta `_mtm_purchase_tracked` stops a WooCommerce purchase event from firing twice.
* User meta `gtm_body_notice` and transient `metronet_tag_manager_admin_notice` are leftovers from the removed remote dashboard message. Uninstall deletes them.

## Build

```bash
nvm use
yarn install
npm run production
```

The build uses Laravel Mix. After building, check that `src/js/gutenberg/main.js` changed and that it contains every block registered in PHP, including `metronettagmanager/datalayer-push`.

Laravel Mix 6 needs webpack 5.87.0. Webpack 5.106 and later removed `webpack/lib/SizeFormatHelpers`, which Mix still requires. `package.json` pins webpack 5.87.0 and sets a Yarn resolution so nested copies match. `mix.version()` is disabled because Mix stores manifest keys with a leading slash while `publicPath` is empty, so versioning looks for files at the filesystem root. The plugin enqueues `js/gutenberg/main.js` and `css/gutenberg.css` and cache-busts with `filemtime()`.

Commit the built files. WordPress.org ships `src/`. The 2.0 front-end scripts in `src/js/` are committed as source and do not go through Mix.

## Checks before a pull request

* `php -l` on every changed PHP file, using PHP 7.4 and PHP 8.3.
* PHPCS with the WordPress standard (`WordPress`) on the files you touch.
* `phpunit -c phpunit.xml.dist`
* WordPress Plugin Check on a local install.
* Load the settings tabs, a post edit screen, the block editor, the home page, a single post, an archive, and a search page with `WP_DEBUG` on, and confirm there are no new notices.
* Call `/wp-json/metronet-tag-manager/v1/post-variables/<id>` as an editor and as a logged-out user.
* Create a post whose title contains `</script>` and confirm the front-end dataLayer script does not break out.

## Coding standards

* Follow the WordPress coding standards and keep the existing class and hook style unless a change needs otherwise.
* Prefix new functions, options, handles, and REST routes with `metronet_tag_manager`, `mtm_`, or `metronet-tag-manager`.
* Keep user-facing strings translatable with the `metronet-tag-manager` text domain.
* Keep support for PHP 7.4 and WordPress 5.0, matching `readme.txt`. Guard newer APIs such as `wp_register_ability()` and `wp_ai_client_prompt()` with `function_exists()`.
* Do not use `seems_utf8()`. Call `wp_is_valid_utf8()` when it exists, and keep a `seems_utf8()` fallback for older WordPress.

## Security rules

* Check a capability and a nonce on every settings save, AJAX handler, and REST route. Use `manage_options`, or `manage_network` when the plugin is network activated. For per-post data, use `edit_post` on that post ID.
* Unslash and sanitize every input. Use `wp_unslash()` and a sanitize function that fits the field.
* Escape every output. Values printed inside a `<script>` block must be encoded with `wp_json_encode()` using `JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT`, including values that come back from `gtm_*` filters.
* The GTM snippet fields allow `script`, `noscript`, `iframe`, and `style` through `wp_kses()`. Run imported settings through the same sanitizing as the settings form.
* Never export or return the AI API key in settings export, REST, or MCP abilities.
* Guard every PHP file against direct access with `defined( 'ABSPATH' ) || exit;`. Unit-testable helper files may also allow `MTM_UNIT_TEST`.
* Use `$wpdb->prepare()` for any SQL.
* Do not add remote calls to the front end. Do not restore the removed remote dashboard message.
* Do not commit secrets, SVN credentials, or tokens.
* Do not add Google OAuth or a central Google app. GA4 reports inside WordPress are out of scope for 2.0.0.

## Release steps

These steps need the maintainer's approval before anything is tagged or published.

1. Update the version in the plugin header, the `METRONET_TAG_MANAGER_VERISON` constant, and `Stable tag` in `src/readme.txt`.
2. Add the changelog entry and upgrade notice in `src/readme.txt`, and update "Tested up to" if needed.
3. Run `npm run production` and commit the built assets.
4. Open a pull request and wait for review.
5. After merge, push a tag that matches the version. The deploy workflow sends `src/` to WordPress.org SVN.
6. Check the WordPress.org plugin page and update a test site to confirm the new version installs.

The GitHub Actions workflow `.github/workflows/deploy.yml` runs on any tag push (`tags: "*"`). It uses `10up/action-wordpress-plugin-deploy@stable` with `BUILD_DIR: src` and `SLUG: metronet-tag-manager`. The secrets it reads are named `SVN_USERNAME` and `SVN_PASSWORD`. Do not create a tag, run the workflow, or read secret values unless the maintainer asks.

## Do not

* Do not edit files in `versions/`.
* Do not change the option name or meta key without a migration path.
* Do not push tags or deploy without the maintainer's approval.
