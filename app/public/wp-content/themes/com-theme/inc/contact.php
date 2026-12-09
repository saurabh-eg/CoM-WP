<?php
/**
 * Contact details and links used in the header, footer and course pages: one place to change them.
 */
defined( 'ABSPATH' ) || exit;

function com_contact(): array {
	$api = 'https://api-production-f9c88f48.up.railway.app';
	return [
		'phone'     => '+91 77391 16319',
		'email'     => 'saurabhcsbs@gmail.com',
		'whatsapp'  => 'https://wa.me/917739116319',
		'youtube'   => 'https://www.youtube.com/@conceptofmathematics7352',
		'play'      => 'https://play.google.com/store/apps/details?id=com.conceptofmathematics.app',
		'address'   => [ 'Chhoti Khanjarpur', 'Bhagalpur, Bihar 812002' ],
		'privacy'   => "{$api}/privacy",
		'terms'     => "{$api}/terms",
		'deletion'  => "{$api}/delete-account",
	];
}

/** The official "Get it on Google Play" badge, linked to the app. */
function com_play_badge( string $class = '' ): string {
	$badge = get_posts( [ 'post_type' => 'attachment', 'title' => 'Get it on Google Play', 'numberposts' => 1, 'fields' => 'ids' ] )[0] ?? 0;
	$img   = $badge ? wp_get_attachment_image( $badge, 'full', false, [ 'class' => 'com-play__img', 'loading' => 'lazy' ] ) : esc_html__( 'Get it on Google Play', 'com' );
	return sprintf( '<a class="com-play %s" href="%s" target="_blank" rel="noopener">%s</a>', esc_attr( $class ), esc_url( com_contact()['play'] ), $img );
}
