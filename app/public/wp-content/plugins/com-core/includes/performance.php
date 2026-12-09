<?php
/**
 * Front-end performance (Step 8): every page loads only the CSS and JS it uses.
 * WooCommerce assets stay on store pages, block-editor CSS stays on block content,
 * and the hero image of an Elementor page loads first.
 */

namespace ComCore;

defined( 'ABSPATH' ) || exit;

function is_store_page(): bool {
	return function_exists( 'is_woocommerce' ) && ( is_woocommerce() || is_cart() || is_checkout() || is_account_page() );
}

/** Whether this page renders block-editor content (cart, checkout, blog posts) rather than Elementor or our templates. */
function uses_blocks(): bool {
	if ( is_store_page() ) {
		return true;
	}
	if ( is_singular( 'com_course' ) || is_post_type_archive( 'com_course' ) || is_tax( 'com_level' ) ) {
		return false;
	}
	$document = is_singular() && class_exists( '\Elementor\Plugin' ) ? \Elementor\Plugin::$instance->documents->get( get_queried_object_id() ) : null;
	return ! ( $document && $document->is_built_with_elementor() );
}

add_filter( 'woocommerce_enqueue_styles', fn( array $styles ): array => is_store_page() ? $styles : [] );

add_action( 'wp_enqueue_scripts', function () {
	if ( ! is_store_page() ) {
		// "Buy now" is a plain link, so the AJAX add-to-cart scripts aren't needed outside the store.
		array_map( 'wp_dequeue_script', [ 'wc-add-to-cart', 'woocommerce', 'wc-js-cookie', 'js-cookie', 'wc-jquery-blockui', 'jquery-blockui' ] );
		wp_dequeue_style( 'woocommerce-inline' );

		// Nothing in <head> needs jQuery any more, so it no longer blocks rendering.
		wp_script_add_data( 'jquery', 'group', 1 );
		wp_script_add_data( 'jquery-core', 'group', 1 );
	}
	if ( ! uses_blocks() ) {
		array_map( 'wp_dequeue_style', [ 'wp-block-library', 'wp-block-library-theme', 'classic-theme-styles', 'global-styles', 'wc-blocks-style' ] );
	}
}, 100 );

// No emoji polyfill: every browser we support draws emoji itself. Since WP 6.4, unhooking the old
// print_emoji_styles is the documented way to switch the emoji styles off.
remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'wp_print_styles', 'print_emoji_styles' );

// jQuery Migrate only helps code written for jQuery 1.x; nothing on the front end needs it.
add_action( 'wp_default_scripts', function ( \WP_Scripts $scripts ) {
	if ( is_admin() || isset( $_GET['elementor-preview'] ) || empty( $scripts->registered['jquery'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return;
	}
	$scripts->registered['jquery']->deps = array_diff( $scripts->registered['jquery']->deps, [ 'jquery-migrate' ] );
} );

// The first image widget on an Elementor page is the hero: load it first, never lazily.
add_filter( 'elementor/widget/render_content', function ( string $html, $widget ): string {
	static $done = false;
	if ( $done || 'image' !== $widget->get_name() || is_admin() ) {
		return $html;
	}
	$done = true;
	return preg_replace( '/<img\b/', '<img fetchpriority="high"', str_replace( ' loading="lazy"', '', $html ), 1 );
}, 10, 2 );
