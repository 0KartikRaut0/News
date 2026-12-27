<?php
/**
 * Header and mobile auth UI injection via theme action hooks.
 *
 * The theme calls:
 *   do_action('neonews_header_auth_ui')   — desktop header Sign In / Sign Up buttons (guest only)
 *   do_action('neonews_mobile_auth_ui')   — mobile drawer guest auth buttons
 *
 * @package NeoNewsAuth
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class NeoNews_Auth_Header {

	public static function init() {
		add_action( 'neonews_header_auth_ui',  array( __CLASS__, 'render_header_guest_buttons' ) );
		add_action( 'neonews_mobile_auth_ui',  array( __CLASS__, 'render_mobile_guest_buttons' ) );
	}

	/**
	 * Renders the guest Sign In / Sign Up buttons for the desktop header.
	 * Only called when user is NOT logged in (the theme already handles the
	 * logged-in user menu; this hook fires only for the guest branch).
	 */
	public static function render_header_guest_buttons() {
		$can_register = function_exists( 'neonews_is_feature_enabled' )
			? neonews_is_feature_enabled( 'auth_allow_registration' )
			: false;
		?>
		<button type="button" class="nn-btn nn-btn-outline nn-btn-auth nn-open-login"><?php esc_html_e( 'Sign In', 'neonews-auth' ); ?></button>
		<?php if ( $can_register ) : ?>
		<button type="button" class="nn-btn nn-btn-signup nn-btn-auth nn-open-signup"><?php esc_html_e( 'Sign up', 'neonews-auth' ); ?></button>
		<?php endif;
	}

	/**
	 * Renders the guest Sign In / Sign Up buttons inside the mobile nav drawer.
	 */
	public static function render_mobile_guest_buttons() {
		$can_register = function_exists( 'neonews_is_feature_enabled' )
			? neonews_is_feature_enabled( 'auth_allow_registration' )
			: false;
		?>
		<div class="nn-mobile-auth nn-mobile-auth-guest">
			<button type="button" class="nn-btn nn-btn-outline nn-btn-auth nn-open-login"><?php esc_html_e( 'Sign In', 'neonews-auth' ); ?></button>
			<?php if ( $can_register ) : ?>
			<button type="button" class="nn-btn nn-btn-signup nn-btn-auth nn-open-signup"><?php esc_html_e( 'Sign up', 'neonews-auth' ); ?></button>
			<?php endif; ?>
		</div>
		<?php
	}
}
