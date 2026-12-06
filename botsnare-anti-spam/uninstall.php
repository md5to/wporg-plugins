<?php
/**
 * Uninstall BotSnare Anti-Spam: drop the journal table and options.
 *
 * @package BotSnare
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;

foreach ( array( 'botsnare_options', 'botsnare_db_version', 'botsnare_passed' ) as $botsnare_option ) {
	delete_option( $botsnare_option );
}
wp_clear_scheduled_hook( 'botsnare_purge_journal' );

// Reason notes stored on comments sent to Spam.
delete_metadata( 'comment', 0, '_botsnare_reason', '', true );

// phpcs:ignore WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}botsnare_journal" );
// Rate-limit transients.
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s", $wpdb->esc_like( '_transient_botsnare_rl_' ) . '%', $wpdb->esc_like( '_transient_timeout_botsnare_rl_' ) . '%' ) );
