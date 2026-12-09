<?php
/**
 * WooCommerce integration (Step 6): every course has a hidden virtual product that WooCommerce sells.
 * The course page stays the product page; the product only exists for cart, checkout and orders.
 * Loaded only when WooCommerce is active.
 */

namespace ComCore;

defined( 'ABSPATH' ) || exit;

const PRODUCT_META   = '_com_product_id';
const COURSE_META    = '_com_course_id';
const APP_EMAIL_FIELD = 'com/app-email';

function course_product( int $course_id ): ?\WC_Product {
	$product_id = (int) get_post_meta( $course_id, PRODUCT_META, true );
	return $product_id ? ( wc_get_product( $product_id ) ?: null ) : null;
}

function product_course( int $product_id ): int {
	return (int) get_post_meta( $product_id, COURSE_META, true );
}

function sync_product( int $course_id ): void {
	$course = get_post( $course_id );
	if ( ! $course || 'com_course' !== $course->post_type || in_array( $course->post_status, [ 'auto-draft', 'trash' ], true ) ) {
		return;
	}

	$product = course_product( $course_id ) ?? new \WC_Product_Simple();
	$product->set_props( [
		'name'               => $course->post_title,
		'status'             => 'publish' === $course->post_status ? 'publish' : 'draft',
		'regular_price'      => (string) ( course_meta( $course_id, 'price' ) ?: '' ),
		'virtual'            => true,
		'sold_individually'  => true,
		'catalog_visibility' => 'hidden',
		'reviews_allowed'    => false,
		'short_description'  => $course->post_excerpt,
		'image_id'           => (int) get_post_thumbnail_id( $course ),
	] );
	$product->update_meta_data( COURSE_META, $course_id );
	update_post_meta( $course_id, PRODUCT_META, $product->save() );
}

// After the meta box handler (priority 10) has saved the price.
add_action( 'save_post_com_course', fn( int $id ) => sync_product( $id ), 20 );

add_action( 'trashed_post', function ( int $id ) {
	if ( 'com_course' === get_post_type( $id ) && ( $product = course_product( $id ) ) ) {
		$product->delete();
	}
} );

// Products point at their course, and the shop and product pages redirect to the courses.
add_filter( 'post_type_link', function ( string $url, \WP_Post $post ): string {
	$course = 'product' === $post->post_type ? product_course( $post->ID ) : 0;
	return $course ? get_permalink( $course ) : $url;
}, 10, 2 );

add_action( 'template_redirect', function () {
	$target = match ( true ) {
		is_shop()    => get_post_type_archive_link( 'com_course' ),
		is_product() => ( $course = product_course( get_queried_object_id() ) ) ? get_permalink( $course ) : '',
		default      => '',
	};
	if ( $target ) {
		wp_safe_redirect( $target, 301 );
		exit;
	}
} );

// "Buy now" on the course page: add to cart and go straight to checkout. The link is the same for
// every visitor (course pages are page-cached), so the cart is checked when it's clicked, not here.
add_action( 'com_course_buy_buttons', function ( int $course_id ) {
	$product = course_product( $course_id );
	if ( ! $product || ! $product->is_purchasable() ) {
		return;
	}
	$url = add_query_arg( 'add-to-cart', $product->get_id(), get_permalink( $course_id ) );
	printf( '<a class="com-button com-button--amber com-course__buy-now" href="%s" rel="nofollow">%s</a>', esc_url( $url ), esc_html__( 'Buy now', 'com-core' ) );
} );

// Already in the cart: go to checkout instead of WooCommerce's "You cannot add another" error.
// Runs after the cart loads from the session (wp_loaded 10) and before add-to-cart (wp_loaded 20).
add_action( 'wp_loaded', function () {
	$product_id = absint( $_GET['add-to-cart'] ?? 0 ); // phpcs:ignore WordPress.Security.NonceVerification -- same as WooCommerce's own add-to-cart links
	$cart       = WC()->cart;
	if ( $product_id && $cart && product_course( $product_id ) && $cart->find_product_in_cart( $cart->generate_cart_id( $product_id ) ) ) {
		wp_safe_redirect( wc_get_checkout_url() );
		exit;
	}
}, 15 );

add_filter( 'woocommerce_add_to_cart_redirect', function ( $url, $product ) {
	return $product instanceof \WC_Product && product_course( $product->get_id() ) ? wc_get_checkout_url() : $url;
}, 10, 2 );

// No "added to your cart" notice when the buyer lands on checkout anyway.
add_filter( 'wc_add_to_cart_message_html', function ( string $message, array $products ): string {
	return array_filter( array_keys( $products ), fn( $id ) => ! product_course( (int) $id ) ) ? $message : '';
}, 10, 2 );

// Courses are digital: the checkout only needs a name, phone and email, not a postal address.
add_filter( 'woocommerce_get_country_locale', function ( array $locale ): array {
	if ( ! WC()->cart || WC()->cart->needs_shipping() ) {
		return $locale;
	}
	foreach ( [ 'company', 'address_1', 'address_2', 'city', 'state', 'postcode' ] as $field ) {
		$locale['IN'][ $field ] = [ ...( $locale['IN'][ $field ] ?? [] ), 'required' => false, 'hidden' => true ];
	}
	return $locale;
} );

// Access is given to the Google account the student uses in the app, so ask for it at checkout.
add_action( 'woocommerce_init', function () {
	woocommerce_register_additional_checkout_field( [
		'id'                => APP_EMAIL_FIELD,
		'label'             => __( 'Gmail you sign in to the app with', 'com-core' ),
		'location'          => 'contact',
		'required'          => true,
		'attributes'        => [ 'autocomplete' => 'email' ],
		'sanitize_callback' => fn( $value ) => sanitize_email( $value ),
		'validate_callback' => fn( $value ) => is_email( $value ) ? null : new \WP_Error( 'com_app_email', __( 'Enter the Gmail address you use in the Concept of Mathematics app.', 'com-core' ) ),
	] );
} );
