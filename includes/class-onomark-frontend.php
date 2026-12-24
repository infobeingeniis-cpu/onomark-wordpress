<?php
/**
 * Front end: the [onomark_check] shortcode, the Gutenberg block and the
 * AJAX endpoint that runs a check.
 *
 * @package ONOMARK_Trademark_Check
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renders and processes the public name-check form.
 */
final class ONOMARK_TC_Frontend {

	/**
	 * Registers covered by the API name search.
	 *
	 * @var string[]
	 */
	const ALLOWED_COUNTRIES = array( 'US', 'CA' );

	/**
	 * @var ONOMARK_TC_API_Client
	 */
	private $client;

	/**
	 * Whether the front-end assets were already enqueued on this request.
	 *
	 * @var bool
	 */
	private $assets_enqueued = false;

	/**
	 * @param ONOMARK_TC_API_Client $client API client.
	 */
	public function __construct( ONOMARK_TC_API_Client $client ) {
		$this->client = $client;

		add_shortcode( 'onomark_check', array( $this, 'render_shortcode' ) );
		add_action( 'init', array( $this, 'register_block' ) );
		add_action( 'wp_ajax_onomark_tc_check', array( $this, 'ajax_check' ) );
		add_action( 'wp_ajax_nopriv_onomark_tc_check', array( $this, 'ajax_check' ) );
	}

	/**
	 * Register the Gutenberg block. The block renders on the server with the
	 * same output as the shortcode, so both stay in sync.
	 */
	public function register_block() {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}

		wp_register_script(
			'onomark-tc-block-editor',
			ONOMARK_TC_URL . 'assets/js/onomark-block.js',
			array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-server-side-render', 'wp-i18n' ),
			ONOMARK_TC_VERSION,
			true
		);

		register_block_type(
			'onomark/trademark-check',
			array(
				'editor_script'   => 'onomark-tc-block-editor',
				'render_callback' => array( $this, 'render_block' ),
				'attributes'      => array(
					'countries' => array(
						'type'    => 'string',
						'default' => 'US,CA',
					),
				),
			)
		);
	}

	/**
	 * Block render callback.
	 *
	 * @param array<string,mixed> $attributes Block attributes.
	 */
	public function render_block( $attributes ) {
		return $this->render_form( isset( $attributes['countries'] ) ? (string) $attributes['countries'] : 'US,CA' );
	}

	/**
	 * Shortcode callback: [onomark_check countries="US,CA"]
	 *
	 * @param array<string,mixed>|string $atts Shortcode attributes.
	 */
	public function render_shortcode( $atts ) {
		$atts = shortcode_atts( array( 'countries' => 'US,CA' ), is_array( $atts ) ? $atts : array(), 'onomark_check' );
		return $this->render_form( (string) $atts['countries'] );
	}

	/**
	 * The form markup shared by the shortcode and the block.
	 *
	 * @param string $countries_attr Comma-separated default register selection.
	 */
	private function render_form( $countries_attr ) {
		$this->enqueue_assets();

		$default_countries = self::parse_countries( $countries_attr );
		$default_value     = implode( ',', $default_countries );

		if ( ! $this->client->has_key() ) {
			if ( current_user_can( 'manage_options' ) ) {
				return '<p class="onomark-tc-notice">' . esc_html__( 'ONOMARK Trademark Check: no API key is configured yet. Add one under Settings > ONOMARK Check.', 'onomark-trademark-check' ) . '</p>';
			}
			return '<p class="onomark-tc-notice">' . esc_html__( 'The trademark check is not available right now.', 'onomark-trademark-check' ) . '</p>';
		}

		if ( 'logged_in' === onomark_tc_get_option( 'frontend_access', 'logged_in' ) && ! is_user_logged_in() ) {
			$login_url = wp_login_url( get_permalink() );
			return '<p class="onomark-tc-notice">' . sprintf(
				/* translators: %s: login URL. */
				__( 'Please <a href="%s">log in</a> to run a trademark name check.', 'onomark-trademark-check' ),
				esc_url( $login_url )
			) . '</p>';
		}

		ob_start();
		?>
		<form class="onomark-tc-form" method="post" action="#" novalidate>
			<label class="onomark-tc-label" for="onomark-tc-name-<?php echo esc_attr( $default_value ); ?>">
				<?php echo esc_html__( 'Name to check', 'onomark-trademark-check' ); ?>
			</label>
			<div class="onomark-tc-row">
				<input type="text" class="onomark-tc-name" maxlength="100" required minlength="2"
					placeholder="<?php echo esc_attr__( 'e.g. Lumara', 'onomark-trademark-check' ); ?>" />
				<select class="onomark-tc-market" aria-label="<?php echo esc_attr__( 'Register', 'onomark-trademark-check' ); ?>">
					<option value="US,CA" <?php selected( 'US,CA', $default_value ); ?>><?php echo esc_html__( 'United States + Canada', 'onomark-trademark-check' ); ?></option>
					<option value="US" <?php selected( 'US', $default_value ); ?>><?php echo esc_html__( 'United States', 'onomark-trademark-check' ); ?></option>
					<option value="CA" <?php selected( 'CA', $default_value ); ?>><?php echo esc_html__( 'Canada', 'onomark-trademark-check' ); ?></option>
				</select>
				<button type="submit" class="onomark-tc-submit"><?php echo esc_html__( 'Check name', 'onomark-trademark-check' ); ?></button>
			</div>
			<div class="onomark-tc-result" hidden></div>
			<p class="onomark-tc-powered">
				<?php echo esc_html__( 'Checks run against the live trademark registers via ONOMARK. A screening tool, not legal advice.', 'onomark-trademark-check' ); ?>
			</p>
		</form>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Enqueue the form script and style (once per request).
	 */
	private function enqueue_assets() {
		if ( $this->assets_enqueued ) {
			return;
		}
		$this->assets_enqueued = true;

		wp_enqueue_style( 'onomark-tc', ONOMARK_TC_URL . 'assets/css/onomark-check.css', array(), ONOMARK_TC_VERSION );
		wp_enqueue_script(
			'onomark-tc',
			ONOMARK_TC_URL . 'assets/js/onomark-check.js',
			array(),
			ONOMARK_TC_VERSION,
			true
		);
		wp_localize_script(
			'onomark-tc',
			'onomarkTc',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'onomark_tc_check' ),
				'i18n'    => array(
					'working'  => __( 'Checking the registers...', 'onomark-trademark-check' ),
					'tooShort' => __( 'Enter a name of at least 2 characters.', 'onomark-trademark-check' ),
					'failed'   => __( 'The check could not be completed. Please try again.', 'onomark-trademark-check' ),
				),
			)
		);
	}

	/**
	 * AJAX handler for the front-end form. Enforces the access setting, the
	 * nonce and the per-IP daily rate limit before spending any credits.
	 */
	public function ajax_check() {
		check_ajax_referer( 'onomark_tc_check', 'nonce' );

		$access = onomark_tc_get_option( 'frontend_access', 'logged_in' );
		if ( 'logged_in' === $access && ! is_user_logged_in() ) {
			wp_send_json_error( array( 'message' => __( 'Please log in to run a trademark name check.', 'onomark-trademark-check' ) ), 403 );
		}

		if ( ! $this->client->has_key() ) {
			wp_send_json_error( array( 'message' => __( 'The trademark check is not configured yet.', 'onomark-trademark-check' ) ), 503 );
		}

		if ( ! $this->within_rate_limit() ) {
			wp_send_json_error( array( 'message' => __( 'You have reached today\'s check limit on this site. Please try again tomorrow.', 'onomark-trademark-check' ) ), 429 );
		}

		$name      = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
		$countries = self::parse_countries( isset( $_POST['countries'] ) ? sanitize_text_field( wp_unslash( $_POST['countries'] ) ) : '' );

		if ( strlen( $name ) < 2 || strlen( $name ) > 100 ) {
			wp_send_json_error( array( 'message' => __( 'Enter a name between 2 and 100 characters.', 'onomark-trademark-check' ) ) );
		}

		$result = $this->client->search_trademarks( $name, $countries );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}

		$this->record_check();

		wp_send_json_success( self::format_result( $result ) );
	}

	/**
	 * Per-IP daily counter stored in a transient. Only the front-end form is
	 * limited; wp-admin checks are made by trusted users.
	 */
	private function within_rate_limit() {
		$limit = (int) onomark_tc_get_option( 'rate_limit_per_day', 20 );
		if ( $limit <= 0 ) {
			return true;
		}
		return (int) get_transient( $this->rate_limit_key() ) < $limit;
	}

	/**
	 * Count one completed front-end check against the daily limit.
	 */
	private function record_check() {
		$limit = (int) onomark_tc_get_option( 'rate_limit_per_day', 20 );
		if ( $limit <= 0 ) {
			return;
		}
		$key   = $this->rate_limit_key();
		$count = (int) get_transient( $key );
		set_transient( $key, $count + 1, DAY_IN_SECONDS );
	}

	/**
	 * Transient name for the current visitor and day. The IP address itself
	 * is never stored; only its SHA-256 hash is used inside the key.
	 */
	private function rate_limit_key() {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		return 'onomark_rl_' . gmdate( 'Ymd' ) . '_' . substr( hash( 'sha256', $ip ), 0, 24 );
	}

	/**
	 * Parse a comma-separated register list against the whitelist.
	 *
	 * @param string $raw Raw value, e.g. "US,CA".
	 * @return string[] One or two of US, CA. Defaults to both.
	 */
	public static function parse_countries( $raw ) {
		$parts = array_filter( array_map( 'strtoupper', array_map( 'trim', explode( ',', (string) $raw ) ) ) );
		$valid = array_values( array_intersect( $parts, self::ALLOWED_COUNTRIES ) );
		return empty( $valid ) ? array( 'US', 'CA' ) : $valid;
	}

	/**
	 * Shape a raw gateway result into the JSON the scripts render. Only
	 * display-safe fields leave the server.
	 *
	 * @param array<string,mixed> $result Decoded gateway `data` plus envelope fields.
	 * @return array<string,mixed>
	 */
	public static function format_result( $result ) {
		$matches = array();
		if ( isset( $result['matches'] ) && is_array( $result['matches'] ) ) {
			foreach ( $result['matches'] as $match ) {
				if ( is_array( $match ) ) {
					$matches[] = ONOMARK_TC_API_Client::normalize_match( $match );
				}
			}
		}

		$verdict = isset( $result['verdict'] ) ? (string) $result['verdict'] : 'review';

		return array(
			'query'          => isset( $result['query'] ) ? (string) $result['query'] : '',
			'verdict'        => $verdict,
			'verdict_label'  => ONOMARK_TC_API_Client::verdict_label( $verdict ),
			'verdict_class'  => ONOMARK_TC_API_Client::verdict_class( $verdict ),
			'explanation'    => isset( $result['explanation'] ) ? (string) $result['explanation'] : '',
			'matches'        => $matches,
			'total_matches'  => isset( $result['total_matches'] ) ? (int) $result['total_matches'] : count( $matches ),
			'credits_charged' => isset( $result['credits_charged'] ) ? (int) $result['credits_charged'] : null,
			'balance_after'  => isset( $result['balance_after'] ) ? (int) $result['balance_after'] : null,
		);
	}
}
