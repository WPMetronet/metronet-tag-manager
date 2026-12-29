const mix = require('laravel-mix');

/*
 |--------------------------------------------------------------------------
 | Mix Asset Management
 |--------------------------------------------------------------------------
 |
 | Mix provides a clean, fluent API for defining some Webpack build steps
 | for your Laravel applications. By default, we are compiling the CSS
 | file for the application as well as bundling up all the JS files.
 |
 */

mix.js('resources/js/main.js', 'src/js/gutenberg')

mix.sass('resources/css/gutenberg.scss', 'src/css');

// mix.version() is skipped: Mix writes manifest keys with a leading slash while
// publicPath is empty, so versioning looks for files at the filesystem root.
// The plugin enqueues the built files by path and cache-busts with filemtime().
