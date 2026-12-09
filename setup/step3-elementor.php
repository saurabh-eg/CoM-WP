<?php
/**
 * Step 3 setup: Elementor globals, pages, homepage and menus.
 * Run with: wp eval-file setup/step3-elementor.php --user=1
 * Safe to run again: it updates pages and menus by slug/name instead of duplicating them.
 */

use Elementor\Plugin;

$templates = dirname( __DIR__ ) . '/elementor-templates';

// 1. Global colours, fonts and width, stored in the active Kit (a hidden elementor_library post).
$kit      = Plugin::$instance->kits_manager->get_active_kit();
$settings = array_merge( (array) $kit->get_meta( '_elementor_page_settings' ), [
	'system_colors'     => [
		[ '_id' => 'primary', 'title' => 'Primary', 'color' => '#14213D' ],
		[ '_id' => 'secondary', 'title' => 'Secondary', 'color' => '#F59E0B' ],
		[ '_id' => 'text', 'title' => 'Text', 'color' => '#1C231F' ],
		[ '_id' => 'accent', 'title' => 'Accent', 'color' => '#F59E0B' ],
	],
	'custom_colors'     => [
		[ '_id' => 'comnavy', 'title' => 'Navy deep', 'color' => '#0B1529' ],
		[ '_id' => 'commute', 'title' => 'Muted', 'color' => '#5E665F' ],
		[ '_id' => 'combg01', 'title' => 'Background', 'color' => '#FAFAF7' ],
		[ '_id' => 'combord', 'title' => 'Border', 'color' => '#E1DFD3' ],
	],
	'system_typography' => array_map(
		fn( $id, $title, $family, $weight ) => [ '_id' => $id, 'title' => $title, 'typography_typography' => 'custom', 'typography_font_family' => $family, 'typography_font_weight' => $weight ],
		[ 'primary', 'secondary', 'text', 'accent' ],
		[ 'Primary', 'Secondary', 'Text', 'Accent' ],
		[ 'Mukta', 'Outfit', 'Mukta', 'Mukta' ],
		[ '700', '800', '400', '600' ]
	),
	'container_width'   => [ 'unit' => 'px', 'size' => 1200, 'sizes' => [] ],
	// No default 10px padding on every container: each section sets its own spacing.
	'container_padding' => [ 'unit' => 'px', 'top' => '0', 'right' => '0', 'bottom' => '0', 'left' => '0', 'isLinked' => true ],
] );
$kit->save( [ 'settings' => $settings ] );
WP_CLI::log( 'Kit: global colours, fonts and 1200px width saved.' );

// 2. Pages: create (or reuse) by slug, then save the Elementor layout through Elementor's own document API.
function com_page( string $title, string $slug, ?string $template = null, ?int $reuse_id = null ): int {
	$existing = get_page_by_path( $slug );
	$id       = $existing ? $existing->ID : ( $reuse_id ?: 0 );
	$id       = wp_insert_post( [ 'ID' => $id, 'post_type' => 'page', 'post_title' => $title, 'post_name' => $slug, 'post_status' => 'publish', 'post_content' => '' ] );

	if ( $template ) {
		$doc = Plugin::$instance->documents->get( $id, false );
		$doc->set_is_built_with_elementor( true );
		$doc->save( [
			'elements' => json_decode( file_get_contents( $template ), true )['content'],
			'settings' => [ 'template' => 'elementor_header_footer' ],
		] );
	}

	WP_CLI::log( "Page: {$title} (/{$slug}/) = ID {$id}" );
	return $id;
}

$draft_home = get_posts( [ 'post_type' => 'page', 'post_status' => 'draft', 'title' => 'Home', 'fields' => 'ids', 'numberposts' => 1 ] );
$home       = com_page( 'Home', 'home', "{$templates}/home.json", $draft_home[0] ?? null );
$about      = com_page( 'About', 'about', "{$templates}/about.json" );
$contact    = com_page( 'Contact', 'contact', "{$templates}/contact.json" );
$blog       = com_page( 'Blog', 'blog' );

// 3. Homepage = Home, posts page = Blog (Settings → Reading).
update_option( 'show_on_front', 'page' );
update_option( 'page_on_front', $home );
update_option( 'page_for_posts', $blog );
WP_CLI::log( 'Reading: static homepage set.' );

// 4. Menus, assigned to the theme's locations (menu-1 = Header, menu-2 = Footer).
function com_menu( string $name, array $page_ids ): int {
	$menu = wp_get_nav_menu_object( $name );
	$id   = $menu ? $menu->term_id : wp_create_nav_menu( $name );

	foreach ( wp_get_nav_menu_items( $id ) ?: [] as $item ) {
		wp_delete_post( $item->ID, true );
	}
	foreach ( $page_ids as $page_id ) {
		wp_update_nav_menu_item( $id, 0, [ 'menu-item-object' => 'page', 'menu-item-object-id' => $page_id, 'menu-item-type' => 'post_type', 'menu-item-status' => 'publish' ] );
	}

	WP_CLI::log( "Menu: {$name} with " . count( $page_ids ) . ' items.' );
	return $id;
}

set_theme_mod( 'nav_menu_locations', [
	'menu-1' => com_menu( 'Main', [ $home, $about, $contact ] ),
	'menu-2' => com_menu( 'Footer', [ $about, $contact, $blog ] ),
] );

// 5. Regenerate Elementor's CSS files so the new globals apply everywhere.
Plugin::$instance->files_manager->clear_cache();
WP_CLI::success( 'Step 3 setup complete.' );
