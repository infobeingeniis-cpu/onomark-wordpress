<?php
/**
 * WooCommerce touchpoint: a "Trademark check" tab on the product editor.
 *
 * Store owners usually launch products under a brand name. This tab lets
 * them save that brand name on the product and check it against the live
 * registers without leaving wp-admin. It uses only public WooCommerce
 * hooks (product data tabs/panels and the standard product meta save) —
 * no template overrides and no private APIs.
 *
 * Everything here is inert unless WooCommerce is active.
 *
 * @package ONOMARK_Trademark_Check
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Product-editor trademark check for WooCommerce stores.
 */
final class ONOMARK_TC_WooCommerce {

	/**
	 * @var ONOMARK_TC_API_Client
	 */
	private $client;

	/**
	 * @param ONOMARK_TC_API_Client $client API client.
	 */
	public function __construct( ONOMARK_TC_API_Client $client ) {
		$this->client = $client;

		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}

		add_filter( 'woocommerce_product_data_tabs', array( $this, 'add_tab' ) );
		add_action( 'woocommerce_product_data_panels', array( $this, 'render_panel' ) );
		add_action( 'woocommerce_process_product_meta', array( $this, 'save_brand_name' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
		add_action( 'wp_ajax_onomark_tc_woo_check', array( $this, 'ajax_check' ) );
	}

	/**
	 * Add the tab to the product data meta box.
	 *
	 * @param array<string,array<string,mixed>> $tabs Existing tabs.
	 * @return array<string,array<string,mixed>>
	 */
	public function add_tab( $tabs ) {
		$tabs['onomark'] = array(
			'label'    => __( 'Trademark check', 'onomark-trademark-check' ),
			'target'   => 'onomark_product_data',
			'class'    => array(),
			'priority' => 90,
		);
		return $tabs;
	}

	/**
	 * Enqueue the tab script on the product editor only.
	 */
	public function enqueue() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || 'product' !== $screen->post_type ) {
			return;
		}
		wp_enqueue_script(
			'onomark-tc-woo',
			ONOMARK_TC_URL . 'assets/js/onomark-woo.js',
			array( 'jquery' ),
			ONOMARK_TC_VERSION,
			true
		);
		wp_localize_script(
			'onomark-tc-woo',
			'onomarkTcWoo',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'onomark_tc_woo' ),
				'i18n'    => array(
					'working' => __( 'Checking the registers...', 'onomark-trademark-check' ),
					'failed'  => __( 'The check could not be completed. Please try again.', 'onomark-trademark-check' ),
				),
			)
		);
		wp_enqueue_style( 'onomark-tc', ONOMARK_TC_URL . 'assets/css/onomark-check.css', array(), ONOMARK_TC_VERSION );
	}

	/**
	 * The tab panel: brand name field, check button and last result.
	 */
	public function render_panel() {
		global $post;

		if ( ! $post instanceof WP_Post ) {
			return;
		}

		$brand_name   = (string) get_post_meta( $post->ID, '_onomark_brand_name', true );
		$last_verdict = (string) get_post_meta( $post->ID, '_onomark_last_verdict', true );
		$last_checked = (string) get_post_meta( $post->ID, '_onomark_last_checked', true );
		?>
		<div id="onomark_product_data" class="panel woocommerce_options_panel">
			<p class="form-field">
				<?php
				woocommerce_wp_text_input(
					array(
						'id'          => '_onomark_brand_name',
						'label'       => __( 'Brand name', 'onomark-trademark-check' ),
						'placeholder' => __( 'The brand this product is sold under', 'onomark-trademark-check' ),
						'description' => __( 'Saved with the product. Checking it spends ONOMARK API credits (100 per check at the starting tier).', 'onomark-trademark-check' ),
						'value'       => $brand_name,
					)
				);
				?>
			</p>
			<p class="form-field">
				<button type="button" class="button button-primary" id="onomark-tc-woo-run" data-product-id="<?php echo esc_attr( (string) $post->ID ); ?>">
					<?php echo esc_html__( 'Check this brand name with ONOMARK', 'onomark-trademark-check' ); ?>
				</button>
				<select id="onomark-tc-woo-market" aria-label="<?php echo esc_attr__( 'Register', 'onomark-trademark-check' ); ?>">
					<option value="US,CA"><?php echo esc_html__( 'United States + Canada', 'onomark-trademark-check' ); ?></option>
					<option value="US"><?php echo esc_html__( 'United States', 'onomark-trademark-check' ); ?></option>
					<option value="CA"><?php echo esc_html__( 'Canada', 'onomark-trademark-check' ); ?></option>
				</select>
			</p>
			<div id="onomark-tc-woo-result" class="onomark-tc-result" hidden></div>
			<?php if ( '' !== $last_verdict ) : ?>
				<p class="description">
					<?php
					echo esc_html(
						sprintf(
							/* translators: 1: verdict label, 2: date of the check. */
							__( 'Last check: %1$s (on %2$s).', 'onomark-trademark-check' ),
							ONOMARK_TC_API_Client::verdict_label( $last_verdict ),
							$last_checked
						)
					);
					?>
				</p>
			<?php endif; ?>
			<?php if ( ! $this->client->has_key() ) : ?>
				<p class="description" style="color:#b32d2e">
					<?php echo esc_html__( 'No ONOMARK API key is configured yet. Add one under Settings > ONOMARK Check.', 'onomark-trademark-check' ); ?>
				</p>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Save the brand name field with the product. WooCommerce verifies its
	 * own meta box nonce before this action runs; we still check the
	 * capability for this specific product.
	 *
	 * @param int $post_id Product ID.
	 */
	public function save_brand_name( $post_id ) {
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		if ( isset( $_POST['_onomark_brand_name'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce verified by WooCommerce core for its product meta box.
			update_post_meta( $post_id, '_onomark_brand_name', sanitize_text_field( wp_unslash( $_POST['_onomark_brand_name'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		}
	}

	/**
	 * AJAX: run the check for a product's brand name and remember the
	 * verdict on the product.
	 */
	public function ajax_check() {
		check_ajax_referer( 'onomark_tc_woo', 'nonce' );

		$product_id = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
		if ( ! $product_id || ! current_user_can( 'edit_post', $product_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'onomark-trademark-check' ) ), 403 );
		}

		$name = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
		if ( strlen( $name ) < 2 ) {
			$name = (string) get_post_meta( $product_id, '_onomark_brand_name', true );
		}
		if ( strlen( $name ) < 2 ) {
			wp_send_json_error( array( 'message' => __( 'Enter a brand name first (at least 2 characters).', 'onomark-trademark-check' ) ) );
		}

		$countries = ONOMARK_TC_Frontend::parse_countries( isset( $_POST['countries'] ) ? sanitize_text_field( wp_unslash( $_POST['countries'] ) ) : '' );

		$result = $this->client->search_trademarks( $name, $countries );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}

		$formatted = ONOMARK_TC_Frontend::format_result( $result );

		update_post_meta( $product_id, '_onomark_brand_name', $name );
		update_post_meta( $product_id, '_onomark_last_verdict', $formatted['verdict'] );
		update_post_meta( $product_id, '_onomark_last_checked', current_time( 'mysql' ) );
		update_post_meta( $product_id, '_onomark_last_summary', wp_json_encode( $formatted ) );

		wp_send_json_success( $formatted );
	}
}
