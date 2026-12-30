<?php
/**
 * Plugin Name:       KlaraPass EU Compliance
 * Description:       Zero-JS EU GPSR (Reg. 2023/988) product safety disclosures, automatic 30-day EU Omnibus prior-price tracking (Dir. 2019/2161), EU withdrawal link helper, and optional 12-language GS1 Digital Product Passport sync for WooCommerce.
 * Version:           1.0.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            KlaraPass
 * Author URI:        https://klarapass.com
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       klarapass-eu-compliance
 * Requires Plugins:  woocommerce
 * WC requires at least: 7.0
 * WC tested up to:   9.8
 *
 * @package KlaraPass_EU_Compliance
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'KLARAPASS_EU_VERSION', '1.0.0' );
define( 'KLARAPASS_EU_PLUGIN_FILE', __FILE__ );
define( 'KLARAPASS_EU_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'KLARAPASS_EU_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'KLARAPASS_EU_API_BASE', 'https://klarapass.com' );

/**
 * Declare WooCommerce HPOS (High-Performance Order Storage) compatibility.
 */
add_action(
	'before_woocommerce_init',
	function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
				'custom_order_tables',
				__FILE__,
				true
			);
		}
	}
);

require_once KLARAPASS_EU_PLUGIN_DIR . 'includes/class-klarapass-api.php';
require_once KLARAPASS_EU_PLUGIN_DIR . 'includes/class-klarapass-settings.php';
require_once KLARAPASS_EU_PLUGIN_DIR . 'includes/class-klarapass-product-meta.php';
require_once KLARAPASS_EU_PLUGIN_DIR . 'includes/class-klarapass-frontend.php';

/**
 * Initialize plugin components once all plugins are loaded.
 */
function klarapass_eu_bootstrap() {
	if ( ! class_exists( 'WooCommerce' ) ) {
		add_action( 'admin_notices', 'klarapass_eu_missing_woocommerce_notice' );
		return;
	}

	KlaraPass_EU_Settings::init();
	KlaraPass_EU_Product_Meta::init();
	KlaraPass_EU_Frontend::init();
}
add_action( 'plugins_loaded', 'klarapass_eu_bootstrap' );

/**
 * Admin notice displayed if WooCommerce is not active.
 */
function klarapass_eu_missing_woocommerce_notice() {
	if ( ! current_user_can( 'activate_plugins' ) ) {
		return;
	}
	echo '<div class="notice notice-warning"><p>';
	echo esc_html__(
		'KlaraPass EU Compliance requires WooCommerce to be installed and active.',
		'klarapass-eu-compliance'
	);
	echo '</p></div>';
}

/**
 * Retrieve plugin settings merged with safe defaults.
 *
 * @return array<string, mixed>
 */
function klarapass_eu_get_settings() {
	$defaults = array(
		'api_key'                  => '',
		'enable_cloud_omnibus'     => 0,
		'show_gpsr_box'            => 1,
		'gpsr_box_open_default'    => 0,
		'show_omnibus_badge'       => 1,
		'show_withdrawal_link'     => 0,
		'withdrawal_url'           => '',
		'manufacturer_name'        => '',
		'manufacturer_address'     => '',
		'manufacturer_email'       => '',
		'eu_rp_name'               => '',
		'eu_rp_address'            => '',
		'eu_rp_email'              => '',
		'default_safety_note'      => '',
	);

	$saved = get_option( 'klarapass_eu_settings', array() );
	if ( ! is_array( $saved ) ) {
		$saved = array();
	}

	return wp_parse_args( $saved, $defaults );
}

/**
 * Add direct Settings link on the WordPress Plugins list table.
 *
 * @param array<int, string> $links Existing action links.
 * @return array<int, string>
 */
function klarapass_eu_plugin_action_links( $links ) {
	$settings_url = admin_url( 'admin.php?page=klarapass-eu-compliance' );
	$custom_link  = sprintf(
		'<a href="%s">%s</a>',
		esc_url( $settings_url ),
		esc_html__( 'Settings', 'klarapass-eu-compliance' )
	);
	array_unshift( $links, $custom_link );
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'klarapass_eu_plugin_action_links' );
