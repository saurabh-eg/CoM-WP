<?php
/**
 * WP Admin → Enquiries: a standard WordPress list table with "Mark contacted" and "Delete".
 */

namespace ComCore;

defined( 'ABSPATH' ) || exit;

require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';

add_action( 'admin_menu', function () {
	global $wpdb;
	$new    = (int) $wpdb->get_var( "SELECT COUNT(*) FROM " . table() . " WHERE status = 'new'" );
	$bubble = $new ? sprintf( ' <span class="awaiting-mod">%d</span>', $new ) : '';

	add_menu_page( __( 'Enquiries', 'com-core' ), __( 'Enquiries', 'com-core' ) . $bubble, 'manage_options', 'com-enquiries', __NAMESPACE__ . '\render_enquiries_page', 'dashicons-email-alt', 26 );
} );

function render_enquiries_page(): void {
	$list = new Enquiries_Table();
	$list->prepare_items();
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Enquiries', 'com-core' ); ?></h1>
		<?php if ( isset( $_GET['updated'] ) ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Enquiry updated.', 'com-core' ); ?></p></div>
		<?php endif; ?>
		<?php $list->display(); ?>
	</div>
	<?php
}

// Row actions are links to admin-post.php, protected by a nonce and a capability check.
add_action( 'admin_post_com_enquiry_status', function () {
	$id     = absint( $_GET['id'] ?? 0 );
	$status = sanitize_key( $_GET['status'] ?? '' );

	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to do this.', 'com-core' ), 403 );
	}
	check_admin_referer( "com_enquiry_status_{$id}" );

	global $wpdb;
	if ( 'delete' === $status ) {
		$wpdb->delete( table(), [ 'id' => $id ], [ '%d' ] );
	} elseif ( in_array( $status, [ 'new', 'contacted' ], true ) ) {
		$wpdb->update( table(), [ 'status' => $status ], [ 'id' => $id ], [ '%s' ], [ '%d' ] );
	}

	wp_safe_redirect( admin_url( 'admin.php?page=com-enquiries&updated=1' ) );
	exit;
} );

class Enquiries_Table extends \WP_List_Table {
	public function __construct() {
		parent::__construct( [ 'singular' => 'enquiry', 'plural' => 'enquiries', 'ajax' => false ] );
	}

	public function get_columns(): array {
		return [
			'name'       => __( 'Name', 'com-core' ),
			'phone'      => __( 'Mobile', 'com-core' ),
			'level'      => __( 'Class', 'com-core' ),
			'message'    => __( 'Message', 'com-core' ),
			'status'     => __( 'Status', 'com-core' ),
			'created_at' => __( 'Received', 'com-core' ),
		];
	}

	public function prepare_items(): void {
		global $wpdb;
		$per_page = 20;
		$offset   = ( $this->get_pagenum() - 1 ) * $per_page;

		$this->_column_headers = [ $this->get_columns(), [], [] ];
		$this->items           = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . table() . ' ORDER BY id DESC LIMIT %d OFFSET %d', $per_page, $offset ), ARRAY_A );
		$this->set_pagination_args( [ 'total_items' => (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . table() ), 'per_page' => $per_page ] );
	}

	public function no_items(): void {
		esc_html_e( 'No enquiries yet.', 'com-core' );
	}

	protected function column_default( $item, $column_name ) {
		return esc_html( $item[ $column_name ] ?? '' );
	}

	protected function column_name( array $item ): string {
		$link = fn( string $status, string $label ) => sprintf(
			'<a href="%s">%s</a>',
			esc_url( wp_nonce_url( admin_url( "admin-post.php?action=com_enquiry_status&id={$item['id']}&status={$status}" ), "com_enquiry_status_{$item['id']}" ) ),
			esc_html( $label )
		);

		$actions = 'new' === $item['status']
			? [ 'contacted' => $link( 'contacted', __( 'Mark contacted', 'com-core' ) ) ]
			: [ 'new' => $link( 'new', __( 'Mark as new', 'com-core' ) ) ];
		$actions['trash'] = $link( 'delete', __( 'Delete', 'com-core' ) );

		return '<strong>' . esc_html( $item['name'] ) . '</strong>' . $this->row_actions( $actions );
	}

	protected function column_phone( array $item ): string {
		return sprintf( '<a href="tel:+91%1$s">%1$s</a>', esc_html( $item['phone'] ) );
	}

	protected function column_level( array $item ): string {
		return esc_html( LEVELS[ $item['level'] ] ?? $item['level'] );
	}

	protected function column_message( array $item ): string {
		return nl2br( esc_html( $item['message'] ) );
	}

	protected function column_status( array $item ): string {
		return 'new' === $item['status'] ? '<strong>' . esc_html__( 'New', 'com-core' ) . '</strong>' : esc_html__( 'Contacted', 'com-core' );
	}

	protected function column_created_at( array $item ): string {
		return esc_html( wp_date( 'j M Y, g:i a', strtotime( $item['created_at'] . ' UTC' ) ) );
	}
}
