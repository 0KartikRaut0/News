<?php
/**
 * Auth modal HTML render + wp_footer hook.
 * Extracted from neonews_render_auth_modal() in the theme.
 *
 * @package NeoNewsAuth
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class NeoNews_Auth_Modal {

	public static function init() {
		// Hook into wp_footer at priority 5, same position the theme used.
		add_action( 'wp_footer', array( __CLASS__, 'render' ), 5 );
	}

	public static function render() {
		if ( is_user_logged_in() ) {
			return;
		}

		$can_register = function_exists( 'neonews_is_feature_enabled' )
			? neonews_is_feature_enabled( 'auth_allow_registration' )
			: false;
		?>
		<div id="nn-auth-modal" class="nn-modal" aria-hidden="true" role="dialog" aria-labelledby="nn-auth-title">
			<div class="nn-modal-backdrop" data-close-modal></div>
			<div class="nn-modal-dialog nn-modal-dialog-auth">
				<button type="button" class="nn-modal-close" data-close-modal aria-label="<?php esc_attr_e( 'Close', 'neonews-auth' ); ?>">×</button>

				<?php if ( $can_register ) : ?>
				<div class="nn-auth-tabs" role="tablist">
					<button type="button" class="nn-auth-tab is-active" data-auth-tab="login" role="tab" aria-selected="true"><?php esc_html_e( 'Sign In', 'neonews-auth' ); ?></button>
					<button type="button" class="nn-auth-tab" data-auth-tab="register" role="tab" aria-selected="false"><?php esc_html_e( 'Sign Up', 'neonews-auth' ); ?></button>
				</div>
				<?php endif; ?>

				<div id="nn-auth-panel-login" class="nn-auth-panel is-active" data-auth-panel="login">
					<h2 id="nn-auth-title"><?php esc_html_e( 'Welcome back', 'neonews-auth' ); ?></h2>
					<p><?php esc_html_e( 'Sign in to track your reading, likes, and comments.', 'neonews-auth' ); ?></p>
					<form id="nn-login-form" class="nn-auth-form" autocomplete="on" action="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" method="post">
						<label for="nn-login-user"><?php esc_html_e( 'Email or username', 'neonews-auth' ); ?></label>
						<input type="text" id="nn-login-user" name="log" class="nn-form-input" required autocomplete="username" />
						<label for="nn-login-pass"><?php esc_html_e( 'Password', 'neonews-auth' ); ?></label>
						<div class="nn-pass-wrap">
							<input type="password" id="nn-login-pass" name="pwd" class="nn-form-input" required autocomplete="current-password" />
							<button type="button" class="nn-pass-toggle" aria-label="<?php esc_attr_e( 'Show password', 'neonews-auth' ); ?>" data-target="nn-login-pass">
								<span class="nn-pass-icon nn-pass-show">👁</span>
								<span class="nn-pass-icon nn-pass-hide" hidden>🙈</span>
							</button>
						</div>
						<label class="nn-checkbox-label"><input type="checkbox" name="rememberme" value="forever" /> <?php esc_html_e( 'Remember me', 'neonews-auth' ); ?></label>
						<?php
						if ( class_exists( 'NeoNews_Captcha' ) ) {
							NeoNews_Captcha::render_widget( 'login' );
						}
						?>
						<button type="submit" class="nn-btn nn-btn-full"><?php esc_html_e( 'Sign In', 'neonews-auth' ); ?></button>
						<p class="nn-auth-error" hidden></p>
					</form>
					<p class="nn-auth-footer">
						<button type="button" class="nn-auth-link-btn" data-auth-tab="forgot"><?php esc_html_e( 'Forgot password?', 'neonews-auth' ); ?></button>
					</p>
				</div>

				<div id="nn-auth-panel-forgot" class="nn-auth-panel" data-auth-panel="forgot" hidden>
					<h2><?php esc_html_e( 'Reset your password', 'neonews-auth' ); ?></h2>
					<p><?php esc_html_e( 'Enter the email address on your account. We will send a link to reset your password.', 'neonews-auth' ); ?></p>
					<form id="nn-forgot-form" class="nn-auth-form">
						<label for="nn-forgot-email"><?php esc_html_e( 'Email address', 'neonews-auth' ); ?></label>
						<input type="email" id="nn-forgot-email" name="user_email" class="nn-form-input" required autocomplete="email" />
						<button type="submit" class="nn-btn nn-btn-full"><?php esc_html_e( 'Send reset link', 'neonews-auth' ); ?></button>
						<p class="nn-auth-success" hidden></p>
						<p class="nn-auth-error" hidden></p>
					</form>
					<p class="nn-auth-footer">
						<button type="button" class="nn-auth-link-btn" data-auth-tab="login"><?php esc_html_e( 'Back to sign in', 'neonews-auth' ); ?></button>
						<?php if ( $can_register ) : ?>
							<?php esc_html_e( ' · ', 'neonews-auth' ); ?>
							<button type="button" class="nn-auth-link-btn" data-auth-tab="register"><?php esc_html_e( 'Create an account', 'neonews-auth' ); ?></button>
						<?php endif; ?>
					</p>
				</div>

				<?php if ( $can_register ) : ?>
				<div id="nn-auth-panel-register" class="nn-auth-panel" data-auth-panel="register" hidden>
					<h2><?php esc_html_e( 'Create your account', 'neonews-auth' ); ?></h2>
					<p><?php esc_html_e( 'Join to save likes, follow stories, and submit news.', 'neonews-auth' ); ?></p>
					<form id="nn-register-form" class="nn-auth-form nn-auth-form-register">
						<?php
						if ( function_exists( 'neonews_render_registration_form_fields' ) ) {
							neonews_render_registration_form_fields();
						}
						if ( class_exists( 'NeoNews_Captcha' ) ) {
							NeoNews_Captcha::render_widget( 'register' );
						}
						?>
						<button type="submit" class="nn-btn nn-btn-full"><?php esc_html_e( 'Create Account', 'neonews-auth' ); ?></button>
						<p class="nn-auth-error" hidden></p>
					</form>
					<p class="nn-auth-footer">
						<?php esc_html_e( 'Already have an account?', 'neonews-auth' ); ?>
						<button type="button" class="nn-auth-link-btn" data-auth-tab="login"><?php esc_html_e( 'Sign in', 'neonews-auth' ); ?></button>
					</p>
				</div>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}
}
