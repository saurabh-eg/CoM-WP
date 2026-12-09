<?php
/**
 * Runs only when the plugin is DELETED from Plugins (not on deactivate): remove its table and option.
 * Courses are normal posts and are kept, like any content.
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

global $wpdb;
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}com_enquiries" );
delete_option( 'com_core_db_version' );
