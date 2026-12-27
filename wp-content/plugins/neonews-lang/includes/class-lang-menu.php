<?php
/**
 * Language-aware nav menu switcher.
 *
 * Registers extra nav menu locations (primary-hi, primary-mr, mobile-hi, mobile-mr).
 * At runtime swaps 'primary' and 'mobile' to the language-specific location when a
 * non-English language is active.
 *
 * Setup in wp-admin:
 *   Appearance → Menus → create "Main Menu - Hindi" → assign to "Primary (Hindi)"
 *   Appearance → Menus → create "Main Menu - Marathi" → assign to "Primary (Marathi)"
 *
 * @package NeoNews_Lang
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class NeoNews_Lang_Menu {

	public static function init() {
		// Register the extra locations so they appear in Appearance → Menus.
		add_action( 'after_setup_theme', array( __CLASS__, 'register_locations' ), 20 );

		// Swap the active location at render time (frontend only).
		add_filter( 'theme_mod_nav_menu_locations', array( __CLASS__, 'swap_locations' ) );
	}

	/* ------------------------------------------------------------------ */
	/*  Register extra locations                                           */
	/* ------------------------------------------------------------------ */

	public static function register_locations() {
		register_nav_menus( array(
			'primary-hi' => __( 'Primary Menu (Hindi)', 'neonews-lang' ),
			'primary-mr' => __( 'Primary Menu (Marathi)', 'neonews-lang' ),
			'mobile-hi'  => __( 'Mobile Menu (Hindi)', 'neonews-lang' ),
			'mobile-mr'  => __( 'Mobile Menu (Marathi)', 'neonews-lang' ),
			'footer-hi'  => __( 'Footer Menu (Hindi)', 'neonews-lang' ),
			'footer-mr'  => __( 'Footer Menu (Marathi)', 'neonews-lang' ),
		) );
	}

	/* ------------------------------------------------------------------ */
	/*  Swap at runtime                                                    */
	/* ------------------------------------------------------------------ */

	public static function swap_locations( $locations ) {
		if ( is_admin() ) {
			return $locations;
		}

		$lang = NeoNews_Lang_Switcher::current();
		if ( 'en' === $lang ) {
			return $locations;
		}

		// Map: base location => language-specific location suffix.
		$swaps = array( 'primary', 'mobile', 'footer' );

		foreach ( $swaps as $base ) {
			$lang_loc = $base . '-' . $lang; // e.g. 'primary-hi'

			// Only swap if the language-specific location has a menu assigned.
			if ( ! empty( $locations[ $lang_loc ] ) ) {
				$locations[ $base ] = $locations[ $lang_loc ];
			}
		}

		return $locations;
	}
}
