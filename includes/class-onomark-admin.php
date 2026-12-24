<?php
/**
 * wp-admin side of the plugin: the settings page (Settings API), the
 * connection test and an admin-only name checker.
 *
 * @package ONOMARK_Trademark_Check
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers Settings > ONOMARK Trademark Check.
 */
final class ONOMARK_TC_Admin {

	/**
	 * @var ONOMARK_TC_API_Client
	 */
	private $client;

	/**
	 * @param ONOMARK_TC_API_Client $client API client.
	 */
	public function __construct( ONOMARK_TC_API_Client $client ) {
		$this->client = $client;

		add_action( 'admin_menu', array( $this, 'add_settings_page' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
		add_action( 'wp_ajax_onomark_tc_test_connection', array( $this, 'ajax_test_connection' ) );
		add_action( 'wp_ajax_onomark_tc_admin_check', array( $this, 'ajax_admin_check' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( ONOMARK_TC_FILE ), array( $this, 'action_links' ) );
	}

	/**
	 * Add a Settings link on the plugins list.
	 *
	 * @param string[] $links Existing links.
	 * @return string[]
	 */
	public function action_links( $links ) {
		$links[] = '<a href="' . esc_url( admin_url( 'options-general.php?page=onomark-trademark-check' ) ) . '">' . esc_html__( 'Settings', 'onomark-trademark-check' ) . '</a>';
		return $links;
	}

	/**
	 * Register the options page under Settings.
	 */
	public function add_settings_page() {
		add_options_page(
			__( 'ONOMARK Trademark Check', 'onomark-trademark-check' ),
			__( 'ONOMARK Check', 'onomark-trademark-check' ),
			'manage_options',
			'onomark-trademark-check',
			array( $this, 'render_settings_page' )
		);
	}

	/**
	 * Register the plugin options with the Settings API.
	 */
	public function register_settings() {
		register_setting(
			'onomark_tc',
			'onomark_tc_options',
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize_options' ),
				'default'           => onomark_tc_default_options(),
			)
		);

		add_settings_section(
			'onomark_tc_api',
			__( 'API connection', 'onomark-trademark-check' ),
			array( $this, 'render_section_api' ),
			'onomark-trademark-check'
		);

		add_settings_field(
			'onomark_tc_api_key',
			__( 'ONOMARK API key', 'onomark-trademark-check' ),
			array( $this, 'render_field_api_key' ),
			'onomark-trademark-check',
			'onomark_tc_api'
		);

		add_settings_section(
			'onomark_tc_front',
			__( 'Front-end check form', 'onomark-trademark-check' ),
			array( $this, 'render_section_front' ),
			'onomark-trademark-check'
		);

		add_settings_field(
			'onomark_tc_frontend_access',
			__( 'Who can run checks', 'onomark-trademark-check' ),
			array( $this, 'render_field_frontend_access' ),
			'onomark-trademark-check',
			'onomark_tc_front'
		);

		add_settings_field(
			'onomark_tc_rate_limit',
			__( 'Daily limit per visitor', 'onomark-trademark-check' ),
			array( $this, 'render_field_rate_limit' ),
			'onomark-trademark-check',
			'onomark_tc_front'
		);
	}

	/**
	 * Sanitize the whole options array on save.
	 *
	 * @param mixed $input Raw submitted values.
	 * @return array<string,mixed>
	 */
	public function sanitize_options( $input ) {
		$clean = onomark_tc_default_options();
		if ( ! is_array( $input ) ) {
			return $clean;
		}

		if ( isset( $input['api_key'] ) ) {
			// Keys are opaque tokens; keep only the characters they can contain.
			$clean['api_key'] = preg_replace( '/[^A-Za-z0-9_\-]/', '', (string) $input['api_key'] );
		}

		if ( isset( $input['frontend_access'] ) && in_array( $input['frontend_access'], array( 'logged_in', 'everyone' ), true ) ) {
			$clean['frontend_access'] = $input['frontend_access'];
		}

		if ( isset( $input['rate_limit_per_day'] ) ) {
			$clean['rate_limit_per_day'] = max( 0, min( 1000, absint( $input['rate_limit_per_day'] ) ) );
		}

		return $clean;
	}

	/**
	 * Enqueue the small admin script on this plugin's screens only.
	 *
	 * @param string $hook Current admin page hook.
	 */
	public function enqueue( $hook ) {
		if ( 'settings_page_onomark-trademark-check' !== $hook ) {
			return;
		}
		wp_enqueue_script(
			'onomark-tc-admin',
			ONOMARK_TC_URL . 'assets/js/onomark-admin.js',
			array( 'jquery' ),
			ONOMARK_TC_VERSION,
			true
		);
		wp_localize_script(
			'onomark-tc-admin',
			'onomarkTcAdmin',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'onomark_tc_admin' ),
				'i18n'    => array(
					'working' => __( 'Working...', 'onomark-trademark-check' ),
				),
			)
		);
		wp_enqueue_style( 'onomark-tc-admin', ONOMARK_TC_URL . 'assets/css/onomark-check.css', array(), ONOMARK_TC_VERSION );
	}

	/**
	 * Intro text for the API section.
	 */
	public function render_section_api() {
		echo '<p>' . esc_html__( 'The plugin talks to the ONOMARK API with your own API key. Every name check is billed by the API in prepaid credits: 100 credits per check for the first 500 checks in a month, then 75, then 50. Get a free key with 25 trial credits (valid 15 days, no card) in the ONOMARK developer panel.', 'onomark-trademark-check' ) . '</p>';
		echo '<p><a href="https://onomark.com/developers/panel/" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Get or manage your API key at onomark.com', 'onomark-trademark-check' ) . '</a></p>';
	}

	/**
	 * API key field.
	 */
	public function render_field_api_key() {
		$key = onomark_tc_get_option( 'api_key', '' );
		echo '<input type="password" class="regular-text" autocomplete="off" name="onomark_tc_options[api_key]" value="' . esc_attr( is_string( $key ) ? $key : '' ) . '" placeholder="onmk_..." />';
		echo '<p class="description">' . esc_html__( 'Your key is stored in this site\'s database and is only ever sent to the ONOMARK API. Keys start with onmk_.', 'onomark-trademark-check' ) . '</p>';
		if ( $this->client->has_key() && ! $this->client->key_looks_valid() ) {
			echo '<p class="description" style="color:#b32d2e">' . esc_html__( 'The saved key does not look like an ONOMARK key (they start with onmk_). Checks will fail until a valid key is saved.', 'onomark-trademark-check' ) . '</p>';
		}
		echo '<p><button type="button" class="button" id="onomark-tc-test">' . esc_html__( 'Test connection (costs 1 credit)', 'onomark-trademark-check' ) . '</button> <span id="onomark-tc-test-result" role="status"></span></p>';
	}

	/**
	 * Intro text for the front-end section.
	 */
	public function render_section_front() {
		echo '<p>' . esc_html__( 'Place the check form on any page with the [onomark_check] shortcode or the ONOMARK Check block. Each submitted check spends credits from your ONOMARK account, so choose who may use it.', 'onomark-trademark-check' ) . '</p>';
	}

	/**
	 * Front-end access field.
	 */
	public function render_field_frontend_access() {
		$value = onomark_tc_get_option( 'frontend_access', 'logged_in' );
		echo '<label><input type="radio" name="onomark_tc_options[frontend_access]" value="logged_in" ' . checked( 'logged_in', $value, false ) . ' /> ' . esc_html__( 'Logged-in users only (recommended)', 'onomark-trademark-check' ) . '</label><br />';
		echo '<label><input type="radio" name="onomark_tc_options[frontend_access]" value="everyone" ' . checked( 'everyone', $value, false ) . ' /> ' . esc_html__( 'Everyone, including visitors who are not logged in', 'onomark-trademark-check' ) . '</label>';
	}

	/**
	 * Rate limit field.
	 */
	public function render_field_rate_limit() {
		$value = (int) onomark_tc_get_option( 'rate_limit_per_day', 20 );
		echo '<input type="number" class="small-text" min="0" max="1000" name="onomark_tc_options[rate_limit_per_day]" value="' . esc_attr( (string) $value ) . '" /> ';
		echo '<span class="description">' . esc_html__( 'Maximum checks per visitor IP per day on the front-end form. 0 disables the limit (not recommended). Admin checks are not limited.', 'onomark-trademark-check' ) . '</span>';
	}

	/**
	 * The settings page.
	 */
	public function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'onomark-trademark-check' ) );
		}
		?>
		<div class="wrap">
			<h1><?php echo esc_html__( 'ONOMARK Trademark Check', 'onomark-trademark-check' ); ?></h1>
			<form method="post" action="options.php">
				<?php
				settings_fields( 'onomark_tc' );
				do_settings_sections( 'onomark-trademark-check' );
				submit_button();
				?>
			</form>

			<hr />
			<h2><?php echo esc_html__( 'Try a check', 'onomark-trademark-check' ); ?></h2>
			<p><?php echo esc_html__( 'Run one name check from here. It uses the saved key and costs the usual trademark-check credits.', 'onomark-trademark-check' ); ?></p>
			<p>
				<input type="text" id="onomark-tc-admin-name" class="regular-text" placeholder="<?php echo esc_attr__( 'Name to check, e.g. Lumara', 'onomark-trademark-check' ); ?>" />
				<select id="onomark-tc-admin-market">
					<option value="US,CA"><?php echo esc_html__( 'United States + Canada', 'onomark-trademark-check' ); ?></option>
					<option value="US"><?php echo esc_html__( 'United States', 'onomark-trademark-check' ); ?></option>
					<option value="CA"><?php echo esc_html__( 'Canada', 'onomark-trademark-check' ); ?></option>
				</select>
				<button type="button" class="button button-primary" id="onomark-tc-admin-run"><?php echo esc_html__( 'Check name', 'onomark-trademark-check' ); ?></button>
			</p>
			<div id="onomark-tc-admin-result" class="onomark-tc-result" hidden></div>

			<hr />
			<h2><?php echo esc_html__( 'About the results', 'onomark-trademark-check' ); ?></h2>
			<p><?php echo esc_html__( 'A check searches the live trademark registers covered by the ONOMARK API and returns a verdict, the closest matches and a plain-language explanation. It is a screening tool: it does not replace advice from a trademark attorney, and a clear result is not a guarantee that a name can be registered.', 'onomark-trademark-check' ); ?></p>
			<p><?php echo esc_html__( 'For a full written report, including logo comparison for the US and EU, visit onomark.com.', 'onomark-trademark-check' ); ?></p>
		</div>
		<?php
	}

	/**
	 * AJAX: test the saved key with the 1-credit email validation.
	 */
	public function ajax_test_connection() {
		check_ajax_referer( 'onomark_tc_admin', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'onomark-trademark-check' ) ), 403 );
		}

		$result = $this->client->test_connection();
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}

		wp_send_json_success(
			array(
				'message' => sprintf(
					/* translators: %d: credit balance after the test. */
					__( 'Connection OK. Your key works. Credit balance after the test: %d.', 'onomark-trademark-check' ),
					isset( $result['balance_after'] ) ? (int) $result['balance_after'] : 0
				),
			)
		);
	}

	/**
	 * AJAX: run a name check from wp-admin (settings page tool).
	 */
	public function ajax_admin_check() {
		check_ajax_referer( 'onomark_tc_admin', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'onomark-trademark-check' ) ), 403 );
		}

		$name      = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
		$countries = ONOMARK_TC_Frontend::parse_countries( isset( $_POST['countries'] ) ? sanitize_text_field( wp_unslash( $_POST['countries'] ) ) : '' );

		if ( strlen( $name ) < 2 ) {
			wp_send_json_error( array( 'message' => __( 'Enter a name of at least 2 characters.', 'onomark-trademark-check' ) ) );
		}

		$result = $this->client->search_trademarks( $name, $countries );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}

		wp_send_json_success( ONOMARK_TC_Frontend::format_result( $result ) );
	}
}
