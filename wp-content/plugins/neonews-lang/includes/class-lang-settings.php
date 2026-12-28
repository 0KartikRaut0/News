<?php
/**
 * Admin settings — per-language logo and site name.
 *
 * @package NeoNews_Lang
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class NeoNews_Lang_Settings {

	const PAGE = 'nn-lang-settings';

	public static function init() {
		add_action( 'admin_menu',            array( __CLASS__, 'register_menu' ) );
		add_action( 'admin_init',            array( __CLASS__, 'handle_save' ) );
		add_action( 'admin_init',            array( __CLASS__, 'register_core_features_section' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_media' ) );
		add_filter( 'bloginfo',              array( __CLASS__, 'filter_bloginfo' ), 10, 2 );
		add_filter( 'option_blogname',       array( __CLASS__, 'filter_blogname' ) );
		add_filter( 'neonews_feature_control_registry', array( __CLASS__, 'register_fc_feature' ) );
	}

	/**
	 * Register Google Translate toggle in Feature Control dashboard.
	 */
	public static function register_fc_feature( $features ) {
		$features[] = array(
			'id'          => 'google_translate',
			'group'       => 'language',
			'icon'        => '🌐',
			'title'       => __( 'Google Translate', 'neonews' ),
			'description' => __( 'EN / हिन्दी / मराठी switcher and translation on the frontend.', 'neonews' ),
			'source'      => 'option',
			'key'         => 'nn_lang_google_translate',
			'default'     => true,
			'plugin_name' => __( 'NeoNews Language & Logos', 'neonews' ),
			'link'        => array(
				'label' => __( 'Language & Logos settings', 'neonews' ),
				'url'   => admin_url( 'admin.php?page=nn-lang-settings' ),
			),
		);
		return $features;
	}

	/* ------------------------------------------------------------------ */
	/*  Google Translate toggle on Core Features page (no-op stub kept    */
	/*  so the hook registration in init() doesn't fatal if called early) */
	/* ------------------------------------------------------------------ */

	public static function register_core_features_section() {
		// Intentionally empty — toggle is now in Feature Control dashboard.
	}

	public static function google_translate_enabled() {
		return (bool) get_option( 'nn_lang_google_translate', 1 );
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
		if (
			! isset( $_POST['nn_lang_save'] ) ||
			! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ?? '' ) ), 'nn_lang_save' )
		) {
			return;
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		// Logo display options — stored inside platform settings array.
		if ( function_exists( 'neonews_get_setting' ) ) {
			$platform = get_option( 'neonews_platform_settings', array() );
			// Header logo settings.
			$platform['logo_height']            = max( 30, min( 150, intval( $_POST['nn_logo_height'] ?? 60 ) ) );
			$platform['logo_name_text']         = sanitize_text_field( wp_unslash( $_POST['nn_logo_name_text'] ?? '' ) );
			$platform['logo_name_size']         = max( 10, min( 80, intval( $_POST['nn_logo_name_size'] ?? 24 ) ) );
			$platform['logo_name_font']         = sanitize_text_field( wp_unslash( $_POST['nn_logo_name_font'] ?? 'inherit' ) );
			$platform['logo_name_align']        = in_array( $_POST['nn_logo_name_align'] ?? '', array( 'left','center','right' ), true ) ? $_POST['nn_logo_name_align'] : 'left';
			$platform['logo_name_bold']         = isset( $_POST['nn_logo_name_bold'] ) ? 1 : 0;
			$platform['logo_name_underline']    = isset( $_POST['nn_logo_name_underline'] ) ? 1 : 0;
			$platform['logo_name_color']        = sanitize_hex_color( $_POST['nn_logo_name_color'] ?? '' ) ?: '';
			$platform['logo_name_color_dark']   = sanitize_hex_color( $_POST['nn_logo_name_color_dark'] ?? '' ) ?: '';
			$platform['logo_tagline_text']      = sanitize_text_field( wp_unslash( $_POST['nn_logo_tagline_text'] ?? '' ) );
			$platform['logo_tagline_size']      = max( 8, min( 40, intval( $_POST['nn_logo_tagline_size'] ?? 12 ) ) );
			$platform['logo_tagline_font']      = sanitize_text_field( wp_unslash( $_POST['nn_logo_tagline_font'] ?? 'inherit' ) );
			$platform['logo_tagline_align']     = in_array( $_POST['nn_logo_tagline_align'] ?? '', array( 'left','center','right' ), true ) ? $_POST['nn_logo_tagline_align'] : 'left';
			$platform['logo_tagline_bold']         = isset( $_POST['nn_logo_tagline_bold'] ) ? 1 : 0;
			$platform['logo_tagline_underline']    = isset( $_POST['nn_logo_tagline_underline'] ) ? 1 : 0;
			$platform['logo_tagline_color']        = sanitize_hex_color( $_POST['nn_logo_tagline_color'] ?? '' ) ?: '';
			$platform['logo_tagline_color_dark']   = sanitize_hex_color( $_POST['nn_logo_tagline_color_dark'] ?? '' ) ?: '';
			// Footer logo settings.
			$platform['footer_logo_height']           = max( 30, min( 150, intval( $_POST['nn_footer_logo_height'] ?? 50 ) ) );
			$platform['footer_logo_name_text']        = sanitize_text_field( wp_unslash( $_POST['nn_footer_logo_name_text'] ?? '' ) );
			$platform['footer_logo_name_size']        = max( 10, min( 80, intval( $_POST['nn_footer_logo_name_size'] ?? 20 ) ) );
			$platform['footer_logo_name_font']        = sanitize_text_field( wp_unslash( $_POST['nn_footer_logo_name_font'] ?? 'inherit' ) );
			$platform['footer_logo_name_align']       = in_array( $_POST['nn_footer_logo_name_align'] ?? '', array( 'left','center','right' ), true ) ? $_POST['nn_footer_logo_name_align'] : 'left';
			$platform['footer_logo_name_bold']        = isset( $_POST['nn_footer_logo_name_bold'] ) ? 1 : 0;
			$platform['footer_logo_name_underline']   = isset( $_POST['nn_footer_logo_name_underline'] ) ? 1 : 0;
			$platform['footer_logo_name_color']       = sanitize_hex_color( $_POST['nn_footer_logo_name_color'] ?? '' ) ?: '';
			$platform['footer_logo_name_color_dark']  = sanitize_hex_color( $_POST['nn_footer_logo_name_color_dark'] ?? '' ) ?: '';
			$platform['footer_logo_tagline_text']     = sanitize_text_field( wp_unslash( $_POST['nn_footer_logo_tagline_text'] ?? '' ) );
			$platform['footer_logo_tagline_size']     = max( 8, min( 40, intval( $_POST['nn_footer_logo_tagline_size'] ?? 11 ) ) );
			$platform['footer_logo_tagline_font']     = sanitize_text_field( wp_unslash( $_POST['nn_footer_logo_tagline_font'] ?? 'inherit' ) );
			$platform['footer_logo_tagline_align']    = in_array( $_POST['nn_footer_logo_tagline_align'] ?? '', array( 'left','center','right' ), true ) ? $_POST['nn_footer_logo_tagline_align'] : 'left';
			$platform['footer_logo_tagline_bold']     = isset( $_POST['nn_footer_logo_tagline_bold'] ) ? 1 : 0;
			$platform['footer_logo_tagline_underline']= isset( $_POST['nn_footer_logo_tagline_underline'] ) ? 1 : 0;
			$platform['footer_logo_tagline_color']    = sanitize_hex_color( $_POST['nn_footer_logo_tagline_color'] ?? '' ) ?: '';
			$platform['footer_logo_tagline_color_dark']= sanitize_hex_color( $_POST['nn_footer_logo_tagline_color_dark'] ?? '' ) ?: '';
			update_option( 'neonews_platform_settings', $platform );
		}

		$langs = array_keys( NeoNews_Lang_Switcher::languages() );
		foreach ( $langs as $code ) {
			$logo_id = isset( $_POST[ 'nn_lang_logo_' . $code ] ) ? absint( $_POST[ 'nn_lang_logo_' . $code ] ) : 0;
			update_option( 'nn_lang_logo_' . $code, $logo_id );

			$footer_logo_id = isset( $_POST[ 'nn_lang_footer_logo_' . $code ] ) ? absint( $_POST[ 'nn_lang_footer_logo_' . $code ] ) : 0;
			update_option( 'nn_lang_footer_logo_' . $code, $footer_logo_id );

			$name = isset( $_POST[ 'nn_lang_site_name_' . $code ] )
				? sanitize_text_field( wp_unslash( $_POST[ 'nn_lang_site_name_' . $code ] ) ) : '';
			update_option( 'nn_lang_site_name_' . $code, $name );
		}

		wp_safe_redirect( admin_url( 'admin.php?page=' . self::PAGE . '&saved=1' ) );
		exit;
	}

	/* ------------------------------------------------------------------ */
	/*  Media uploader JS                                                  */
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
	$(document).on('click','.nn-lang-upload-btn',function(e){
		e.preventDefault();
		var btn=$(this),target=btn.data('target'),preview=btn.data('preview');
		var frame=wp.media({title:'Select Logo',button:{text:'Use this logo'},multiple:false,library:{type:'image'}});
		frame.on('select',function(){
			var att=frame.state().get('selection').first().toJSON();
			$('#'+target).val(att.id);
			$('#'+preview).attr('src',att.url).show();
			btn.closest('.nn-lang-logo-field').find('.nn-lang-remove-btn').show();
		});
		frame.open();
	});
	$(document).on('click','.nn-lang-remove-btn',function(e){
		e.preventDefault();
		var btn=$(this),target=btn.data('target'),preview=btn.data('preview');
		$('#'+target).val('');$('#'+preview).attr('src','').hide();btn.hide();
	});
});
JS;
	}

	/* ------------------------------------------------------------------ */
	/*  Settings page                                                      */
	/* ------------------------------------------------------------------ */

	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'No permission.' );
		}
		$langs = NeoNews_Lang_Switcher::languages();
		?>
		<div class="wrap">
			<h1>🌐 <?php esc_html_e( 'Language & Logos', 'neonews-lang' ); ?></h1>
			<p class="description"><?php esc_html_e( 'Upload a logo for each language. When Google Translate switches the site to Hindi or Marathi, the matching logo is shown. Optionally override the site name per language.', 'neonews-lang' ); ?></p>

			<?php if ( ! empty( $_GET['saved'] ) ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Saved.', 'neonews-lang' ); ?></p></div>
			<?php endif; ?>

			<form method="post">
				<?php wp_nonce_field( 'nn_lang_save' ); ?>
				<input type="hidden" name="nn_lang_save" value="1">


				<?php
				$g = function_exists( 'neonews_get_setting' ) ? 'neonews_get_setting' : function( $k, $d ) { return $d; };
				$nn_logo_height         = (int)    $g( 'logo_height',         60 );
				$nn_logo_name_text        = (string) $g( 'logo_name_text',        '' );
				$nn_logo_name_size        = (int)    $g( 'logo_name_size',        24 );
				$nn_logo_name_font        = (string) $g( 'logo_name_font',        'inherit' );
				$nn_logo_name_align       = (string) $g( 'logo_name_align',       'left' );
				$nn_logo_name_bold        = (bool)   $g( 'logo_name_bold',        1 );
				$nn_logo_name_underline   = (bool)   $g( 'logo_name_underline',   0 );
				$nn_logo_name_color       = (string) $g( 'logo_name_color',       '' );
				$nn_logo_name_color_dark  = (string) $g( 'logo_name_color_dark',  '' );
				$nn_logo_tagline_text     = (string) $g( 'logo_tagline_text',     '' );
				$nn_logo_tagline_size     = (int)    $g( 'logo_tagline_size',     12 );
				$nn_logo_tagline_font     = (string) $g( 'logo_tagline_font',     'inherit' );
				$nn_logo_tagline_align    = (string) $g( 'logo_tagline_align',    'left' );
				$nn_logo_tagline_bold          = (bool)   $g( 'logo_tagline_bold',          0 );
				$nn_logo_tagline_underline     = (bool)   $g( 'logo_tagline_underline',     0 );
				$nn_logo_tagline_color         = (string) $g( 'logo_tagline_color',         '' );
				$nn_logo_tagline_color_dark    = (string) $g( 'logo_tagline_color_dark',    '' );
				$nn_font_options = array(
					'inherit'           => 'Theme default',
					'serif'             => 'Serif',
					'sans-serif'        => 'Sans-serif',
					'Georgia, serif'    => 'Georgia',
					'\'Times New Roman\', serif' => 'Times New Roman',
					'Arial, sans-serif' => 'Arial',
					'\'Trebuchet MS\', sans-serif' => 'Trebuchet MS',
					'\'Courier New\', monospace'   => 'Courier New',
					'Impact, sans-serif'           => 'Impact',
				);
				?>
				<h3 style="margin:4px 0 2px;">📐 <?php esc_html_e( 'Logo Image', 'neonews-lang' ); ?></h3>
				<table class="form-table" style="margin-bottom:0;">
					<tr>
						<th style="width:200px;"><?php esc_html_e( 'Logo height (px)', 'neonews-lang' ); ?></th>
						<td>
							<input type="number" name="nn_logo_height" value="<?php echo esc_attr( $nn_logo_height ); ?>" min="30" max="150" class="small-text" /> px
							<p class="description"><?php esc_html_e( 'How tall the logo image appears in the header. Default: 60px.', 'neonews-lang' ); ?></p>
						</td>
					</tr>
				</table>

				<h3 style="margin:16px 0 2px;">✏️ <?php esc_html_e( 'Logo Name (line 1)', 'neonews-lang' ); ?></h3>
				<p class="description" style="margin-bottom:8px;"><?php esc_html_e( 'Shown beside the logo image as the main site name. Leave blank to hide.', 'neonews-lang' ); ?></p>
				<table class="form-table" style="margin-bottom:0;">
					<tr>
						<th style="width:200px;"><?php esc_html_e( 'Text', 'neonews-lang' ); ?></th>
						<td><input type="text" name="nn_logo_name_text" value="<?php echo esc_attr( $nn_logo_name_text ); ?>" class="regular-text" placeholder="e.g. MyNews" /></td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'Font size (px)', 'neonews-lang' ); ?></th>
						<td><input type="number" name="nn_logo_name_size" value="<?php echo esc_attr( $nn_logo_name_size ); ?>" min="10" max="80" class="small-text" /> px</td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'Font', 'neonews-lang' ); ?></th>
						<td>
							<select name="nn_logo_name_font">
								<?php foreach ( $nn_font_options as $val => $label ) : ?>
								<option value="<?php echo esc_attr( $val ); ?>" <?php selected( $nn_logo_name_font, $val ); ?>><?php echo esc_html( $label ); ?></option>
								<?php endforeach; ?>
							</select>
						</td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'Alignment', 'neonews-lang' ); ?></th>
						<td>
							<?php foreach ( array( 'left' => '⬅ Left', 'center' => '↔ Center', 'right' => '➡ Right' ) as $val => $lbl ) : ?>
							<label style="margin-right:14px;"><input type="radio" name="nn_logo_name_align" value="<?php echo esc_attr( $val ); ?>" <?php checked( $nn_logo_name_align, $val ); ?>> <?php echo esc_html( $lbl ); ?></label>
							<?php endforeach; ?>
						</td>
					</tr>
				</table>

					<tr>
						<th><?php esc_html_e( 'Style', 'neonews-lang' ); ?></th>
						<td>
							<label style="margin-right:16px;"><input type="checkbox" name="nn_logo_name_bold" value="1" <?php checked( $nn_logo_name_bold ); ?> /> <strong><?php esc_html_e( 'Bold', 'neonews-lang' ); ?></strong></label>
							<label><input type="checkbox" name="nn_logo_name_underline" value="1" <?php checked( $nn_logo_name_underline ); ?> /> <u><?php esc_html_e( 'Underline', 'neonews-lang' ); ?></u></label>
						</td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'Color', 'neonews-lang' ); ?></th>
						<td>
							<div style="display:flex;gap:24px;flex-wrap:wrap;">
								<div>
									<label style="display:block;font-size:11px;font-weight:600;margin-bottom:4px;">☀️ <?php esc_html_e( 'Light mode', 'neonews-lang' ); ?></label>
									<div style="display:flex;align-items:center;gap:6px;">
										<input type="color" name="nn_logo_name_color" value="<?php echo esc_attr( $nn_logo_name_color ?: '#111111' ); ?>" style="height:36px;width:60px;cursor:pointer;border:1px solid #ddd;border-radius:4px;" />
										<button type="button" class="button button-small nn-color-clear" data-target="nn_logo_name_color" data-default="#111111"><?php esc_html_e( 'Reset', 'neonews-lang' ); ?></button>
									</div>
								</div>
								<div>
									<label style="display:block;font-size:11px;font-weight:600;margin-bottom:4px;">🌙 <?php esc_html_e( 'Dark mode', 'neonews-lang' ); ?></label>
									<div style="display:flex;align-items:center;gap:6px;">
										<input type="color" name="nn_logo_name_color_dark" value="<?php echo esc_attr( $nn_logo_name_color_dark ?: '#ffffff' ); ?>" style="height:36px;width:60px;cursor:pointer;border:1px solid #ddd;border-radius:4px;" />
										<button type="button" class="button button-small nn-color-clear" data-target="nn_logo_name_color_dark" data-default="#ffffff"><?php esc_html_e( 'Reset', 'neonews-lang' ); ?></button>
									</div>
								</div>
							</div>
							<p class="description" style="margin-top:6px;"><?php esc_html_e( 'Each color is applied only in the matching mode. Leave unchanged to inherit the theme color.', 'neonews-lang' ); ?></p>
						</td>
					</tr>
				</table>

				<h3 style="margin:16px 0 2px;">📰 <?php esc_html_e( 'Tagline / Headline (line 2)', 'neonews-lang' ); ?></h3>
				<p class="description" style="margin-bottom:8px;"><?php esc_html_e( 'Smaller line below the name. Leave blank to hide.', 'neonews-lang' ); ?></p>
				<table class="form-table" style="margin-bottom:0;">
					<tr>
						<th style="width:200px;"><?php esc_html_e( 'Text', 'neonews-lang' ); ?></th>
						<td><input type="text" name="nn_logo_tagline_text" value="<?php echo esc_attr( $nn_logo_tagline_text ); ?>" class="regular-text" placeholder="e.g. Your City's Trusted News" /></td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'Font size (px)', 'neonews-lang' ); ?></th>
						<td><input type="number" name="nn_logo_tagline_size" value="<?php echo esc_attr( $nn_logo_tagline_size ); ?>" min="8" max="40" class="small-text" /> px</td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'Font', 'neonews-lang' ); ?></th>
						<td>
							<select name="nn_logo_tagline_font">
								<?php foreach ( $nn_font_options as $val => $label ) : ?>
								<option value="<?php echo esc_attr( $val ); ?>" <?php selected( $nn_logo_tagline_font, $val ); ?>><?php echo esc_html( $label ); ?></option>
								<?php endforeach; ?>
							</select>
						</td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'Alignment', 'neonews-lang' ); ?></th>
						<td>
							<?php foreach ( array( 'left' => '⬅ Left', 'center' => '↔ Center', 'right' => '➡ Right' ) as $val => $lbl ) : ?>
							<label style="margin-right:14px;"><input type="radio" name="nn_logo_tagline_align" value="<?php echo esc_attr( $val ); ?>" <?php checked( $nn_logo_tagline_align, $val ); ?>> <?php echo esc_html( $lbl ); ?></label>
							<?php endforeach; ?>
						</td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'Style', 'neonews-lang' ); ?></th>
						<td>
							<label style="margin-right:16px;"><input type="checkbox" name="nn_logo_tagline_bold" value="1" <?php checked( $nn_logo_tagline_bold ); ?> /> <strong><?php esc_html_e( 'Bold', 'neonews-lang' ); ?></strong></label>
							<label><input type="checkbox" name="nn_logo_tagline_underline" value="1" <?php checked( $nn_logo_tagline_underline ); ?> /> <u><?php esc_html_e( 'Underline', 'neonews-lang' ); ?></u></label>
						</td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'Color', 'neonews-lang' ); ?></th>
						<td>
							<div style="display:flex;gap:24px;flex-wrap:wrap;">
								<div>
									<label style="display:block;font-size:11px;font-weight:600;margin-bottom:4px;">☀️ <?php esc_html_e( 'Light mode', 'neonews-lang' ); ?></label>
									<div style="display:flex;align-items:center;gap:6px;">
										<input type="color" name="nn_logo_tagline_color" value="<?php echo esc_attr( $nn_logo_tagline_color ?: '#777777' ); ?>" style="height:36px;width:60px;cursor:pointer;border:1px solid #ddd;border-radius:4px;" />
										<button type="button" class="button button-small nn-color-clear" data-target="nn_logo_tagline_color" data-default="#777777"><?php esc_html_e( 'Reset', 'neonews-lang' ); ?></button>
									</div>
								</div>
								<div>
									<label style="display:block;font-size:11px;font-weight:600;margin-bottom:4px;">🌙 <?php esc_html_e( 'Dark mode', 'neonews-lang' ); ?></label>
									<div style="display:flex;align-items:center;gap:6px;">
										<input type="color" name="nn_logo_tagline_color_dark" value="<?php echo esc_attr( $nn_logo_tagline_color_dark ?: '#aaaaaa' ); ?>" style="height:36px;width:60px;cursor:pointer;border:1px solid #ddd;border-radius:4px;" />
										<button type="button" class="button button-small nn-color-clear" data-target="nn_logo_tagline_color_dark" data-default="#aaaaaa"><?php esc_html_e( 'Reset', 'neonews-lang' ); ?></button>
									</div>
								</div>
							</div>
							<p class="description" style="margin-top:6px;"><?php esc_html_e( 'Each color is applied only in the matching mode. Leave unchanged to inherit the theme color.', 'neonews-lang' ); ?></p>
						</td>
					</tr>
				</table>

				<?php
				// Footer logo settings values.
				$nn_footer_logo_height          = (int)    $g( 'footer_logo_height',          50 );
				$nn_footer_logo_name_text       = (string) $g( 'footer_logo_name_text',       '' );
				$nn_footer_logo_name_size       = (int)    $g( 'footer_logo_name_size',       20 );
				$nn_footer_logo_name_font       = (string) $g( 'footer_logo_name_font',       'inherit' );
				$nn_footer_logo_name_align      = (string) $g( 'footer_logo_name_align',      'left' );
				$nn_footer_logo_name_bold       = (bool)   $g( 'footer_logo_name_bold',       0 );
				$nn_footer_logo_name_underline  = (bool)   $g( 'footer_logo_name_underline',  0 );
				$nn_footer_logo_name_color      = (string) $g( 'footer_logo_name_color',      '' );
				$nn_footer_logo_name_color_dark = (string) $g( 'footer_logo_name_color_dark', '' );
				$nn_footer_logo_tagline_text    = (string) $g( 'footer_logo_tagline_text',    '' );
				$nn_footer_logo_tagline_size    = (int)    $g( 'footer_logo_tagline_size',    11 );
				$nn_footer_logo_tagline_font    = (string) $g( 'footer_logo_tagline_font',    'inherit' );
				$nn_footer_logo_tagline_align   = (string) $g( 'footer_logo_tagline_align',   'left' );
				$nn_footer_logo_tagline_bold    = (bool)   $g( 'footer_logo_tagline_bold',    0 );
				$nn_footer_logo_tagline_underline=(bool)   $g( 'footer_logo_tagline_underline',0 );
				$nn_footer_logo_tagline_color   = (string) $g( 'footer_logo_tagline_color',   '' );
				$nn_footer_logo_tagline_color_dark=(string)$g( 'footer_logo_tagline_color_dark','' );
				?>

				<hr style="margin:24px 0 16px;">
				<h2 style="margin:0 0 4px;">🦶 <?php esc_html_e( 'Footer Logo', 'neonews-lang' ); ?></h2>
				<p class="description" style="margin-bottom:12px;"><?php esc_html_e( 'Customise the logo that appears in the footer area independently from the header.', 'neonews-lang' ); ?></p>

				<h3 style="margin:4px 0 2px;">📐 <?php esc_html_e( 'Footer Logo Image', 'neonews-lang' ); ?></h3>
				<table class="form-table" style="margin-bottom:0;">
					<tr>
						<th style="width:200px;"><?php esc_html_e( 'Logo height (px)', 'neonews-lang' ); ?></th>
						<td>
							<input type="number" name="nn_footer_logo_height" value="<?php echo esc_attr( $nn_footer_logo_height ); ?>" min="30" max="150" class="small-text" /> px
							<p class="description"><?php esc_html_e( 'How tall the logo image appears in the footer. Default: 50px.', 'neonews-lang' ); ?></p>
						</td>
					</tr>
				</table>

				<h3 style="margin:16px 0 2px;">✏️ <?php esc_html_e( 'Footer Logo Name (line 1)', 'neonews-lang' ); ?></h3>
				<p class="description" style="margin-bottom:8px;"><?php esc_html_e( 'Shown beside the footer logo. Leave blank to hide.', 'neonews-lang' ); ?></p>
				<table class="form-table" style="margin-bottom:0;">
					<tr>
						<th style="width:200px;"><?php esc_html_e( 'Text', 'neonews-lang' ); ?></th>
						<td><input type="text" name="nn_footer_logo_name_text" value="<?php echo esc_attr( $nn_footer_logo_name_text ); ?>" class="regular-text" placeholder="e.g. MyNews" /></td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'Font size (px)', 'neonews-lang' ); ?></th>
						<td><input type="number" name="nn_footer_logo_name_size" value="<?php echo esc_attr( $nn_footer_logo_name_size ); ?>" min="10" max="80" class="small-text" /> px</td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'Font', 'neonews-lang' ); ?></th>
						<td>
							<select name="nn_footer_logo_name_font">
								<?php foreach ( $nn_font_options as $val => $label ) : ?>
								<option value="<?php echo esc_attr( $val ); ?>" <?php selected( $nn_footer_logo_name_font, $val ); ?>><?php echo esc_html( $label ); ?></option>
								<?php endforeach; ?>
							</select>
						</td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'Alignment', 'neonews-lang' ); ?></th>
						<td>
							<?php foreach ( array( 'left' => '⬅ Left', 'center' => '↔ Center', 'right' => '➡ Right' ) as $val => $lbl ) : ?>
							<label style="margin-right:14px;"><input type="radio" name="nn_footer_logo_name_align" value="<?php echo esc_attr( $val ); ?>" <?php checked( $nn_footer_logo_name_align, $val ); ?>> <?php echo esc_html( $lbl ); ?></label>
							<?php endforeach; ?>
						</td>
					</tr>
				</table>
				<tr>
					<th><?php esc_html_e( 'Style', 'neonews-lang' ); ?></th>
					<td>
						<label style="margin-right:16px;"><input type="checkbox" name="nn_footer_logo_name_bold" value="1" <?php checked( $nn_footer_logo_name_bold ); ?> /> <strong><?php esc_html_e( 'Bold', 'neonews-lang' ); ?></strong></label>
						<label><input type="checkbox" name="nn_footer_logo_name_underline" value="1" <?php checked( $nn_footer_logo_name_underline ); ?> /> <u><?php esc_html_e( 'Underline', 'neonews-lang' ); ?></u></label>
					</td>
				</tr>
				<tr>
					<th><?php esc_html_e( 'Color', 'neonews-lang' ); ?></th>
					<td>
						<div style="display:flex;gap:24px;flex-wrap:wrap;">
							<div>
								<label style="display:block;font-size:11px;font-weight:600;margin-bottom:4px;">☀️ <?php esc_html_e( 'Light mode', 'neonews-lang' ); ?></label>
								<div style="display:flex;align-items:center;gap:6px;">
									<input type="color" name="nn_footer_logo_name_color" value="<?php echo esc_attr( $nn_footer_logo_name_color ?: '#ffffff' ); ?>" style="height:36px;width:60px;cursor:pointer;border:1px solid #ddd;border-radius:4px;" />
									<button type="button" class="button button-small nn-color-clear" data-target="nn_footer_logo_name_color" data-default="#ffffff"><?php esc_html_e( 'Reset', 'neonews-lang' ); ?></button>
								</div>
							</div>
							<div>
								<label style="display:block;font-size:11px;font-weight:600;margin-bottom:4px;">🌙 <?php esc_html_e( 'Dark mode', 'neonews-lang' ); ?></label>
								<div style="display:flex;align-items:center;gap:6px;">
									<input type="color" name="nn_footer_logo_name_color_dark" value="<?php echo esc_attr( $nn_footer_logo_name_color_dark ?: '#ffffff' ); ?>" style="height:36px;width:60px;cursor:pointer;border:1px solid #ddd;border-radius:4px;" />
									<button type="button" class="button button-small nn-color-clear" data-target="nn_footer_logo_name_color_dark" data-default="#ffffff"><?php esc_html_e( 'Reset', 'neonews-lang' ); ?></button>
								</div>
							</div>
						</div>
					</td>
				</tr>

				<h3 style="margin:16px 0 2px;">📰 <?php esc_html_e( 'Footer Tagline / Headline (line 2)', 'neonews-lang' ); ?></h3>
				<p class="description" style="margin-bottom:8px;"><?php esc_html_e( 'Smaller line below the footer name. Leave blank to hide.', 'neonews-lang' ); ?></p>
				<table class="form-table" style="margin-bottom:0;">
					<tr>
						<th style="width:200px;"><?php esc_html_e( 'Text', 'neonews-lang' ); ?></th>
						<td><input type="text" name="nn_footer_logo_tagline_text" value="<?php echo esc_attr( $nn_footer_logo_tagline_text ); ?>" class="regular-text" placeholder="e.g. Your City's Trusted News" /></td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'Font size (px)', 'neonews-lang' ); ?></th>
						<td><input type="number" name="nn_footer_logo_tagline_size" value="<?php echo esc_attr( $nn_footer_logo_tagline_size ); ?>" min="8" max="40" class="small-text" /> px</td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'Font', 'neonews-lang' ); ?></th>
						<td>
							<select name="nn_footer_logo_tagline_font">
								<?php foreach ( $nn_font_options as $val => $label ) : ?>
								<option value="<?php echo esc_attr( $val ); ?>" <?php selected( $nn_footer_logo_tagline_font, $val ); ?>><?php echo esc_html( $label ); ?></option>
								<?php endforeach; ?>
							</select>
						</td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'Alignment', 'neonews-lang' ); ?></th>
						<td>
							<?php foreach ( array( 'left' => '⬅ Left', 'center' => '↔ Center', 'right' => '➡ Right' ) as $val => $lbl ) : ?>
							<label style="margin-right:14px;"><input type="radio" name="nn_footer_logo_tagline_align" value="<?php echo esc_attr( $val ); ?>" <?php checked( $nn_footer_logo_tagline_align, $val ); ?>> <?php echo esc_html( $lbl ); ?></label>
							<?php endforeach; ?>
						</td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'Style', 'neonews-lang' ); ?></th>
						<td>
							<label style="margin-right:16px;"><input type="checkbox" name="nn_footer_logo_tagline_bold" value="1" <?php checked( $nn_footer_logo_tagline_bold ); ?> /> <strong><?php esc_html_e( 'Bold', 'neonews-lang' ); ?></strong></label>
							<label><input type="checkbox" name="nn_footer_logo_tagline_underline" value="1" <?php checked( $nn_footer_logo_tagline_underline ); ?> /> <u><?php esc_html_e( 'Underline', 'neonews-lang' ); ?></u></label>
						</td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'Color', 'neonews-lang' ); ?></th>
						<td>
							<div style="display:flex;gap:24px;flex-wrap:wrap;">
								<div>
									<label style="display:block;font-size:11px;font-weight:600;margin-bottom:4px;">☀️ <?php esc_html_e( 'Light mode', 'neonews-lang' ); ?></label>
									<div style="display:flex;align-items:center;gap:6px;">
										<input type="color" name="nn_footer_logo_tagline_color" value="<?php echo esc_attr( $nn_footer_logo_tagline_color ?: '#aaaaaa' ); ?>" style="height:36px;width:60px;cursor:pointer;border:1px solid #ddd;border-radius:4px;" />
										<button type="button" class="button button-small nn-color-clear" data-target="nn_footer_logo_tagline_color" data-default="#aaaaaa"><?php esc_html_e( 'Reset', 'neonews-lang' ); ?></button>
									</div>
								</div>
								<div>
									<label style="display:block;font-size:11px;font-weight:600;margin-bottom:4px;">🌙 <?php esc_html_e( 'Dark mode', 'neonews-lang' ); ?></label>
									<div style="display:flex;align-items:center;gap:6px;">
										<input type="color" name="nn_footer_logo_tagline_color_dark" value="<?php echo esc_attr( $nn_footer_logo_tagline_color_dark ?: '#888888' ); ?>" style="height:36px;width:60px;cursor:pointer;border:1px solid #ddd;border-radius:4px;" />
										<button type="button" class="button button-small nn-color-clear" data-target="nn_footer_logo_tagline_color_dark" data-default="#888888"><?php esc_html_e( 'Reset', 'neonews-lang' ); ?></button>
									</div>
								</div>
							</div>
						</td>
					</tr>
				</table>

				<script>
				document.querySelectorAll('.nn-color-clear').forEach(function(btn){
					btn.addEventListener('click', function(){
						var input = document.querySelector('[name="'+btn.getAttribute('data-target')+'"]');
						if (input) input.value = btn.getAttribute('data-default') || '#000000';
					});
				});
				</script>
				<hr style="margin:16px 0;">

				<table class="form-table">
				<?php foreach ( $langs as $code => $lang ) :
					$logo_id           = (int) get_option( 'nn_lang_logo_' . $code, 0 );
					$logo_url          = $logo_id ? wp_get_attachment_image_url( $logo_id, 'medium' ) : '';
					$footer_logo_id    = (int) get_option( 'nn_lang_footer_logo_' . $code, 0 );
					$footer_logo_url   = $footer_logo_id ? wp_get_attachment_image_url( $footer_logo_id, 'medium' ) : '';
					$site_name         = get_option( 'nn_lang_site_name_' . $code, '' );
					$input_id          = 'nn_lang_logo_' . $code;
					$preview_id        = 'nn_lang_logo_preview_' . $code;
					$ft_input_id       = 'nn_lang_footer_logo_' . $code;
					$ft_preview_id     = 'nn_lang_footer_logo_preview_' . $code;
				?>
				<tr>
					<th style="vertical-align:top;padding-top:20px;">
						<strong><?php echo esc_html( $lang['label'] ); ?></strong>
						<span style="display:block;font-size:11px;color:#aaa;"><?php echo esc_html( strtoupper( $code ) ); ?></span>
					</th>
					<td>
						<div style="display:flex;gap:40px;flex-wrap:wrap;">
							<div class="nn-lang-logo-field">
								<p style="margin:0 0 6px;font-weight:600;">🏠 <?php esc_html_e( 'Header Logo', 'neonews-lang' ); ?></p>
								<img id="<?php echo esc_attr( $preview_id ); ?>" src="<?php echo esc_url( $logo_url ); ?>" alt="" style="max-width:200px;max-height:70px;display:<?php echo $logo_url ? 'block' : 'none'; ?>;border:1px solid #ddd;padding:4px;border-radius:4px;background:#fff;margin-bottom:6px;" />
								<input type="hidden" id="<?php echo esc_attr( $input_id ); ?>" name="<?php echo esc_attr( $input_id ); ?>" value="<?php echo esc_attr( $logo_id ?: '' ); ?>">
								<button type="button" class="button nn-lang-upload-btn" data-target="<?php echo esc_attr( $input_id ); ?>" data-preview="<?php echo esc_attr( $preview_id ); ?>"><?php echo $logo_id ? esc_html__( 'Change Logo', 'neonews-lang' ) : esc_html__( 'Upload Logo', 'neonews-lang' ); ?></button>
								<button type="button" class="button nn-lang-remove-btn" data-target="<?php echo esc_attr( $input_id ); ?>" data-preview="<?php echo esc_attr( $preview_id ); ?>" style="<?php echo $logo_id ? '' : 'display:none;'; ?>"><?php esc_html_e( 'Remove', 'neonews-lang' ); ?></button>
							</div>
							<div class="nn-lang-logo-field">
								<p style="margin:0 0 6px;font-weight:600;">🦶 <?php esc_html_e( 'Footer Logo', 'neonews-lang' ); ?></p>
								<img id="<?php echo esc_attr( $ft_preview_id ); ?>" src="<?php echo esc_url( $footer_logo_url ); ?>" alt="" style="max-width:200px;max-height:70px;display:<?php echo $footer_logo_url ? 'block' : 'none'; ?>;border:1px solid #ddd;padding:4px;border-radius:4px;background:#fff;margin-bottom:6px;" />
								<input type="hidden" id="<?php echo esc_attr( $ft_input_id ); ?>" name="<?php echo esc_attr( $ft_input_id ); ?>" value="<?php echo esc_attr( $footer_logo_id ?: '' ); ?>">
								<button type="button" class="button nn-lang-upload-btn" data-target="<?php echo esc_attr( $ft_input_id ); ?>" data-preview="<?php echo esc_attr( $ft_preview_id ); ?>"><?php echo $footer_logo_id ? esc_html__( 'Change Logo', 'neonews-lang' ) : esc_html__( 'Upload Logo', 'neonews-lang' ); ?></button>
								<button type="button" class="button nn-lang-remove-btn" data-target="<?php echo esc_attr( $ft_input_id ); ?>" data-preview="<?php echo esc_attr( $ft_preview_id ); ?>" style="<?php echo $footer_logo_id ? '' : 'display:none;'; ?>"><?php esc_html_e( 'Remove', 'neonews-lang' ); ?></button>
							</div>
						</div>
						<p style="margin:12px 0 4px;font-weight:600;"><?php esc_html_e( 'Site name override', 'neonews-lang' ); ?> <span style="font-weight:400;color:#aaa;font-size:12px;"><?php esc_html_e( '(optional)', 'neonews-lang' ); ?></span></p>
						<input type="text" name="nn_lang_site_name_<?php echo esc_attr( $code ); ?>" value="<?php echo esc_attr( $site_name ); ?>" placeholder="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>" class="regular-text">
						<p class="description"><?php esc_html_e( 'Shown in the header when this language is active.', 'neonews-lang' ); ?></p>
					</td>
				</tr>
				<?php endforeach; ?>
				</table>
				<p class="submit"><input type="submit" class="button button-primary" value="Save Settings"></p>
			</form>
		</div>
		<?php
	}

	/* ------------------------------------------------------------------ */
	/*  Site name filter                                                   */
	/* ------------------------------------------------------------------ */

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
		// Read language from localStorage via cookie fallback
		// (Google Translate sets googtrans cookie: /en/hi)
		$lang = 'en';
		if ( ! empty( $_COOKIE['googtrans'] ) ) {
			$parts = explode( '/', trim( $_COOKIE['googtrans'], '/' ) );
			if ( ! empty( $parts[1] ) ) {
				$lang = sanitize_key( $parts[1] );
			}
		}
		$name = get_option( 'nn_lang_site_name_' . $lang, '' );
		return $name ?: $default;
	}
}
