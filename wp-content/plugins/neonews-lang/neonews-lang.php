<?php
/**
 * Plugin Name: NeoNews Language Switcher
 * Description: Switches site UI language between English, Hindi and Marathi. Each language has its own logo. Articles are not translated — only branding, navigation labels and UI strings change.
 * Version: 1.0.0
 * Requires at least: 5.9
 * Requires PHP: 7.4
 * Author: NeoNews Team
 * License: GPL v2 or later
 * Text Domain: neonews-lang
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'NEONEWS_LANG_VERSION', '1.0.0' );
define( 'NEONEWS_LANG_DIR', plugin_dir_path( __FILE__ ) );
define( 'NEONEWS_LANG_URL', plugin_dir_url( __FILE__ ) );

require_once NEONEWS_LANG_DIR . 'includes/class-lang-switcher.php';
require_once NEONEWS_LANG_DIR . 'includes/class-lang-translations.php';
require_once NEONEWS_LANG_DIR . 'includes/class-lang-menu.php';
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
		NeoNews_Lang_Menu::init();
		NeoNews_Lang_Settings::init();
		NeoNews_Lang_Logo::init();
	}
}

// Attach gettext filter at the very earliest moment — before plugins_loaded fires fully.
// This ensures every __() call, including those in theme functions.php, is intercepted.
add_action( 'plugins_loaded', array( 'NeoNews_Lang_Translations', 'init' ), 1 );

add_action( 'plugins_loaded', array( 'NeoNews_Lang', 'instance' ) );
