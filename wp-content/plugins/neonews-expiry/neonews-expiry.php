<?php
/**
 * Plugin Name: NeoNews Post Expiry
 * Description: Schedule posts to auto-expire (unpublish) at a chosen date & time. Expired posts stay visible to admins for a final review before permanent deletion.
 * Version: 1.0.0
 * Requires at least: 5.9
 * Requires PHP: 7.4
 * Author: NeoNews Team
 * License: GPL v2 or later
 * Text Domain: neonews-expiry
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'NEONEWS_EXPIRY_VERSION', '1.0.0' );
define( 'NEONEWS_EXPIRY_DIR', plugin_dir_path( __FILE__ ) );
define( 'NEONEWS_EXPIRY_URL', plugin_dir_url( __FILE__ ) );

require_once NEONEWS_EXPIRY_DIR . 'includes/class-expiry-meta.php';
require_once NEONEWS_EXPIRY_DIR . 'includes/class-expiry-scheduler.php';
require_once NEONEWS_EXPIRY_DIR . 'includes/class-expiry-admin.php';
require_once NEONEWS_EXPIRY_DIR . 'includes/class-expiry-log.php';

final class NeoNews_Expiry {

	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		NeoNews_Expiry_Meta::init();
		NeoNews_Expiry_Scheduler::init();
		NeoNews_Expiry_Admin::init();
		add_action( 'admin_menu', array( 'NeoNews_Expiry_Log', 'register_menu' ), 20 );
	}
}

add_action( 'plugins_loaded', array( 'NeoNews_Expiry', 'instance' ) );
add_action( 'plugins_loaded', array( 'NeoNews_Expiry_Log', 'install' ), 1 );

/* ---------- activation / deactivation ---------- */

register_activation_hook( __FILE__, 'neonews_expiry_activate' );
function neonews_expiry_activate() {
	NeoNews_Expiry_Scheduler::register_cron();
	NeoNews_Expiry_Log::install();
}

register_deactivation_hook( __FILE__, 'neonews_expiry_deactivate' );
function neonews_expiry_deactivate() {
	NeoNews_Expiry_Scheduler::clear_cron();
}
