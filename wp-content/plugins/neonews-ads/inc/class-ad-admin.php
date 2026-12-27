<?php
/**
 * Ad settings admin UI.
 *
 * Hooks into the theme's existing admin settings page via the
 * `neonews_admin_ads_section` action. Settings are stored in the shared
 * `neonews_platform_settings` option so they are readable by both the theme
 * and this plugin via neonews_get_setting() / get_option().
 *
 * @package NeoNews_Ads
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class NeoNews_Ads_Admin
 */
class NeoNews_Ads_Admin {

	/**
	 * Bootstrap hooks.
	 */
	public static function init() {
		// Hook into the theme's settings page ad section action.
		add_action( 'neonews_admin_ads_section', array( __CLASS__, 'render_ads_section' ) );

		// Add a standalone submenu as a fallback when the theme settings page is unavailable.
		add_action( 'admin_menu', array( __CLASS__, 'maybe_add_submenu' ), 20 );
	}

	/**
	 * Add a standalone submenu under "NewsPulse" only when the theme settings
	 * menu already exists (parent slug = 'neonews-settings').
	 */
	public static function maybe_add_submenu() {
		// Only add if our action has no listeners from the theme.
		if ( has_action( 'neonews_admin_ads_section' ) > 1 ) {
			return;
		}

		if ( ! get_page_by_path( '', OBJECT, 'page' ) && ! menu_page_url( 'neonews-settings', false ) ) {
			return;
		}

		add_submenu_page(
			'neonews-settings',
			__( 'Ads Settings', 'neonews-ads' ),
			__( 'Ads', 'neonews-ads' ),
			'manage_options',
			'neonews-ads-settings',
			array( __CLASS__, 'render_standalone_page' )
		);
	}

	/**
	 * Render the standalone ads settings page (standalone fallback).
	 */
	public static function render_standalone_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		if ( isset( $_POST['neonews_ads_save'] ) && check_admin_referer( 'neonews_ads_settings' ) ) {
			self::save_settings();
			echo '<div class="notice notice-success"><p>' . esc_html__( 'Ad settings saved.', 'neonews-ads' ) . '</p></div>';
		}

		$settings = function_exists( 'neonews_get_settings' ) ? neonews_get_settings() : (array) get_option( 'neonews_platform_settings', array() );
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'NeoNews Ads Settings', 'neonews-ads' ); ?></h1>
			<form method="post">
				<?php wp_nonce_field( 'neonews_ads_settings' ); ?>
				<input type="hidden" name="neonews_ads_save" value="1" />
				<?php self::render_ads_section( $settings ); ?>
				<?php submit_button( __( 'Save Ad Settings', 'neonews-ads' ) ); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * Save ad settings from the standalone form into neonews_platform_settings.
	 */
	private static function save_settings() {
		$current  = (array) get_option( 'neonews_platform_settings', array() );
		$defaults = array(
			'ads_master'               => false,
			'adsense_enabled'          => false,
			'mobile_ad_collapsible'    => true,
			'mobile_ad_collapsed_text' => '',
			'adsense_publisher_id'     => '',
			'adsense_default_slot_id'  => '',
			'adsense_auto_ads'         => false,
			'adsense_slots'            => array(),
			'ad_zones'                 => array(),
		);

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- nonce checked in caller.
		$input = isset( $_POST['neonews_platform_settings'] ) ? (array) wp_unslash( $_POST['neonews_platform_settings'] ) : array();

		$current['ads_master']               = ! empty( $input['ads_master'] );
		$current['adsense_enabled']          = ! empty( $input['adsense_enabled'] );
		$current['mobile_ad_collapsible']    = ! empty( $input['mobile_ad_collapsible'] );
		$current['mobile_ad_collapsed_text'] = sanitize_text_field( $input['mobile_ad_collapsed_text'] ?? '' );
		$current['adsense_publisher_id']     = sanitize_text_field( $input['adsense_publisher_id'] ?? '' );
		$current['adsense_default_slot_id']  = sanitize_text_field( $input['adsense_default_slot_id'] ?? '' );
		$current['adsense_auto_ads']         = ! empty( $input['adsense_auto_ads'] );

		$zone_ids = array_keys( $defaults['ad_zones'] + ( $current['ad_zones'] ?? array() ) );
		foreach ( neonews_get_ad_zone_ids() as $zone ) {
			$current['ad_zones'][ $zone ] = ! empty( $input['ad_zones'][ $zone ] );
		}

		$current['adsense_slots'] = array();
		foreach ( neonews_get_ad_zone_ids() as $zone ) {
			if ( isset( $input['adsense_slots'][ $zone ] ) ) {
				$current['adsense_slots'][ $zone ] = sanitize_text_field( $input['adsense_slots'][ $zone ] );
			}
		}
		// phpcs:enable

		update_option( 'neonews_platform_settings', $current );
	}

	/**
	 * Render the ads settings section HTML (shared between theme and standalone page).
	 *
	 * @param array $settings Current settings array.
	 */
	public static function render_ads_section( $settings = array() ) {
		if ( empty( $settings ) ) {
			$settings = function_exists( 'neonews_get_settings' ) ? neonews_get_settings() : (array) get_option( 'neonews_platform_settings', array() );
		}

		$zones = array(
			'ad-header'              => __( 'Header banner (728×90)', 'neonews' ),
			'ad-home-hero'           => __( 'Home — below hero carousel', 'neonews' ),
			'ad-home-mid'            => __( 'Home — between categories', 'neonews' ),
			'ad-home-videos'         => __( 'Home — before videos', 'neonews' ),
			'ad-content'             => __( 'Home — in-content', 'neonews' ),
			'ad-home-sidebar'        => __( 'Home — sidebar top (300×600)', 'neonews' ),
			'ad-home-sidebar-mid'    => __( 'Home — sidebar middle (300×250)', 'neonews' ),
			'ad-home-sidebar-bottom' => __( 'Home — sidebar bottom (300×250)', 'neonews' ),
			'ad-home-footer'         => __( 'Home — footer area', 'neonews' ),
			'ad-mobile'              => __( 'Mobile sticky bottom', 'neonews' ),
			'ad-single'              => __( 'Single post — after article', 'neonews' ),
			'ad-archive'             => __( 'Archive — below title', 'neonews' ),
			'ad-sidebar'             => __( 'Sidebar — all pages with sidebar', 'neonews' ),
		);
		?>
		<h2><?php esc_html_e( 'Advertisements', 'neonews' ); ?></h2>
		<table class="form-table">
			<tr>
				<th><?php esc_html_e( 'Enable all ads', 'neonews' ); ?></th>
				<td>
					<label><input type="checkbox" name="neonews_platform_settings[ads_master]" value="1" <?php checked( ! empty( $settings['ads_master'] ) ); ?> />
					<?php esc_html_e( 'Show ad zones site-wide (uncheck to hide ALL ads)', 'neonews' ); ?></label>
				</td>
			</tr>
		</table>

		<h3><?php esc_html_e( 'Individual ad zones', 'neonews' ); ?></h3>
		<table class="form-table">
			<?php foreach ( $zones as $id => $label ) : ?>
			<tr>
				<th><?php echo esc_html( $label ); ?></th>
				<td>
					<label><input type="checkbox" name="neonews_platform_settings[ad_zones][<?php echo esc_attr( $id ); ?>]" value="1" <?php checked( ! empty( $settings['ad_zones'][ $id ] ) ); ?> /> <?php esc_html_e( 'Enabled', 'neonews' ); ?></label>
				</td>
			</tr>
			<?php endforeach; ?>
			<tr>
				<th><?php esc_html_e( 'Mobile sticky — collapse button', 'neonews' ); ?></th>
				<td>
					<label><input type="checkbox" name="neonews_platform_settings[mobile_ad_collapsible]" value="1" <?php checked( ! empty( $settings['mobile_ad_collapsible'] ) ); ?> /> <?php esc_html_e( 'Show a collapse / expand toggle on the mobile sticky ad banner', 'neonews' ); ?></label>
					<p style="margin-top:0.5rem;">
						<label><?php esc_html_e( 'Label when collapsed:', 'neonews' ); ?>
						<input type="text" name="neonews_platform_settings[mobile_ad_collapsed_text]" value="<?php echo esc_attr( $settings['mobile_ad_collapsed_text'] ?? 'Ad' ); ?>" class="small-text" placeholder="Ad" /></label>
					</p>
					<p class="description"><?php esc_html_e( 'Visitors can tap the arrow to hide the banner while browsing and restore it at any time. The choice is remembered for 30 minutes.', 'neonews' ); ?></p>
				</td>
			</tr>
		</table>

		<h3><?php esc_html_e( 'Google AdSense', 'neonews' ); ?></h3>
		<p class="description">
			<?php esc_html_e( 'Connect your AdSense account to fill all ad zones automatically. Widgets in Appearance → Widgets still take priority over AdSense when assigned.', 'neonews' ); ?>
		</p>
		<?php
		if ( function_exists( 'neonews_adsense_is_active' ) && neonews_adsense_is_active() ) {
			$coverage = neonews_get_adsense_zone_coverage();
			$ads_txt  = neonews_get_ads_txt_url();
			?>
			<div class="notice notice-info inline" style="margin:0 0 1rem;padding:10px 12px;">
				<p style="margin:0;">
					<?php
					printf(
						/* translators: 1: ready zones, 2: total enabled zones */
						esc_html__( 'AdSense is active — %1$d of %2$d enabled ad zones have a slot (zone-specific or default).', 'neonews' ),
						(int) $coverage['ready'],
						(int) $coverage['total']
					);
					?>
					<?php if ( $ads_txt ) : ?>
						<?php esc_html_e( 'ads.txt:', 'neonews' ); ?>
						<a href="<?php echo esc_url( $ads_txt ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $ads_txt ); ?></a>
					<?php endif; ?>
				</p>
			</div>
			<?php
		} elseif ( ! empty( $settings['adsense_enabled'] ) ) {
			?>
			<div class="notice notice-warning inline" style="margin:0 0 1rem;padding:10px 12px;">
				<p style="margin:0;"><?php esc_html_e( 'AdSense is enabled but missing a valid Publisher ID (ca-pub-…). Add it below to serve ads in all zones.', 'neonews' ); ?></p>
			</div>
			<?php
		}
		?>
		<table class="form-table">
			<tr>
				<th><?php esc_html_e( 'Enable AdSense', 'neonews' ); ?></th>
				<td>
					<label><input type="checkbox" name="neonews_platform_settings[adsense_enabled]" value="1" <?php checked( ! empty( $settings['adsense_enabled'] ) ); ?> />
					<?php esc_html_e( 'Use Google AdSense for ad zones', 'neonews' ); ?></label>
				</td>
			</tr>
			<tr>
				<th><label for="neonews-ads-adsense-publisher"><?php esc_html_e( 'Publisher ID', 'neonews' ); ?></label></th>
				<td>
					<input type="text" id="neonews-ads-adsense-publisher" name="neonews_platform_settings[adsense_publisher_id]" value="<?php echo esc_attr( $settings['adsense_publisher_id'] ?? '' ); ?>" class="regular-text" placeholder="ca-pub-XXXXXXXXXXXXXXXX" />
					<p class="description"><?php esc_html_e( 'From AdSense → Account → Account information.', 'neonews' ); ?></p>
				</td>
			</tr>
			<tr>
				<th><label for="neonews-ads-adsense-default-slot"><?php esc_html_e( 'Default slot ID', 'neonews' ); ?></label></th>
				<td>
					<input type="text" id="neonews-ads-adsense-default-slot" name="neonews_platform_settings[adsense_default_slot_id]" value="<?php echo esc_attr( $settings['adsense_default_slot_id'] ?? '' ); ?>" class="regular-text" placeholder="1234567890" />
					<p class="description"><?php esc_html_e( 'One display ad unit can fill every zone — paste a single slot ID here. Zone-specific IDs below override this default.', 'neonews' ); ?></p>
				</td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Auto ads', 'neonews' ); ?></th>
				<td>
					<label><input type="checkbox" name="neonews_platform_settings[adsense_auto_ads]" value="1" <?php checked( ! empty( $settings['adsense_auto_ads'] ) ); ?> />
					<?php esc_html_e( 'Load AdSense auto ads site-wide (enable Auto ads in your AdSense dashboard too)', 'neonews' ); ?></label>
				</td>
			</tr>
		</table>

		<h4><?php esc_html_e( 'AdSense slot IDs per zone (optional)', 'neonews' ); ?></h4>
		<p class="description"><?php esc_html_e( 'Override the default slot for individual placements. Leave blank to use the default slot ID for that zone.', 'neonews' ); ?></p>
		<table class="form-table">
			<?php
			$adsense_slots = isset( $settings['adsense_slots'] ) && is_array( $settings['adsense_slots'] ) ? $settings['adsense_slots'] : array();
			foreach ( $zones as $id => $label ) :
			?>
			<tr>
				<th><label for="neonews-ads-adsense-slot-<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label></th>
				<td>
					<input type="text" id="neonews-ads-adsense-slot-<?php echo esc_attr( $id ); ?>" name="neonews_platform_settings[adsense_slots][<?php echo esc_attr( $id ); ?>]" value="<?php echo esc_attr( $adsense_slots[ $id ] ?? '' ); ?>" class="regular-text" placeholder="1234567890" />
				</td>
			</tr>
			<?php endforeach; ?>
		</table>
		<?php
	}
}

NeoNews_Ads_Admin::init();
