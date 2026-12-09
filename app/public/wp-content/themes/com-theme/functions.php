<?php
/**
 * Concept of Mathematics: child theme of Hello Elementor.
 * This file runs BEFORE the parent's functions.php, and both run.
 */
defined( 'ABSPATH' ) || exit;

require_once get_stylesheet_directory() . '/inc/brand.php';
require_once get_stylesheet_directory() . '/inc/contact.php';

/**
 * Load our fonts and stylesheet after the parent's styles, so ours win.
 * Priority 20 runs after the parent's own enqueue (priority 10), so we can check
 * which parent styles are actually loaded and depend only on those.
 */
add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style(
		'com-fonts',
		'https://fonts.googleapis.com/css2?family=Mukta:wght@400;500;600;700&family=Outfit:wght@700;800&display=swap',
		[],
		null
	);

	$parent = array_filter( [ 'hello-elementor', 'hello-elementor-theme-style', 'hello-elementor-header-footer' ], 'wp_style_is' );

	wp_enqueue_style( 'com-theme', get_stylesheet_uri(), [ ...$parent, 'com-fonts' ], wp_get_theme()->get( 'Version' ) );
}, 20 );

/** On a single course, highlight "Courses" in the menu (WordPress only marks it on the list page itself). */
add_filter( 'nav_menu_css_class', function ( array $classes, WP_Post $item ): array {
	if ( is_singular( 'com_course' ) && 'post_type_archive' === $item->type && 'com_course' === $item->object ) {
		$classes[] = 'current-menu-ancestor';
	}
	return $classes;
}, 10, 2 );
