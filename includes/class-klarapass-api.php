<?php
/**
 * Optional KlaraPass Cloud API client (opt-in only when merchant enters an API key).
 *
 * @package KlaraPass_EU_Compliance
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class KlaraPass_EU_API {

	/**
	 * Fetch workspace summary and published Digital Product Passports from KlaraPass.
	 *
	 * @param string $api_key KlaraPass WooCommerce API key.
	 * @param string $gtin    Optional GTIN filter.
	 * @return array<string, mixed>|WP_Error
	 */
	public static function fetch_passports( $api_key, $gtin = '' ) {
		$api_key = trim( (string) $api_key );
		if ( '' === $api_key ) {
			return new WP_Error(
				'klarapass_missing_key',
				__( 'Please enter your KlaraPass WooCommerce API key first.', 'klarapass-eu-compliance' )
			);
		}

		$endpoint = trailingslashit( KLARAPASS_EU_API_BASE ) . 'api/integrations/woocommerce/passports';
		if ( '' !== $gtin ) {
			$endpoint = add_query_arg( 'gtin', rawurlencode( preg_replace( '/\D+/', '', $gtin ) ), $endpoint );
		}

		$response = wp_remote_get(
			$endpoint,
			array(
				'timeout' => 15,
				'headers' => array(
					'Authorization' => 'Bearer ' . $api_key,
					'Accept'        => 'application/json',
					'User-Agent'    => 'KlaraPass-WooCommerce/' . KLARAPASS_EU_VERSION,
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$body = json_decode( (string) wp_remote_retrieve_body( $response ), true );

		if ( 200 !== $code || ! is_array( $body ) || empty( $body['ok'] ) ) {
			$err_msg = is_array( $body ) && ! empty( $body['error'] )
				? sanitize_text_field( (string) $body['error'] )
				: __( 'Could not connect to KlaraPass. Verify your API key and try again.', 'klarapass-eu-compliance' );
			return new WP_Error( 'klarapass_api_error', $err_msg );
		}

		return $body;
	}

	/**
	 * Push a price observation to KlaraPass SHA-256 EU Omnibus Ledger (opt-in only).
	 *
	 * @param string               $api_key KlaraPass WooCommerce API key.
	 * @param array<string, mixed> $payload Price observation payload.
	 * @return array<string, mixed>|WP_Error
	 */
	public static function push_omnibus_price( $api_key, $payload ) {
		$api_key = trim( (string) $api_key );
		if ( '' === $api_key ) {
			return new WP_Error( 'klarapass_missing_key', 'Missing API key.' );
		}

		$endpoint = trailingslashit( KLARAPASS_EU_API_BASE ) . 'api/integrations/woocommerce/omnibus';
		$response = wp_remote_post(
			$endpoint,
			array(
				'timeout' => 10,
				'headers' => array(
					'Authorization' => 'Bearer ' . $api_key,
					'Content-Type'  => 'application/json',
					'Accept'        => 'application/json',
					'User-Agent'    => 'KlaraPass-WooCommerce/' . KLARAPASS_EU_VERSION,
				),
				'body'    => wp_json_encode( $payload ),
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$body = json_decode( (string) wp_remote_retrieve_body( $response ), true );

		if ( $code < 200 || $code >= 300 || ! is_array( $body ) ) {
			$err_msg = is_array( $body ) && ! empty( $body['error'] )
				? sanitize_text_field( (string) $body['error'] )
				: 'Omnibus sync failed.';
			return new WP_Error( 'klarapass_omnibus_error', $err_msg );
		}

		return $body;
	}
}
