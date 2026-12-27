<?php
/**
 * Plugin Name: NeoNews Language Switcher
 * Description: EN / HI / MR switcher buttons (triggers Google Translate). Per-language logos and site name.
 * Version: 2.0.0
 * Requires at least: 5.9
 * Requires PHP: 7.4
 * Author: NeoNews Team
 * License: GPL v2 or later
 * Text Domain: neonews-lang
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'NEONEWS_LANG_VERSION', '2.0.0' );
define( 'NEONEWS_LANG_DIR', plugin_dir_path( __FILE__ ) );
define( 'NEONEWS_LANG_URL', plugin_dir_url( __FILE__ ) );

require_once NEONEWS_LANG_DIR . 'includes/class-lang-switcher.php';
require_once NEONEWS_LANG_DIR . 'includes/class-lang-settings.php';
require_once NEONEWS_LANG_DIR . 'includes/class-lang-logo.php';

final class NeoNews_Lang {

	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		NeoNews_Lang_Switcher::init();
		NeoNews_Lang_Settings::init();
		NeoNews_Lang_Logo::init();
	}
}

add_action( 'plugins_loaded', array( 'NeoNews_Lang', 'instance' ) );
