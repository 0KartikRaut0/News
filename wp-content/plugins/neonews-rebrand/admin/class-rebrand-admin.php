<?php
/**
 * Rebrand admin settings page.
 *
 * @package NeoNews_Rebrand
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin UI.
 */
class NeoNews_Rebrand_Admin {

	const PAGE_SLUG = 'neonews-rebrand';

	/**
	 * Init hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 99 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_neonews_rebrand_save', array( __CLASS__, 'handle_save' ) );
		add_action( 'admin_post_neonews_rebrand_write_headers', array( __CLASS__, 'handle_write_headers' ) );
		add_action( 'admin_post_neonews_rebrand_restore', array( __CLASS__, 'handle_restore' ) );
		add_action( 'admin_post_neonews_rebrand_export', array( __CLASS__, 'handle_export' ) );
		add_action( 'admin_post_neonews_rebrand_apply_screenshot', array( __CLASS__, 'handle_apply_screenshot' ) );
	}

	/**
	 * Register menu.
	 */
	public static function menu() {
		global $menu;

		$has_parent = false;
		if ( is_array( $menu ) ) {
			foreach ( $menu as $item ) {
				if ( isset( $item[2] ) && 'neonews-settings' === $item[2] ) {
					$has_parent = true;
					break;
				}
			}
		}

		if ( $has_parent ) {
			add_submenu_page(
				'neonews-settings',
				__( 'Rebrand names', 'neonews-rebrand' ),
				__( 'Rebrand', 'neonews-rebrand' ),
				'manage_options',
				self::PAGE_SLUG,
				array( __CLASS__, 'render' )
			);
			return;
		}

		add_options_page(
			__( 'NeoNews Rebrand', 'neonews-rebrand' ),
			__( 'NeoNews Rebrand', 'neonews-rebrand' ),
			'manage_options',
			self::PAGE_SLUG,
			array( __CLASS__, 'render' )
		);
	}

	/**
	 * Enqueue admin CSS on our page.
	 *
	 * @param string $hook Hook.
	 */
	public static function assets( $hook ) {
		if ( false === strpos( $hook, self::PAGE_SLUG ) ) {
			return;
		}
		wp_enqueue_style(
			'neonews-rebrand-admin',
			NEONEWS_REBRAND_URL . 'admin/css/admin.css',
			array(),
			NEONEWS_REBRAND_VERSION
		);

		wp_enqueue_media();
		wp_enqueue_script(
			'neonews-rebrand-admin',
			NEONEWS_REBRAND_URL . 'admin/js/admin.js',
			array( 'jquery' ),
			NEONEWS_REBRAND_VERSION,
			true
		);
		wp_localize_script(
			'neonews-rebrand-admin',
			'nnRebrandAdmin',
			array(
				'title'       => __( 'Select theme thumbnail', 'neonews-rebrand' ),
				'button'      => __( 'Use this image', 'neonews-rebrand' ),
				'placeholder' => __( 'No thumbnail selected', 'neonews-rebrand' ),
			)
		);
	}

	/**
	 * Redirect back with notice.
	 *
	 * @param string $status Status key.
	 * @param string $msg    Message.
	 */
	private static function redirect_notice( $status, $msg ) {
		set_transient( 'neonews_rebrand_notice_' . get_current_user_id(), array( $status, $msg ), 30 );
		wp_safe_redirect( self::page_url() );
		exit;
	}

	/**
	 * Admin URL for this plugin's settings screen.
	 *
	 * @return string
	 */
	private static function page_url() {
		global $menu;
		if ( is_array( $menu ) ) {
			foreach ( $menu as $item ) {
				if ( isset( $item[2] ) && 'neonews-settings' === $item[2] ) {
					return admin_url( 'admin.php?page=' . self::PAGE_SLUG );
				}
			}
		}
		return admin_url( 'options-general.php?page=' . self::PAGE_SLUG );
	}

	/**
	 * Show transient notice.
	 */
	private static function render_notice() {
		$key = 'neonews_rebrand_notice_' . get_current_user_id();
		$row = get_transient( $key );
		if ( ! $row || ! is_array( $row ) ) {
			return;
		}
		delete_transient( $key );
		$class = ( 'error' === $row[0] ) ? 'notice-error' : 'notice-success';
		printf(
			'<div class="notice %1$s is-dismissible"><p>%2$s</p></div>',
			esc_attr( $class ),
			esc_html( $row[1] )
		);
	}

	/**
	 * Save settings POST.
	 */
	public static function handle_save() {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'neonews_rebrand_save' ) ) {
			wp_die( esc_html__( 'Unauthorized', 'neonews-rebrand' ) );
		}

		$input = isset( $_POST['neonews_rebrand'] ) ? wp_unslash( $_POST['neonews_rebrand'] ) : array();
		if ( ! is_array( $input ) ) {
			$input = array();
		}

		NeoNews_Rebrand_Settings::save( $input );

		$msg = __( 'Rebrand settings saved.', 'neonews-rebrand' );
		if ( ! empty( $input['theme_screenshot_to_disk'] ) && ! empty( $input['theme_screenshot_id'] ) ) {
			$result = NeoNews_Rebrand_Theme_Screenshot::apply_to_theme( absint( $input['theme_screenshot_id'] ) );
			if ( ! empty( $result['success'] ) ) {
				$msg .= ' ' . $result['message'];
			} else {
				self::redirect_notice( 'error', $msg . ' ' . ( $result['message'] ?? '' ) );
			}
		}

		self::redirect_notice( 'success', $msg );
	}

	/**
	 * Apply screenshot only (without full settings save).
	 */
	public static function handle_apply_screenshot() {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'neonews_rebrand_apply_screenshot' ) ) {
			wp_die( esc_html__( 'Unauthorized', 'neonews-rebrand' ) );
		}

		$settings = NeoNews_Rebrand_Settings::get();
		$result   = NeoNews_Rebrand_Theme_Screenshot::apply_to_theme( (int) ( $settings['theme_screenshot_id'] ?? 0 ) );

		if ( empty( $result['success'] ) ) {
			self::redirect_notice( 'error', $result['message'] ?? __( 'Failed.', 'neonews-rebrand' ) );
		}
		self::redirect_notice( 'success', $result['message'] );
	}

	/**
	 * Write headers POST.
	 */
	public static function handle_write_headers() {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'neonews_rebrand_write_headers' ) ) {
			wp_die( esc_html__( 'Unauthorized', 'neonews-rebrand' ) );
		}

		$result = NeoNews_Rebrand_File_Writer::apply_headers();
		$msg    = sprintf(
			/* translators: 1: updated count, 2: skipped count */
			__( 'Headers updated on %1$d file(s). Skipped %2$d.', 'neonews-rebrand' ),
			(int) $result['updated'],
			(int) $result['skipped']
		);
		if ( ! empty( $result['errors'] ) ) {
			$msg .= ' ' . implode( ' ', $result['errors'] );
			self::redirect_notice( 'error', $msg );
		}
		self::redirect_notice( 'success', $msg );
	}

	/**
	 * Restore backups POST.
	 */
	public static function handle_restore() {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'neonews_rebrand_restore' ) ) {
			wp_die( esc_html__( 'Unauthorized', 'neonews-rebrand' ) );
		}

		$result = NeoNews_Rebrand_File_Writer::restore_all_backups();
		$msg    = sprintf(
			/* translators: %d: file count */
			__( 'Restored %d file(s) from backup.', 'neonews-rebrand' ),
			(int) $result['restored']
		);
		if ( ! empty( $result['errors'] ) ) {
			$msg .= ' ' . __( 'Some files could not be restored.', 'neonews-rebrand' );
			self::redirect_notice( 'error', $msg );
		}
		self::redirect_notice( 'success', $msg );
	}

	/**
	 * Export JSON.
	 */
	public static function handle_export() {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'neonews_rebrand_export' ) ) {
			wp_die( esc_html__( 'Unauthorized', 'neonews-rebrand' ) );
		}

		$data = NeoNews_Rebrand_Settings::get();
		unset( $data['plugin_overrides'] );
		$data['plugin_overrides'] = NeoNews_Rebrand_Settings::get()['plugin_overrides'];

		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=neonews-rebrand-settings.json' );
		echo wp_json_encode( NeoNews_Rebrand_Settings::get(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE );
		exit;
	}

	/**
	 * Render page.
	 */
	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		self::render_notice();

		$settings = NeoNews_Rebrand_Settings::get();
		$plugins  = get_plugins();
		$backups  = NeoNews_Rebrand_File_Writer::list_backups();
		?>
		<div class="wrap nn-rebrand-wrap">
			<h1><?php esc_html_e( 'NeoNews Rebrand', 'neonews-rebrand' ); ?></h1>
			<p class="description">
				<?php esc_html_e( 'Change how theme and plugin names, author, and admin labels appear. Use display filters for safe, reversible branding — or write headers to disk for permanent changes (with automatic backup).', 'neonews-rebrand' ); ?>
			</p>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php wp_nonce_field( 'neonews_rebrand_save' ); ?>
				<input type="hidden" name="action" value="neonews_rebrand_save" />

				<div class="nn-rebrand-card">
					<h2><?php esc_html_e( 'Display filters', 'neonews-rebrand' ); ?></h2>
					<table class="form-table">
						<tr>
							<th><?php esc_html_e( 'Enable', 'neonews-rebrand' ); ?></th>
							<td>
								<label>
									<input type="checkbox" name="neonews_rebrand[enable_display_filters]" value="1" <?php checked( ! empty( $settings['enable_display_filters'] ) ); ?> />
									<?php esc_html_e( 'Override Plugins/Themes lists and string labels', 'neonews-rebrand' ); ?>
								</label>
							</td>
						</tr>
						<tr>
							<th><?php esc_html_e( 'Where to replace text', 'neonews-rebrand' ); ?></th>
							<td>
								<label><input type="checkbox" name="neonews_rebrand[replace_in_admin_ui]" value="1" <?php checked( ! empty( $settings['replace_in_admin_ui'] ) ); ?> /> <?php esc_html_e( 'WordPress admin (menus, help text)', 'neonews-rebrand' ); ?></label><br />
								<label><input type="checkbox" name="neonews_rebrand[replace_on_frontend]" value="1" <?php checked( ! empty( $settings['replace_on_frontend'] ) ); ?> /> <?php esc_html_e( 'Front-end (visitor-visible translated strings)', 'neonews-rebrand' ); ?></label>
							</td>
						</tr>
					</table>
				</div>

				<div class="nn-rebrand-card">
					<h2><?php esc_html_e( 'Global author', 'neonews-rebrand' ); ?></h2>
					<table class="form-table">
						<tr>
							<th><label for="nn-rebrand-author"><?php esc_html_e( 'Author name', 'neonews-rebrand' ); ?></label></th>
							<td><input type="text" class="regular-text" id="nn-rebrand-author" name="neonews_rebrand[author_name]" value="<?php echo esc_attr( $settings['author_name'] ); ?>" placeholder="<?php esc_attr_e( 'e.g. Your Company', 'neonews-rebrand' ); ?>" /></td>
						</tr>
						<tr>
							<th><label for="nn-rebrand-author-uri"><?php esc_html_e( 'Author URL', 'neonews-rebrand' ); ?></label></th>
							<td><input type="url" class="regular-text" id="nn-rebrand-author-uri" name="neonews_rebrand[author_uri]" value="<?php echo esc_attr( $settings['author_uri'] ); ?>" placeholder="https://" /></td>
						</tr>
					</table>
				</div>

				<div class="nn-rebrand-card">
					<h2><?php esc_html_e( 'Text replacement', 'neonews-rebrand' ); ?></h2>
					<p class="description"><?php esc_html_e( 'Replaces words inside admin labels (and plugin descriptions when filters are on). Does not rename code, folders, or database keys.', 'neonews-rebrand' ); ?></p>
					<table class="form-table">
						<tr>
							<th><?php esc_html_e( 'Product name', 'neonews-rebrand' ); ?></th>
							<td>
								<label><?php esc_html_e( 'Find', 'neonews-rebrand' ); ?>
									<input type="text" name="neonews_rebrand[product_from]" value="<?php echo esc_attr( $settings['product_from'] ); ?>" class="regular-text" />
								</label>
								<label style="margin-left:12px;"><?php esc_html_e( 'Replace with', 'neonews-rebrand' ); ?>
									<input type="text" name="neonews_rebrand[product_to]" value="<?php echo esc_attr( $settings['product_to'] ); ?>" class="regular-text" placeholder="<?php esc_attr_e( 'Your product name', 'neonews-rebrand' ); ?>" />
								</label>
								<p class="description"><?php esc_html_e( 'Default finds “NewsPulse” in admin menus and help text.', 'neonews-rebrand' ); ?></p>
							</td>
						</tr>
						<tr>
							<th><?php esc_html_e( 'Brand name', 'neonews-rebrand' ); ?></th>
							<td>
								<label><?php esc_html_e( 'Find', 'neonews-rebrand' ); ?>
									<input type="text" name="neonews_rebrand[brand_from]" value="<?php echo esc_attr( $settings['brand_from'] ); ?>" class="regular-text" />
								</label>
								<label style="margin-left:12px;"><?php esc_html_e( 'Replace with', 'neonews-rebrand' ); ?>
									<input type="text" name="neonews_rebrand[brand_to]" value="<?php echo esc_attr( $settings['brand_to'] ); ?>" class="regular-text" />
								</label>
							</td>
						</tr>
						<tr>
							<th><label for="nn-rebrand-product-name"><?php esc_html_e( 'Shortcut: product label', 'neonews-rebrand' ); ?></label></th>
							<td>
								<input type="text" class="regular-text" id="nn-rebrand-product-name" name="neonews_rebrand[product_name]" value="<?php echo esc_attr( $settings['product_name'] ); ?>" />
								<p class="description"><?php esc_html_e( 'Optional fallback if “Replace with” fields above are empty.', 'neonews-rebrand' ); ?></p>
							</td>
						</tr>
					</table>
				</div>

				<div class="nn-rebrand-card">
					<h2><?php esc_html_e( 'Active theme', 'neonews-rebrand' ); ?></h2>
					<table class="form-table">
						<tr>
							<th><label for="nn-rebrand-theme-name"><?php esc_html_e( 'Theme display name', 'neonews-rebrand' ); ?></label></th>
							<td><input type="text" class="regular-text" id="nn-rebrand-theme-name" name="neonews_rebrand[theme_name]" value="<?php echo esc_attr( $settings['theme_name'] ); ?>" /></td>
						</tr>
						<tr>
							<th><label for="nn-rebrand-theme-desc"><?php esc_html_e( 'Theme description', 'neonews-rebrand' ); ?></label></th>
							<td><textarea class="large-text" rows="3" id="nn-rebrand-theme-desc" name="neonews_rebrand[theme_description]"><?php echo esc_textarea( $settings['theme_description'] ); ?></textarea></td>
						</tr>
						<tr>
							<th><?php esc_html_e( 'Theme thumbnail', 'neonews-rebrand' ); ?></th>
							<td>
								<?php
								$shot_id  = absint( $settings['theme_screenshot_id'] ?? 0 );
								$preview  = NeoNews_Rebrand_Theme_Screenshot::get_display_screenshot_url( $settings );
								?>
								<div class="nn-rebrand-screenshot-wrap">
									<div class="nn-rebrand-screenshot-preview" id="nn-rebrand-screenshot-preview">
										<?php if ( $preview ) : ?>
											<img src="<?php echo esc_url( $preview ); ?>" alt="" />
										<?php else : ?>
											<span class="nn-rebrand-screenshot-placeholder"><?php esc_html_e( 'No thumbnail selected', 'neonews-rebrand' ); ?></span>
										<?php endif; ?>
									</div>
									<input type="hidden" name="neonews_rebrand[theme_screenshot_id]" id="nn-rebrand-screenshot-id" value="<?php echo esc_attr( $shot_id ); ?>" />
									<p>
										<button type="button" class="button" id="nn-rebrand-screenshot-select"><?php esc_html_e( 'Upload / select image', 'neonews-rebrand' ); ?></button>
										<button type="button" class="button" id="nn-rebrand-screenshot-remove" <?php disabled( ! $shot_id && ! $preview ); ?>><?php esc_html_e( 'Remove', 'neonews-rebrand' ); ?></button>
									</p>
									<label>
										<input type="checkbox" name="neonews_rebrand[theme_screenshot_to_disk]" value="1" <?php checked( ! empty( $settings['theme_screenshot_to_disk'] ) ); ?> />
										<?php esc_html_e( 'When saving, also write screenshot.* into the theme folder (permanent)', 'neonews-rebrand' ); ?>
									</label>
									<p class="description">
										<?php
										printf(
											/* translators: 1: theme folder, 2: recommended size */
											esc_html__( 'Shown in Appearance → Themes when display filters are enabled, or after you write screenshot.* to the theme folder. Recommended %2$s. Theme folder: %1$s', 'neonews-rebrand' ),
											esc_html( basename( NeoNews_Rebrand_Theme_Screenshot::theme_dir() ) ),
											'1200×900 px'
										);
										?>
									</p>
								</div>
							</td>
						</tr>
					</table>
				</div>

				<div class="nn-rebrand-card">
					<h2><?php esc_html_e( 'Per-plugin overrides', 'neonews-rebrand' ); ?></h2>
					<p class="description"><?php esc_html_e( 'Leave blank to keep the original name; global author and text replacement still apply.', 'neonews-rebrand' ); ?></p>
					<table class="widefat striped nn-rebrand-plugin-table">
						<thead>
							<tr>
								<th><?php esc_html_e( 'Plugin', 'neonews-rebrand' ); ?></th>
								<th><?php esc_html_e( 'Display name', 'neonews-rebrand' ); ?></th>
								<th><?php esc_html_e( 'Description (optional)', 'neonews-rebrand' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php
							foreach ( $plugins as $basename => $plugin ) :
								if ( false !== strpos( $basename, 'neonews-rebrand/' ) ) {
									continue;
								}
								$ov_name = $settings['plugin_overrides'][ $basename ]['name'] ?? '';
								$ov_desc = $settings['plugin_overrides'][ $basename ]['description'] ?? '';
								?>
								<tr>
									<td>
										<code><?php echo esc_html( $basename ); ?></code>
										<div class="nn-rebrand-muted"><?php echo esc_html( $plugin['Name'] ?? '' ); ?></div>
									</td>
									<td>
										<input type="text" class="regular-text" name="neonews_rebrand[plugin_overrides][<?php echo esc_attr( $basename ); ?>][name]" value="<?php echo esc_attr( $ov_name ); ?>" />
									</td>
									<td>
										<input type="text" class="large-text" name="neonews_rebrand[plugin_overrides][<?php echo esc_attr( $basename ); ?>][description]" value="<?php echo esc_attr( $ov_desc ); ?>" />
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>

				<?php submit_button( __( 'Save rebrand settings', 'neonews-rebrand' ) ); ?>
			</form>

			<?php if ( ! empty( $settings['theme_screenshot_id'] ) ) : ?>
			<div class="nn-rebrand-card">
				<h2><?php esc_html_e( 'Apply theme thumbnail', 'neonews-rebrand' ); ?></h2>
				<p class="description"><?php esc_html_e( 'Copy the selected image to the theme folder as screenshot.png (or matching type) without changing other settings.', 'neonews-rebrand' ); ?></p>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<?php wp_nonce_field( 'neonews_rebrand_apply_screenshot' ); ?>
					<input type="hidden" name="action" value="neonews_rebrand_apply_screenshot" />
					<?php submit_button( __( 'Apply thumbnail to theme folder', 'neonews-rebrand' ), 'secondary', 'submit', false ); ?>
				</form>
			</div>
			<?php endif; ?>

			<div class="nn-rebrand-card nn-rebrand-danger">
				<h2><?php esc_html_e( 'Write headers to disk', 'neonews-rebrand' ); ?></h2>
				<p class="description">
					<?php esc_html_e( 'Permanently updates Theme Name / Plugin Name / Author lines in style.css and plugin bootstrap files. A backup is stored before each change. Theme/plugin updates may overwrite these files again.', 'neonews-rebrand' ); ?>
				</p>
				<p>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline;">
						<?php wp_nonce_field( 'neonews_rebrand_write_headers' ); ?>
						<input type="hidden" name="action" value="neonews_rebrand_write_headers" />
						<?php submit_button( __( 'Apply headers from settings', 'neonews-rebrand' ), 'secondary', 'submit', false, array( 'onclick' => "return confirm('" . esc_js( __( 'Write header comments to theme/plugin files on disk?', 'neonews-rebrand' ) ) . "');" ) ); ?>
					</form>
					<?php if ( ! empty( $backups ) ) : ?>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline;margin-left:8px;">
							<?php wp_nonce_field( 'neonews_rebrand_restore' ); ?>
							<input type="hidden" name="action" value="neonews_rebrand_restore" />
							<?php submit_button( __( 'Restore from backup', 'neonews-rebrand' ), 'delete', 'submit', false, array( 'onclick' => "return confirm('" . esc_js( __( 'Restore all backed-up files?', 'neonews-rebrand' ) ) . "');" ) ); ?>
						</form>
						<span class="nn-rebrand-muted" style="margin-left:8px;">
							<?php
							printf(
								esc_html( _n( '%d backup on file', '%d backups on file', count( $backups ), 'neonews-rebrand' ) ),
								count( $backups )
							);
							?>
						</span>
					<?php endif; ?>
				</p>
			</div>

			<div class="nn-rebrand-card">
				<h2><?php esc_html_e( 'Export settings', 'neonews-rebrand' ); ?></h2>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<?php wp_nonce_field( 'neonews_rebrand_export' ); ?>
					<input type="hidden" name="action" value="neonews_rebrand_export" />
					<?php submit_button( __( 'Download JSON', 'neonews-rebrand' ), 'secondary', 'submit', false ); ?>
				</form>
			</div>
		</div>
		<?php
	}
}