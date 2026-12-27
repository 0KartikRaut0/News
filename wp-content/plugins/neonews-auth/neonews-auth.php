<?php
/**
 * Plugin Name: NeoNews Auth
 * Description: Login, sign-up, and password-reset modal for NeoNews. Deactivate to remove all auth UI from the site.
 * Version: 1.0.0
 * Text Domain: neonews-auth
 *
 * @package NeoNewsAuth
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'NEONEWS_AUTH_VERSION', '1.0.0' );
define( 'NEONEWS_AUTH_DIR', plugin_dir_path( __FILE__ ) );
define( 'NEONEWS_AUTH_URI', plugin_dir_url( __FILE__ ) );

/**
 * Sentinel function: its existence tells the theme that the plugin is active.
 * Theme checks with function_exists('neonews_auth_enabled').
 */
function neonews_auth_enabled() {
	return true;
}

// Load plugin classes.
require_once NEONEWS_AUTH_DIR . 'inc/class-auth-ajax.php';
require_once NEONEWS_AUTH_DIR . 'inc/class-auth-modal.php';
require_once NEONEWS_AUTH_DIR . 'inc/class-auth-header.php';
require_once NEONEWS_AUTH_DIR . 'inc/class-auth-admin.php';

// Bootstrap.
NeoNews_Auth_Ajax::init();
NeoNews_Auth_Modal::init();
NeoNews_Auth_Header::init();
NeoNews_Auth_Admin::init();

/**
 * Enqueue plugin CSS and JS.
 */
function neonews_auth_enqueue_assets() {
	wp_enqueue_style(
		'neonews-auth',
		NEONEWS_AUTH_URI . 'public/css/auth.css',
		array(),
		NEONEWS_AUTH_VERSION
	);

	wp_enqueue_script(
		'neonews-auth',
		NEONEWS_AUTH_URI . 'public/js/auth.js',
		array(),
		NEONEWS_AUTH_VERSION,
		true
	);
	// The plugin relies on neonewsData already localized by the theme (nonce, ajaxUrl, i18n).
}
add_action( 'wp_enqueue_scripts', 'neonews_auth_enqueue_assets', 30 );

/**
 * Keep WordPress membership setting aligned with NeoNews registration toggle.
 * Moved here from theme so it still runs when plugin is active.
 */
function neonews_auth_sync_wp_registration() {
	if ( ! function_exists( 'neonews_is_feature_enabled' ) ) {
		return;
	}
	$allow = neonews_is_feature_enabled( 'auth_allow_registration' ) ? 1 : 0;
	if ( (int) get_option( 'users_can_register' ) !== $allow ) {
		update_option( 'users_can_register', $allow );
	}
}
add_action( 'init', 'neonews_auth_sync_wp_registration', 20 );

/**
 * On deactivation: reset registration setting and flush rules.
 */
function neonews_auth_deactivate() {
	update_option( 'users_can_register', 0 );
	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'neonews_auth_deactivate' );
