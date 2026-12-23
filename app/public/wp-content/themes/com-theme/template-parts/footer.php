<?php
/**
 * Site footer. Overrides hello-elementor/template-parts/footer.php.
 */
defined( 'ABSPATH' ) || exit;

$c       = com_contact();
$menu    = wp_nav_menu( [ 'theme_location' => 'menu-2', 'fallback_cb' => false, 'container' => false, 'depth' => 1, 'echo' => false ] );
$courses = function_exists( 'ComCore\get_courses' ) ? ComCore\get_courses( 'course' ) : [];
?>
<footer id="site-footer" class="com-footer">
	<div class="com-container com-footer__top">
		<div class="com-footer__brand">
			<a class="com-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>">
				<span class="com-brand__tile"><?php echo com_monogram(); ?></span>
				<?php echo com_wordmark(); ?>
			</a>
			<p><?php esc_html_e( 'Maths with Sanjeet Sir for Class 11, 12 and JEE Main & Advanced, in Hindi, English or both.', 'com' ); ?></p>
			<?php echo com_play_badge( 'com-play--footer' ); // escaped inside ?>
		</div>

		<nav class="com-footer__col" aria-label="<?php esc_attr_e( 'Courses', 'com' ); ?>">
			<p class="com-footer__title"><?php esc_html_e( 'Courses', 'com' ); ?></p>
			<ul>
				<li><a href="<?php echo esc_url( get_post_type_archive_link( 'com_course' ) ); ?>"><?php esc_html_e( 'Class 12 + JEE Full Batch', 'com' ); ?></a></li>
				<?php foreach ( $courses as $course ) : ?>
					<li><a href="<?php echo esc_url( get_permalink( $course ) ); ?>"><?php echo esc_html( get_the_title( $course ) ); ?></a></li>
				<?php endforeach; ?>
			</ul>
		</nav>

		<div class="com-footer__col">
			<p class="com-footer__title"><?php esc_html_e( 'Visit or call', 'com' ); ?></p>
			<address><?php echo implode( '<br>', array_map( 'esc_html', $c['address'] ) ); ?></address>
			<ul class="com-footer__contact">
				<li><a href="tel:<?php echo esc_attr( str_replace( ' ', '', $c['phone'] ) ); ?>"><?php echo esc_html( $c['phone'] ); ?></a></li>
				<li><a href="<?php echo esc_url( $c['whatsapp'] ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Chat on WhatsApp', 'com' ); ?></a></li>
				<li><a href="mailto:<?php echo esc_attr( $c['email'] ); ?>"><?php echo esc_html( $c['email'] ); ?></a></li>
			</ul>
		</div>

		<?php if ( $menu ) : ?>
			<nav class="com-footer__col" aria-label="<?php esc_attr_e( 'Footer menu', 'com' ); ?>">
				<p class="com-footer__title"><?php esc_html_e( 'Institute', 'com' ); ?></p>
				<?php echo $menu; ?>
				<p class="com-footer__youtube"><a href="<?php echo esc_url( $c['youtube'] ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'YouTube channel', 'com' ); ?> &nearr;</a></p>
			</nav>
		<?php endif; ?>
	</div>

	<div class="com-container">
		<div class="com-footer__bottom">
			<p>&copy; <?php echo esc_html( wp_date( 'Y' ) ); ?> <?php echo esc_html( get_bloginfo( 'name' ) ); ?>, Bhagalpur</p>
			<ul>
				<li><a href="<?php echo esc_url( $c['privacy'] ); ?>"><?php esc_html_e( 'Privacy policy', 'com' ); ?></a></li>
				<li><a href="<?php echo esc_url( $c['terms'] ); ?>"><?php esc_html_e( 'Terms', 'com' ); ?></a></li>
				<li><a href="<?php echo esc_url( $c['deletion'] ); ?>"><?php esc_html_e( 'Delete your account', 'com' ); ?></a></li>
			</ul>
			<p class="com-footer__credit"><?php esc_html_e( 'Powered by', 'com' ); ?> <a href="https://www.techfieldsolution.com">Tech Field Solution</a></p>
		</div>
	</div>
</footer>
