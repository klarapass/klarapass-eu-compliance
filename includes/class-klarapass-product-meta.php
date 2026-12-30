<?php
/**
 * Per-product EU GPSR / DPP WooCommerce Product Data tab and local 30-day EU Omnibus price tracker.
 *
 * @package KlaraPass_EU_Compliance
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class KlaraPass_EU_Product_Meta {

	/**
	 * Register WooCommerce product editor and price update hooks.
	 */
	public static function init() {
		add_filter( 'woocommerce_product_data_tabs', array( __CLASS__, 'add_product_data_tab' ) );
		add_action( 'woocommerce_product_data_panels', array( __CLASS__, 'render_product_data_panel' ) );
		add_action( 'woocommerce_admin_process_product_object', array( __CLASS__, 'save_product_meta' ) );
		add_action( 'woocommerce_update_product', array( __CLASS__, 'record_price_observation' ), 20, 2 );
	}

	/**
	 * Add "EU GPSR & DPP" tab inside WooCommerce Product Data metabox.
	 *
	 * @param array<string, mixed> $tabs Existing WooCommerce product tabs.
	 * @return array<string, mixed>
	 */
	public static function add_product_data_tab( $tabs ) {
		$tabs['klarapass_eu_gpsr'] = array(
			'label'    => __( 'EU GPSR & DPP', 'klarapass-eu-compliance' ),
			'target'   => 'klarapass_eu_gpsr_product_data',
			'class'    => array(),
			'priority' => 80,
		);
		return $tabs;
	}

	/**
	 * Render product-level EU GPSR & Digital Product Passport override fields.
	 */
	public static function render_product_data_panel() {
		global $post;
		if ( ! $post ) {
			return;
		}
		$product = wc_get_product( $post->ID );
		if ( ! $product ) {
			return;
		}

		echo '<div id="klarapass_eu_gpsr_product_data" class="panel woocommerce_options_panel">';
		wp_nonce_field( 'klarapass_eu_save_product_meta', 'klarapass_eu_product_meta_nonce' );

		echo '<div class="options_group">';
		woocommerce_wp_text_input(
			array(
				'id'          => '_klarapass_eu_gtin',
				'label'       => __( 'GTIN / EAN-13 / GTIN-14', 'klarapass-eu-compliance' ),
				'placeholder' => '08691234567890',
				'desc_tip'    => true,
				'description' => __( 'Used to auto-match your synced KlaraPass 12-language GS1 Digital Product Passport.', 'klarapass-eu-compliance' ),
				'value'       => (string) $product->get_meta( '_klarapass_eu_gtin' ),
			)
		);

		woocommerce_wp_text_input(
			array(
				'id'          => '_klarapass_eu_passport_url',
				'label'       => __( 'Digital Passport URL (Optional)', 'klarapass-eu-compliance' ),
				'placeholder' => 'https://klarapass.com/01/08691234567890',
				'desc_tip'    => true,
				'description' => __( 'Leave blank to auto-link by GTIN from synced KlaraPass passports.', 'klarapass-eu-compliance' ),
				'value'       => (string) $product->get_meta( '_klarapass_eu_passport_url' ),
			)
		);

		woocommerce_wp_text_input(
			array(
				'id'          => '_klarapass_eu_batch_lot',
				'label'       => __( 'Batch / Lot / Serial Number', 'klarapass-eu-compliance' ),
				'placeholder' => 'LOT-2026-04',
				'value'       => (string) $product->get_meta( '_klarapass_eu_batch_lot' ),
			)
		);

		woocommerce_wp_checkbox(
			array(
				'id'          => '_klarapass_eu_france_triman',
				'label'       => __( 'France Triman / Info-Tri', 'klarapass-eu-compliance' ),
				'description' => __( 'Display France AGEC Triman sorting notice for this product.', 'klarapass-eu-compliance' ),
				'value'       => 'yes' === $product->get_meta( '_klarapass_eu_france_triman' ) ? 'yes' : 'no',
			)
		);
		echo '</div>';

		echo '<div class="options_group">';
		woocommerce_wp_textarea_input(
			array(
				'id'          => '_klarapass_eu_safety_warning',
				'label'       => __( 'Product Safety Warnings', 'klarapass-eu-compliance' ),
				'placeholder' => __( 'Leave empty to use the store default safety warning.', 'klarapass-eu-compliance' ),
				'value'       => (string) $product->get_meta( '_klarapass_eu_safety_warning' ),
			)
		);

		woocommerce_wp_text_input(
			array(
				'id'          => '_klarapass_eu_manufacturer_override',
				'label'       => __( 'Manufacturer Override (Optional)', 'klarapass-eu-compliance' ),
				'placeholder' => __( 'Leave empty to use store default Manufacturer', 'klarapass-eu-compliance' ),
				'value'       => (string) $product->get_meta( '_klarapass_eu_manufacturer_override' ),
			)
		);

		woocommerce_wp_text_input(
			array(
				'id'          => '_klarapass_eu_rp_override',
				'label'       => __( 'EU Rep Override (Optional)', 'klarapass-eu-compliance' ),
				'placeholder' => __( 'Leave empty to use store default EU Responsible Person', 'klarapass-eu-compliance' ),
				'value'       => (string) $product->get_meta( '_klarapass_eu_rp_override' ),
			)
		);
		echo '</div>';

		$lowest_30d = self::get_lowest_prior_30d_price( $product );
		if ( null !== $lowest_30d ) {
			echo '<div class="options_group"><p class="form-field">';
			echo '<label>' . esc_html__( 'EU Omnibus 30-Day Lowest Price', 'klarapass-eu-compliance' ) . '</label>';
			echo '<strong>' . wp_kses_post( wc_price( $lowest_30d ) ) . '</strong>';
			echo '</p></div>';
		}

		echo '</div>';
	}

	/**
	 * Save sanitized product-level EU GPSR & DPP fields using WooCommerce CRUD.
	 *
	 * @param WC_Product $product WooCommerce product object.
	 */
	public static function save_product_meta( $product ) {
		if ( ! isset( $_POST['klarapass_eu_product_meta_nonce'] ) ) {
			return;
		}
		$nonce = sanitize_text_field( wp_unslash( $_POST['klarapass_eu_product_meta_nonce'] ) );
		if ( ! wp_verify_nonce( $nonce, 'klarapass_eu_save_product_meta' ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $product->get_id() ) ) {
			return;
		}

		$gtin_raw = isset( $_POST['_klarapass_eu_gtin'] ) ? sanitize_text_field( wp_unslash( $_POST['_klarapass_eu_gtin'] ) ) : '';
		$gtin     = preg_replace( '/\D+/', '', $gtin_raw );
		$product->update_meta_data( '_klarapass_eu_gtin', $gtin );

		$passport_url = isset( $_POST['_klarapass_eu_passport_url'] ) ? esc_url_raw( trim( (string) wp_unslash( $_POST['_klarapass_eu_passport_url'] ) ) ) : '';
		$product->update_meta_data( '_klarapass_eu_passport_url', $passport_url );

		$batch_lot = isset( $_POST['_klarapass_eu_batch_lot'] ) ? sanitize_text_field( wp_unslash( $_POST['_klarapass_eu_batch_lot'] ) ) : '';
		$product->update_meta_data( '_klarapass_eu_batch_lot', $batch_lot );

		$triman = isset( $_POST['_klarapass_eu_france_triman'] ) ? 'yes' : 'no';
		$product->update_meta_data( '_klarapass_eu_france_triman', $triman );

		$safety = isset( $_POST['_klarapass_eu_safety_warning'] ) ? sanitize_textarea_field( wp_unslash( $_POST['_klarapass_eu_safety_warning'] ) ) : '';
		$product->update_meta_data( '_klarapass_eu_safety_warning', $safety );

		$mfr_override = isset( $_POST['_klarapass_eu_manufacturer_override'] ) ? sanitize_text_field( wp_unslash( $_POST['_klarapass_eu_manufacturer_override'] ) ) : '';
		$product->update_meta_data( '_klarapass_eu_manufacturer_override', $mfr_override );

		$rp_override = isset( $_POST['_klarapass_eu_rp_override'] ) ? sanitize_text_field( wp_unslash( $_POST['_klarapass_eu_rp_override'] ) ) : '';
		$product->update_meta_data( '_klarapass_eu_rp_override', $rp_override );
	}

	/**
	 * Record timestamped EU Omnibus 30-day price history whenever a product is updated.
	 *
	 * @param int             $product_id WooCommerce product ID.
	 * @param WC_Product|null $product    Product instance.
	 */
	public static function record_price_observation( $product_id, $product = null ) {
		static $in_progress = array();
		if ( ! empty( $in_progress[ $product_id ] ) ) {
			return;
		}
		$in_progress[ $product_id ] = true;

		if ( ! $product instanceof WC_Product ) {
			$product = wc_get_product( $product_id );
		}
		if ( ! $product ) {
			unset( $in_progress[ $product_id ] );
			return;
		}

		$raw_price = $product->get_price();
		if ( '' === $raw_price || ! is_numeric( $raw_price ) ) {
			unset( $in_progress[ $product_id ] );
			return;
		}

		$price = round( (float) $raw_price, 2 );
		$now   = time();

		$history = $product->get_meta( '_klarapass_eu_price_history', true );
		if ( ! is_array( $history ) ) {
			$history = array();
		}

		// Keep 90 days of local history (max 120 entries per product) and deduplicate unchanged consecutive prices.
		$cutoff   = $now - ( 90 * DAY_IN_SECONDS );
		$filtered = array();
		foreach ( $history as $entry ) {
			if ( is_array( $entry ) && isset( $entry['ts'], $entry['price'] ) && (int) $entry['ts'] >= $cutoff ) {
				$filtered[] = array(
					'ts'    => (int) $entry['ts'],
					'price' => round( (float) $entry['price'], 2 ),
				);
			}
		}

		$last_entry = ! empty( $filtered ) ? end( $filtered ) : null;
		$changed    = ! $last_entry || abs( (float) $last_entry['price'] - $price ) >= 0.005;

		if ( $changed ) {
			$filtered[] = array(
				'ts'    => $now,
				'price' => $price,
			);
			if ( count( $filtered ) > 120 ) {
				$filtered = array_slice( $filtered, -120 );
			}
			update_post_meta( $product_id, '_klarapass_eu_price_history', $filtered );

			// Opt-in SHA-256 cloud sealing if merchant enabled KlaraPass Cloud Omnibus sync.
			$settings = klarapass_eu_get_settings();
			if ( ! empty( $settings['enable_cloud_omnibus'] ) && ! empty( $settings['api_key'] ) ) {
				$regular = $product->get_regular_price();
				KlaraPass_EU_API::push_omnibus_price(
					$settings['api_key'],
					array(
						'siteDomain'        => wp_parse_url( home_url(), PHP_URL_HOST ),
						'externalProductId' => 'wc_' . $product_id,
						'sku'               => $product->get_sku() ? $product->get_sku() : 'WC-' . $product_id,
						'productTitle'      => $product->get_name(),
						'currency'          => get_woocommerce_currency(),
						'price'             => $price,
						'compareAtPrice'    => is_numeric( $regular ) ? round( (float) $regular, 2 ) : null,
					)
				);
			}
		}

		unset( $in_progress[ $product_id ] );
	}

	/**
	 * Compute the lowest prior price within the past 30 days (EU Omnibus Directive 2019/2161 Art. 6a).
	 *
	 * @param WC_Product $product Product object.
	 * @return float|null
	 */
	public static function get_lowest_prior_30d_price( $product ) {
		$history = $product->get_meta( '_klarapass_eu_price_history', true );
		if ( ! is_array( $history ) || empty( $history ) ) {
			return null;
		}

		$window_start = time() - ( 30 * DAY_IN_SECONDS );
		$lowest       = null;

		foreach ( $history as $entry ) {
			if ( ! is_array( $entry ) || ! isset( $entry['ts'], $entry['price'] ) ) {
				continue;
			}
			if ( (int) $entry['ts'] < $window_start ) {
				continue;
			}
			$p = (float) $entry['price'];
			if ( null === $lowest || $p < $lowest ) {
				$lowest = $p;
			}
		}

		return $lowest;
	}
}
