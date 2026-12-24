<?php
/**
 * Plugin Name:       ONOMARK Trademark Check
 * Plugin URI:        https://onomark.com/wordpress/
 * Description:       Check a brand or product name against the live US and Canadian trademark registers before you launch it, powered by the ONOMARK API. Adds a settings page, a [onomark_check] shortcode / block, and a trademark check tab on the WooCommerce product editor.
 * Version:           1.1.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            BE INGENIIS S.A.S.
 * Author URI:        https://onomark.com
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       onomark-trademark-check
 * Domain Path:       /languages
 *
 * ONOMARK Trademark Check is free software: you can redistribute it and/or
 * modify it under the terms of the GNU General Public License as published
 * by the Free Software Foundation, either version 2 of the License, or
 * (at your option) any later version.
 *
 * ONOMARK Trademark Check is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 *
 * @package ONOMARK_Trademark_Check
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// ---------------------------------------------------------------------------
// Freemius SDK — plugin licensing, updates and opt-in for the paid
// distribution of this plugin (CodeCanyon / direct sale).
//
// The Freemius product id and public key below are PLACEHOLDERS. Replace
// them with the real values from the Freemius Developer Dashboard
// (plugin > Settings / SDK Integration) before shipping this build.
// Freemius only licenses the plugin itself. ONOMARK API credits are a
// separate balance on the user's ONOMARK account and are NOT handled
// by Freemius: every trademark check keeps consuming API credits.
// ---------------------------------------------------------------------------
if ( ! function_exists( 'onomark_tc_fs' ) ) {
	/**
	 * Boot the Freemius SDK (singleton).
	 *
	 * @return \Freemius
	 */
	function onomark_tc_fs() {
		global $onomark_tc_fs;

		if ( ! isset( $onomark_tc_fs ) ) {
			// Include Freemius SDK.
			require_once dirname( __FILE__ ) . '/vendor/freemius/start.php';

			$onomark_tc_fs = fs_dynamic_init( array(
				'id'             => '00000', // PLACEHOLDER — real Freemius product id goes here.
				'slug'           => 'onomark-trademark-check',
				'type'           => 'plugin',
				'public_key'     => 'pk_0000000000000000000000000000', // PLACEHOLDER — real Freemius public key goes here.
				'is_premium'     => false,
				'has_addons'     => false,
				'has_paid_plans' => true,
				'menu'           => array(
					'slug'    => 'onomark-trademark-check',
					'parent'  => array(
						'slug' => 'options-general.php',
					),
					'account' => true,
					'support' => true,
				),
			) );
		}

		return $onomark_tc_fs;
	}

	// Init Freemius.
	onomark_tc_fs();

	// Signal that the SDK was initiated.
	do_action( 'onomark_tc_fs_loaded' );
}

define( 'ONOMARK_TC_VERSION', '1.1.0' );
define( 'ONOMARK_TC_FILE', __FILE__ );
define( 'ONOMARK_TC_DIR', plugin_dir_path( __FILE__ ) );
define( 'ONOMARK_TC_URL', plugin_dir_url( __FILE__ ) );

/**
 * The ONOMARK API gateway base URL. This is the only external service
 * this plugin talks to.
 */
define( 'ONOMARK_TC_GATEWAY', 'https://nqnqpbusjrsartwjfznu.supabase.co/functions/v1/onomark-gateway' );

require_once ONOMARK_TC_DIR . 'includes/class-onomark-api-client.php';
require_once ONOMARK_TC_DIR . 'includes/class-onomark-admin.php';
require_once ONOMARK_TC_DIR . 'includes/class-onomark-frontend.php';
require_once ONOMARK_TC_DIR . 'includes/class-onomark-woocommerce.php';

/**
 * Default plugin options.
 *
 * @return array<string,mixed>
 */
function onomark_tc_default_options() {
	return array(
		'api_key'            => '',
		'frontend_access'    => 'logged_in', // 'logged_in' or 'everyone'.
		'rate_limit_per_day' => 20,          // Per visitor IP, front-end form only.
	);
}

/**
 * Read one plugin option with a fallback to the defaults.
 *
 * @param string $key     Option name without prefix.
 * @param mixed  $default Value returned when the option is not set.
 * @return mixed
 */
function onomark_tc_get_option( $key, $default = null ) {
	$options = get_option( 'onomark_tc_options', null );
	if ( ! is_array( $options ) ) {
		$options = onomark_tc_default_options();
	}
	if ( array_key_exists( $key, $options ) ) {
		return $options[ $key ];
	}
	$defaults = onomark_tc_default_options();
	if ( null !== $default ) {
		return $default;
	}
	return array_key_exists( $key, $defaults ) ? $defaults[ $key ] : null;
}

/**
 * Activation: seed the options with defaults, without overwriting
 * existing values on re-activation.
 */
function onomark_tc_activate() {
	$existing = get_option( 'onomark_tc_options', null );
	if ( ! is_array( $existing ) ) {
		add_option( 'onomark_tc_options', onomark_tc_default_options(), '', false );
	}
}
register_activation_hook( __FILE__, 'onomark_tc_activate' );

/**
 * Boot the plugin components.
 */
function onomark_tc_init() {
	load_plugin_textdomain( 'onomark-trademark-check', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );

	$client = new ONOMARK_TC_API_Client();

	if ( is_admin() ) {
		new ONOMARK_TC_Admin( $client );
	}

	new ONOMARK_TC_Frontend( $client );
	new ONOMARK_TC_WooCommerce( $client );
}
add_action( 'plugins_loaded', 'onomark_tc_init' );
