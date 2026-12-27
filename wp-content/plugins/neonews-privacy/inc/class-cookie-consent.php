<?php
/**
 * Cookie consent — full GDPR-style gating.
 * Moved from wp-content/themes/neonews-theme/inc/cookie-consent.php
 *
 * @package NeoNews_Privacy
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class NeoNews_Cookie_Consent
 */
class NeoNews_Cookie_Consent {

	/**
	 * Register hooks.
	 */
	public static function init() {
		add_filter( 'body_class', array( __CLASS__, 'body_classes' ), 20 );
		add_action( 'wp_footer', array( __CLASS__, 'render_banner' ), 15 );
		add_action( 'wp_head', array( __CLASS__, 'output_consent_mode_defaults' ), 1 );
		add_action( 'wp_head', array( __CLASS__, 'output_analytics_scripts' ), 99 );
		add_filter( 'neonews_allow_view_tracking', array( __CLASS__, 'filter_allow_view_tracking' ) );
		add_action( 'wp_ajax_neonews_cookie_consent', array( __CLASS__, 'ajax_save_consent' ) );
		add_action( 'wp_ajax_nopriv_neonews_cookie_consent', array( __CLASS__, 'ajax_save_consent' ) );
	}

	// -------------------------------------------------------------------------
	// Core helpers
	// -------------------------------------------------------------------------

	/**
	 * Is the cookie banner enabled?
	 *
	 * @return bool
	 */
	public static function banner_enabled() {
		$settings = neonews_get_settings();
		return ! empty( $settings['cookie_banner_enabled'] );
	}

	/**
	 * Current consent level: 'all', 'essential', or '' (not yet chosen).
	 *
	 * @return string
	 */
	public static function get_level() {
		if ( ! self::banner_enabled() ) {
			return 'all';
		}

		if ( isset( $_COOKIE['neonews_cookie_consent'] ) ) {
			$value = sanitize_text_field( wp_unslash( $_COOKIE['neonews_cookie_consent'] ) );
			if ( in_array( $value, array( 'all', 'essential' ), true ) ) {
				return $value;
			}
		}

		if ( is_user_logged_in() ) {
			$stored = get_user_meta( get_current_user_id(), '_neonews_cookie_consent', true );
			if ( in_array( $stored, array( 'all', 'essential' ), true ) ) {
				return $stored;
			}
		}

		return '';
	}

	/**
	 * Has the user given any consent?
	 *
	 * @return bool
	 */
	public static function has_consent() {
		$level = self::get_level();
		return in_array( $level, array( 'all', 'essential' ), true );
	}

	/**
	 * May a non-essential category run?
	 *
	 * @param string $category analytics|marketing|statistics
	 * @return bool
	 */
	public static function allows( $category ) {
		if ( ! self::banner_enabled() ) {
			return true;
		}

		$settings = neonews_get_settings();
		$level    = self::get_level();

		if ( 'all' === $level ) {
			return true;
		}

		if ( 'analytics' === $category ) {
			if ( empty( $settings['analytics_enabled'] ) || empty( $settings['google_analytics_id'] ) ) {
				return true;
			}
			return false;
		}

		if ( 'marketing' === $category ) {
			if ( empty( $settings['cookie_gate_ads'] ) ) {
				return true;
			}
			return false;
		}

		if ( 'statistics' === $category ) {
			if ( empty( $settings['cookie_gate_statistics'] ) ) {
				return true;
			}
			return false;
		}

		return false;
	}

	/**
	 * Should marketing ad zones render?
	 *
	 * @return bool
	 */
	public static function should_show_marketing() {
		return self::allows( 'marketing' );
	}

	/**
	 * Consent data for JavaScript.
	 *
	 * @return array
	 */
	public static function get_js_config() {
		$settings = neonews_get_settings();

		$config = array(
			'bannerEnabled'    => self::banner_enabled(),
			'level'            => self::get_level(),
			'analyticsEnabled' => ! empty( $settings['analytics_enabled'] ) && ! empty( $settings['google_analytics_id'] ),
			'gaId'             => ! empty( $settings['google_analytics_id'] ) ? sanitize_text_field( $settings['google_analytics_id'] ) : '',
			'gateAds'          => ! empty( $settings['cookie_gate_ads'] ),
			'gateStatistics'   => ! empty( $settings['cookie_gate_statistics'] ),
			'hasCustomScript'  => ! empty( $settings['cookie_custom_script'] ),
		);

		return apply_filters( 'neonews_consent_js_config', $config );
	}

	// -------------------------------------------------------------------------
	// Hooks
	// -------------------------------------------------------------------------

	/**
	 * Body classes for consent state.
	 *
	 * @param array $classes Classes.
	 * @return array
	 */
	public static function body_classes( $classes ) {
		$level = self::get_level();
		if ( $level ) {
			$classes[] = 'nn-consent-' . $level;
		} else {
			$classes[] = 'nn-consent-pending';
		}

		if ( ! self::allows( 'marketing' ) ) {
			$classes[] = 'nn-consent-no-marketing';
		}

		if ( ! self::allows( 'analytics' ) ) {
			$classes[] = 'nn-consent-no-analytics';
		}

		if ( ! self::allows( 'statistics' ) ) {
			$classes[] = 'nn-consent-no-statistics';
		}

		return $classes;
	}

	/**
	 * Render cookie banner in footer.
	 */
	public static function render_banner() {
		if ( ! self::banner_enabled() ) {
			return;
		}

		$cookies_url = function_exists( 'neonews_get_legal_page_url' ) ? neonews_get_legal_page_url( 'cookies-policy' ) : '#';
		$privacy_url = function_exists( 'neonews_get_legal_page_url' ) ? neonews_get_legal_page_url( 'privacy-policy' ) : '#';
		$hidden      = self::has_consent() ? ' nn-cookie-hidden' : '';
		?>
		<div id="nn-cookie-banner" class="nn-cookie-banner<?php echo esc_attr( $hidden ); ?>" role="dialog" aria-live="polite" aria-label="<?php esc_attr_e( 'Cookie consent', 'neonews-privacy' ); ?>" aria-hidden="<?php echo self::has_consent() ? 'true' : 'false'; ?>">
			<div class="nn-cookie-inner nn-container">
				<div class="nn-cookie-text">
					<strong><?php esc_html_e( 'We use cookies', 'neonews-privacy' ); ?></strong>
					<p><?php esc_html_e( 'Essential cookies run the site (login, preferences). Analytics, ads, and read statistics only load if you accept all cookies.', 'neonews-privacy' ); ?>
						<a href="<?php echo esc_url( $cookies_url ); ?>"><?php esc_html_e( 'Cookies Policy', 'neonews-privacy' ); ?></a> ·
						<a href="<?php echo esc_url( $privacy_url ); ?>"><?php esc_html_e( 'Privacy', 'neonews-privacy' ); ?></a>
					</p>
				</div>
				<div class="nn-cookie-actions">
					<button type="button" class="nn-btn nn-btn-outline nn-cookie-essential" data-consent="essential"><?php esc_html_e( 'Essential only', 'neonews-privacy' ); ?></button>
					<button type="button" class="nn-btn nn-cookie-accept" data-consent="all"><?php esc_html_e( 'Accept all cookies', 'neonews-privacy' ); ?></button>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Output Google Consent Mode v2 defaults (must run before GA/AdSense).
	 */
	public static function output_consent_mode_defaults() {
		if ( ! self::banner_enabled() ) {
			return;
		}

		$settings = neonews_get_settings();
		$has_ga   = ! empty( $settings['analytics_enabled'] ) && ! empty( $settings['google_analytics_id'] );
		$has_ads  = function_exists( 'neonews_adsense_is_active' ) && neonews_adsense_is_active();

		if ( ! $has_ga && ! $has_ads ) {
			return;
		}

		$level         = self::get_level();
		$analytics_val = ( 'all' === $level ) ? 'granted' : 'denied';
		$marketing_val = ( 'all' === $level && self::allows( 'marketing' ) ) ? 'granted' : 'denied';
		?>
		<script>
		window.dataLayer = window.dataLayer || [];
		function gtag(){dataLayer.push(arguments);}
		gtag('consent', 'default', {
			'analytics_storage':          '<?php echo esc_js( $analytics_val ); ?>',
			'ad_storage':                 '<?php echo esc_js( $marketing_val ); ?>',
			'ad_user_data':               '<?php echo esc_js( $marketing_val ); ?>',
			'ad_personalization':         '<?php echo esc_js( $marketing_val ); ?>',
			'functionality_storage':      'granted',
			'security_storage':           'granted',
			'wait_for_update':            500
		});
		</script>
		<?php
	}

	/**
	 * Output Google Analytics when consent allows.
	 */
	public static function output_analytics_scripts() {
		if ( ! self::allows( 'analytics' ) ) {
			return;
		}

		$settings = neonews_get_settings();
		if ( empty( $settings['analytics_enabled'] ) || empty( $settings['google_analytics_id'] ) ) {
			self::output_custom_consent_scripts();
			return;
		}

		$ga_id = sanitize_text_field( $settings['google_analytics_id'] );
		?>
		<script async src="<?php echo esc_url( 'https://www.googletagmanager.com/gtag/js?id=' . rawurlencode( $ga_id ) ); ?>"></script>
		<script>
		window.dataLayer = window.dataLayer || [];
		function gtag(){dataLayer.push(arguments);}
		gtag('js', new Date());
		gtag('config', <?php echo wp_json_encode( $ga_id ); ?>, { anonymize_ip: true });
		window.nnGaLoaded = true;
		</script>
		<?php

		self::output_custom_consent_scripts();
	}

	/**
	 * Output optional third-party scripts — only after full consent.
	 */
	public static function output_custom_consent_scripts() {
		if ( 'all' !== self::get_level() ) {
			return;
		}

		$settings = neonews_get_settings();
		if ( empty( $settings['cookie_custom_script'] ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted admin-only field.
		echo "\n" . $settings['cookie_custom_script'] . "\n";
	}

	/**
	 * Gate view tracking in NeoNews Core.
	 *
	 * @param bool $allow Allow tracking.
	 * @return bool
	 */
	public static function filter_allow_view_tracking( $allow ) {
		return $allow && self::allows( 'statistics' );
	}

	/**
	 * AJAX save consent handler.
	 */
	public static function ajax_save_consent() {
		check_ajax_referer( 'neonews_nonce', 'nonce' );

		$consent = isset( $_POST['consent'] ) ? sanitize_text_field( wp_unslash( $_POST['consent'] ) ) : '';
		if ( ! in_array( $consent, array( 'all', 'essential', 'rejected' ), true ) ) {
			wp_send_json_error();
		}

		if ( is_user_logged_in() ) {
			update_user_meta( get_current_user_id(), '_neonews_cookie_consent', $consent );
			update_user_meta( get_current_user_id(), '_neonews_cookie_consent_date', current_time( 'mysql' ) );
		}

		wp_send_json_success(
			array(
				'consent' => $consent,
				'config'  => self::get_js_config(),
			)
		);
	}
}

// -------------------------------------------------------------------------
// Global wrapper functions — keep these so the ads plugin (and anything else)
// can call neonews_cookie_allows() without caring whether this plugin or the
// theme is providing it.
// -------------------------------------------------------------------------

if ( ! function_exists( 'neonews_cookie_banner_enabled' ) ) {
	function neonews_cookie_banner_enabled() {
		return NeoNews_Cookie_Consent::banner_enabled();
	}
}

if ( ! function_exists( 'neonews_get_cookie_consent_level' ) ) {
	function neonews_get_cookie_consent_level() {
		return NeoNews_Cookie_Consent::get_level();
	}
}

if ( ! function_exists( 'neonews_has_cookie_consent' ) ) {
	function neonews_has_cookie_consent() {
		return NeoNews_Cookie_Consent::has_consent();
	}
}

if ( ! function_exists( 'neonews_cookie_allows' ) ) {
	/**
	 * May a non-essential category run?
	 * Global wrapper — called by the ads plugin and other integrations.
	 *
	 * @param string $category analytics|marketing|statistics
	 * @return bool
	 */
	function neonews_cookie_allows( $category ) {
		return NeoNews_Cookie_Consent::allows( $category );
	}
}

if ( ! function_exists( 'neonews_should_show_marketing_content' ) ) {
	function neonews_should_show_marketing_content() {
		return NeoNews_Cookie_Consent::should_show_marketing();
	}
}

if ( ! function_exists( 'neonews_get_consent_js_config' ) ) {
	function neonews_get_consent_js_config() {
		return NeoNews_Cookie_Consent::get_js_config();
	}
}
