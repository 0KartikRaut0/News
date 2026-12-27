<?php
/**
 * Admin settings page — upload a logo per language and configure site name per language.
 *
 * URL: wp-admin/admin.php?page=nn-lang-settings
 *
 * Options:
 *   nn_lang_logo_en        — attachment ID
 *   nn_lang_logo_hi        — attachment ID
 *   nn_lang_logo_mr        — attachment ID
 *   nn_lang_site_name_en   — site name string (optional override)
 *   nn_lang_site_name_hi   — site name string
 *   nn_lang_site_name_mr   — site name string
 *
 * @package NeoNews_Lang
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class NeoNews_Lang_Settings {

	const PAGE = 'nn-lang-settings';

	public static function init() {
		add_action( 'admin_menu',          array( __CLASS__, 'register_menu' ) );
		add_action( 'admin_init',          array( __CLASS__, 'handle_save' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_media' ) );

		// Filter bloginfo name per language.
		add_filter( 'bloginfo',            array( __CLASS__, 'filter_bloginfo' ), 10, 2 );
		add_filter( 'option_blogname',     array( __CLASS__, 'filter_blogname' ) );

		// Filter category/tag names at render time.
		add_filter( 'get_term',            array( __CLASS__, 'filter_term_name_obj' ), 10, 2 );
		add_filter( 'single_cat_title',    array( __CLASS__, 'filter_archive_title' ) );
		add_filter( 'single_tag_title',    array( __CLASS__, 'filter_archive_title' ) );
	}

	/* ------------------------------------------------------------------ */
	/*  Menu                                                               */
	/* ------------------------------------------------------------------ */

	public static function register_menu() {
		add_menu_page(
			__( 'Language & Logos', 'neonews-lang' ),
			__( 'Language & Logos', 'neonews-lang' ),
			'manage_options',
			self::PAGE,
			array( __CLASS__, 'render_page' ),
			'dashicons-translation',
			26
		);
	}

	/* ------------------------------------------------------------------ */
	/*  Save                                                               */
	/* ------------------------------------------------------------------ */

	public static function handle_save() {
		$nonce = sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ?? '' ) );

		// --- Logo / site name save ---
		if ( isset( $_POST['nn_lang_save'] ) && wp_verify_nonce( $nonce, 'nn_lang_save' ) ) {
			if ( ! current_user_can( 'manage_options' ) ) {
				return;
			}
			$langs = array_keys( NeoNews_Lang_Switcher::languages() );
			foreach ( $langs as $code ) {
				$logo_id = isset( $_POST[ 'nn_lang_logo_' . $code ] ) ? absint( $_POST[ 'nn_lang_logo_' . $code ] ) : 0;
				update_option( 'nn_lang_logo_' . $code, $logo_id );
				$name = isset( $_POST[ 'nn_lang_site_name_' . $code ] )
					? sanitize_text_field( wp_unslash( $_POST[ 'nn_lang_site_name_' . $code ] ) ) : '';
				update_option( 'nn_lang_site_name_' . $code, $name );
			}
			wp_safe_redirect( admin_url( 'admin.php?page=' . self::PAGE . '&saved=1' ) );
			exit;
		}

		// --- Category translations save ---
		if ( isset( $_POST['nn_lang_cats_save'] ) && wp_verify_nonce( $nonce, 'nn_lang_cats_save' ) ) {
			if ( ! current_user_can( 'manage_options' ) ) {
				return;
			}
			$raw = isset( $_POST['nn_lang_category_translations'] )
				? sanitize_textarea_field( wp_unslash( $_POST['nn_lang_category_translations'] ) ) : '';
			update_option( 'nn_lang_category_translations', $raw );
			wp_safe_redirect( admin_url( 'admin.php?page=' . self::PAGE . '&saved=1' ) );
			exit;
		}
	}

	/* ------------------------------------------------------------------ */
	/*  Category name translation                                          */
	/* ------------------------------------------------------------------ */

	/**
	 * Parse the category translations textarea into a lookup array.
	 * Format: slug|Hindi name|Marathi name  (one per line)
	 *
	 * Returns: [ 'slug' => [ 'hi' => '...', 'mr' => '...' ], ... ]
	 */
	public static function get_category_map() {
		static $map = null;
		if ( null !== $map ) {
			return $map;
		}
		$map  = array();
		$raw  = get_option( 'nn_lang_category_translations', '' );
		$lines = preg_split( '/\r\n|\r|\n/', $raw );
		foreach ( $lines as $line ) {
			$line = trim( $line );
			if ( empty( $line ) || '#' === $line[0] ) {
				continue;
			}
			$parts = array_map( 'trim', explode( '|', $line ) );
			if ( count( $parts ) < 3 ) {
				continue;
			}
			$map[ strtolower( $parts[0] ) ] = array(
				'hi' => $parts[1],
				'mr' => $parts[2],
			);
		}
		return $map;
	}

	/**
	 * Filter term names at render time.
	 */
	public static function filter_term_name( $name, $term ) {
		if ( is_admin() ) {
			return $name;
		}
		$lang = NeoNews_Lang_Switcher::current();
		if ( 'en' === $lang ) {
			return $name;
		}
		$map = self::get_category_map();
		$slug = is_object( $term ) ? $term->slug : strtolower( $name );
		if ( isset( $map[ $slug ][ $lang ] ) && '' !== $map[ $slug ][ $lang ] ) {
			return $map[ $slug ][ $lang ];
		}
		return $name;
	}

	private static function default_category_placeholder() {
		return "# Format: english-slug|Hindi name|Marathi name\n# Example:\n# politics|राजनीति|राजकारण\n# sports|खेल|क्रीडा\n# technology|तकनीक|तंत्रज्ञान\n# entertainment|मनोरंजन|मनोरंजन\n# business|व्यापार|व्यवसाय\n# health|स्वास्थ्य|आरोग्य\n# world|दुनिया|जग\n# india|भारत|भारत";
	}

	/* ------------------------------------------------------------------ */
	/*  Enqueue media uploader                                             */
	/* ------------------------------------------------------------------ */

	public static function enqueue_media( $hook ) {
		if ( strpos( $hook, self::PAGE ) === false ) {
			return;
		}
		wp_enqueue_media();
		wp_add_inline_script( 'jquery-core', self::media_js() );
	}

	private static function media_js() {
		return <<<'JS'
jQuery(function($){
	$(document).on('click', '.nn-lang-upload-btn', function(e){
		e.preventDefault();
		var btn     = $(this);
		var target  = btn.data('target');
		var preview = btn.data('preview');
		var frame = wp.media({
			title: 'Select Logo',
			button: { text: 'Use this logo' },
			multiple: false,
			library: { type: 'image' }
		});
		frame.on('select', function(){
			var att = frame.state().get('selection').first().toJSON();
			$('#' + target).val(att.id);
			$('#' + preview).attr('src', att.url).show();
			btn.closest('.nn-lang-logo-field').find('.nn-lang-remove-btn').show();
		});
		frame.open();
	});
	$(document).on('click', '.nn-lang-remove-btn', function(e){
		e.preventDefault();
		var btn     = $(this);
		var target  = btn.data('target');
		var preview = btn.data('preview');
		$('#' + target).val('');
		$('#' + preview).attr('src','').hide();
		btn.hide();
	});
});
JS;
	}

	/* ------------------------------------------------------------------ */
	/*  Render settings page                                               */
	/* ------------------------------------------------------------------ */

	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'No permission.', 'neonews-lang' ) );
		}

		$langs = NeoNews_Lang_Switcher::languages();
		?>
		<div class="wrap nn-lang-settings">
			<h1><?php esc_html_e( '🌐 Language & Logos', 'neonews-lang' ); ?></h1>
			<p class="description">
				<?php esc_html_e( 'Upload a separate logo for each language. When a visitor switches language, the matching logo is shown. Optionally override the site name per language.', 'neonews-lang' ); ?>
			</p>

			<?php if ( ! empty( $_GET['saved'] ) ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Settings saved.', 'neonews-lang' ); ?></p></div>
			<?php endif; ?>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin.php?page=' . self::PAGE ) ); ?>">
				<?php wp_nonce_field( 'nn_lang_save' ); ?>
				<input type="hidden" name="nn_lang_save" value="1" />

				<table class="form-table" role="presentation">
				<?php foreach ( $langs as $code => $lang ) :
					$logo_id    = (int) get_option( 'nn_lang_logo_' . $code, 0 );
					$logo_url   = $logo_id ? wp_get_attachment_image_url( $logo_id, 'medium' ) : '';
					$site_name  = get_option( 'nn_lang_site_name_' . $code, '' );
					$input_id   = 'nn_lang_logo_' . $code;
					$preview_id = 'nn_lang_logo_preview_' . $code;
				?>
				<tr>
					<th scope="row" style="vertical-align:top;padding-top:20px;">
						<strong style="font-size:15px;"><?php echo esc_html( $lang['label'] ); ?></strong>
						<span style="display:block;font-size:11px;color:#aaa;font-weight:400;"><?php echo esc_html( strtoupper( $code ) ); ?></span>
					</th>
					<td>
						<div class="nn-lang-logo-field" style="margin-bottom:12px;">
							<p style="margin:0 0 6px;font-weight:600;"><?php esc_html_e( 'Logo', 'neonews-lang' ); ?></p>
							<div style="margin-bottom:8px;">
								<img id="<?php echo esc_attr( $preview_id ); ?>"
									src="<?php echo esc_url( $logo_url ); ?>"
									alt=""
									style="max-width:220px;max-height:80px;display:<?php echo $logo_url ? 'block' : 'none'; ?>;border:1px solid #ddd;padding:4px;border-radius:4px;background:#fff;margin-bottom:6px;" />
							</div>
							<input type="hidden"
								id="<?php echo esc_attr( $input_id ); ?>"
								name="<?php echo esc_attr( $input_id ); ?>"
								value="<?php echo esc_attr( $logo_id ?: '' ); ?>" />
							<button type="button"
								class="button nn-lang-upload-btn"
								data-target="<?php echo esc_attr( $input_id ); ?>"
								data-preview="<?php echo esc_attr( $preview_id ); ?>">
								<?php echo $logo_id ? esc_html__( 'Change Logo', 'neonews-lang' ) : esc_html__( 'Upload Logo', 'neonews-lang' ); ?>
							</button>
							<button type="button"
								class="button nn-lang-remove-btn"
								data-target="<?php echo esc_attr( $input_id ); ?>"
								data-preview="<?php echo esc_attr( $preview_id ); ?>"
								style="margin-left:4px;<?php echo $logo_id ? '' : 'display:none;'; ?>">
								<?php esc_html_e( 'Remove', 'neonews-lang' ); ?>
							</button>
						</div>

						<div>
							<p style="margin:0 0 4px;font-weight:600;">
								<?php esc_html_e( 'Site name override', 'neonews-lang' ); ?>
								<span style="font-weight:400;color:#aaa;font-size:12px;"><?php esc_html_e( '(optional)', 'neonews-lang' ); ?></span>
							</p>
							<input type="text"
								name="nn_lang_site_name_<?php echo esc_attr( $code ); ?>"
								value="<?php echo esc_attr( $site_name ); ?>"
								placeholder="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>"
								class="regular-text" />
							<p class="description">
								<?php esc_html_e( 'Shown in the header text logo and browser title when this language is active.', 'neonews-lang' ); ?>
							</p>
						</div>
					</td>
				</tr>
				<?php endforeach; ?>
				</table>

				<p class="submit">
					<input type="submit" class="button button-primary" value="<?php esc_attr_e( 'Save Settings', 'neonews-lang' ); ?>" />
				</p>
			</form>

			<hr style="margin:30px 0 20px;">

			<h2><?php esc_html_e( '📋 Navigation Menus per Language', 'neonews-lang' ); ?></h2>
			<p class="description" style="max-width:600px;">
				<?php esc_html_e( 'To show a different navigation menu in Hindi or Marathi:', 'neonews-lang' ); ?>
			</p>
			<ol style="max-width:600px;line-height:1.9;">
				<li><?php printf( esc_html__( 'Go to %s and click "Create a new menu".', 'neonews-lang' ), '<a href="' . esc_url( admin_url( 'nav-menus.php' ) ) . '" target="_blank"><strong>Appearance → Menus</strong></a>' ); ?></li>
				<li><?php esc_html_e( 'Name it e.g. "Main Menu - Hindi" and add your Hindi-labelled items.', 'neonews-lang' ); ?></li>
				<li><?php esc_html_e( 'In "Display location" check "Primary Menu (Hindi)".', 'neonews-lang' ); ?></li>
				<li><?php esc_html_e( 'Repeat for Marathi → assign to "Primary Menu (Marathi)".', 'neonews-lang' ); ?></li>
				<li><?php esc_html_e( 'Save. When a visitor selects Hindi or Marathi, their menu is shown automatically.', 'neonews-lang' ); ?></li>
			</ol>
			<p>
				<a href="<?php echo esc_url( admin_url( 'nav-menus.php' ) ); ?>" class="button" target="_blank">
					<?php esc_html_e( 'Open Appearance → Menus', 'neonews-lang' ); ?>
				</a>
			</p>

			<hr style="margin:30px 0 20px;">

			<h2><?php esc_html_e( '🏷️ Category Name Translations', 'neonews-lang' ); ?></h2>
			<p class="description" style="max-width:600px;">
				<?php esc_html_e( 'Translate category names shown in section headings and navigation. One per line in the format: english-slug|Hindi name|Marathi name', 'neonews-lang' ); ?>
			</p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin.php?page=' . self::PAGE ) ); ?>">
				<?php wp_nonce_field( 'nn_lang_cats_save' ); ?>
				<input type="hidden" name="nn_lang_cats_save" value="1" />
				<textarea name="nn_lang_category_translations" rows="10" class="large-text code" style="max-width:600px;font-size:13px;"><?php
					echo esc_textarea( get_option( 'nn_lang_category_translations', self::default_category_placeholder() ) );
				?></textarea>
				<p class="description"><?php esc_html_e( 'Example: politics|राजनीति|राजकारण', 'neonews-lang' ); ?></p>
				<p class="submit">
					<input type="submit" class="button button-primary" value="<?php esc_attr_e( 'Save Category Translations', 'neonews-lang' ); ?>" />
				</p>
			</form>

			<hr style="margin:30px 0 20px;">
			<h2 style="font-size:14px;"><?php esc_html_e( 'Preview — current language switcher', 'neonews-lang' ); ?></h2>
			<p><?php echo NeoNews_Lang_Switcher::render_switcher_html(); // phpcs:ignore ?></p>
		</div>

		<style>
		.nn-lang-settings .form-table th { width: 160px; }
		.nn-lang-settings .form-table td { padding-top: 16px; padding-bottom: 16px; }
		</style>
		<?php
	}

	/* ------------------------------------------------------------------ */
	/*  Filter site name per language                                      */
	/* ------------------------------------------------------------------ */

	public static function filter_term_name_obj( $term, $taxonomy ) {
		if ( is_admin() || ! is_object( $term ) || empty( $term->name ) ) {
			return $term;
		}
		$lang = NeoNews_Lang_Switcher::current();
		if ( 'en' === $lang ) {
			return $term;
		}
		$map = self::get_category_map();
		$slug = $term->slug ?? '';
		if ( $slug && isset( $map[ $slug ][ $lang ] ) && '' !== $map[ $slug ][ $lang ] ) {
			$term       = clone $term;
			$term->name = $map[ $slug ][ $lang ];
		}
		return $term;
	}

	public static function filter_archive_title( $title ) {
		if ( is_admin() ) {
			return $title;
		}
		$lang = NeoNews_Lang_Switcher::current();
		if ( 'en' === $lang ) {
			return $title;
		}
		$map  = self::get_category_map();
		$term = get_queried_object();
		if ( $term && ! empty( $term->slug ) && isset( $map[ $term->slug ][ $lang ] ) ) {
			return $map[ $term->slug ][ $lang ];
		}
		return $title;
	}

	public static function filter_bloginfo( $output, $show ) {
		if ( 'name' !== $show ) {
			return $output;
		}
		return self::get_site_name( $output );
	}

	public static function filter_blogname( $value ) {
		return self::get_site_name( $value );
	}

	private static function get_site_name( $default ) {
		if ( is_admin() ) {
			return $default;
		}
		$lang = NeoNews_Lang_Switcher::current();
		$name = get_option( 'nn_lang_site_name_' . $lang, '' );
		return $name ?: $default;
	}
}
