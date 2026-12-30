<?php
/**
 * Uninstall cleanup for KlaraPass EU Compliance for WooCommerce.
 *
 * @package KlaraPass_EU_Compliance
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'klarapass_eu_settings' );
delete_option( 'klarapass_eu_synced_passports' );
delete_option( 'klarapass_eu_workspace_meta' );
delete_transient( 'klarapass_eu_sync_notice' );
