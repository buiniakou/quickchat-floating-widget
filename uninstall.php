<?php
/**
 * Remove the plugin's settings and click counts when it is deleted.
 *
 * @package QuickChatFloatingWidget
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

global $wpdb;
// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.DirectDatabaseQuery.SchemaChange
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}qcw_stats" );
delete_option( 'qcw_settings' );
delete_option( 'qcw_stats_db' );
