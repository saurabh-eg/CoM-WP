<?php
/**
 * A single course or batch: free lecture, chapters and lectures, and a price box.
 * Template hierarchy: single-com_course.php is picked before single.php, singular.php and index.php.
 */
defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) :
	the_post();
	$id      = get_the_ID();
	$plugin  = function_exists( 'ComCore\course_meta' );
	$meta    = fn( string $key ) => $plugin ? ComCore\course_meta( $id, $key ) : '';
	$level   = $plugin ? ComCore\course_level( $id ) : null;
	$facts   = $plugin ? ComCore\course_facts( $id ) : [];
	$price   = $plugin ? ComCore\course_price( $id ) : '';
	$enquire = add_query_arg( 'level', $level ? $level->slug : false, home_url( '/contact/' ) ) . '#enquiry';
	?>
	<main id="content" class="com-main">
		<div class="com-container com-course">
			<header class="com-page-head">
				<p class="com-eyebrow">
					<a href="<?php echo esc_url( get_post_type_archive_link( 'com_course' ) ); ?>"><?php esc_html_e( 'Courses', 'com' ); ?></a>
					<?php if ( $level ) : ?>
						/ <a href="<?php echo esc_url( get_term_link( $level ) ); ?>"><?php echo esc_html( $level->name ); ?></a>
					<?php endif; ?>
				</p>
				<h1><?php the_title(); ?></h1>
				<?php if ( has_excerpt() ) : ?>
					<p class="com-course__lead"><?php echo esc_html( get_the_excerpt() ); ?></p>
				<?php endif; ?>
				<?php if ( $facts ) : ?>
					<p class="com-facts"><?php echo esc_html( implode( ' · ', $facts ) ); ?></p>
				<?php endif; ?>
			</header>

			<div class="com-course__layout">
				<div class="com-course__main">
					<?php if ( $meta( 'demo' ) ) : ?>
						<figure class="com-course__video">
							<?php echo ComCore\render_video( $meta( 'demo' ), $meta( 'demo_title' ) ?: get_the_title(), (int) get_post_thumbnail_id(), true ); // above the fold: loads first; escaped inside ?>
							<figcaption><strong><?php esc_html_e( 'Free lecture:', 'com' ); ?></strong> <?php echo esc_html( $meta( 'demo_title' ) ); ?></figcaption>
						</figure>
					<?php endif; ?>
					<div class="com-course__body"><?php the_content(); ?></div>
				</div>

				<aside class="com-course__buy">
					<?php if ( $price ) : ?>
						<p class="com-course__price"><?php echo esc_html( $price ); ?></p>
					<?php endif; ?>
					<?php if ( $meta( 'access' ) ) : ?>
						<p class="com-course__access"><?php echo esc_html( $meta( 'access' ) ); ?></p>
					<?php endif; ?>
					<?php do_action( 'com_course_buy_buttons', $id ); // WooCommerce adds "Buy now" here (Step 6) ?>
					<p class="com-course__app"><?php esc_html_e( 'Lectures, tests and solutions are in the app:', 'com' ); ?></p>
					<?php echo com_play_badge(); // escaped inside ?>
					<a class="com-course__enquire" href="<?php echo esc_url( $enquire ); ?>"><?php esc_html_e( 'Questions? Send an enquiry', 'com' ); ?> &rarr;</a>
				</aside>
			</div>
		</div>
	</main>
	<?php
endwhile;

get_footer();
