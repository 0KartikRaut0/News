<?php
/**
 * Plugin Name: NeoNews Ads
 * Description: Ad zones, AdSense integration, and mobile sticky ads for NeoNews. Deactivate to remove all advertising from the site.
 * Version:     1.0.0
 * Author:      NeoNews
 * Text Domain: neonews-ads
 *
 * @package NeoNews_Ads
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'NEONEWS_ADS_VERSION', '1.0.0' );
define( 'NEONEWS_ADS_DIR', plugin_dir_path( __FILE__ ) );
define( 'NEONEWS_ADS_URI', plugin_dir_url( __FILE__ ) );

/**
 * Sentinel function — allows the theme and other plugins to check whether
 * this plugin is active without calling is_plugin_active().
 *
 * @return true
 */
function neonews_ads_enabled() {
	return true;
}

/**
 * Load plugin classes.
 */
require_once NEONEWS_ADS_DIR . 'inc/class-ad-zones.php';
require_once NEONEWS_ADS_DIR . 'inc/class-adsense.php';
require_once NEONEWS_ADS_DIR . 'inc/class-ad-admin.php';

/**
 * Enqueue plugin public assets.
 */
function neonews_ads_enqueue_assets() {
	wp_enqueue_style(
		'neonews-ads',
		NEONEWS_ADS_URI . 'public/css/ads.css',
		array(),
		NEONEWS_ADS_VERSION
	);

	wp_enqueue_script(
		'neonews-ads',
		NEONEWS_ADS_URI . 'public/js/ads.js',
		array(),
		NEONEWS_ADS_VERSION,
		true
	);
}
add_action( 'wp_enqueue_scripts', 'neonews_ads_enqueue_assets', 20 );

/**
 * Plugin deactivation hook — graceful no-op.
 * Widget areas registered by this plugin disappear automatically when the
 * plugin is deactivated; WordPress unregisters them when the hook is not run.
 */
register_deactivation_hook( __FILE__, function () {
	// No database cleanup required; WordPress removes sidebar registrations
	// automatically when the plugin is inactive and widgets_init is not fired.
} );
