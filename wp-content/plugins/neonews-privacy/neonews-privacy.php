<?php
/**
 * Plugin Name: NeoNews Privacy
 * Description: Cookie consent banner, GDPR compliance, Google Analytics, and privacy policy management for NeoNews. Deactivate to remove the cookie banner and open all consent gates.
 * Version:     1.0.0
 * Author:      NeoNews
 * Text Domain: neonews-privacy
 *
 * @package NeoNews_Privacy
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'NEONEWS_PRIVACY_VERSION', '1.0.0' );
define( 'NEONEWS_PRIVACY_DIR', plugin_dir_path( __FILE__ ) );
define( 'NEONEWS_PRIVACY_URL', plugin_dir_url( __FILE__ ) );

/**
 * Sentinel function — the theme's cookie-consent.php checks for this.
 * When this returns true the theme file skips its own definitions.
 *
 * @return bool
 */
function neonews_privacy_enabled() {
	return true;
}

// Load class files.
require_once NEONEWS_PRIVACY_DIR . 'inc/class-cookie-consent.php';
require_once NEONEWS_PRIVACY_DIR . 'inc/class-privacy-admin.php';

// Boot the classes.
NeoNews_Cookie_Consent::init();
NeoNews_Privacy_Admin::init();

/**
 * Enqueue front-end assets.
 */
function neonews_privacy_enqueue_assets() {
	if ( is_admin() ) {
		return;
	}

	wp_enqueue_style(
		'neonews-privacy',
		NEONEWS_PRIVACY_URL . 'public/css/privacy.css',
		array(),
		NEONEWS_PRIVACY_VERSION
	);

	wp_enqueue_script(
		'neonews-privacy',
		NEONEWS_PRIVACY_URL . 'public/js/privacy.js',
		array(),
		NEONEWS_PRIVACY_VERSION,
		true
	);
}
add_action( 'wp_enqueue_scripts', 'neonews_privacy_enqueue_assets' );
