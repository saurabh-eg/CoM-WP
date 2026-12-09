<?php
/**
 * /courses/ and /courses/level/{level}/: full batches first, then chapter courses.
 * Template hierarchy: archive-com_course.php is picked before archive.php and index.php.
 * The cards themselves come from the com-core plugin (ComCore\render_course_grid).
 */
defined( 'ABSPATH' ) || exit;

get_header();

$level   = is_tax( 'com_level' ) ? get_queried_object() : null;
$courses = $GLOBALS['wp_query']->posts;
$kind    = fn( string $k ) => array_values( array_filter( $courses, fn( $c ) => get_post_meta( $c->ID, '_com_kind', true ) === $k ) );
$groups  = [
	[ __( 'Full batches', 'com' ), __( 'Every chapter of the year, in Hindi, English or both.', 'com' ), $kind( 'batch' ) ],
	[ __( 'Chapter courses', 'com' ), __( 'Just the chapter you need, for a year from purchase.', 'com' ), $kind( 'course' ) ],
];
?>
<main id="content" class="com-main">
	<div class="com-container">
		<header class="com-page-head">
			<p class="com-eyebrow"><?php esc_html_e( 'Courses', 'com' ); ?></p>
			<h1><?php echo esc_html( $level ? $level->name : __( 'Learn maths with Sanjeet Sir', 'com' ) ); ?></h1>
			<p><?php esc_html_e( 'Recorded lectures, chapter tests and worked solutions in the Concept of Mathematics app. The first lecture of every chapter is free.', 'com' ); ?></p>
		</header>

		<?php if ( ! function_exists( 'ComCore\render_course_grid' ) ) : ?>
			<p><?php esc_html_e( 'Courses are unavailable right now.', 'com' ); ?></p>
		<?php else : ?>
			<?php foreach ( $groups as $i => [ $title, $intro, $items ] ) : ?>
				<?php if ( $items ) : ?>
					<section class="com-section">
						<div class="com-section__head">
							<h2><?php echo esc_html( $title ); ?></h2>
							<p><?php echo esc_html( $intro ); ?></p>
						</div>
						<?php echo ComCore\render_course_grid( $items, 0 === $i ? 3 : 0 ); // first row is above the fold; escaped inside ?>
					</section>
				<?php endif; ?>
			<?php endforeach; ?>
		<?php endif; ?>
	</div>
</main>
<?php
get_footer();
