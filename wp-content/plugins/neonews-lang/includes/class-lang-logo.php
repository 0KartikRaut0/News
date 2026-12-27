<?php
/**
 * Per-language logo — overrides the theme's custom logo with the
 * language-specific one when a non-default language is active.
 *
 * Options stored:
 *   nn_lang_logo_en  — attachment ID for English logo
 *   nn_lang_logo_hi  — attachment ID for Hindi logo
 *   nn_lang_logo_mr  — attachment ID for Marathi logo
 *
 * @package NeoNews_Lang
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class NeoNews_Lang_Logo {

	public static function init() {
		// Override the logo output — hook with high priority to beat the theme.
		add_filter( 'get_custom_logo',         array( __CLASS__, 'filter_custom_logo' ), 20 );
		add_filter( 'theme_mod_custom_logo',   array( __CLASS__, 'filter_logo_theme_mod' ), 20 );
	}

	/* ------------------------------------------------------------------ */
	/*  Get the attachment ID for the current language                     */
	/* ------------------------------------------------------------------ */

	/**
	 * Detect active language from Google Translate cookie (googtrans=/en/hi).
	 */
	public static function current_lang() {
		if ( ! empty( $_COOKIE['googtrans'] ) ) {
			$parts = explode( '/', trim( $_COOKIE['googtrans'], '/' ) );
			if ( ! empty( $parts[1] ) ) {
				$code = sanitize_key( $parts[1] );
				if ( in_array( $code, array( 'hi', 'mr', 'en' ), true ) ) {
					return $code;
				}
			}
		}
		return 'en';
	}

	public static function get_logo_id( $lang = null ) {
		if ( null === $lang ) {
			$lang = self::current_lang();
		}
		$id = (int) get_option( 'nn_lang_logo_' . $lang, 0 );
		// Fall back to English if the language-specific logo isn't set.
		if ( ! $id && 'en' !== $lang ) {
			$id = (int) get_option( 'nn_lang_logo_en', 0 );
		}
		return $id;
	}

	/* ------------------------------------------------------------------ */
	/*  Filters                                                            */
	/* ------------------------------------------------------------------ */

	/**
	 * Filter the full <a><img></a> logo HTML.
	 */
	public static function filter_custom_logo( $html ) {
		if ( is_admin() ) {
			return $html;
		}

		$logo_id = self::get_logo_id();
		if ( ! $logo_id ) {
			return $html; // No language logo set — use whatever the theme has.
		}

		$logo_url = wp_get_attachment_image_url( $logo_id, 'full' );
		if ( ! $logo_url ) {
			return $html;
		}

		$alt    = get_bloginfo( 'name' );
		$height = function_exists( 'neonews_get_setting' ) ? (int) neonews_get_setting( 'logo_height', 60 ) : 60;
		$style  = 'height:' . $height . 'px;width:auto;display:block;';

		return sprintf(
			'<img src="%s" alt="%s" class="custom-logo nn-lang-logo" itemprop="logo" style="%s" />',
			esc_url( $logo_url ),
			esc_attr( $alt ),
			esc_attr( $style )
		);
	}

	/**
	 * Filter the theme_mod so has_custom_logo() returns true when a lang logo is set.
	 */
	public static function filter_logo_theme_mod( $value ) {
		if ( is_admin() ) {
			return $value;
		}
		$logo_id = self::get_logo_id();
		if ( $logo_id ) {
			return $logo_id;
		}
		return $value;
	}
}
