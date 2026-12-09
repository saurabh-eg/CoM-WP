<?php
/**
 * Step 8: speed settings. The code side is in com-core/includes/performance.php and the theme.
 *   wp eval-file setup/step8-performance.php --user=1
 */

// The theme self-hosts Mukta and Outfit, so Elementor must not load them (all 18 weights) from Google.
update_option( 'elementor_google_font', '0' );

// Order attribution adds two tracking scripts to every page; this site doesn't run ad campaigns.
update_option( 'woocommerce_feature_order_attribution_enabled', 'no' );

// Page cache (WP Super Cache, `wp plugin install wp-super-cache --activate`): anonymous visitors get a
// stored HTML file and PHP never builds the page. Cached pages expire after an hour, well inside the
// 12-24 h life of the enquiry form's nonce, so a cached form never carries an expired nonce.
foreach ( [
	'super_cache_enabled'         => true,   // "Simple" mode: served by PHP, no .htaccess rules needed
	'wp_cache_mod_rewrite'        => 0,
	'wp_cache_not_logged_in'      => 2,      // logged-in users (admins, Sir) always see fresh pages
	'wpsc_rejected_cookies'       => [ 'woocommerce_items_in_cart' ], // someone with a cart: no cache
	'wp_cache_no_cache_for_get'   => 1,      // ?add-to-cart=, ?level=, ?enquiry= are never cached
	'cache_max_time'              => 3600,
	'wp_cache_clear_on_post_edit' => 1,      // a course edit changes cards on Home and /courses/ too
	// Permalinks end in "/". The settings screen normally detects this; set from the CLI it stays 0 and
	// only the home page is ever served from cache.
	'wp_cache_slash_check'        => str_ends_with( get_option( 'permalink_structure' ), '/' ) ? 1 : 0,
] as $name => $value ) {
	wp_cache_setting( $name, $value );
}
wp_cache_enable();
wp_cache_clear_cache();

// Compression and long browser caching for static files. Safe because WordPress versions every
// CSS/JS URL (?ver=), so a changed file gets a new URL. Inside <IfModule>: LocalWP's Apache lacks these
// modules, production Apache/LiteSpeed has them.
require_once ABSPATH . 'wp-admin/includes/misc.php';
insert_with_markers( ABSPATH . '.htaccess', 'Concept of Mathematics: speed', [
	'<IfModule mod_deflate.c>',
	'	AddOutputFilterByType DEFLATE text/html text/css text/javascript application/javascript application/json image/svg+xml',
	'</IfModule>',
	'<IfModule mod_expires.c>',
	'	ExpiresActive On',
	'	ExpiresByType text/css "access plus 1 year"',
	'	ExpiresByType text/javascript "access plus 1 year"',
	'	ExpiresByType application/javascript "access plus 1 year"',
	'	ExpiresByType font/woff2 "access plus 1 year"',
	'	ExpiresByType image/webp "access plus 1 year"',
	'	ExpiresByType image/png "access plus 1 year"',
	'	ExpiresByType image/jpeg "access plus 1 year"',
	'	ExpiresByType image/svg+xml "access plus 1 year"',
	'</IfModule>',
] );

\Elementor\Plugin::$instance->files_manager->clear_cache();
WP_CLI::success( 'Speed settings saved.' );
