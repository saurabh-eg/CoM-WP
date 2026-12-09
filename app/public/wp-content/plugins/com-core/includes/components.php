<?php
/**
 * Course components shared by the theme templates and the Elementor widgets:
 * a course card, a grid of cards, the free-lecture list and a click-to-play YouTube player.
 * Each one enqueues its own CSS/JS, so assets load only on pages that use them.
 */

namespace ComCore;

defined( 'ABSPATH' ) || exit;

add_action( 'wp_enqueue_scripts', function () {
	wp_register_style( 'com-components', plugins_url( 'assets/components.css', FILE ), [], VERSION );
	wp_register_script( 'com-video', plugins_url( 'assets/video.js', FILE ), [], VERSION, [ 'strategy' => 'defer', 'in_footer' => true ] );
} );

/** Published courses in menu order. $kind: '' (all), 'batch' or 'course'. */
function get_courses( string $kind = '', int $number = -1 ): array {
	$args = [ 'post_type' => 'com_course', 'numberposts' => $number, 'orderby' => [ 'menu_order' => 'ASC', 'title' => 'ASC' ] ];
	if ( $kind ) {
		$args['meta_query'] = [ [ 'key' => '_com_kind', 'value' => $kind ] ];
	}
	return get_posts( $args );
}

/** Above-the-fold images load first (they decide LCP); the rest wait until scrolled near. */
function image_loading( bool $priority ): array {
	return $priority ? [ 'loading' => 'eager', 'fetchpriority' => 'high' ] : [ 'loading' => 'lazy' ];
}

function render_course_card( \WP_Post $course, bool $priority = false ): string {
	wp_enqueue_style( 'com-components' );
	$id    = $course->ID;
	$level = course_level( $id );
	$label = array_filter( [ KINDS[ course_meta( $id, 'kind' ) ] ?? '', $level?->name ] );
	$price = course_price( $id );

	ob_start();
	?>
	<article class="com-card">
		<?php if ( has_post_thumbnail( $id ) ) : ?>
			<div class="com-card__media"><?php echo get_the_post_thumbnail( $id, 'medium_large', [ 'sizes' => '(max-width: 768px) 100vw, 400px', ...image_loading( $priority ) ] ); ?></div>
		<?php endif; ?>
		<div class="com-card__body">
			<?php if ( $label ) : ?>
				<p class="com-card__eyebrow"><?php echo esc_html( implode( ' · ', $label ) ); ?></p>
			<?php endif; ?>
			<h3 class="com-card__title"><a href="<?php echo esc_url( get_permalink( $id ) ); ?>"><?php echo esc_html( get_the_title( $id ) ); ?></a></h3>
			<?php if ( has_excerpt( $id ) ) : ?>
				<p class="com-card__text"><?php echo esc_html( get_the_excerpt( $id ) ); ?></p>
			<?php endif; ?>
			<p class="com-card__facts"><?php echo esc_html( implode( ' · ', course_facts( $id ) ) ); ?></p>
			<div class="com-card__foot">
				<?php if ( $price ) : ?>
					<span class="com-card__price"><?php echo esc_html( $price ); ?></span>
				<?php endif; ?>
				<span class="com-card__more" aria-hidden="true"><?php esc_html_e( 'View', 'com-core' ); ?> &rarr;</span>
			</div>
		</div>
	</article>
	<?php
	return ob_get_clean();
}

/** $priority: how many of the first cards are above the fold. */
function render_course_grid( array $courses, int $priority = 0 ): string {
	if ( ! $courses ) {
		return '<p>' . esc_html__( 'New batches are announced soon.', 'com-core' ) . '</p>';
	}
	$cards = array_map( fn( \WP_Post $course, int $i ) => render_course_card( $course, $i < $priority ), $courses, array_keys( $courses ) );
	return '<div class="com-cards">' . implode( '', $cards ) . '</div>';
}

/**
 * A YouTube "facade": our own poster image and a play button. The real player (an iframe of
 * about 1 MB of YouTube scripts) loads only when someone clicks, which keeps the page fast.
 */
function render_video( string $video_id, string $title, int $poster_id = 0, bool $priority = false ): string {
	if ( ! preg_match( '/^[A-Za-z0-9_-]{11}$/', $video_id ) ) {
		return '';
	}
	wp_enqueue_style( 'com-components' );
	wp_enqueue_script( 'com-video' );

	$poster = $poster_id
		? wp_get_attachment_image( $poster_id, 'medium_large', false, [ 'alt' => '', ...image_loading( $priority ) ] )
		: sprintf( '<img src="https://i.ytimg.com/vi/%s/hqdefault.jpg" alt="" loading="%s">', esc_attr( $video_id ), $priority ? 'eager' : 'lazy' );

	return sprintf(
		'<div class="com-video"><button type="button" class="com-video__play" data-video="%1$s" data-title="%2$s" aria-label="%3$s">%4$s<span class="com-video__icon" aria-hidden="true"></span></button></div>',
		esc_attr( $video_id ),
		esc_attr( $title ),
		esc_attr( sprintf( __( 'Play: %s', 'com-core' ), $title ) ),
		$poster
	);
}

/** The free lecture of each chapter course, playable on the page. */
function render_free_lectures( int $number = 4 ): string {
	$items = array_filter( get_courses( 'course' ), fn( $c ) => course_meta( $c->ID, 'demo' ) );
	$items = array_slice( $items, 0, $number );
	if ( ! $items ) {
		return '';
	}

	$html = '';
	foreach ( $items as $course ) {
		$title = course_meta( $course->ID, 'demo_title' ) ?: get_the_title( $course );
		$html .= sprintf(
			'<article class="com-lecture">%s<p class="com-card__eyebrow">%s</p><h3 class="com-lecture__title">%s</h3><p class="com-lecture__from">%s <a href="%s">%s</a></p></article>',
			render_video( course_meta( $course->ID, 'demo' ), $title, (int) get_post_thumbnail_id( $course ) ),
			esc_html__( 'Free lecture', 'com-core' ),
			esc_html( $title ),
			esc_html__( 'From', 'com-core' ),
			esc_url( get_permalink( $course ) ),
			esc_html( get_the_title( $course ) )
		);
	}
	return '<div class="com-lectures">' . $html . '</div>';
}
