<?php
/**
 * Uninstall TierCart.
 *
 * @package TierCart
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$tiercart_delete_data = 'yes' === get_option( 'tiercart_delete_data', 'no' );

// Options are always removed.
$tiercart_options = array(
	'tiercart_show_table',
	'tiercart_table_title',
	'tiercart_show_nudge',
	'tiercart_nudge_text',
	'tiercart_show_savings',
	'tiercart_count_variations',
	'tiercart_delete_data',
);
foreach ( $tiercart_options as $tiercart_option ) {
	delete_option( $tiercart_option );
}

delete_metadata( 'user', 0, 'tiercart_upsell_dismissed', '', true );

if ( $tiercart_delete_data ) {
	// Product meta written by TierCart only.
	delete_post_meta_by_key( '_tiercart_tiers' );
}
