<?php
/**
 * Admin settings UI for the auth plugin.
 * Hooks into the theme's admin settings page via neonews_admin_registration_settings action.
 * Extracted from neonews_admin_render_registration_settings() in auth-registration.php.
 *
 * @package NeoNewsAuth
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class NeoNews_Auth_Admin {

	public static function init() {
		// Hook into the theme's admin settings action so our panel appears
		// in the existing NewsPulse settings page without a separate menu entry.
		add_action( 'neonews_admin_registration_settings', array( __CLASS__, 'render_settings' ) );
	}

	/**
	 * Render the Login & Sign-up settings section.
	 *
	 * @param array $settings Current saved settings array.
	 */
	public static function render_settings( $settings ) {
		$defs  = function_exists( 'neonews_get_builtin_registration_field_defs' )
			? neonews_get_builtin_registration_field_defs()
			: array();
		$saved = isset( $settings['reg_fields'] ) && is_array( $settings['reg_fields'] ) ? $settings['reg_fields'] : array();
		?>
		<h2><?php esc_html_e( 'Login & sign up', 'neonews-auth' ); ?></h2>
		<p class="description"><?php esc_html_e( 'Controls the sign-in modal, registration form fields, and password reset by email.', 'neonews-auth' ); ?></p>
		<table class="form-table">
			<tr>
				<th><?php esc_html_e( 'Allow registration', 'neonews-auth' ); ?></th>
				<td>
					<label><input type="checkbox" name="neonews_platform_settings[auth_allow_registration]" value="1" <?php checked( ! empty( $settings['auth_allow_registration'] ) ); ?> /> <?php esc_html_e( 'Show Sign Up tab and registration buttons', 'neonews-auth' ); ?></label>
					<p class="description"><?php esc_html_e( 'Also updates WordPress Settings → General → Membership.', 'neonews-auth' ); ?></p>
				</td>
			</tr>
			<?php if ( ! empty( $defs ) ) : ?>
			<tr>
				<th><?php esc_html_e( 'Sign-up fields', 'neonews-auth' ); ?></th>
				<td>
					<table class="widefat striped" style="max-width:680px;">
						<thead>
							<tr>
								<th><?php esc_html_e( 'Field', 'neonews-auth' ); ?></th>
								<th><?php esc_html_e( 'Show on sign-up', 'neonews-auth' ); ?></th>
								<th><?php esc_html_e( 'Required', 'neonews-auth' ); ?></th>
								<th><?php esc_html_e( 'Notes', 'neonews-auth' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $defs as $key => $def ) : ?>
								<?php
								$cfg      = isset( $saved[ $key ] ) && is_array( $saved[ $key ] ) ? $saved[ $key ] : array();
								$required = isset( $cfg['required'] ) ? ! empty( $cfg['required'] ) : ! empty( $def['required'] );
								$is_core  = in_array( $key, array( 'email', 'password' ), true );

								if ( 'username' === $key ) {
									$enabled = isset( $cfg['enabled'] )
										? ! empty( $cfg['enabled'] )
										: ! ( function_exists( 'neonews_is_feature_enabled' ) && neonews_is_feature_enabled( 'auth_auto_username' ) );
								} else {
									$enabled = ! isset( $cfg['enabled'] ) || ! empty( $cfg['enabled'] );
								}
								?>
								<tr>
									<td><strong><?php echo esc_html( $def['label'] ); ?></strong><br /><code><?php echo esc_html( $key ); ?></code></td>
									<td>
										<?php if ( $is_core ) : ?>
											<em style="color:#888"><?php esc_html_e( 'Always shown', 'neonews-auth' ); ?></em>
											<input type="hidden" name="neonews_platform_settings[reg_fields][<?php echo esc_attr( $key ); ?>][enabled]" value="1" />
										<?php else : ?>
											<input type="checkbox"
												name="neonews_platform_settings[reg_fields][<?php echo esc_attr( $key ); ?>][enabled]"
												value="1"
												<?php checked( $enabled ); ?>
												<?php if ( 'username' === $key ) : ?>id="nn-admin-username-show"<?php endif; ?>
											/>
											<?php if ( 'username' === $key ) : ?>
												<span style="color:#555;font-size:12px;margin-left:4px;"><?php esc_html_e( '(uncheck to auto-generate username from email)', 'neonews-auth' ); ?></span>
												<input type="hidden" id="nn-admin-auto-username-mirror"
													name="neonews_platform_settings[auth_auto_username]" value="<?php echo $enabled ? '0' : '1'; ?>" />
											<?php endif; ?>
										<?php endif; ?>
									</td>
									<td>
										<?php if ( $is_core || 'username' === $key ) : ?>
											<em style="color:#888"><?php esc_html_e( 'Always required', 'neonews-auth' ); ?></em>
											<input type="hidden" name="neonews_platform_settings[reg_fields][<?php echo esc_attr( $key ); ?>][required]" value="1" />
										<?php else : ?>
											<input type="checkbox" name="neonews_platform_settings[reg_fields][<?php echo esc_attr( $key ); ?>][required]" value="1" <?php checked( $required ); ?> />
										<?php endif; ?>
									</td>
									<td style="font-size:12px;color:#888;">
										<?php if ( $is_core ) : ?>
											<?php esc_html_e( 'Core — cannot be hidden', 'neonews-auth' ); ?>
										<?php elseif ( 'username' === $key ) : ?>
											<?php esc_html_e( 'User logs in with email or username', 'neonews-auth' ); ?>
										<?php endif; ?>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
					<p class="description" style="margin-top:8px;">
						<?php esc_html_e( 'Email and Password are always required. Username can be shown (user picks their own) or hidden (auto-generated from email).', 'neonews-auth' ); ?>
					</p>
				</td>
			</tr>
			<?php endif; ?>
			<tr>
				<th><?php esc_html_e( 'Additional fields', 'neonews-auth' ); ?></th>
				<td>
					<textarea name="neonews_platform_settings[reg_custom_fields]" rows="6" class="large-text code" placeholder="phone|Phone number|tel|1&#10;city|City|text|0"><?php echo esc_textarea( $settings['reg_custom_fields'] ?? '' ); ?></textarea>
					<p class="description">
						<?php esc_html_e( 'One field per line:', 'neonews-auth' ); ?>
						<code>meta_key|Label|type|required</code>.
						<?php esc_html_e( 'Types: text, email, tel, textarea. Required: 1 or 0. Saved to user profile as nn_reg_meta_key.', 'neonews-auth' ); ?>
					</p>
				</td>
			</tr>
		</table>
		<script>
		(function(){
			var showCb = document.getElementById('nn-admin-username-show');
			var mirror = document.getElementById('nn-admin-auto-username-mirror');
			if (!showCb || !mirror) return;
			showCb.addEventListener('change', function(){
				mirror.value = showCb.checked ? '0' : '1';
			});
		})();
		</script>
		<?php
	}
}
