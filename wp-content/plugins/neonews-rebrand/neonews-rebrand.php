<?php
/**
 * Plugin Name: NeoNews Rebrand
 * Description: Change theme and plugin display names, author, and NewsPulse admin branding — with optional on-disk header updates and backups.
 * Version:     1.0.0
 * Requires at least: 5.9
 * Requires PHP: 7.4
 * Author:      NeoNews Team
 * Text Domain: neonews-rebrand
 *
 * @package NeoNews_Rebrand
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'NEONEWS_REBRAND_VERSION', '1.0.0' );
define( 'NEONEWS_REBRAND_FILE', __FILE__ );
define( 'NEONEWS_REBRAND_DIR', plugin_dir_path( __FILE__ ) );
define( 'NEONEWS_REBRAND_URL', plugin_dir_url( __FILE__ ) );
define( 'NEONEWS_REBRAND_BACKUP_OPTION', 'neonews_rebrand_file_backups' );

require_once NEONEWS_REBRAND_DIR . 'inc/class-rebrand-settings.php';
require_once NEONEWS_REBRAND_DIR . 'inc/class-rebrand-filters.php';
require_once NEONEWS_REBRAND_DIR . 'inc/class-rebrand-file-writer.php';
require_once NEONEWS_REBRAND_DIR . 'inc/class-rebrand-theme-screenshot.php';

if ( is_admin() ) {
	require_once NEONEWS_REBRAND_DIR . 'admin/class-rebrand-admin.php';
	NeoNews_Rebrand_Admin::init();
}

add_action( 'plugins_loaded', 'neonews_rebrand_bootstrap', 1 );

/**
 * Load display filters when enabled.
 */
function neonews_rebrand_bootstrap() {
	$settings = NeoNews_Rebrand_Settings::get();
	if ( ! empty( $settings['enable_display_filters'] ) ) {
		NeoNews_Rebrand_Filters::init();
	}
}