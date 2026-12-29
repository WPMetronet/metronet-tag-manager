# Metronet Tag Manager for WordPress

Integrate Google Tag Manager into your website. Use dataLayer variables on a per-post and per-page basis.

Developed and maintained by [WP Metronet](https://wpmetronet.com/) and [Ruskin Consulting](https://ruskinconsulting.com/).

See `readme.txt` for installation, FAQ, and the changelog.

## Filtering variables

If you place a variable value inside percentage signs, such as `%replace_test%`, you can change it with a filter named `gtm_` plus the text between the signs.

```php
add_filter( 'gtm_replace_test', 'gtm_replace_test', 10, 3 );
function gtm_replace_test( $total_match, $match, $post_id ) {
	return 'replaced with content';
}
```
