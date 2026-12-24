<?php
/**
 * Client for the ONOMARK API gateway.
 *
 * The gateway is the only external service this plugin contacts. Every call
 * is authenticated with the site owner's own ONOMARK API key, sent in the
 * `x-api-key` header, and is billed by the gateway in prepaid credits.
 *
 * @package ONOMARK_Trademark_Check
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Thin wrapper around wp_remote_post() for the ONOMARK gateway.
 */
final class ONOMARK_TC_API_Client {

	/**
	 * The configured API key, or an empty string when none is saved.
	 */
	public function api_key() {
		$key = onomark_tc_get_option( 'api_key', '' );
		return is_string( $key ) ? trim( $key ) : '';
	}

	/**
	 * Whether an API key has been saved in the settings.
	 */
	public function has_key() {
		return '' !== $this->api_key();
	}

	/**
	 * Basic format check. Real ONOMARK keys start with `onmk_`.
	 */
	public function key_looks_valid() {
		return (bool) preg_match( '/^onmk_[A-Za-z0-9_\-]{8,}$/', $this->api_key() );
	}

	/**
	 * Check a name against the trademark registers.
	 *
	 * Calls POST /v1/trademarks/search. The gateway returns a verdict
	 * (conflict, high_risk, review or clear), up to 10 matches sorted by
	 * similarity, and a plain-language explanation.
	 *
	 * @param string   $name      The name to examine (2-100 characters).
	 * @param string[] $countries Registers to search. Whitelist: US, CA.
	 * @return array<string,mixed>|WP_Error Decoded `data` object plus the
	 *                                      envelope fields, or an error.
	 */
	public function search_trademarks( $name, $countries ) {
		$body = array(
			'name'      => $name,
			'countries' => array_values( $countries ),
			'limit'     => 10,
		);

		$response = $this->post( '/v1/trademarks/search', $body, 90 );
		if ( is_wp_error( $response ) ) {
			return $response;
		}

		if ( ! isset( $response['data'] ) || ! is_array( $response['data'] ) ) {
			return new WP_Error( 'onomark_bad_response', __( 'The ONOMARK API returned an unexpected response.', 'onomark-trademark-check' ) );
		}

		$data                    = $response['data'];
		$data['credits_charged'] = isset( $response['credits_charged'] ) ? (int) $response['credits_charged'] : null;
		$data['balance_after']   = isset( $response['balance_after'] ) ? (int) $response['balance_after'] : null;
		return $data;
	}

	/**
	 * Cheapest possible live probe of the saved key: an email format and
	 * mail-server validation, billed by the gateway at 1 credit. Used by the
	 * "Test connection" button on the settings page so the site owner can
	 * confirm the key works before offering checks to visitors.
	 *
	 * @return array<string,mixed>|WP_Error Envelope fields, or an error.
	 */
	public function test_connection() {
		$response = $this->post( '/v1/validate/email', array( 'email' => 'test@example.com' ), 30 );
		if ( is_wp_error( $response ) ) {
			return $response;
		}
		return array(
			'credits_charged' => isset( $response['credits_charged'] ) ? (int) $response['credits_charged'] : null,
			'balance_after'   => isset( $response['balance_after'] ) ? (int) $response['balance_after'] : null,
		);
	}

	/**
	 * POST JSON to the gateway and decode the envelope.
	 *
	 * @param string               $path    Path below the gateway base URL.
	 * @param array<string,mixed>  $body    JSON request body.
	 * @param int                  $timeout Request timeout in seconds.
	 * @return array<string,mixed>|WP_Error Decoded JSON body, or an error whose
	 *                                      message is safe to show to an admin.
	 */
	private function post( $path, $body, $timeout = 60 ) {
		if ( ! $this->has_key() ) {
			return new WP_Error( 'onomark_no_key', __( 'No ONOMARK API key is configured. Add one under Settings > ONOMARK Trademark Check.', 'onomark-trademark-check' ) );
		}

		$response = wp_remote_post(
			ONOMARK_TC_GATEWAY . $path,
			array(
				'timeout' => $timeout,
				'headers' => array(
					'Content-Type' => 'application/json',
					'x-api-key'    => $this->api_key(),
				),
				'body'    => wp_json_encode( $body ),
			)
		);

		if ( is_wp_error( $response ) ) {
			return new WP_Error(
				'onomark_http_error',
				sprintf(
					/* translators: %s: transport error message. */
					__( 'Could not reach the ONOMARK API: %s', 'onomark-trademark-check' ),
					$response->get_error_message()
				)
			);
		}

		$status  = (int) wp_remote_retrieve_response_code( $response );
		$decoded = json_decode( (string) wp_remote_retrieve_body( $response ), true );

		if ( $status >= 200 && $status < 300 ) {
			return is_array( $decoded ) ? $decoded : array();
		}

		return new WP_Error( 'onomark_api_error', $this->error_message( $status, is_array( $decoded ) ? $decoded : array() ), array( 'status' => $status ) );
	}

	/**
	 * Translate a gateway error into a plain, safe message. The gateway's
	 * error codes are stable: missing_or_invalid_api_key, invalid_key,
	 * key_revoked, insufficient_credits, rate_limited, source_unavailable
	 * and bad-request details.
	 *
	 * @param int                 $status  HTTP status code.
	 * @param array<string,mixed> $decoded Decoded error body, if any.
	 */
	private function error_message( $status, $decoded ) {
		$code = isset( $decoded['error'] ) && is_string( $decoded['error'] ) ? $decoded['error'] : '';

		switch ( $status ) {
			case 401:
				return __( 'The ONOMARK API rejected the API key. Check the key saved in the plugin settings.', 'onomark-trademark-check' );
			case 402:
				return __( 'Your ONOMARK account is out of credits. Top up or wait for the auto-recharge in your ONOMARK panel.', 'onomark-trademark-check' );
			case 403:
				return __( 'This ONOMARK API key has been revoked. Create a new key in your ONOMARK panel.', 'onomark-trademark-check' );
			case 429:
				return __( 'The ONOMARK API rate limit was reached. Please try again in a moment.', 'onomark-trademark-check' );
			case 502:
				return __( 'A register source did not answer, so the check could not be completed. The charge was refunded in full.', 'onomark-trademark-check' );
			case 400:
				if ( '' !== $code && 'missing_or_invalid_api_key' !== $code ) {
					$detail = isset( $decoded['detail'] ) && is_string( $decoded['detail'] ) ? $decoded['detail'] : $code;
					return sprintf(
						/* translators: %s: detail returned by the API. */
						__( 'The ONOMARK API could not process that request: %s', 'onomark-trademark-check' ),
						$detail
					);
				}
				return __( 'The ONOMARK API could not process that request.', 'onomark-trademark-check' );
			default:
				return sprintf(
					/* translators: %d: HTTP status code. */
					__( 'The ONOMARK API returned an error (HTTP %d). Please try again later.', 'onomark-trademark-check' ),
					$status
				);
		}
	}

	/**
	 * Human label for a gateway verdict.
	 *
	 * @param string $verdict One of conflict, high_risk, review, clear.
	 */
	public static function verdict_label( $verdict ) {
		switch ( $verdict ) {
			case 'conflict':
				return __( 'Conflict: an identical live trademark was found.', 'onomark-trademark-check' );
			case 'high_risk':
				return __( 'High risk: very similar live trademarks were found.', 'onomark-trademark-check' );
			case 'review':
				return __( 'Review recommended: similar live trademarks exist.', 'onomark-trademark-check' );
			case 'clear':
				return __( 'Clear: no identical or similar live trademarks were found in the searched registers.', 'onomark-trademark-check' );
			default:
				return __( 'Result received.', 'onomark-trademark-check' );
		}
	}

	/**
	 * CSS modifier class for a gateway verdict.
	 *
	 * @param string $verdict One of conflict, high_risk, review, clear.
	 */
	public static function verdict_class( $verdict ) {
		$allowed = array( 'conflict', 'high_risk', 'review', 'clear' );
		return in_array( $verdict, $allowed, true ) ? $verdict : 'review';
	}

	/**
	 * Normalise one raw match from the gateway into the small, safe shape
	 * the front end renders. Register field names follow the API:
	 * denominacion (the mark), titular (owner), clases (Nice classes),
	 * estado_registro (register status), similitud (0-1 similarity).
	 *
	 * @param array<string,mixed> $match Raw match object.
	 * @return array<string,mixed>
	 */
	public static function normalize_match( $match ) {
		$classes = '';
		if ( isset( $match['clases'] ) ) {
			if ( is_array( $match['clases'] ) ) {
				$classes = implode( ', ', array_map( 'strval', $match['clases'] ) );
			} else {
				$classes = (string) $match['clases'];
			}
		}

		return array(
			'name'       => isset( $match['denominacion'] ) ? (string) $match['denominacion'] : '',
			'owner'      => isset( $match['titular'] ) && null !== $match['titular'] ? (string) $match['titular'] : '',
			'classes'    => $classes,
			'status'     => isset( $match['estado_registro'] ) && null !== $match['estado_registro'] ? (string) $match['estado_registro'] : '',
			'country'    => isset( $match['country'] ) ? (string) $match['country'] : '',
			'similarity' => isset( $match['similitud'] ) && null !== $match['similitud'] ? round( (float) $match['similitud'] * 100 ) : null,
		);
	}
}
