<?php
/**
 * Ad zone registration and rendering.
 *
 * @package NeoNews_Ads
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class NeoNews_Ads_Ad_Zones
 */
class NeoNews_Ads_Ad_Zones {

	/**
	 * Bootstrap hooks.
	 */
	public static function init() {
		add_action( 'widgets_init', array( __CLASS__, 'register_ad_zones' ), 20 );
		add_action( 'wp_footer', array( __CLASS__, 'render_mobile_sticky_ad' ), 5 );
	}

	/**
	 * Register all ad widget areas.
	 */
	public static function register_ad_zones() {
		$zones = array(
			array(
				'name'        => esc_html__( 'Header Ad Banner', 'neonews' ),
				'id'          => 'ad-header',
				'description' => esc_html__( '728x90 or responsive ad below navigation.', 'neonews' ),
				'class'       => '',
			),
			array(
				'name'        => esc_html__( 'In-Content Ad', 'neonews' ),
				'id'          => 'ad-content',
				'description' => esc_html__( 'Ad slot between homepage sections.', 'neonews' ),
				'class'       => 'nn-ad-content',
			),
			array(
				'name'        => esc_html__( 'Mobile Sticky Ad', 'neonews' ),
				'id'          => 'ad-mobile',
				'description' => esc_html__( 'Sticky bottom ad on mobile only.', 'neonews' ),
				'class'       => 'nn-ad-mobile',
			),
			array(
				'name'        => esc_html__( 'Home — Below Hero', 'neonews' ),
				'id'          => 'ad-home-hero',
				'description' => esc_html__( 'Wide banner directly below the featured carousel.', 'neonews' ),
				'class'       => 'nn-ad-home',
			),
			array(
				'name'        => esc_html__( 'Home — Between Categories', 'neonews' ),
				'id'          => 'ad-home-mid',
				'description' => esc_html__( 'Ad between category blocks on homepage.', 'neonews' ),
				'class'       => 'nn-ad-home',
			),
			array(
				'name'        => esc_html__( 'Home — Before Videos', 'neonews' ),
				'id'          => 'ad-home-videos',
				'description' => esc_html__( 'Ad slot above the Watch / Videos section.', 'neonews' ),
				'class'       => 'nn-ad-home',
			),
			array(
				'name'        => esc_html__( 'Home — Sidebar / Rail', 'neonews' ),
				'id'          => 'ad-home-sidebar',
				'description' => esc_html__( 'Right rail ad on homepage (desktop).', 'neonews' ),
				'class'       => 'nn-ad-home',
			),
			array(
				'name'        => esc_html__( 'Home — Footer Area', 'neonews' ),
				'id'          => 'ad-home-footer',
				'description' => esc_html__( 'Ad above site footer on homepage.', 'neonews' ),
				'class'       => 'nn-ad-home',
			),
			array(
				'name'        => esc_html__( 'Single Post Ad', 'neonews' ),
				'id'          => 'ad-single',
				'description' => esc_html__( 'Ad after article content on single posts.', 'neonews' ),
				'class'       => 'nn-ad-single',
			),
			array(
				'name'        => esc_html__( 'Archive Ad', 'neonews' ),
				'id'          => 'ad-archive',
				'description' => esc_html__( 'Ad below archive title on category/tag pages.', 'neonews' ),
				'class'       => 'nn-ad-archive',
			),
			array(
				'name'        => esc_html__( 'Sidebar Ad', 'neonews' ),
				'id'          => 'ad-sidebar',
				'description' => esc_html__( 'Ad in the sidebar on archive and other pages.', 'neonews' ),
				'class'       => 'nn-ad-sidebar',
			),
		);

		foreach ( $zones as $zone ) {
			$extra_class = $zone['class'] ? ' ' . $zone['class'] : '';
			register_sidebar( array(
				'name'          => $zone['name'],
				'id'            => $zone['id'],
				'description'   => $zone['description'],
				'before_widget' => '<div id="%1$s" class="nn-ad-widget widget' . $extra_class . ' %2$s">',
				'after_widget'  => '</div>',
				'before_title'  => '<span class="nn-ad-label">',
				'after_title'   => '</span>',
			) );
		}
	}

	/**
	 * Render mobile sticky ad in footer (extracted from theme's neonews_footer_extras).
	 */
	public static function render_mobile_sticky_ad() {
		if ( function_exists( 'neonews_is_ad_zone_enabled' ) && neonews_is_ad_zone_enabled( 'ad-mobile' ) ) {
			neonews_ad_zone(
				'ad-mobile',
				__( '320×50 — Mobile sticky placement', 'neonews' ),
				array( 'mobile_sticky' => true )
			);
		}
	}
}

NeoNews_Ads_Ad_Zones::init();

// ---------------------------------------------------------------------------
// Global function wrappers — keep the same names templates call directly.
// ---------------------------------------------------------------------------

/**
 * Check whether a specific ad zone is enabled.
 *
 * @param string $zone_id Sidebar / zone ID.
 * @return bool
 */
if ( ! function_exists( 'neonews_is_ad_zone_enabled' ) ) {
	function neonews_is_ad_zone_enabled( $zone_id ) {
		$settings = function_exists( 'neonews_get_settings' ) ? neonews_get_settings() : (array) get_option( 'neonews_platform_settings', array() );
		if ( empty( $settings['ads_master'] ) ) {
			return false;
		}
		if ( ! isset( $settings['ad_zones'][ $zone_id ] ) ) {
			return true;
		}
		return (bool) $settings['ad_zones'][ $zone_id ];
	}
}

/**
 * Render an ad zone or placeholder.
 *
 * @param string $zone_id     Sidebar / zone ID.
 * @param string $placeholder Fallback text when empty.
 * @param array  $args        Optional render args.
 */
if ( ! function_exists( 'neonews_ad_zone' ) ) {
	function neonews_ad_zone( $zone_id, $placeholder = '', $args = array() ) {
		if ( ! neonews_is_ad_zone_enabled( $zone_id ) ) {
			return;
		}

		if ( false === apply_filters( 'neonews_should_render_ad_zone', true, $zone_id ) ) {
			return;
		}

		$args = wp_parse_args(
			$args,
			array(
				'mobile_sticky' => false,
			)
		);

		$settings   = function_exists( 'neonews_get_settings' ) ? neonews_get_settings() : (array) get_option( 'neonews_platform_settings', array() );
		$gate_ads   = function_exists( 'neonews_cookie_banner_enabled' ) && neonews_cookie_banner_enabled() && ! empty( $settings['cookie_gate_ads'] );
		$show_ads   = ! function_exists( 'neonews_should_show_marketing_content' ) || neonews_should_show_marketing_content();
		$gate_class = $gate_ads ? ' nn-consent-marketing' : '';
		$hide_class = ( $gate_ads && ! $show_ads ) ? ' nn-consent-marketing-hidden' : '';

		$leaderboard_zones = function_exists( 'neonews_get_leaderboard_ad_zones' )
			? neonews_get_leaderboard_ad_zones()
			: array( 'ad-header', 'ad-home-hero', 'ad-home-mid', 'ad-content', 'ad-home-footer' );
		$wrap_class        = in_array( $zone_id, $leaderboard_zones, true ) ? ' nn-ad-leaderboard' : '';

		$zone_markup = '';
		ob_start();

		if ( is_active_sidebar( $zone_id ) ) {
			dynamic_sidebar( $zone_id );
		} elseif ( function_exists( 'neonews_render_adsense_unit' ) && neonews_render_adsense_unit( $zone_id ) ) {
			// AdSense rendered.
		} else {
			if ( ! $placeholder ) {
				$placeholder = __( 'Advertisement — add your ad widget in Appearance → Widgets', 'neonews' );
			}
			echo '<div class="nn-ad-placeholder">';
			echo '<span class="nn-ad-tag">' . esc_html__( 'Ad', 'neonews' ) . ' · 728×90</span>';
			echo '<p>' . esc_html( $placeholder ) . '</p>';
			echo '</div>';
		}

		$zone_markup = ob_get_clean();
		if ( '' === $zone_markup ) {
			return;
		}

		if ( $args['mobile_sticky'] ) {
			echo '<div class="nn-ad-mobile-wrap' . esc_attr( $gate_class . $hide_class ) . '">';
		}

		echo '<div class="nn-ad-zone' . esc_attr( $wrap_class . $gate_class . $hide_class ) . '" data-zone="' . esc_attr( $zone_id ) . '">';
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped helpers above.
		echo $zone_markup;
		echo '</div>';

		if ( $args['mobile_sticky'] ) {
			echo '</div>';
		}
	}
}
