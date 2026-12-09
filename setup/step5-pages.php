<?php
/**
 * Step 5: rebuilds Home, About and Contact from elementor-templates/*.json (made by make_templates.py).
 * Run: wp eval-file setup/step5-pages.php --user=1 (as admin, or Elementor sanitizes the content)
 */

use Elementor\Plugin;

$templates = dirname( __DIR__ ) . '/elementor-templates';

foreach ( [ 'home', 'about', 'contact' ] as $slug ) {
	$page = get_page_by_path( $slug );
	if ( ! $page ) {
		WP_CLI::error( "Page /{$slug}/ is missing: run step3-elementor.php first." );
	}
	$doc = Plugin::$instance->documents->get( $page->ID, false );
	$doc->save( [
		'elements' => json_decode( file_get_contents( "{$templates}/{$slug}.json" ), true )['content'],
		'settings' => [ 'template' => 'elementor_header_footer' ],
	] );
	WP_CLI::log( "Saved /{$slug}/ (ID {$page->ID})" );
}

Plugin::$instance->files_manager->clear_cache();
WP_CLI::success( 'Pages rebuilt.' );
