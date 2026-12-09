<?php
/**
 * Site header. Overrides hello-elementor/template-parts/header.php:
 * WordPress looks in the child theme first, so this file is used instead of the parent's.
 */
defined( 'ABSPATH' ) || exit;

$menu = wp_nav_menu( [
	'theme_location' => 'menu-1',
	'fallback_cb'    => false,
	'container'      => false,
	'depth'          => 1,
	'echo'           => false,
] );
?>
<header id="site-header" class="com-header">
	<div class="com-container com-header__inner">
		<a class="com-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home" aria-label="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>">
			<span class="com-brand__tile"><?php echo com_monogram(); ?></span>
			<?php echo com_wordmark(); ?>
		</a>

		<?php if ( $menu ) : ?>
			<nav class="com-nav" aria-label="<?php esc_attr_e( 'Main menu', 'com' ); ?>"><?php echo $menu; ?></nav>
		<?php endif; ?>

		<a class="com-button" href="<?php echo esc_url( home_url( '/contact/' ) ); ?>"><?php esc_html_e( 'Enquire now', 'com' ); ?></a>
	</div>
</header>
