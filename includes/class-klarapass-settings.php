<?php
/**
 * WooCommerce -> KlaraPass EU Compliance admin settings page.
 *
 * @package KlaraPass_EU_Compliance
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class KlaraPass_EU_Settings {

	/**
	 * Register WordPress admin hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'register_submenu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'admin_post_klarapass_eu_sync_passports', array( __CLASS__, 'handle_sync_passports' ) );
	}

	/**
	 * Add submenu page under WooCommerce.
	 */
	public static function register_submenu() {
		add_submenu_page(
			'woocommerce',
			__( 'KlaraPass EU Compliance', 'klarapass-eu-compliance' ),
			__( 'KlaraPass EU Compliance', 'klarapass-eu-compliance' ),
			'manage_woocommerce',
			'klarapass-eu-compliance',
			array( __CLASS__, 'render_page' )
		);
	}

	/**
	 * Register setting option with strict sanitization callback.
	 */
	public static function register_settings() {
		register_setting(
			'klarapass_eu_settings_group',
			'klarapass_eu_settings',
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize_settings' ),
				'default'           => array(),
			)
		);
	}

	/**
	 * Sanitize settings array before saving to wp_options.
	 *
	 * @param mixed $input Raw submitted settings.
	 * @return array<string, mixed>
	 */
	public static function sanitize_settings( $input ) {
		if ( ! is_array( $input ) ) {
			return array();
		}

		return array(
			'api_key'               => isset( $input['api_key'] ) ? sanitize_text_field( trim( (string) $input['api_key'] ) ) : '',
			'enable_cloud_omnibus'  => ! empty( $input['enable_cloud_omnibus'] ) ? 1 : 0,
			'show_gpsr_box'         => ! empty( $input['show_gpsr_box'] ) ? 1 : 0,
			'gpsr_box_open_default' => ! empty( $input['gpsr_box_open_default'] ) ? 1 : 0,
			'show_omnibus_badge'    => ! empty( $input['show_omnibus_badge'] ) ? 1 : 0,
			'show_withdrawal_link'  => ! empty( $input['show_withdrawal_link'] ) ? 1 : 0,
			'withdrawal_url'        => isset( $input['withdrawal_url'] ) ? esc_url_raw( trim( (string) $input['withdrawal_url'] ) ) : '',
			'manufacturer_name'     => isset( $input['manufacturer_name'] ) ? sanitize_text_field( (string) $input['manufacturer_name'] ) : '',
			'manufacturer_address'  => isset( $input['manufacturer_address'] ) ? sanitize_textarea_field( (string) $input['manufacturer_address'] ) : '',
			'manufacturer_email'    => isset( $input['manufacturer_email'] ) ? sanitize_email( (string) $input['manufacturer_email'] ) : '',
			'eu_rp_name'            => isset( $input['eu_rp_name'] ) ? sanitize_text_field( (string) $input['eu_rp_name'] ) : '',
			'eu_rp_address'         => isset( $input['eu_rp_address'] ) ? sanitize_textarea_field( (string) $input['eu_rp_address'] ) : '',
			'eu_rp_email'           => isset( $input['eu_rp_email'] ) ? sanitize_email( (string) $input['eu_rp_email'] ) : '',
			'default_safety_note'   => isset( $input['default_safety_note'] ) ? sanitize_textarea_field( (string) $input['default_safety_note'] ) : '',
		);
	}

	/**
	 * Handle manual "Test Connection & Sync Passports" admin POST action.
	 */
	public static function handle_sync_passports() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You do not have permission to perform this action.', 'klarapass-eu-compliance' ) );
		}

		check_admin_referer( 'klarapass_eu_sync_nonce' );

		$settings = klarapass_eu_get_settings();
		$result   = KlaraPass_EU_API::fetch_passports( $settings['api_key'] );

		if ( is_wp_error( $result ) ) {
			set_transient(
				'klarapass_eu_sync_notice',
				array(
					'type'    => 'error',
					'message' => $result->get_error_message(),
				),
				60
			);
		} else {
			$passports = isset( $result['passports'] ) && is_array( $result['passports'] ) ? $result['passports'] : array();
			$indexed   = array();
			foreach ( $passports as $p ) {
				if ( ! empty( $p['gtin14'] ) ) {
					$indexed[ sanitize_text_field( (string) $p['gtin14'] ) ] = $p;
				}
			}

			update_option( 'klarapass_eu_synced_passports', $indexed, false );
			update_option(
				'klarapass_eu_workspace_meta',
				array(
					'brand_name'     => isset( $result['workspace']['brandName'] ) ? sanitize_text_field( (string) $result['workspace']['brandName'] ) : '',
					'plan_tier'      => isset( $result['workspace']['planTier'] ) ? sanitize_text_field( (string) $result['workspace']['planTier'] ) : 'free',
					'synced_count'   => count( $indexed ),
					'last_synced_at' => current_time( 'mysql' ),
				),
				false
			);

			set_transient(
				'klarapass_eu_sync_notice',
				array(
					'type'    => 'success',
					'message' => sprintf(
						/* translators: 1: brand name, 2: synced passport count */
						__( 'Connected to KlaraPass workspace "%1$s". Synced %2$d Digital Product Passports.', 'klarapass-eu-compliance' ),
						isset( $result['workspace']['brandName'] ) ? sanitize_text_field( (string) $result['workspace']['brandName'] ) : 'KlaraPass',
						count( $indexed )
					),
				),
				60
			);
		}

		wp_safe_redirect( admin_url( 'admin.php?page=klarapass-eu-compliance' ) );
		exit;
	}

	/**
	 * Render the WooCommerce -> KlaraPass EU Compliance settings page.
	 */
	public static function render_page() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		$settings  = klarapass_eu_get_settings();
		$workspace = get_option( 'klarapass_eu_workspace_meta', array() );
		$notice    = get_transient( 'klarapass_eu_sync_notice' );
		if ( $notice ) {
			delete_transient( 'klarapass_eu_sync_notice' );
		}
		?>
		<div class="wrap">
			<h1><?php echo esc_html__( 'KlaraPass EU GPSR, Omnibus & Digital Product Passport', 'klarapass-eu-compliance' ); ?></h1>
			<p class="description">
				<?php
				echo esc_html__(
					'Display compliant EU GPSR (Reg. 2023/988) Manufacturer & EU Responsible Person details, track 30-day EU Omnibus prior prices (Dir. 2019/2161), and optionally connect KlaraPass Cloud for 12-language GS1 QR Digital Product Passports & SHA-256 Proof CSVs.',
					'klarapass-eu-compliance'
				);
				?>
			</p>

			<?php if ( is_array( $notice ) && ! empty( $notice['message'] ) ) : ?>
				<div class="notice notice-<?php echo 'success' === $notice['type'] ? 'success' : 'error'; ?> is-dismissible">
					<p><?php echo esc_html( (string) $notice['message'] ); ?></p>
				</div>
			<?php endif; ?>

			<?php settings_errors(); ?>

			<form method="post" action="options.php">
				<?php settings_fields( 'klarapass_eu_settings_group' ); ?>

				<h2 class="title"><?php echo esc_html__( '1. Storefront Display & EU Omnibus Settings', 'klarapass-eu-compliance' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php echo esc_html__( 'EU GPSR Safety Box', 'klarapass-eu-compliance' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="klarapass_eu_settings[show_gpsr_box]" value="1" <?php checked( 1, (int) $settings['show_gpsr_box'] ); ?> />
								<?php echo esc_html__( 'Display Zero-JS EU GPSR & Digital Product Passport accordion on product pages', 'klarapass-eu-compliance' ); ?>
							</label>
							<br />
							<label>
								<input type="checkbox" name="klarapass_eu_settings[gpsr_box_open_default]" value="1" <?php checked( 1, (int) $settings['gpsr_box_open_default'] ); ?> />
								<?php echo esc_html__( 'Expand the GPSR safety panel by default', 'klarapass-eu-compliance' ); ?>
							</label>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php echo esc_html__( 'EU Omnibus 30-Day Prior Price', 'klarapass-eu-compliance' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="klarapass_eu_settings[show_omnibus_badge]" value="1" <?php checked( 1, (int) $settings['show_omnibus_badge'] ); ?> />
								<?php echo esc_html__( 'Automatically track price changes locally and show the lowest price from the past 30 days on discounted products (Dir. 2019/2161 Art. 6a)', 'klarapass-eu-compliance' ); ?>
							</label>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php echo esc_html__( 'EU Withdrawal Link (Dir. 2023/2673)', 'klarapass-eu-compliance' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="klarapass_eu_settings[show_withdrawal_link]" value="1" <?php checked( 1, (int) $settings['show_withdrawal_link'] ); ?> />
								<?php echo esc_html__( 'Include a 14-day EU Contract Withdrawal link inside the product compliance box', 'klarapass-eu-compliance' ); ?>
							</label>
							<p>
								<input type="url" class="regular-text" name="klarapass_eu_settings[withdrawal_url]" value="<?php echo esc_attr( (string) $settings['withdrawal_url'] ); ?>" placeholder="https://klarapass.com/withdraw" />
							</p>
							<p class="description">
								<?php echo esc_html__( 'Enter your store withdrawal page URL or use your KlaraPass 2-step EU Withdrawal Portal URL.', 'klarapass-eu-compliance' ); ?>
							</p>
						</td>
					</tr>
				</table>

				<h2 class="title"><?php echo esc_html__( '2. Default EU GPSR Operators (Applied to All Products Unless Overridden)', 'klarapass-eu-compliance' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="kp_mfr_name"><?php echo esc_html__( 'Manufacturer Legal Name (Art. 19a)', 'klarapass-eu-compliance' ); ?></label></th>
						<td><input id="kp_mfr_name" type="text" class="regular-text" name="klarapass_eu_settings[manufacturer_name]" value="<?php echo esc_attr( (string) $settings['manufacturer_name'] ); ?>" placeholder="Acme Studio GmbH" /></td>
					</tr>
					<tr>
						<th scope="row"><label for="kp_mfr_addr"><?php echo esc_html__( 'Manufacturer Postal Address', 'klarapass-eu-compliance' ); ?></label></th>
						<td><textarea id="kp_mfr_addr" rows="2" class="large-text" name="klarapass_eu_settings[manufacturer_address]" placeholder="Street, Postal Code, City, Country"><?php echo esc_textarea( (string) $settings['manufacturer_address'] ); ?></textarea></td>
					</tr>
					<tr>
						<th scope="row"><label for="kp_mfr_email"><?php echo esc_html__( 'Manufacturer Electronic Contact', 'klarapass-eu-compliance' ); ?></label></th>
						<td><input id="kp_mfr_email" type="email" class="regular-text" name="klarapass_eu_settings[manufacturer_email]" value="<?php echo esc_attr( (string) $settings['manufacturer_email'] ); ?>" placeholder="compliance@yourbrand.com" /></td>
					</tr>
					<tr>
						<th scope="row"><label for="kp_rp_name"><?php echo esc_html__( 'EU Responsible Person Name (Art. 19b)', 'klarapass-eu-compliance' ); ?></label></th>
						<td><input id="kp_rp_name" type="text" class="regular-text" name="klarapass_eu_settings[eu_rp_name]" value="<?php echo esc_attr( (string) $settings['eu_rp_name'] ); ?>" placeholder="EU Authorized Rep GmbH" /></td>
					</tr>
					<tr>
						<th scope="row"><label for="kp_rp_addr"><?php echo esc_html__( 'EU Responsible Person Address', 'klarapass-eu-compliance' ); ?></label></th>
						<td><textarea id="kp_rp_addr" rows="2" class="large-text" name="klarapass_eu_settings[eu_rp_address]" placeholder="Friedrichstrasse 123, 10117 Berlin, DE"><?php echo esc_textarea( (string) $settings['eu_rp_address'] ); ?></textarea></td>
					</tr>
					<tr>
						<th scope="row"><label for="kp_rp_email"><?php echo esc_html__( 'EU Responsible Person Email', 'klarapass-eu-compliance' ); ?></label></th>
						<td><input id="kp_rp_email" type="email" class="regular-text" name="klarapass_eu_settings[eu_rp_email]" value="<?php echo esc_attr( (string) $settings['eu_rp_email'] ); ?>" placeholder="gpsr@eurep.eu" /></td>
					</tr>
					<tr>
						<th scope="row"><label for="kp_safety_note"><?php echo esc_html__( 'Default Safety & Warning Statement', 'klarapass-eu-compliance' ); ?></label></th>
						<td><textarea id="kp_safety_note" rows="3" class="large-text" name="klarapass_eu_settings[default_safety_note]" placeholder="<?php echo esc_attr__( 'Use only as intended. Keep packaging away from young children.', 'klarapass-eu-compliance' ); ?>"><?php echo esc_textarea( (string) $settings['default_safety_note'] ); ?></textarea></td>
					</tr>
				</table>

				<h2 class="title"><?php echo esc_html__( '3. Optional KlaraPass Cloud Sync (12-Language GS1 QR Passports & SHA-256 Proof CSV)', 'klarapass-eu-compliance' ); ?></h2>
				<p class="description">
					<?php
					echo esc_html__(
						'This plugin works 100% locally without an account. Optionally connect your free KlaraPass workspace (up to 15 products free) to link 12-language ISO/IEC 18975 GS1 QR Digital Product Passports, SHA-256 sealed 30-day Omnibus Proof CSVs, and 10-file Amazon/Etsy packs.',
						'klarapass-eu-compliance'
					);
					?>
					<a href="https://klarapass.com/login?mode=signup" target="_blank" rel="noopener noreferrer">
						<?php echo esc_html__( 'Create a free KlaraPass account', 'klarapass-eu-compliance' ); ?>
					</a>
				</p>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="kp_api_key"><?php echo esc_html__( 'KlaraPass WooCommerce API Key', 'klarapass-eu-compliance' ); ?></label></th>
						<td>
							<input id="kp_api_key" type="password" class="regular-text" name="klarapass_eu_settings[api_key]" value="<?php echo esc_attr( (string) $settings['api_key'] ); ?>" placeholder="kp_woo_v1...." autocomplete="off" />
							<p class="description">
								<?php echo esc_html__( 'Find this key in KlaraPass Studio -> Billing & Integrations -> WordPress & WooCommerce Integration Key.', 'klarapass-eu-compliance' ); ?>
							</p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php echo esc_html__( 'Cloud Omnibus SHA-256 Sealing', 'klarapass-eu-compliance' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="klarapass_eu_settings[enable_cloud_omnibus]" value="1" <?php checked( 1, (int) $settings['enable_cloud_omnibus'] ); ?> />
								<?php echo esc_html__( 'Send product price updates to KlaraPass Cloud for cryptographic SHA-256 30-day audit sealing (opt-in)', 'klarapass-eu-compliance' ); ?>
							</label>
						</td>
					</tr>
				</table>

				<?php submit_button( __( 'Save Compliance Settings', 'klarapass-eu-compliance' ) ); ?>
			</form>

			<?php if ( ! empty( $settings['api_key'] ) ) : ?>
				<hr />
				<h2><?php echo esc_html__( 'Sync KlaraPass Digital Product Passports', 'klarapass-eu-compliance' ); ?></h2>
				<?php if ( is_array( $workspace ) && ! empty( $workspace['last_synced_at'] ) ) : ?>
					<p>
						<?php
						echo esc_html(
							sprintf(
								/* translators: 1: brand name, 2: plan tier, 3: synced count, 4: timestamp */
								__( 'Workspace: %1$s (%2$s) — %3$d passports synced on %4$s.', 'klarapass-eu-compliance' ),
								(string) $workspace['brand_name'],
								(string) $workspace['plan_tier'],
								(int) $workspace['synced_count'],
								(string) $workspace['last_synced_at']
							)
						);
						?>
					</p>
				<?php endif; ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="klarapass_eu_sync_passports" />
					<?php wp_nonce_field( 'klarapass_eu_sync_nonce' ); ?>
					<?php submit_button( __( 'Test Connection & Sync Passports Now', 'klarapass-eu-compliance' ), 'secondary', 'submit', false ); ?>
				</form>
			<?php endif; ?>
		</div>
		<?php
	}
}
