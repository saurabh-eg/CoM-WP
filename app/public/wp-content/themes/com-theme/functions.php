<?php
/**
 * Concept of Mathematics: child theme of Hello Elementor.
 * This file runs BEFORE the parent's functions.php, and both run.
 */
defined( 'ABSPATH' ) || exit;

require_once get_stylesheet_directory() . '/inc/brand.php';
require_once get_stylesheet_directory() . '/inc/contact.php';

/**
 * Load our stylesheet after the parent's styles, so ours win. Priority 20 runs after the parent's
 * own enqueue (priority 10), so we can depend only on the parent styles that are actually loaded.
 * Hello's header/footer CSS and menu script style a header we replaced, so they go.
 */
add_action( 'wp_enqueue_scripts', function () {
	wp_dequeue_style( 'hello-elementor-header-footer' );
	wp_dequeue_script( 'hello-theme-frontend' );

	$parent = array_filter( [ 'hello-elementor', 'hello-elementor-theme-style' ], 'wp_style_is' );
	wp_enqueue_style( 'com-theme', get_stylesheet_uri(), $parent, wp_get_theme()->get( 'Version' ) );
}, 20 );

/** Fonts are self-hosted: preload the body and heading weights so text doesn't wait for the CSS. */
add_filter( 'wp_preload_resources', function ( array $resources ): array {
	foreach ( [ 'mukta-400-latin', 'mukta-700-latin' ] as $font ) {
		$resources[] = [
			'href'        => get_stylesheet_directory_uri() . "/fonts/{$font}.woff2",
			'as'          => 'font',
			'type'        => 'font/woff2',
			'crossorigin' => 'anonymous',
		];
	}
	return $resources;
} );

/** On a single course, highlight "Courses" in the menu (WordPress only marks it on the list page itself). */
add_filter( 'nav_menu_css_class', function ( array $classes, WP_Post $item ): array {
	if ( is_singular( 'com_course' ) && 'post_type_archive' === $item->type && 'com_course' === $item->object ) {
		$classes[] = 'current-menu-ancestor';
	}
	return $classes;
}, 10, 2 );
