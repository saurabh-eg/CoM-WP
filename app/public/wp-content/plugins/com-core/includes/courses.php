<?php
/**
 * Courses: the com_course post type, the com_level taxonomy (Class 11 / Class 12 / JEE),
 * a "Course details" meta box for medium and duration, and the archive's sort order.
 */

namespace ComCore;

defined( 'ABSPATH' ) || exit;

const MEDIUMS = [
	'hindi'     => 'Hindi medium',
	'english'   => 'English medium',
	'bilingual' => 'Bilingual (Hinglish)',
];

function register_course_types(): void {
	// The taxonomy goes first so /courses/level/... URL rules are checked before the course rules.
	register_taxonomy( 'com_level', 'com_course', [
		'labels'            => [
			'name'          => __( 'Levels', 'com-core' ),
			'singular_name' => __( 'Level', 'com-core' ),
		],
		'hierarchical'      => true,
		'rewrite'           => [ 'slug' => 'courses/level', 'with_front' => false ],
		'show_admin_column' => true,
		'show_in_rest'      => true,
	] );

	register_post_type( 'com_course', [
		'labels'       => [
			'name'          => __( 'Courses', 'com-core' ),
			'singular_name' => __( 'Course', 'com-core' ),
			'add_new_item'  => __( 'Add New Course', 'com-core' ),
			'edit_item'     => __( 'Edit Course', 'com-core' ),
			'all_items'     => __( 'All Courses', 'com-core' ),
		],
		'public'       => true,
		'has_archive'  => 'courses',
		'rewrite'      => [ 'slug' => 'courses', 'with_front' => false ],
		'menu_icon'    => 'dashicons-welcome-learn-more',
		'menu_position' => 25,
		'supports'     => [ 'title', 'editor', 'excerpt', 'thumbnail', 'page-attributes' ],
		'show_in_rest' => true,
	] );
}
add_action( 'init', __NAMESPACE__ . '\register_course_types' );

/* ---- Course details meta box ---- */

const KINDS = [
	'batch'  => 'Full batch',
	'course' => 'Chapter course',
];

/** Every course field, in one place: the meta box form and the save handler are both built from this list. */
function course_fields(): array {
	return [
		'kind'     => [ 'label' => __( 'Type', 'com-core' ), 'options' => KINDS ],
		'medium'   => [ 'label' => __( 'Medium', 'com-core' ), 'options' => MEDIUMS ],
		'price'    => [ 'label' => __( 'Price (₹)', 'com-core' ), 'type' => 'number' ],
		'access'   => [ 'label' => __( 'Access period', 'com-core' ), 'placeholder' => __( 'e.g. Valid till 31 May 2028', 'com-core' ) ],
		'lectures' => [ 'label' => __( 'Recorded lectures', 'com-core' ), 'type' => 'number' ],
		'hours'    => [ 'label' => __( 'Total hours', 'com-core' ), 'placeholder' => '15.8' ],
		'demo'       => [ 'label' => __( 'Free lecture (YouTube ID)', 'com-core' ), 'placeholder' => 'e.g. wblagDi-2vU' ],
		'demo_title' => [ 'label' => __( 'Free lecture title', 'com-core' ), 'placeholder' => __( "e.g. Rolle's theorem", 'com-core' ) ],
	];
}

function course_meta( int $post_id, string $key ): string {
	return (string) get_post_meta( $post_id, "_com_{$key}", true );
}

add_action( 'add_meta_boxes_com_course', function () {
	add_meta_box( 'com-course-details', __( 'Course details', 'com-core' ), __NAMESPACE__ . '\render_details_box', 'com_course', 'side' );
} );

function render_details_box( \WP_Post $post ): void {
	wp_nonce_field( 'com_course_details', 'com_course_nonce' );

	foreach ( course_fields() as $key => $field ) {
		$id    = "com-{$key}";
		$value = course_meta( $post->ID, $key );
		echo '<p><label for="' . esc_attr( $id ) . '">' . esc_html( $field['label'] ) . '</label>';

		if ( isset( $field['options'] ) ) {
			echo '<select id="' . esc_attr( $id ) . '" name="com[' . esc_attr( $key ) . ']" class="widefat"><option value="">&mdash;</option>';
			foreach ( $field['options'] as $option => $label ) {
				echo '<option value="' . esc_attr( $option ) . '"' . selected( $value, $option, false ) . '>' . esc_html( $label ) . '</option>';
			}
			echo '</select></p>';
			continue;
		}

		printf(
			'<input id="%s" name="com[%s]" type="%s" class="widefat" value="%s" placeholder="%s" min="0"></p>',
			esc_attr( $id ),
			esc_attr( $key ),
			esc_attr( $field['type'] ?? 'text' ),
			esc_attr( $value ),
			esc_attr( $field['placeholder'] ?? '' )
		);
	}
}

/** Clean one submitted value: allow-listed options, whole numbers, a valid YouTube ID, or plain text. */
function sanitize_course_field( string $key, string $value ): string {
	$field = course_fields()[ $key ];
	return match ( true ) {
		isset( $field['options'] )             => isset( $field['options'][ $value ] ) ? $value : '',
		'number' === ( $field['type'] ?? '' ) => '' === $value ? '' : (string) absint( $value ),
		'demo' === $key                        => preg_match( '/^[A-Za-z0-9_-]{11}$/', $value ) ? $value : '',
		default                                => sanitize_text_field( $value ),
	};
}

add_action( 'save_post_com_course', function ( int $post_id ) {
	$nonce = wp_unslash( $_POST['com_course_nonce'] ?? '' );
	if ( ! wp_verify_nonce( $nonce, 'com_course_details' ) || wp_is_post_autosave( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	$input = (array) wp_unslash( $_POST['com'] ?? [] );
	foreach ( array_keys( course_fields() ) as $key ) {
		update_post_meta( $post_id, "_com_{$key}", sanitize_course_field( $key, trim( (string) ( $input[ $key ] ?? '' ) ) ) );
	}
} );

/* ---- Admin list: Type, Medium and Price columns ---- */

add_filter( 'manage_com_course_posts_columns', function ( array $columns ): array {
	$ours = [ 'com_kind' => __( 'Type', 'com-core' ), 'com_medium' => __( 'Medium', 'com-core' ), 'com_price' => __( 'Price', 'com-core' ) ];
	return array_slice( $columns, 0, 2, true ) + $ours + $columns;
} );

add_action( 'manage_com_course_posts_custom_column', function ( string $column, int $post_id ) {
	echo esc_html( match ( $column ) {
		'com_kind'   => KINDS[ course_meta( $post_id, 'kind' ) ] ?? '—',
		'com_medium' => MEDIUMS[ course_meta( $post_id, 'medium' ) ] ?? '—',
		'com_price'  => course_price( $post_id ) ?: '—',
		default      => '',
	} );
}, 10, 2 );

/* ---- Front end ---- */

// Course listings: Class 11 → Class 12 → JEE (the "Order" field), then by title, all on one page.
add_action( 'pre_get_posts', function ( \WP_Query $query ) {
	if ( is_admin() || ! $query->is_main_query() || ! ( $query->is_post_type_archive( 'com_course' ) || $query->is_tax( 'com_level' ) ) ) {
		return;
	}
	$query->set( 'orderby', [ 'menu_order' => 'ASC', 'title' => 'ASC' ] );
	$query->set( 'posts_per_page', 24 );
} );

/** The course's level term, or null. */
function course_level( int $post_id ): ?\WP_Term {
	$terms = get_the_terms( $post_id, 'com_level' );
	return $terms && ! is_wp_error( $terms ) ? $terms[0] : null;
}

/** "Bilingual (Hinglish)", "30 lectures, 15.8 hours": short facts for cards and course pages. */
function course_facts( int $post_id ): array {
	$lectures = (int) course_meta( $post_id, 'lectures' );
	$hours    = course_meta( $post_id, 'hours' );
	return array_filter( [
		MEDIUMS[ course_meta( $post_id, 'medium' ) ] ?? '',
		$lectures ? sprintf( _n( '%d lecture', '%d lectures', $lectures, 'com-core' ), $lectures ) . ( $hours ? sprintf( __( ', %s hours', 'com-core' ), $hours ) : '' ) : '',
	] );
}

/** "₹7,000" in Indian digit grouping, or '' when no price is set. */
function course_price( int $post_id ): string {
	$price = course_meta( $post_id, 'price' );
	return '' === $price ? '' : '₹' . preg_replace( '/\B(?=(\d{2})*\d{3}$)/', ',', $price );
}
