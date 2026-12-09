<?php
/**
 * Enquiries: a custom table, the [com_enquiry_form] shortcode, and the form handler.
 * The form posts to admin-post.php, the handler validates and saves, then redirects back
 * (Post/Redirect/Get, so refreshing the page never submits twice).
 */

namespace ComCore;

defined( 'ABSPATH' ) || exit;

const LEVELS = [
	'class-11' => 'Class 11',
	'class-12' => 'Class 12',
	'jee'      => 'JEE Main & Advanced / Dropper',
];

function table(): string {
	global $wpdb;
	return $wpdb->prefix . 'com_enquiries';
}

/** Create or update the table. dbDelta compares this definition with the live table. */
function install_table(): void {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';

	dbDelta( 'CREATE TABLE ' . table() . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		name varchar(100) NOT NULL,
		phone varchar(15) NOT NULL,
		level varchar(20) NOT NULL DEFAULT '',
		message text NOT NULL,
		status varchar(20) NOT NULL DEFAULT 'new',
		created_at datetime NOT NULL,
		PRIMARY KEY  (id),
		KEY status (status)
	) {$wpdb->get_charset_collate()};" );

	update_option( 'com_core_db_version', DB_VERSION );
}

// The activation hook does not run when a plugin is updated, so also compare versions on every load.
add_action( 'plugins_loaded', function () {
	if ( get_option( 'com_core_db_version' ) !== DB_VERSION ) {
		install_table();
	}
} );

/* ---- The form ---- */

add_action( 'wp_enqueue_scripts', function () {
	wp_register_style( 'com-enquiry-form', plugins_url( 'assets/enquiry-form.css', FILE ), [], VERSION );
} );

add_shortcode( 'com_enquiry_form', __NAMESPACE__ . '\render_form' );

function render_form(): string {
	wp_enqueue_style( 'com-enquiry-form' ); // loaded only on pages that use the form

	$status  = sanitize_key( $_GET['enquiry'] ?? '' );
	$level   = sanitize_key( $_GET['level'] ?? '' );
	$notices = [
		'sent'    => [ 'ok', __( 'Thank you! Your enquiry has been sent. Sir will call you back soon.', 'com-core' ) ],
		'invalid' => [ 'error', __( 'Please enter your name, a 10-digit mobile number and your class.', 'com-core' ) ],
		'busy'    => [ 'error', __( 'You just sent an enquiry. Please wait a minute before sending another.', 'com-core' ) ],
		'error'   => [ 'error', __( 'Something went wrong. Please reload the page and try again.', 'com-core' ) ],
	];

	ob_start();
	?>
	<form id="enquiry" class="com-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<?php if ( isset( $notices[ $status ] ) ) : ?>
			<p class="com-form__notice com-form__notice--<?php echo esc_attr( $notices[ $status ][0] ); ?>" role="status"><?php echo esc_html( $notices[ $status ][1] ); ?></p>
		<?php endif; ?>

		<input type="hidden" name="action" value="com_enquiry">
		<?php wp_nonce_field( 'com_enquiry', 'com_nonce' ); ?>

		<p class="com-form__trap" aria-hidden="true">
			<label>Leave this empty <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
		</p>

		<p class="com-form__field">
			<label for="com-name"><?php esc_html_e( 'Your name', 'com-core' ); ?></label>
			<input id="com-name" name="name" type="text" required minlength="2" maxlength="100" autocomplete="name">
		</p>

		<p class="com-form__field">
			<label for="com-phone"><?php esc_html_e( 'Mobile number', 'com-core' ); ?></label>
			<input id="com-phone" name="phone" type="tel" required maxlength="15" inputmode="tel" autocomplete="tel" placeholder="<?php esc_attr_e( '10-digit number', 'com-core' ); ?>">
		</p>

		<p class="com-form__field">
			<label for="com-level"><?php esc_html_e( 'Class', 'com-core' ); ?></label>
			<select id="com-level" name="level" required>
				<option value=""><?php esc_html_e( 'Choose your class', 'com-core' ); ?></option>
				<?php foreach ( LEVELS as $key => $label ) : ?>
					<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $level, $key ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
		</p>

		<p class="com-form__field">
			<label for="com-message"><?php esc_html_e( 'Message', 'com-core' ); ?> <span><?php esc_html_e( '(optional)', 'com-core' ); ?></span></label>
			<textarea id="com-message" name="message" rows="4" maxlength="1000"></textarea>
		</p>

		<button type="submit" class="com-form__submit"><?php esc_html_e( 'Send enquiry', 'com-core' ); ?></button>
	</form>
	<?php
	return ob_get_clean();
}

/* ---- The handler: admin-post.php?action=com_enquiry ---- */

add_action( 'admin_post_nopriv_com_enquiry', __NAMESPACE__ . '\handle_enquiry' ); // visitors (logged out)
add_action( 'admin_post_com_enquiry', __NAMESPACE__ . '\handle_enquiry' );        // logged-in users

function handle_enquiry(): void {
	if ( ! wp_verify_nonce( wp_unslash( $_POST['com_nonce'] ?? '' ), 'com_enquiry' ) ) {
		redirect_back( 'error' );
	}
	if ( ! empty( $_POST['website'] ) ) {
		redirect_back( 'sent' ); // a bot filled the hidden field: pretend it worked, save nothing
	}

	$throttle = 'com_enquiry_' . md5( $_SERVER['REMOTE_ADDR'] ?? '' );
	if ( get_transient( $throttle ) ) {
		redirect_back( 'busy' );
	}

	$name    = sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) );
	$phone   = preg_replace( '/^(91|0)(?=\d{10}$)/', '', preg_replace( '/\D/', '', wp_unslash( $_POST['phone'] ?? '' ) ) );
	$level   = sanitize_key( wp_unslash( $_POST['level'] ?? '' ) );
	$message = sanitize_textarea_field( wp_unslash( $_POST['message'] ?? '' ) );

	if ( mb_strlen( $name ) < 2 || mb_strlen( $name ) > 100 || ! preg_match( '/^[6-9]\d{9}$/', $phone ) || ! isset( LEVELS[ $level ] ) || mb_strlen( $message ) > 1000 ) {
		redirect_back( 'invalid' );
	}

	global $wpdb;
	$saved = $wpdb->insert(
		table(),
		[ 'name' => $name, 'phone' => $phone, 'level' => $level, 'message' => $message, 'created_at' => current_time( 'mysql', true ) ],
		[ '%s', '%s', '%s', '%s', '%s' ]
	);
	if ( ! $saved ) {
		redirect_back( 'error' );
	}

	set_transient( $throttle, 1, MINUTE_IN_SECONDS );

	wp_mail(
		get_option( 'admin_email' ),
		sprintf( 'New enquiry from %s', $name ),
		sprintf( "Name: %s\nMobile: %s\nClass: %s\n\n%s\n\nAll enquiries: %s", $name, $phone, LEVELS[ $level ], $message, admin_url( 'admin.php?page=com-enquiries' ) )
	);

	redirect_back( 'sent' );
}

function redirect_back( string $status ): never {
	$page = remove_query_arg( 'enquiry', wp_get_referer() ?: home_url( '/contact/' ) );
	wp_safe_redirect( add_query_arg( 'enquiry', $status, $page ) . '#enquiry' );
	exit;
}
