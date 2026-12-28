<?php
/**
 * Rebrand settings storage and defaults.
 *
 * @package NeoNews_Rebrand
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Settings helper.
 */
class NeoNews_Rebrand_Settings {

	const OPTION = 'neonews_rebrand_settings';

	/**
	 * Default settings.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'enable_display_filters' => true,
			'author_name'              => '',
			'author_uri'               => '',
			'product_name'             => '',
			'brand_from'               => 'NeoNews',
			'brand_to'                 => '',
			'product_from'             => 'NewsPulse',
			'product_to'               => '',
			'theme_name'               => '',
			'theme_description'        => '',
			'theme_screenshot_id'      => 0,
			'theme_screenshot_to_disk' => false,
			'plugin_overrides'         => array(),
			'replace_in_admin_ui'      => true,
			'replace_on_frontend'      => false,
		);
	}

	/**
	 * Get merged settings.
	 *
	 * @return array
	 */
	public static function get() {
		$saved = get_option( self::OPTION, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		$out = wp_parse_args( $saved, self::defaults() );
		if ( ! is_array( $out['plugin_overrides'] ) ) {
			$out['plugin_overrides'] = array();
		}
		return $out;
	}

	/**
	 * Save settings.
	 *
	 * @param array $settings Settings.
	 */
	public static function save( $settings ) {
		if ( ! is_array( $settings ) ) {
			$settings = array();
		}
		$clean = wp_parse_args( $settings, self::get() );

		$clean['enable_display_filters'] = ! empty( $settings['enable_display_filters'] );
		$clean['replace_in_admin_ui']    = ! empty( $settings['replace_in_admin_ui'] );
		$clean['replace_on_frontend']    = ! empty( $settings['replace_on_frontend'] );

		$clean['author_name']       = sanitize_text_field( $clean['author_name'] ?? '' );
		$clean['author_uri']        = esc_url_raw( $clean['author_uri'] ?? '' );
		$clean['product_name']      = sanitize_text_field( $clean['product_name'] ?? '' );
		$clean['brand_from']        = sanitize_text_field( $clean['brand_from'] ?? '' );
		$clean['brand_to']          = sanitize_text_field( $clean['brand_to'] ?? '' );
		$clean['product_from']      = sanitize_text_field( $clean['product_from'] ?? '' );
		$clean['product_to']        = sanitize_text_field( $clean['product_to'] ?? '' );
		$clean['theme_name']        = sanitize_text_field( $clean['theme_name'] ?? '' );
		$clean['theme_description'] = sanitize_textarea_field( $clean['theme_description'] ?? '' );
		$clean['theme_screenshot_id'] = absint( $settings['theme_screenshot_id'] ?? 0 );
		$clean['theme_screenshot_to_disk'] = ! empty( $settings['theme_screenshot_to_disk'] );

		$overrides = array();
		if ( ! empty( $clean['plugin_overrides'] ) && is_array( $clean['plugin_overrides'] ) ) {
			foreach ( $clean['plugin_overrides'] as $basename => $row ) {
				if ( ! is_string( $basename ) || ! is_array( $row ) ) {
					continue;
				}
				$basename = sanitize_text_field( $basename );
				if ( '' === $basename ) {
					continue;
				}
				$name = isset( $row['name'] ) ? sanitize_text_field( $row['name'] ) : '';
				$desc = isset( $row['description'] ) ? sanitize_textarea_field( $row['description'] ) : '';
				if ( '' === $name && '' === $desc ) {
					continue;
				}
				$overrides[ $basename ] = array(
					'name'        => $name,
					'description' => $desc,
				);
			}
		}
		$clean['plugin_overrides'] = $overrides;

		update_option( self::OPTION, $clean, false );
	}

	/**
	 * Effective product label for string replacement (product_to or product_name).
	 *
	 * @param array|null $settings Settings.
	 * @return string
	 */
	public static function effective_product_to( $settings = null ) {
		$settings = $settings ?? self::get();
		if ( ! empty( $settings['product_to'] ) ) {
			return $settings['product_to'];
		}
		if ( ! empty( $settings['product_name'] ) ) {
			return $settings['product_name'];
		}
		return '';
	}

	/**
	 * Effective brand replacement target.
	 *
	 * @param array|null $settings Settings.
	 * @return string
	 */
	public static function effective_brand_to( $settings = null ) {
		$settings = $settings ?? self::get();
		if ( ! empty( $settings['brand_to'] ) ) {
			return $settings['brand_to'];
		}
		return $settings['product_name'] ?? '';
	}

	/**
	 * Build string replacement pairs for gettext (ordered).
	 *
	 * @return array<int, array{from:string,to:string}>
	 */
	public static function get_string_replacements() {
		$s = self::get();
		$pairs = array();

		$product_from = trim( $s['product_from'] ?? '' );
		$product_to   = self::effective_product_to( $s );
		if ( $product_from && $product_to && $product_from !== $product_to ) {
			$pairs[] = array(
				'from' => $product_from,
				'to'   => $product_to,
			);
		}

		$brand_from = trim( $s['brand_from'] ?? '' );
		$brand_to   = self::effective_brand_to( $s );
		if ( $brand_from && $brand_to && $brand_from !== $brand_to ) {
			$pairs[] = array(
				'from' => $brand_from,
				'to'   => $brand_to,
			);
		}

		return $pairs;
	}
}