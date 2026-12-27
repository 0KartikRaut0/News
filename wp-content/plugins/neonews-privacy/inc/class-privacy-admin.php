<?php
/**
 * Privacy & consent admin settings UI.
 * Hooks into the theme's neonews_admin_privacy_section action when available,
 * and adds a standalone submenu under NewsPulse as a fallback.
 *
 * @package NeoNews_Privacy
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class NeoNews_Privacy_Admin
 */
class NeoNews_Privacy_Admin {

	/**
	 * Register hooks.
	 */
	public static function init() {
		// Hook into the theme section action if the theme supports it.
		add_action( 'neonews_admin_privacy_section', array( __CLASS__, 'render_privacy_fields' ) );

		// Add standalone submenu under NewsPulse as a fallback (always register,
		// the theme may be swapped later).
		add_action( 'admin_menu', array( __CLASS__, 'register_submenu' ), 20 );
	}

	/**
	 * Register submenu page under NewsPulse.
	 */
	public static function register_submenu() {
		// Only add the submenu when the parent NewsPulse menu exists.
		if ( ! menu_page_url( 'neonews-settings', false ) ) {
			return;
		}

		add_submenu_page(
			'neonews-settings',
			__( 'Privacy & Consent', 'neonews-privacy' ),
			__( 'Privacy', 'neonews-privacy' ),
			'manage_options',
			'neonews-privacy',
			array( __CLASS__, 'render_standalone_page' )
		);
	}

	// -------------------------------------------------------------------------
	// Render helpers
	// -------------------------------------------------------------------------

	/**
	 * Render standalone admin page (submenu).
	 */
	public static function render_standalone_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		if ( isset( $_POST['neonews_platform_settings'] ) && check_admin_referer( 'neonews_privacy_save' ) ) {
			self::save_settings( $_POST['neonews_platform_settings'] );
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Privacy settings saved.', 'neonews-privacy' ) . '</p></div>';
		}

		$settings = function_exists( 'neonews_get_settings' ) ? neonews_get_settings() : get_option( 'neonews_platform_settings', array() );
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Privacy & Consent', 'neonews-privacy' ); ?></h1>
			<p class="description">
				<?php esc_html_e( 'Configure cookie consent banner, ad gating, and Google Analytics. These settings are shared with the main NewsPulse platform settings.', 'neonews-privacy' ); ?>
			</p>

			<form method="post" action="">
				<?php wp_nonce_field( 'neonews_privacy_save' ); ?>
				<table class="form-table">
					<?php self::render_privacy_fields( $settings ); ?>
				</table>
				<?php submit_button( __( 'Save Privacy Settings', 'neonews-privacy' ) ); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * Render privacy/consent settings rows.
	 * Called both from the standalone page and from the theme's section action.
	 *
	 * @param array $settings Current settings (optional — fetched automatically if not passed).
	 */
	public static function render_privacy_fields( $settings = null ) {
		if ( null === $settings ) {
			$settings = function_exists( 'neonews_get_settings' ) ? neonews_get_settings() : get_option( 'neonews_platform_settings', array() );
		}
		?>
		<tr>
			<th scope="row"><?php esc_html_e( 'Enable banner', 'neonews-privacy' ); ?></th>
			<td>
				<label>
					<input type="checkbox" name="neonews_platform_settings[cookie_banner_enabled]" value="1" <?php checked( ! empty( $settings['cookie_banner_enabled'] ) ); ?> />
					<?php esc_html_e( 'Show bottom cookie consent bar', 'neonews-privacy' ); ?>
				</label>
			</td>
		</tr>
		<tr>
			<th scope="row"><?php esc_html_e( 'Gate ad zones', 'neonews-privacy' ); ?></th>
			<td>
				<label>
					<input type="checkbox" name="neonews_platform_settings[cookie_gate_ads]" value="1" <?php checked( ! empty( $settings['cookie_gate_ads'] ) ); ?> />
					<?php esc_html_e( 'Hide advertisements until user accepts all cookies', 'neonews-privacy' ); ?>
				</label>
			</td>
		</tr>
		<tr>
			<th scope="row"><?php esc_html_e( 'Gate statistics', 'neonews-privacy' ); ?></th>
			<td>
				<label>
					<input type="checkbox" name="neonews_platform_settings[cookie_gate_statistics]" value="1" <?php checked( ! empty( $settings['cookie_gate_statistics'] ) ); ?> />
					<?php esc_html_e( 'Pause view/share counting until user accepts all cookies', 'neonews-privacy' ); ?>
				</label>
			</td>
		</tr>
		<tr>
			<th scope="row"><?php esc_html_e( 'Google Analytics', 'neonews-privacy' ); ?></th>
			<td>
				<label>
					<input type="checkbox" name="neonews_platform_settings[analytics_enabled]" value="1" <?php checked( ! empty( $settings['analytics_enabled'] ) ); ?> />
					<?php esc_html_e( 'Load Google Analytics only after "Accept all cookies"', 'neonews-privacy' ); ?>
				</label>
			</td>
		</tr>
		<tr>
			<th scope="row">
				<label for="neonews-privacy-ga-id"><?php esc_html_e( 'GA Measurement ID', 'neonews-privacy' ); ?></label>
			</th>
			<td>
				<input type="text" id="neonews-privacy-ga-id" name="neonews_platform_settings[google_analytics_id]" value="<?php echo esc_attr( $settings['google_analytics_id'] ?? '' ); ?>" class="regular-text" placeholder="G-XXXXXXXXXX" />
				<p class="description"><?php esc_html_e( 'Your Google Analytics 4 ID (starts with G-). Leave empty to skip analytics.', 'neonews-privacy' ); ?></p>
			</td>
		</tr>
		<tr>
			<th scope="row"><?php esc_html_e( 'Custom scripts (optional)', 'neonews-privacy' ); ?></th>
			<td>
				<textarea name="neonews_platform_settings[cookie_custom_script]" rows="4" class="large-text code"><?php echo esc_textarea( $settings['cookie_custom_script'] ?? '' ); ?></textarea>
				<p class="description"><?php esc_html_e( 'Extra tracking snippets (e.g. Meta Pixel) injected only after full consent. Admin only.', 'neonews-privacy' ); ?></p>
			</td>
		</tr>
		<?php
	}

	/**
	 * Save privacy settings from the standalone form.
	 *
	 * @param array $input Raw POST input from neonews_platform_settings[].
	 */
	private static function save_settings( $input ) {
		if ( ! is_array( $input ) ) {
			return;
		}

		$previous = get_option( 'neonews_platform_settings', array() );
		if ( ! is_array( $previous ) ) {
			$previous = array();
		}

		$previous['cookie_banner_enabled']  = ! empty( $input['cookie_banner_enabled'] );
		$previous['cookie_gate_ads']        = ! empty( $input['cookie_gate_ads'] );
		$previous['cookie_gate_statistics'] = ! empty( $input['cookie_gate_statistics'] );
		$previous['analytics_enabled']      = ! empty( $input['analytics_enabled'] );
		$previous['google_analytics_id']    = sanitize_text_field( $input['google_analytics_id'] ?? '' );
		$previous['cookie_custom_script']   = isset( $input['cookie_custom_script'] ) ? wp_unslash( $input['cookie_custom_script'] ) : '';

		update_option( 'neonews_platform_settings', $previous );
	}
}
