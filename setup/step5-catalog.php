<?php
/**
 * Mirror the app's published catalog (setup/app-catalog.json) as Courses on the website.
 * Run: wp eval-file setup/step5-catalog.php --user=1   (safe to run again: matched by slug)
 * The JSON is exported read-only from the app database; it keeps YouTube IDs only for FREE lectures.
 */

$catalog = json_decode( file_get_contents( __DIR__ . '/app-catalog.json' ), true );

$p    = fn( string $t ) => "<!-- wp:paragraph -->\n<p>{$t}</p>\n<!-- /wp:paragraph -->\n\n";
$h    = fn( string $t, int $level = 2 ) => sprintf( "<!-- wp:heading%s -->\n<h%d class=\"wp-block-heading\">%s</h%d>\n<!-- /wp:heading -->\n\n", 2 === $level ? '' : " {\"level\":{$level}}", $level, $t, $level );
$list = fn( array $items ) => "<!-- wp:list -->\n<ul class=\"wp-block-list\">" . implode( '', array_map( fn( $i ) => "<!-- wp:list-item -->\n<li>{$i}</li>\n<!-- /wp:list-item -->", $items ) ) . "</ul>\n<!-- /wp:list -->\n\n";
$esc  = fn( string $t ) => esc_html( $t );
$media = fn( string $title ) => ( get_posts( [ 'post_type' => 'attachment', 'title' => $title, 'numberposts' => 1, 'fields' => 'ids' ] )[0] ?? 0 );

// How each app offering appears on the website.
$web = [
	'BATCH:HINDI'                     => [ 'order' => 1, 'image' => 'Sanjeet Sir teaching a class', 'suffix' => ' (Hindi)' ],
	'BATCH:ENGLISH'                   => [ 'order' => 2, 'image' => 'Sanjeet Sir at the board', 'suffix' => ' (English)' ],
	'BATCH:BILINGUAL'                 => [ 'order' => 3, 'image' => 'Sanjeet Sir explaining rates of change', 'suffix' => ' (Bilingual)' ],
	'COURSE:Inverse Trigonometry'     => [ 'order' => 11, 'image' => 'Inverse trigonometry lecture' ],
	'COURSE:Differentiation'          => [ 'order' => 12, 'image' => 'Differentiation lecture' ],
	'COURSE:Application of Derivatives' => [ 'order' => 13, 'image' => 'Application of derivatives lecture' ],
	'COURSE:Integration'              => [ 'order' => 14, 'image' => 'Integration lecture' ],
];

// The four made-up sample courses from Step 4 are replaced by the real catalog.
foreach ( [ 'class-11-maths-hindi', 'class-11-maths-english', 'class-12-maths-bilingual', 'jee-dropper-batch' ] as $old ) {
	if ( $post = get_page_by_path( $old, OBJECT, 'com_course' ) ) {
		wp_delete_post( $post->ID, true );
		WP_CLI::log( "Removed sample course {$old}" );
	}
}
if ( $class11 = get_term_by( 'slug', 'class-11', 'com_level' ) ) {
	wp_delete_term( $class11->term_id, 'com_level' ); // no Class 11 batch in the app yet
}

foreach ( $catalog['offerings'] as $o ) {
	$key     = 'BATCH' === $o['kind'] ? "BATCH:{$o['medium']}" : "COURSE:{$o['title']}";
	$cfg     = $web[ $key ];
	$title   = $o['title'] . ( $cfg['suffix'] ?? '' );
	$slug    = sanitize_title( $title );
	$lessons = array_values( array_filter( $catalog['lessons'], fn( $l ) => $l['offeringId'] === $o['id'] ) );
	$lectures = array_values( array_filter( $lessons, fn( $l ) => 'LECTURE' === $l['kind'] ) );
	$sections = array_values( array_filter( $catalog['sections'], fn( $s ) => $s['offeringId'] === $o['id'] ) );
	$free     = array_values( array_filter( $lectures, fn( $l ) => $l['isFree'] && $l['youtubeId'] ) );
	$hours    = round( array_sum( array_column( $lectures, 'durationMin' ) ) / 60, 1 );
	$tests    = $catalog['tests'][ $o['id'] ] ?? 0;
	$access   = $o['validUntil']
		? 'Valid till ' . wp_date( 'j M Y', strtotime( $o['validUntil'] ), new DateTimeZone( 'Asia/Kolkata' ) )
		: sprintf( '%d days from purchase', $o['validityDays'] ?: 365 );

	// Page body: about, what you get, every chapter with its lectures, how to join.
	$chapters = array_map( fn( $s ) => $s['title'], $sections );
	$about    = $o['description'] ?: sprintf( 'Recorded lectures by Sanjeet Sir on %s, from the first idea to JEE-level problems.', implode( ' and ', $chapters ) );
	$gets     = array_merge( array_map( $esc, $o['highlights'] ), $tests ? [ sprintf( '%d chapter %s in the app, with your score, accuracy and rank the moment you finish, and a worked solution for every question', $tests, 1 === $tests ? 'test' : 'tests' ) ] : [] );

	$content = $p( $esc( $about ) ) . $h( 'What you get' ) . $list( $gets ) . $h( 'Chapters and lectures' );
	foreach ( $sections as $i => $s ) {
		$items    = array_map( fn( $l ) => $esc( $l['title'] ) . ( $l['durationMin'] ? " · {$l['durationMin']} min" : '' ) . ( $l['isFree'] ? ' · <strong>Free</strong>' : '' ),
			array_filter( $lectures, fn( $l ) => $l['section'] === $s['title'] ) );
		$content .= $h( sprintf( '%d. %s', $i + 1, $esc( $s['title'] ) ), 3 ) . $list( $items );
	}
	$content .= $h( 'How to join' ) . $p( 'Install the Concept of Mathematics app from Google Play, sign in with your Google account and watch the free lectures. Buy the full ' . ( 'BATCH' === $o['kind'] ? 'batch' : 'course' ) . ' in the app, or send an enquiry: students of the offline classes get access from Sir.' );

	$existing = get_page_by_path( $slug, OBJECT, 'com_course' );
	$id = wp_insert_post( [
		'ID'           => $existing->ID ?? 0,
		'post_type'    => 'com_course',
		'post_status'  => 'publish',
		'post_name'    => $slug,
		'post_title'   => $title,
		'post_excerpt' => $o['subtitle'] ?? '',
		'post_content' => $content,
		'menu_order'   => $cfg['order'],
	] );

	wp_set_object_terms( $id, array_merge( [ 'class-12' ], 'MAIN' === $o['targetExam'] && 'BATCH' === $o['kind'] ? [ 'jee' ] : [] ), 'com_level' );
	set_post_thumbnail( $id, $media( $cfg['image'] ) );

	$meta = [
		'kind'       => strtolower( $o['kind'] ),
		'medium'     => strtolower( $o['medium'] ),
		'price'      => (string) intdiv( $o['pricePaise'], 100 ),
		'access'     => $access,
		'lectures'   => (string) count( $lectures ),
		'hours'      => (string) $hours,
		'demo'       => $free[0]['youtubeId'] ?? '',
		'demo_title' => $free[0]['title'] ?? '',
	];
	foreach ( $meta as $k => $v ) {
		update_post_meta( $id, "_com_{$k}", $v );
	}
	delete_post_meta( $id, '_com_duration' ); // replaced by "access"

	WP_CLI::log( sprintf( '%-45s ID %d  %s  %d lectures, %s h, %d free, %d tests', $title, $id, $meta['price'], count( $lectures ), $hours, count( $free ), $tests ) );
}

WP_CLI::success( 'Catalog mirrored from the app.' );
