<?php
/**
 * Plugin Name:       Concept of Mathematics Core
 * Description:       Courses (custom post type), selling them with WooCommerce, and the enquiry form for the Concept of Mathematics website.
 * Version:           1.4.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Author:            Saurabh Kumar Mishra
 * Text Domain:       com-core
 */

namespace ComCore;

defined( 'ABSPATH' ) || exit;

const VERSION    = '1.4.0';
const DB_VERSION = '1';
const FILE       = __FILE__;

require __DIR__ . '/includes/courses.php';
require __DIR__ . '/includes/components.php';
require __DIR__ . '/includes/enquiries.php';
require __DIR__ . '/includes/performance.php';

if ( is_admin() ) {
	require __DIR__ . '/includes/admin-enquiries.php';
}

// WooCommerce and Rank Math load after this plugin (alphabetical order), so check once every plugin is loaded.
add_action( 'plugins_loaded', function () {
	if ( class_exists( 'WooCommerce' ) ) {
		require __DIR__ . '/includes/shop.php';
	}
	if ( class_exists( 'RankMath' ) ) {
		require __DIR__ . '/includes/seo.php';
	}
} );

// Elementor widgets (Step 5). These hooks only fire when Elementor is active, so nothing breaks without it.
add_action( 'elementor/elements/categories_registered', function ( $elements ) {
	$elements->add_category( 'concept-of-mathematics', [ 'title' => __( 'Concept of Mathematics', 'com-core' ), 'icon' => 'eicon-folder' ] );
} );

add_action( 'elementor/widgets/register', function ( $widgets ) {
	require_once __DIR__ . '/includes/elementor-widgets.php';
	$widgets->register( new Course_Cards_Widget() );
	$widgets->register( new Free_Lectures_Widget() );
} );

// On activation: create the enquiries table and teach WordPress the new /courses/ URLs.
register_activation_hook( __FILE__, function () {
	register_course_types();
	install_table();
	flush_rewrite_rules();
} );

register_deactivation_hook( __FILE__, 'flush_rewrite_rules' );
