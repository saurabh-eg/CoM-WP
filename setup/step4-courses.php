<?php
/**
 * Step 4 content: levels, sample courses and the Courses menu link.
 * Run after activating com-core: wp eval-file setup/step4-courses.php --user=1
 * Safe to run again: terms, courses and menus are matched by slug/name.
 */

$p    = fn( string $text ) => "<!-- wp:paragraph -->\n<p>{$text}</p>\n<!-- /wp:paragraph -->\n\n";
$h2   = fn( string $text ) => "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">{$text}</h2>\n<!-- /wp:heading -->\n\n";
$list = fn( array $items ) => "<!-- wp:list -->\n<ul class=\"wp-block-list\">" . implode( '', array_map( fn( $i ) => "<!-- wp:list-item -->\n<li>{$i}</li>\n<!-- /wp:list-item -->", $items ) ) . "</ul>\n<!-- /wp:list -->\n\n";

$how = $h2( 'How the batch works' ) . $list( [
	'Classes at the institute, taught by Sir himself',
	'A daily practice problem sheet (DPP) after every topic',
	'A test after every chapter, with score, rank and worked solutions in the app',
	'Recorded lectures, notes and formula sheets in the app for revision',
] );

$class11 = [ 'Sets, relations and functions', 'Trigonometric functions', 'Complex numbers and quadratic equations', 'Linear inequalities', 'Permutations and combinations', 'Binomial theorem', 'Sequences and series', 'Straight lines and conic sections', 'Introduction to 3D geometry', 'Limits and derivatives', 'Statistics and probability' ];
$class12 = [ 'Relations and functions, inverse trigonometric functions', 'Matrices and determinants', 'Continuity and differentiability', 'Applications of derivatives', 'Integrals and their applications', 'Differential equations', 'Vectors and 3D geometry', 'Linear programming', 'Probability' ];

$courses = [
	[
		'slug' => 'class-11-maths-hindi', 'title' => 'Class 11 Maths, Hindi medium', 'level' => 'class-11', 'medium' => 'hindi', 'duration' => 'Full academic year', 'order' => 1,
		'excerpt' => 'The complete Class 11 syllabus taught in Hindi, with the JEE-level problems that build on it.',
		'content' => $p( 'Class 11 is where JEE maths begins. This batch covers the full Class 11 syllabus in Hindi, concept first, then the board and JEE-level problems on every topic.' ) . $h2( 'What we cover' ) . $list( $class11 ) . $how,
	],
	[
		'slug' => 'class-11-maths-english', 'title' => 'Class 11 Maths, English medium', 'level' => 'class-11', 'medium' => 'english', 'duration' => 'Full academic year', 'order' => 2,
		'excerpt' => 'The complete Class 11 syllabus taught in English, with the JEE-level problems that build on it.',
		'content' => $p( 'Class 11 is where JEE maths begins. This batch covers the full Class 11 syllabus in English, concept first, then the board and JEE-level problems on every topic.' ) . $h2( 'What we cover' ) . $list( $class11 ) . $how,
	],
	[
		'slug' => 'class-12-maths-bilingual', 'title' => 'Class 12 Maths, Bilingual', 'level' => 'class-12', 'medium' => 'bilingual', 'duration' => 'Full academic year', 'order' => 3,
		'excerpt' => 'Board exams and JEE prepared together: calculus, vectors, 3D geometry and probability.',
		'content' => $p( 'Class 12 decides both your board marks and your JEE rank. This batch prepares both together, explained in Hindi and English, so no concept is lost in translation.' ) . $h2( 'What we cover' ) . $list( $class12 ) . $how,
	],
	[
		'slug' => 'jee-dropper-batch', 'title' => 'JEE Main & Advanced, Dropper batch', 'level' => 'jee', 'medium' => 'bilingual', 'duration' => 'One year', 'order' => 4,
		'excerpt' => 'A full year of JEE problem solving for students who have finished Class 12.',
		'content' => $p( 'For students who have finished Class 12 and are taking a year for JEE. The full Class 11 and 12 syllabus is revised at JEE level, with previous years\' questions chapter by chapter and full-length tests.' ) . $h2( 'What we cover' ) . $list( [ 'Class 11 and 12 syllabus revised at JEE level', 'Previous years\' questions (PYQs), chapter by chapter', 'Full-length tests in the JEE Main and JEE Advanced patterns', 'Speed and accuracy: which questions to attempt, and when' ] ) . $how,
	],
];

// Levels (taxonomy terms)
$levels = [ 'class-11' => 'Class 11', 'class-12' => 'Class 12', 'jee' => 'JEE Main & Advanced' ];
foreach ( $levels as $slug => $name ) {
	if ( ! term_exists( $slug, 'com_level' ) ) {
		wp_insert_term( $name, 'com_level', [ 'slug' => $slug ] );
	}
}

// Courses
foreach ( $courses as $c ) {
	$existing = get_page_by_path( $c['slug'], OBJECT, 'com_course' );
	$id       = wp_insert_post( [
		'ID'           => $existing->ID ?? 0,
		'post_type'    => 'com_course',
		'post_status'  => 'publish',
		'post_name'    => $c['slug'],
		'post_title'   => $c['title'],
		'post_excerpt' => $c['excerpt'],
		'post_content' => $c['content'],
		'menu_order'   => $c['order'],
	] );
	wp_set_object_terms( $id, $c['level'], 'com_level' );
	update_post_meta( $id, '_com_medium', $c['medium'] );
	update_post_meta( $id, '_com_duration', $c['duration'] );
	WP_CLI::log( "Course: {$c['title']} = ID {$id}" );
}

// Main menu: Home, Courses (the archive), About, Contact
$menu = wp_get_nav_menu_object( 'Main' );
foreach ( wp_get_nav_menu_items( $menu->term_id ) ?: [] as $item ) {
	wp_delete_post( $item->ID, true );
}
$page = fn( string $slug ) => [ 'menu-item-type' => 'post_type', 'menu-item-object' => 'page', 'menu-item-object-id' => get_page_by_path( $slug )->ID, 'menu-item-status' => 'publish' ];
foreach ( [ $page( 'home' ), [ 'menu-item-type' => 'post_type_archive', 'menu-item-object' => 'com_course', 'menu-item-title' => 'Courses', 'menu-item-status' => 'publish' ], $page( 'about' ), $page( 'contact' ) ] as $item ) {
	wp_update_nav_menu_item( $menu->term_id, 0, $item );
}
WP_CLI::success( 'Courses and menu ready.' );
