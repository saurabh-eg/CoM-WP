<?php
/**
 * Step 6: WooCommerce for an Indian coaching institute selling digital courses.
 * Run after `wp plugin install woocommerce --activate`:
 *   wp eval-file setup/step6-woocommerce.php --user=1
 */

$options = [
	// Store: Bhagalpur, India, rupees without paise.
	'woocommerce_store_address'            => 'Chhoti Khanjarpur',
	'woocommerce_store_city'               => 'Bhagalpur',
	'woocommerce_store_postcode'           => '812002',
	'woocommerce_default_country'          => 'IN:BR',
	'woocommerce_allowed_countries'        => 'specific',
	'woocommerce_specific_allowed_countries' => [ 'IN' ],
	'woocommerce_ship_to_countries'        => 'disabled',
	'woocommerce_currency'                 => 'INR',
	'woocommerce_currency_pos'             => 'left',
	'woocommerce_price_num_decimals'       => 0,
	'woocommerce_price_thousand_sep'       => ',',
	'woocommerce_calc_taxes'               => 'no',

	// Checkout: guests can buy; Sir calls the student, so the phone is required.
	'woocommerce_enable_guest_checkout'    => 'yes',
	'woocommerce_enable_reviews'           => 'no',
	'woocommerce_enable_coupons'           => 'no',
	'woocommerce_checkout_phone_field'     => 'required',
	'woocommerce_checkout_company_field'   => 'hidden',
	'woocommerce_checkout_address_2_field' => 'hidden',

	// Live store, no setup wizard, no tracking or marketplace ads.
	'woocommerce_coming_soon'              => 'no',
	'woocommerce_onboarding_profile'       => [ 'skipped' => true ],
	'woocommerce_task_list_hidden'         => 'yes',
	'woocommerce_allow_tracking'           => 'no',
	'woocommerce_show_marketplace_suggestions' => 'no',

	// Offline payment: the student pays Sir in cash or UPI, then Sir gives access in the app.
	'woocommerce_cod_settings'             => [
		'enabled'            => 'yes',
		'title'              => 'Pay Sir directly (cash or UPI)',
		'description'        => 'Place the order and Sir will call you to collect the fee, in cash at the institute or by UPI.',
		'instructions'       => 'Thank you! Sir will call you on your phone number to collect the fee. Once paid, the course is added to the Gmail account you use in the Concept of Mathematics app.',
		'enable_for_methods' => [],
		'enable_for_virtual' => 'yes',
	],
];

foreach ( $options as $name => $value ) {
	update_option( $name, $value );
}
WP_CLI::log( 'Store settings saved: INR, India only, offline payment.' );

foreach ( get_posts( [ 'post_type' => 'com_course', 'post_status' => 'any', 'numberposts' => -1 ] ) as $course ) {
	ComCore\sync_product( $course->ID );
	$product = ComCore\course_product( $course->ID );
	WP_CLI::log( sprintf( 'Product %d: %s, ₹%s', $product->get_id(), $product->get_name(), $product->get_regular_price() ) );
}

// The draft refund policy page is for physical goods; this store sells none.
if ( $refunds = get_page_by_path( 'refund_returns' ) ) {
	wp_delete_post( $refunds->ID, true );
}

flush_rewrite_rules();
WP_CLI::success( 'WooCommerce is set up.' );
