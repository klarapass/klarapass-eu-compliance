<?php
/**
 * Zero-JS storefront rendering for EU GPSR product safety, 30-day EU Omnibus badge, and GS1 Digital Product Passport.
 *
 * @package KlaraPass_EU_Compliance
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class KlaraPass_EU_Frontend {

	/**
	 * Register WooCommerce frontend hooks and shortcode.
	 */
	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_styles' ) );
		add_action( 'woocommerce_single_product_summary', array( __CLASS__, 'render_omnibus_prior_price' ), 12 );
		add_action( 'woocommerce_single_product_summary', array( __CLASS__, 'render_gpsr_accordion' ), 35 );
		add_shortcode( 'klarapass_eu_passport', array( __CLASS__, 'shortcode_passport_box' ) );
	}

	/**
	 * Enqueue tiny CSS stylesheet on WooCommerce product pages only (Zero JS).
	 */
	public static function enqueue_styles() {
		if ( ! function_exists( 'is_product' ) || ! is_product() ) {
			return;
		}
		wp_enqueue_style(
			'klarapass-eu-frontend',
			KLARAPASS_EU_PLUGIN_URL . 'assets/css/klarapass-frontend.css',
			array(),
			KLARAPASS_EU_VERSION
		);
	}

	/**
	 * Render EU Omnibus 30-day lowest prior price notice directly below discounted prices.
	 */
	public static function render_omnibus_prior_price() {
		global $product;
		if ( ! $product instanceof WC_Product || ! $product->is_on_sale() ) {
			return;
		}

		$settings = klarapass_eu_get_settings();
		if ( empty( $settings['show_omnibus_badge'] ) ) {
			return;
		}

		$lowest = KlaraPass_EU_Product_Meta::get_lowest_prior_30d_price( $product );
		if ( null === $lowest ) {
			$regular = $product->get_regular_price();
			if ( is_numeric( $regular ) ) {
				$lowest = (float) $regular;
			}
		}

		if ( null === $lowest ) {
			return;
		}

		echo '<p class="klarapass-eu-omnibus-note">';
		echo esc_html__( 'Lowest price in the last 30 days (EU Omnibus): ', 'klarapass-eu-compliance' );
		echo '<strong>' . wp_kses_post( wc_price( $lowest ) ) . '</strong>';
		echo '</p>';
	}

	/**
	 * Render Zero-JS HTML5 <details> EU GPSR & Digital Product Passport panel on single product pages.
	 */
	public static function render_gpsr_accordion() {
		global $product;
		if ( ! $product instanceof WC_Product ) {
			return;
		}
		$settings = klarapass_eu_get_settings();
		if ( empty( $settings['show_gpsr_box'] ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside build_gpsr_box_html().
		echo self::build_gpsr_box_html( $product, $settings );
	}

	/**
	 * Shortcode [klarapass_eu_passport] for custom page builders (Elementor, Bricks, Block themes).
	 *
	 * @param array<string, mixed> $atts Shortcode attributes.
	 * @return string
	 */
	public static function shortcode_passport_box( $atts = array() ) {
		$atts = shortcode_atts(
			array(
				'product_id' => 0,
			),
			$atts,
			'klarapass_eu_passport'
		);

		$product = absint( $atts['product_id'] ) > 0
			? wc_get_product( absint( $atts['product_id'] ) )
			: wc_get_product( get_the_ID() );

		if ( ! $product instanceof WC_Product ) {
			return '';
		}

		wp_enqueue_style(
			'klarapass-eu-frontend',
			KLARAPASS_EU_PLUGIN_URL . 'assets/css/klarapass-frontend.css',
			array(),
			KLARAPASS_EU_VERSION
		);

		return self::build_gpsr_box_html( $product, klarapass_eu_get_settings() );
	}

	/**
	 * Build escaped Zero-JS HTML markup for EU GPSR & Digital Product Passport box.
	 *
	 * @param WC_Product           $product  WooCommerce product.
	 * @param array<string, mixed> $settings Plugin settings.
	 * @return string
	 */
	private static function build_gpsr_box_html( $product, $settings ) {
		$gtin_raw    = preg_replace( '/\D+/', '', (string) $product->get_meta( '_klarapass_eu_gtin' ) );
		$gtin14      = '' !== $gtin_raw ? str_pad( $gtin_raw, 14, '0', STR_PAD_LEFT ) : '';
		$synced      = get_option( 'klarapass_eu_synced_passports', array() );
		$cloud_match = ( '' !== $gtin14 && is_array( $synced ) && isset( $synced[ $gtin14 ] ) ) ? $synced[ $gtin14 ] : null;

		$mfr_override = trim( (string) $product->get_meta( '_klarapass_eu_manufacturer_override' ) );
		$rp_override  = trim( (string) $product->get_meta( '_klarapass_eu_rp_override' ) );
		$safety_note  = trim( (string) $product->get_meta( '_klarapass_eu_safety_warning' ) );
		$batch_lot    = trim( (string) $product->get_meta( '_klarapass_eu_batch_lot' ) );
		$triman       = 'yes' === $product->get_meta( '_klarapass_eu_france_triman' );

		$mfr_name  = '' !== $mfr_override ? $mfr_override : ( $cloud_match['manufacturer']['legalName'] ?? $settings['manufacturer_name'] );
		$mfr_addr  = isset( $cloud_match['manufacturer']['streetAddress'] )
			? trim( $cloud_match['manufacturer']['streetAddress'] . ', ' . ( $cloud_match['manufacturer']['postalCode'] ?? '' ) . ' ' . ( $cloud_match['manufacturer']['city'] ?? '' ) . ' (' . ( $cloud_match['manufacturer']['countryCode'] ?? '' ) . ')' )
			: $settings['manufacturer_address'];
		$mfr_email = $cloud_match['manufacturer']['email'] ?? $settings['manufacturer_email'];

		$rp_name  = '' !== $rp_override ? $rp_override : ( $cloud_match['euResponsiblePerson']['legalName'] ?? $settings['eu_rp_name'] );
		$rp_addr  = isset( $cloud_match['euResponsiblePerson']['streetAddress'] )
			? trim( $cloud_match['euResponsiblePerson']['streetAddress'] . ', ' . ( $cloud_match['euResponsiblePerson']['postalCode'] ?? '' ) . ' ' . ( $cloud_match['euResponsiblePerson']['city'] ?? '' ) . ' (' . ( $cloud_match['euResponsiblePerson']['countryCode'] ?? '' ) . ')' )
			: $settings['eu_rp_address'];
		$rp_email = $cloud_match['euResponsiblePerson']['email'] ?? $settings['eu_rp_email'];

		if ( '' === $safety_note ) {
			$safety_note = (string) $settings['default_safety_note'];
		}

		$passport_url = trim( (string) $product->get_meta( '_klarapass_eu_passport_url' ) );
		if ( '' === $passport_url && ! empty( $cloud_match['passportUrl'] ) ) {
			$passport_url = (string) $cloud_match['passportUrl'];
		}

		if ( '' === $mfr_name && '' === $rp_name && '' === $safety_note && '' === $passport_url ) {
			return '';
		}

		ob_start();
		?>
		<details class="klarapass-eu-gpsr-box"<?php echo ! empty( $settings['gpsr_box_open_default'] ) ? ' open="open"' : ''; ?>>
			<summary class="klarapass-eu-gpsr-summary">
				<span><?php echo esc_html__( 'EU Product Safety (GPSR) & Digital Passport', 'klarapass-eu-compliance' ); ?></span>
				<span class="klarapass-eu-badge"><?php echo esc_html__( 'EU 2023/988', 'klarapass-eu-compliance' ); ?></span>
			</summary>
			<div class="klarapass-eu-gpsr-body">
				<?php if ( '' !== $mfr_name ) : ?>
					<div class="klarapass-eu-row">
						<strong><?php echo esc_html__( 'Manufacturer (GPSR Art. 19a):', 'klarapass-eu-compliance' ); ?></strong>
						<span><?php echo esc_html( (string) $mfr_name ); ?></span>
						<?php if ( '' !== $mfr_addr ) : ?>
							<div class="klarapass-eu-sub"><?php echo esc_html( (string) $mfr_addr ); ?></div>
						<?php endif; ?>
						<?php if ( '' !== $mfr_email ) : ?>
							<div class="klarapass-eu-sub"><a href="mailto:<?php echo esc_attr( (string) $mfr_email ); ?>"><?php echo esc_html( (string) $mfr_email ); ?></a></div>
						<?php endif; ?>
					</div>
				<?php endif; ?>

				<?php if ( '' !== $rp_name ) : ?>
					<div class="klarapass-eu-row">
						<strong><?php echo esc_html__( 'EU Responsible Person (GPSR Art. 19b):', 'klarapass-eu-compliance' ); ?></strong>
						<span><?php echo esc_html( (string) $rp_name ); ?></span>
						<?php if ( '' !== $rp_addr ) : ?>
							<div class="klarapass-eu-sub"><?php echo esc_html( (string) $rp_addr ); ?></div>
						<?php endif; ?>
						<?php if ( '' !== $rp_email ) : ?>
							<div class="klarapass-eu-sub"><a href="mailto:<?php echo esc_attr( (string) $rp_email ); ?>"><?php echo esc_html( (string) $rp_email ); ?></a></div>
						<?php endif; ?>
					</div>
				<?php endif; ?>

				<?php if ( '' !== $gtin14 || '' !== $batch_lot || $product->get_sku() ) : ?>
					<div class="klarapass-eu-row">
						<strong><?php echo esc_html__( 'Product Identification (Art. 19c):', 'klarapass-eu-compliance' ); ?></strong>
						<div class="klarapass-eu-sub">
							<?php
							$ids = array();
							if ( $product->get_sku() ) {
								$ids[] = 'SKU: ' . $product->get_sku();
							}
							if ( '' !== $gtin14 ) {
								$ids[] = 'GTIN-14: ' . $gtin14;
							}
							if ( '' !== $batch_lot ) {
								$ids[] = 'Batch/Lot: ' . $batch_lot;
							}
							echo esc_html( implode( ' · ', $ids ) );
							?>
						</div>
					</div>
				<?php endif; ?>

				<?php if ( '' !== $safety_note ) : ?>
					<div class="klarapass-eu-row">
						<strong><?php echo esc_html__( 'Safety Information & Warnings (Art. 19d):', 'klarapass-eu-compliance' ); ?></strong>
						<div class="klarapass-eu-sub"><?php echo esc_html( $safety_note ); ?></div>
					</div>
				<?php endif; ?>

				<?php if ( $triman || ! empty( $cloud_match['franceTrimanEnabled'] ) ) : ?>
					<div class="klarapass-eu-row">
						<strong><?php echo esc_html__( 'France Triman / Info-Tri (AGEC Law):', 'klarapass-eu-compliance' ); ?></strong>
						<div class="klarapass-eu-sub">
							<?php echo esc_html__( 'Product and packaging subject to separate sorting instructions in France (quefairedemesdechets.gouv.fr).', 'klarapass-eu-compliance' ); ?>
						</div>
					</div>
				<?php endif; ?>

				<?php if ( '' !== $passport_url ) : ?>
					<div class="klarapass-eu-actions">
						<a class="klarapass-eu-passport-btn" href="<?php echo esc_url( $passport_url ); ?>" target="_blank" rel="noopener noreferrer">
							<?php echo esc_html__( 'Open 12-Language Digital Product Passport ->', 'klarapass-eu-compliance' ); ?>
						</a>
					</div>
				<?php endif; ?>

				<?php if ( ! empty( $settings['show_withdrawal_link'] ) && ! empty( $settings['withdrawal_url'] ) ) : ?>
					<div class="klarapass-eu-sub klarapass-eu-withdraw">
						<a href="<?php echo esc_url( (string) $settings['withdrawal_url'] ); ?>" target="_blank" rel="noopener noreferrer">
							<?php echo esc_html__( 'Exercise 14-Day EU Right of Withdrawal (Dir. 2023/2673)', 'klarapass-eu-compliance' ); ?>
						</a>
					</div>
				<?php endif; ?>
			</div>
		</details>
		<?php
		return (string) ob_get_clean();
	}
}
