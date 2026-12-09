<?php
/**
 * Step 7: SEO with Rank Math, for a local coaching institute that sells courses.
 * Run after `wp plugin install seo-by-rank-math --activate`:
 *   wp eval-file setup/step7-seo.php --user=1
 */

require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

$assets = dirname( __DIR__ ) . '/assets-src/web';

/** Imports an image once (found again by title) and returns its attachment ID. */
function com_image( string $file, string $title, string $alt ): int {
	$found = get_posts( [ 'post_type' => 'attachment', 'title' => $title, 'numberposts' => 1, 'fields' => 'ids' ] );
	if ( $found ) {
		return $found[0];
	}
	$tmp = wp_tempnam( $file );
	copy( $file, $tmp );
	$id = media_handle_sideload( [ 'name' => basename( $file ), 'tmp_name' => $tmp ], 0, $title );
	if ( is_wp_error( $id ) ) {
		WP_CLI::error( $id->get_error_message() );
	}
	update_post_meta( $id, '_wp_attachment_image_alt', $alt );
	return $id;
}

/** Merges settings into one of Rank Math's option arrays. */
function com_rank_math( string $group, array $settings ): void {
	update_option( "rank-math-options-{$group}", array_merge( get_option( "rank-math-options-{$group}", [] ), $settings ) );
}

$logo = com_image( "{$assets}/com-logo-512.png", 'Concept of Mathematics logo', 'Concept of Mathematics' );
$og   = com_image( "{$assets}/og-default.jpg", 'Concept of Mathematics share image', 'Concept of Mathematics: Class 11, 12 and JEE maths in Chhoti Khanjarpur, Bhagalpur' );
update_option( 'site_icon', $logo );

// Only the modules this site uses; the rest need a Rank Math account or plugins we don't run.
update_option( 'rank_math_modules', [ 'link-counter', 'seo-analysis', 'sitemap', 'rich-snippet', 'woocommerce', 'local-seo' ] );
update_option( 'rank_math_wizard_completed', true );
update_option( 'rank_math_registration_skip', true );

$noindex = [ 'noindex' ];

com_rank_math( 'titles', [
	'title_separator'            => '|',

	// Local business: shown to Google as an EducationalOrganization with address, phone and YouTube.
	'knowledgegraph_type'        => 'company',
	'knowledgegraph_name'        => 'Concept of Mathematics',
	'website_name'               => 'Concept of Mathematics',
	'knowledgegraph_logo'        => wp_get_attachment_url( $logo ),
	'knowledgegraph_logo_id'     => $logo,
	'local_business_type'        => 'EducationalOrganization',
	'local_address'              => [
		'streetAddress'   => 'Chhoti Khanjarpur',
		'addressLocality' => 'Bhagalpur',
		'addressRegion'   => 'Bihar',
		'postalCode'      => '812002',
		'addressCountry'  => 'IN',
	],
	'phone_numbers'              => [ [ 'type' => 'customer support', 'number' => '+91 77391 16319' ] ],
	'email'                      => 'saurabhcsbs@gmail.com',
	'url'                        => home_url( '/' ),
	'social_additional_profiles' => 'https://www.youtube.com/@conceptofmathematics7352',
	'local_seo_about_page'       => get_page_by_path( 'about' )->ID,
	'local_seo_contact_page'     => get_page_by_path( 'contact' )->ID,
	'open_graph_image'           => wp_get_attachment_url( $og ),
	'open_graph_image_id'        => $og,

	// Courses: titles and descriptions come from the course data (variables from com-core).
	'pt_com_course_title'               => '%title% %sep% %sitename%',
	'pt_com_course_description'         => '%title% by Sanjeet Sir: %course_facts%, chapter tests and solutions. %course_price%. First lecture free.',
	'pt_com_course_archive_title'       => 'Class 12 & JEE Maths Courses %sep% %sitename%',
	'pt_com_course_archive_description' => 'Full batches and chapter courses by Sanjeet Sir in Hindi, English or both: recorded lectures, chapter tests and worked solutions. First lecture free.',

	// Pages get WebPage/AboutPage/ContactPage from Rank Math, not "Article".
	'pt_page_default_rich_snippet' => 'off',

	// Thin or duplicate URLs stay out of the index: level archives repeat /courses/, products redirect to courses.
	'tax_com_level_robots'         => $noindex,
	'tax_com_level_custom_robots'  => 'on',
	'pt_product_robots'            => $noindex,
	'pt_product_custom_robots'     => 'on',
	'tax_product_cat_robots'       => $noindex,
	'tax_product_cat_custom_robots' => 'on',
	'disable_author_archives'      => 'on',
] );

com_rank_math( 'general', [
	'breadcrumbs'           => 'on', // Needed for BreadcrumbList schema; the theme draws its own breadcrumb.
	'breadcrumbs_separator' => '/',
] );

$store_pages = array_map( 'wc_get_page_id', [ 'shop', 'cart', 'checkout', 'myaccount' ] );
com_rank_math( 'sitemap', [
	'authors_sitemap'     => 'off',
	'pt_product_sitemap'  => 'off',
	'exclude_posts'       => implode( ',', $store_pages ),
] );

// Page titles, descriptions and focus keywords.
$pages = [
	'home'    => [ 'Concept of Mathematics %sep% Class 12 & JEE Maths in Bhagalpur',
		"Sanjeet Sir's maths coaching in Bhagalpur for Class 11, 12 and JEE. Hindi, English or bilingual batches, with recorded lectures and chapter tests in the app.",
		'maths coaching in Bhagalpur' ],
	'about'   => [ 'About Sanjeet Sir %sep% %sitename%',
		'Concept of Mathematics is a maths coaching institute in Chhoti Khanjarpur, Bhagalpur, where Sanjeet Suman teaches Class 11, 12 and JEE himself.',
		'Sanjeet Sir' ],
	'contact' => [ 'Contact %sep% %sitename%, Bhagalpur',
		'Visit Concept of Mathematics in Chhoti Khanjarpur, Bhagalpur, call or WhatsApp +91 77391 16319, or send an enquiry about batches, timings and fees.',
		'maths tuition Bhagalpur contact' ],
];
foreach ( $pages as $slug => [ $title, $description, $keyword ] ) {
	$id = get_page_by_path( $slug )->ID;
	update_post_meta( $id, 'rank_math_title', $title );
	update_post_meta( $id, 'rank_math_description', $description );
	update_post_meta( $id, 'rank_math_focus_keyword', $keyword );
}

// The blog has no posts yet: keep it out of the index until it does.
update_post_meta( get_page_by_path( 'blog' )->ID, 'rank_math_robots', [ 'noindex', 'follow' ] );

flush_rewrite_rules();
WP_CLI::success( "SEO set up. Logo {$logo}, share image {$og}." );
