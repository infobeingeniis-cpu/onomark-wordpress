<?php
/**
 * Uninstall cleanup for ONOMARK Trademark Check.
 *
 * Removes the plugin options, the rate-limit transients and the product
 * meta written by the WooCommerce tab. Nothing else is touched.
 *
 * @package ONOMARK_Trademark_Check
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// Plugin options (includes the stored API key).
delete_option( 'onomark_tc_options' );

// Rate-limit transients written by the front-end form.
global $wpdb;
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Uninstall cleanup; no other API exists for bulk transient removal.
$wpdb->query(
	$wpdb->prepare(
		"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name from $wpdb, values prepared.
		$wpdb->esc_like( '_transient_onomark_rl_' ) . '%',
		$wpdb->esc_like( '_transient_timeout_onomark_rl_' ) . '%'
	)
);

// Product meta written by the WooCommerce product tab.
foreach ( array( '_onomark_brand_name', '_onomark_last_verdict', '_onomark_last_checked', '_onomark_last_summary' ) as $onomark_tc_meta_key ) {
	delete_post_meta_by_key( $onomark_tc_meta_key );
}
