<?php
/**
 * Rank Math integration (Step 7): course variables for title/description templates and Course structured data.
 * Loaded only when Rank Math is active.
 */

namespace ComCore;

defined( 'ABSPATH' ) || exit;

const LANGUAGES = [ 'hindi' => 'hi', 'english' => 'en', 'bilingual' => [ 'hi', 'en' ] ];

// %course_price% and %course_facts% for Titles & Meta templates, e.g. the default course description.
add_action( 'rank_math/vars/register_extra_replacements', function () {
	$course_id = fn( $args ) => (int) ( $args->ID ?? get_the_ID() );

	rank_math_register_var_replacement( 'course_price', [
		'name'        => __( 'Course price', 'com-core' ),
		'description' => __( 'Price of the course, e.g. ₹7,000', 'com-core' ),
		'variable'    => 'course_price',
		'example'     => '₹7,000',
	], fn( $var_args, $args ) => course_price( $course_id( $args ) ) );

	rank_math_register_var_replacement( 'course_facts', [
		'name'        => __( 'Course facts', 'com-core' ),
		'description' => __( 'Medium, lectures and hours of the course', 'com-core' ),
		'variable'    => 'course_facts',
		'example'     => 'Hindi medium, 30 lectures, 15.8 hours',
	], fn( $var_args, $args ) => implode( ', ', course_facts( $course_id( $args ) ) ) );
} );

// Rank Math prefers the excerpt over the template; course excerpts are card subtitles, so use the template
// (price, lectures, hours) unless a description was typed in the course's Rank Math box.
add_filter( 'rank_math/frontend/description', function ( string $description ): string {
	if ( ! is_singular( 'com_course' ) || '' !== (string) get_post_meta( get_queried_object_id(), 'rank_math_description', true ) ) {
		return $description;
	}
	return \RankMath\Paper\Paper::get_from_options( 'pt_com_course_description', get_queried_object() );
} );

/** schema.org Course for Google's course rich results. */
function course_schema( int $id ): array {
	$price    = (int) course_meta( $id, 'price' );
	$hours    = (float) course_meta( $id, 'hours' );
	$language = LANGUAGES[ course_meta( $id, 'medium' ) ] ?? 'hi';
	$url      = get_permalink( $id );

	return array_filter( [
		'@type'            => 'Course',
		'@id'              => $url . '#course',
		'name'             => get_the_title( $id ),
		'description'      => get_the_excerpt( $id ),
		'url'              => $url,
		'image'            => get_the_post_thumbnail_url( $id, 'full' ) ?: null,
		'inLanguage'       => $language,
		'educationalLevel' => 'Class 12, JEE Main and Advanced',
		'provider'         => [ '@id' => home_url( '/#organization' ) ],
		'offers'           => $price ? [
			'@type'         => 'Offer',
			'category'      => 'Paid',
			'price'         => $price,
			'priceCurrency' => 'INR',
			'availability'  => 'https://schema.org/InStock',
			'url'           => $url,
		] : null,
		'hasCourseInstance' => array_filter( [
			'@type'          => 'CourseInstance',
			'courseMode'     => 'Online',
			'courseWorkload' => $hours ? sprintf( 'PT%dH%dM', floor( $hours ), round( fmod( $hours, 1 ) * 60 ) ) : null,
			'inLanguage'     => $language,
			'instructor'     => [ '@type' => 'Person', 'name' => 'Sanjeet Suman' ],
		] ),
	] );
}

// Course pages have no Rank Math default schema type, which would also drop the Organization/WebSite/WebPage
// entities that our Course points to as its provider.
add_filter( 'rank_math/schema/add_global_entities', fn( $can_add ) => $can_add || is_singular( 'com_course' ) );

add_filter( 'rank_math/json_ld', function ( array $data ): array {
	if ( is_singular( 'com_course' ) ) {
		$data['com_course'] = course_schema( get_queried_object_id() );
	}

	// The courses page as a list, so Google can show the courses as a carousel.
	if ( is_post_type_archive( 'com_course' ) ) {
		$courses                 = get_courses();
		$data['com_course_list'] = [
			'@type'           => 'ItemList',
			'itemListElement' => array_map(
				fn( \WP_Post $course, int $i ) => [ '@type' => 'ListItem', 'position' => $i + 1, 'url' => get_permalink( $course ) ],
				$courses,
				array_keys( $courses )
			),
		];
	}
	return $data;
}, 99 );
