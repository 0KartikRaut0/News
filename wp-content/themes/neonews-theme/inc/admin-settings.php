<?php
/**
 * NewsPulse admin settings — ads, homepage banner, display options.
 *
 * @package NeoNews
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Default settings.
 *
 * @return array
 */
function neonews_get_default_settings() {
    return array(
        'ads_master'          => true,
        'adsense_enabled'          => false,
        'mobile_ad_collapsible'    => true,
        'mobile_ad_collapsed_text' => __( 'Ad', 'neonews' ),
        'adsense_publisher_id'     => '',
        'adsense_default_slot_id'  => '',
        'adsense_auto_ads'         => false,
        'adsense_slots'            => array(),
        'show_header_datetime'=> true,
        'home_banner_enabled' => true,
        'home_banner_type'    => 'image',
        'home_banner_style'   => 'classic',
        'home_banner_image'   => 0,
        'home_banner_video'   => '',
        'home_banner_link'    => '',
        'home_carousel_style' => 'overlay',
        'home_category_layout'=> 'featured-list',
        'home_latest_layout'  => 'cards',
        'home_video_layout'   => 'grid',
        'home_hover_effect'   => 'lift',
        'ad_zones'            => array(
            'ad-header'       => true,
            'ad-content'      => true,
            'ad-mobile'       => true,
            'ad-home-hero'    => true,
            'ad-home-mid'     => true,
            'ad-home-videos'  => true,
            'ad-home-sidebar'        => true,
            'ad-home-sidebar-mid'    => true,
            'ad-home-sidebar-bottom' => true,
            'ad-home-footer'         => true,
            'ad-single'       => true,
            'ad-archive'      => true,
            'ad-sidebar'      => true,
        ),
        'cookie_banner_enabled'   => true,
        'cookie_gate_ads'         => true,
        'cookie_gate_statistics'  => true,
        'analytics_enabled'       => false,
        'google_analytics_id'     => '',
        'cookie_custom_script'    => '',
        'weather_enabled'       => true,
        'weather_city'          => 'New York',
        'weather_lat'           => '',
        'weather_lon'           => '',
        'weather_visitor_location' => true,
        'weather_timezone_guess'   => true,
        // Homepage.
        'show_home_hero'          => true,
        'home_hero_title'         => __( "The day's most important stories,", 'neonews' ),
        'home_hero_title_accent'  => __( 'curated for you.', 'neonews' ),
        'home_hero_subtitle'      => __( 'Smart reporting from every beat. No noise, no filler — just signal.', 'neonews' ),
        'show_home_carousel'      => true,
        'home_carousel_count'     => 6,
        'show_home_categories'    => true,
        'home_category_slugs'     => 'business,technology,sports,entertainment',
        'home_cat_blocks'         => array(),
        'home_category_posts'     => 3,
        'home_mid_ad_after_cat'   => 2,
        'show_home_videos'        => true,
        'home_video_category'     => 'videos',
        'home_video_count'        => 5,
        'home_video_title'        => __( 'Watch', 'neonews' ),
        'home_video_subtitle'     => __( 'Original video reporting', 'neonews' ),
        'home_section_order'      => 'hero_text,carousel,ad_hero,categories,videos,tipline,latest,ad_footer',
        'home_custom_sections'    => array(),
        'show_home_tipline'       => true,
        'tipline_badge'           => __( 'Reader Tipline', 'neonews' ),
        'tipline_title'           => __( 'Got a story we should cover?', 'neonews' ),
        'tipline_text'            => __( 'Write it up and send it to our editors — approved stories go live on the site with your name.', 'neonews' ),
        'tipline_points'          => __( "Reviewed by our editors within 48 hours\nYou get an email when it goes live\nYour byline on every published story", 'neonews' ),
        'tipline_form_title'      => __( 'Pitch a story', 'neonews' ),
        'tipline_form_desc'       => __( 'Start with a headline — you will write the full story on the next page.', 'neonews' ),
        'tipline_cta_open'        => __( 'Continue to write', 'neonews' ),
        'tipline_cta_locked'      => __( 'Unlock with Premium', 'neonews' ),
        'tipline_locked_text'     => __( 'Pitching stories is a Premium member feature.', 'neonews' ),
        'show_home_latest'        => true,
        'home_latest_count'       => 6,
        'show_home_newsletter'    => true,
        // Header.
        'show_breaking_news'      => true,
        'breaking_label_live'     => __( 'LIVE', 'neonews' ),
        'breaking_label_tag'      => __( 'Breaking', 'neonews' ),
        'breaking_count'          => 5,
        'logo_mark'               => '✦',
        'logo_height'             => 60,
        'logo_name_text'          => '',
        'logo_name_size'          => 24,
        'logo_name_font'          => 'inherit',
        'logo_name_align'         => 'left',
        'logo_name_bold'          => 1,
        'logo_name_underline'     => 0,
        'logo_name_color'         => '',
        'logo_name_color_dark'    => '',
        'logo_tagline_text'       => '',
        'logo_tagline_size'       => 12,
        'logo_tagline_font'       => 'inherit',
        'logo_tagline_align'      => 'left',
        'logo_tagline_bold'       => 0,
        'logo_tagline_underline'  => 0,
        'logo_tagline_color'      => '',
        'logo_tagline_color_dark' => '',
        'show_header_search'      => true,
        'show_header_auth'        => true,
        'show_theme_toggle'       => true,
        'search_placeholder_desktop' => __( 'Search stories, topics, authors…', 'neonews' ),
        'search_placeholder_mobile'  => __( 'Search stories…', 'neonews' ),
        'fallback_nav_categories' => 'politics,business,technology,sports,entertainment',
        'fallback_nav_pages'      => 'about,contact',
        // Footer.
        'footer_tagline'          => __( 'Independent news, written for people who want the full story without the noise.', 'neonews' ),
        'footer_copyright'        => '',
        'show_footer_social'      => true,
        'show_header_social'      => true,
        'show_contact_social'     => true,
        'show_post_whatsapp'       => true,
        'show_contact_whatsapp'    => true,
        'show_advertise_whatsapp'  => true,
        'show_careers_whatsapp'    => true,
        'whatsapp_number'          => '',
        'whatsapp_contact_message' => __( 'Hello, I would like to get in touch.', 'neonews' ),
        'whatsapp_advertise_message' => __( 'Hello, I am interested in advertising on your site.', 'neonews' ),
        'whatsapp_careers_message'   => __( 'Hello, I would like to apply for a role at your newsroom.', 'neonews' ),
        'whatsapp_contact_number'    => '',
        'whatsapp_advertise_number'  => '',
        'whatsapp_careers_number'    => '',
        'whatsapp_contact_title'     => __( 'Chat on WhatsApp', 'neonews' ),
        'whatsapp_advertise_title'   => __( 'Talk to our ad team', 'neonews' ),
        'whatsapp_careers_title'     => __( 'Apply via WhatsApp', 'neonews' ),
        'whatsapp_contact_desc'      => __( 'Message us directly — we usually reply within one business day.', 'neonews' ),
        'whatsapp_advertise_desc'    => __( 'Get rate cards, custom packages, and campaign ideas on WhatsApp.', 'neonews' ),
        'whatsapp_careers_desc'      => __( 'Send your portfolio or ask about open roles — our hiring team is on WhatsApp.', 'neonews' ),
        'whatsapp_contact_button'    => __( 'Open WhatsApp', 'neonews' ),
        'whatsapp_advertise_button'  => __( 'Open WhatsApp', 'neonews' ),
        'whatsapp_careers_button'    => __( 'Open WhatsApp', 'neonews' ),
        'whatsapp_hours'             => '',
        'whatsapp_float_enabled'     => true,
        'whatsapp_float_position'    => 'right',
        'whatsapp_float_label'       => __( 'Chat with us', 'neonews' ),
        'whatsapp_float_mobile'      => true,
        'social_x'                => '',
        'social_facebook'         => '',
        'social_linkedin'         => '',
        'social_instagram'        => '',
        'footer_section_categories' => 'politics,business,technology,sports,entertainment',
        'footer_company_pages'    => 'about,careers,advertise,contact',
        'show_footer_sections'    => true,
        'show_footer_company_pages' => true,
        'show_footer_legal'       => true,
        'show_footer_newsletter'  => true,
        'footer_newsletter_title' => __( 'Stay in the loop', 'neonews' ),
        'footer_newsletter_text'  => __( "The day's most important stories, in your inbox by 7am.", 'neonews' ),
        'newsletter_form_action'  => '',
        // Sidebar.
        'sidebar_weather'         => true,
        'sidebar_fresh_reads'     => true,
        'sidebar_fresh_reads_title' => __( 'Fresh Reads', 'neonews' ),
        'sidebar_fresh_reads_count' => 5,
        'sidebar_topics'          => true,
        'sidebar_topics_count'    => 8,
        // Features.
        'show_engagement_bar'     => true,
        'show_post_likes'         => true,
        'show_post_favorites'     => true,
        'show_post_shares'        => true,
        'show_post_views'         => true,
        'excerpt_length'          => 25,
        'reading_wpm'             => 200,
        'category_colors'         => '',
        'article_back_color'      => '#ff7a18',
        'article_back_opacity'    => 52,
        'show_article_nav'        => true,
        // CAPTCHA.
        'auth_allow_registration' => true,
        'auth_auto_username'      => true,
        'reg_fields'              => array(),
        'reg_custom_fields'       => '',
        'captcha_enabled'         => false,
        'captcha_provider'        => 'turnstile',
        'captcha_site_key'        => '',
        'captcha_secret_key'      => '',
        'captcha_on_login'        => true,
        'captcha_on_register'     => true,
        'captcha_v3_threshold'    => 0.5,
        // Performance (lightweight mode on by default).
        'perf_lightweight_mode'   => true,
        'perf_system_fonts'       => false,
        'perf_disable_emojis'     => true,
        'perf_disable_embeds'     => true,
        'perf_disable_dashicons'  => true,
        'perf_disable_block_css'  => true,
        'perf_disable_heartbeat'  => true,
        'perf_lazy_captcha'       => true,
        'perf_reduce_animations'  => true,
        'perf_conditional_core_assets' => true,
        // Media uploads.
        'media_limit_upload_size'  => true,
        'media_max_upload_mb'      => 4,
        'media_force_webp'         => true,
        'media_strip_extra_sizes'  => true,
        'media_big_image_max'      => 1920,
    );
}

/**
 * Get merged settings.
 *
 * @return array
 */
function neonews_get_settings() {
    $saved = get_option( 'neonews_platform_settings', array() );
    return wp_parse_args( $saved, neonews_get_default_settings() );
}

/**
 * Is a specific ad zone enabled?
 *
 * @param string $zone_id Sidebar ID.
 * @return bool
 */
function neonews_is_ad_zone_enabled( $zone_id ) {
    $settings = neonews_get_settings();
    if ( empty( $settings['ads_master'] ) ) {
        return false;
    }
    if ( ! isset( $settings['ad_zones'][ $zone_id ] ) ) {
        return true;
    }
    return (bool) $settings['ad_zones'][ $zone_id ];
}

/**
 * Register admin menu.
 */
function neonews_register_admin_settings_page() {
    add_menu_page(
        __( 'NewsPulse Settings', 'neonews' ),
        __( 'NewsPulse', 'neonews' ),
        'manage_options',
        'neonews-settings',
        'neonews_render_settings_page',
        'dashicons-admin-site-alt3',
        59
    );

    add_submenu_page(
        'neonews-settings',
        __( 'Platform Settings', 'neonews' ),
        __( 'Platform', 'neonews' ),
        'manage_options',
        'neonews-settings',
        'neonews_render_settings_page'
    );

    add_submenu_page(
        'neonews-settings',
        __( 'Guest Activity', 'neonews' ),
        __( 'Guest Activity', 'neonews' ),
        'manage_options',
        'neonews-guest-activity',
        'neonews_render_guest_activity_page'
    );
}
add_action( 'admin_menu', 'neonews_register_admin_settings_page', 9 );

/**
 * Render Guest Activity admin page.
 */
function neonews_render_guest_activity_page() {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }

    // Handle clear action.
    if (
        isset( $_POST['neonews_clear_guest_activity'] )
        && check_admin_referer( 'neonews_clear_guest_activity' )
    ) {
        delete_option( 'neonews_guest_activity' );
        echo '<div class="notice notice-success"><p>' . esc_html__( 'Guest activity log cleared.', 'neonews' ) . '</p></div>';
    }

    $log = get_option( 'neonews_guest_activity', array() );
    if ( ! is_array( $log ) ) {
        $log = array();
    }

    $like_count = 0;
    $view_count = 0;
    foreach ( $log as $entry ) {
        if ( 'like' === ( $entry['type'] ?? '' ) ) {
            ++$like_count;
        } elseif ( 'view' === ( $entry['type'] ?? '' ) ) {
            ++$view_count;
        }
    }

    if ( function_exists( 'neonews_admin_shell_begin' ) ) {
        neonews_admin_shell_begin(
            array(
                'id'       => 'nn-guest-activity',
                'icon'     => '👁',
                'title'    => __( 'Guest Activity', 'neonews' ),
                'subtitle' => __( 'When visitors tap Like without signing in, interest is logged here — IPs are stored as short hashes only.', 'neonews' ),
                'stats'    => array(
                    array(
                        'icon'  => '📋',
                        'value' => number_format_i18n( count( $log ) ),
                        'label' => __( 'Log entries', 'neonews' ),
                    ),
                    array(
                        'icon'  => '❤️',
                        'value' => number_format_i18n( $like_count ),
                        'label' => __( 'Like signals', 'neonews' ),
                    ),
                    array(
                        'icon'  => '👁',
                        'value' => number_format_i18n( $view_count ),
                        'label' => __( 'Guest views', 'neonews' ),
                    ),
                ),
                'actions'  => function_exists( 'neonews_admin_shell_default_actions' ) ? neonews_admin_shell_default_actions() : array(),
            )
        );
        neonews_admin_shell_panel_open();
    } else {
        echo '<div class="wrap">';
        echo '<h1>' . esc_html__( 'Guest Activity', 'neonews' ) . '</h1>';
    }
    ?>

        <?php
        // Debug info — helps confirm tracking is wired up.
        $engagement_on = neonews_is_feature_enabled( 'show_engagement_bar' );
        $likes_on      = neonews_is_feature_enabled( 'show_post_likes' );
        ?>
        <div style="background:#f9f9f9;border:1px solid #e0e0e0;border-radius:6px;padding:12px 16px;margin-bottom:16px;font-size:13px;">
            <strong><?php esc_html_e( 'Tracking status', 'neonews' ); ?></strong><br>
            <?php echo $engagement_on ? '✅' : '⚠️'; ?> <?php esc_html_e( 'Engagement bar', 'neonews' ); ?>: <strong><?php echo $engagement_on ? esc_html__( 'On', 'neonews' ) : esc_html__( 'Off', 'neonews' ); ?></strong> &nbsp;|&nbsp;
            <?php echo $likes_on ? '✅' : '⚠️'; ?> <?php esc_html_e( 'Post likes', 'neonews' ); ?>: <strong><?php echo $likes_on ? esc_html__( 'On', 'neonews' ) : esc_html__( 'Off', 'neonews' ); ?></strong> &nbsp;|&nbsp;
            👁 <?php esc_html_e( 'Guest view AJAX', 'neonews' ); ?>: <strong><?php echo function_exists( 'neonews_ajax_guest_view' ) ? esc_html__( 'Registered', 'neonews' ) : esc_html__( 'Missing', 'neonews' ); ?></strong> &nbsp;|&nbsp;
            ❤️ <?php esc_html_e( 'Guest like AJAX', 'neonews' ); ?>: <strong><?php echo function_exists( 'neonews_ajax_guest_like' ) ? esc_html__( 'Registered', 'neonews' ) : esc_html__( 'Missing', 'neonews' ); ?></strong><br>
            <span style="color:#888;font-size:11px;margin-top:4px;display:block;"><?php esc_html_e( 'Views track automatically on guest post visits. Likes track when a guest taps the like button. Open a post in a private/incognito window to test.', 'neonews' ); ?></span>
        </div>

        <?php if ( empty( $log ) ) : ?>
            <p><?php esc_html_e( 'No guest activity recorded yet.', 'neonews' ); ?></p>
        <?php else : ?>
            <form method="post" style="margin-bottom:16px;">
                <?php wp_nonce_field( 'neonews_clear_guest_activity' ); ?>
                <input type="hidden" name="neonews_clear_guest_activity" value="1" />
                <button type="submit" class="button button-secondary" onclick="return confirm('<?php echo esc_js( __( 'Clear all guest activity? This cannot be undone.', 'neonews' ) ); ?>')"><?php esc_html_e( 'Clear log', 'neonews' ); ?></button>
                <span class="description" style="margin-left:10px;"><?php echo esc_html( sprintf( __( '%d entries', 'neonews' ), count( $log ) ) ); ?></span>
            </form>

            <table class="widefat striped" style="max-width:860px;">
                <thead>
                    <tr>
                        <th><?php esc_html_e( 'Type', 'neonews' ); ?></th>
                        <th><?php esc_html_e( 'Post', 'neonews' ); ?></th>
                        <th><?php esc_html_e( 'IP (hashed)', 'neonews' ); ?></th>
                        <th><?php esc_html_e( 'Time', 'neonews' ); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ( $log as $entry ) :
                        $post_id = isset( $entry['post_id'] ) ? (int) $entry['post_id'] : 0;
                        $title   = ! empty( $entry['title'] ) ? $entry['title'] : ( $post_id ? get_the_title( $post_id ) : '—' );
                        $post_link = $post_id ? get_edit_post_link( $post_id ) : '';
                        $time    = isset( $entry['time'] ) ? (int) $entry['time'] : 0;
                        $icon    = 'like' === ( $entry['type'] ?? '' ) ? '❤️' : '👁';
                    ?>
                    <tr>
                        <td><?php echo esc_html( $icon . ' ' . ucfirst( $entry['type'] ?? '' ) ); ?></td>
                        <td><?php if ( $post_link ) : ?><a href="<?php echo esc_url( $post_link ); ?>"><?php echo esc_html( $title ); ?></a><?php else : echo esc_html( $title ); endif; ?></td>
                        <td><code><?php echo esc_html( $entry['ip'] ?? '—' ); ?></code></td>
                        <td><?php echo $time ? esc_html( date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $time ) ) : '—'; ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    <?php
    if ( function_exists( 'neonews_admin_shell_panel_close' ) ) {
        neonews_admin_shell_panel_close();
        neonews_admin_shell_end();
    } else {
        echo '</div>';
    }
}

/**
 * Register settings.
 */
function neonews_register_settings() {
    register_setting( 'neonews_settings_group', 'neonews_platform_settings', 'neonews_sanitize_settings' );
}
add_action( 'admin_init', 'neonews_register_settings' );

/**
 * Sanitize settings.
 *
 * @param array $input Raw input.
 * @return array
 */
function neonews_sanitize_settings( $input ) {
    if ( ! is_array( $input ) ) {
        $input = array();
    }

    $defaults = neonews_get_default_settings();
    $previous = wp_parse_args( get_option( 'neonews_platform_settings', array() ), $defaults );
    $active   = sanitize_key( $input['_active_tab'] ?? 'platform' );
    unset( $input['_active_tab'] );
    $output   = $previous;

    if ( 'platform' === $active ) {
        $output['ads_master']           = ! empty( $input['ads_master'] );
        $output['show_header_datetime'] = ! empty( $input['show_header_datetime'] );
        $output['home_banner_enabled']  = ! empty( $input['home_banner_enabled'] );
        $output['home_banner_type']     = in_array( $input['home_banner_type'] ?? '', array( 'image', 'video' ), true ) ? $input['home_banner_type'] : 'image';
        $output['home_banner_image']    = absint( $input['home_banner_image'] ?? 0 );
        $output['home_banner_video']    = esc_url_raw( $input['home_banner_video'] ?? '' );
        $output['home_banner_link']     = esc_url_raw( $input['home_banner_link'] ?? '' );
        $output['home_banner_style']    = neonews_sanitize_home_layout( 'banner', $input['home_banner_style'] ?? '', 'classic' );

        $output['ad_zones'] = array();
        foreach ( array_keys( $defaults['ad_zones'] ) as $zone ) {
            $output['ad_zones'][ $zone ] = ! empty( $input['ad_zones'][ $zone ] );
        }

        $output['mobile_ad_collapsible']    = ! empty( $input['mobile_ad_collapsible'] );
        $output['mobile_ad_collapsed_text'] = sanitize_text_field( $input['mobile_ad_collapsed_text'] ?? '' );
        $output['adsense_enabled']           = ! empty( $input['adsense_enabled'] );
        $output['adsense_auto_ads']          = ! empty( $input['adsense_auto_ads'] );
        $output['adsense_publisher_id']      = sanitize_text_field( $input['adsense_publisher_id'] ?? '' );
        $output['adsense_default_slot_id']   = preg_replace( '/\D/', '', (string) ( $input['adsense_default_slot_id'] ?? '' ) );
        $output['adsense_slots']             = array();
        foreach ( array_keys( $defaults['ad_zones'] ) as $zone ) {
            $slot = isset( $input['adsense_slots'][ $zone ] ) ? (string) $input['adsense_slots'][ $zone ] : '';
            $slot = preg_replace( '/\D/', '', $slot );
            if ( $slot ) {
                $output['adsense_slots'][ $zone ] = $slot;
            }
        }

        $output['cookie_banner_enabled']  = ! empty( $input['cookie_banner_enabled'] );
        $output['cookie_gate_ads']        = ! empty( $input['cookie_gate_ads'] );
        $output['cookie_gate_statistics'] = ! empty( $input['cookie_gate_statistics'] );
        $output['analytics_enabled']      = ! empty( $input['analytics_enabled'] );
        $output['google_analytics_id']    = sanitize_text_field( $input['google_analytics_id'] ?? '' );
        $output['cookie_custom_script']   = isset( $input['cookie_custom_script'] ) ? wp_unslash( $input['cookie_custom_script'] ) : '';
        $output['weather_enabled']        = ! empty( $input['weather_enabled'] );
        $output['weather_city']           = sanitize_text_field( $input['weather_city'] ?? 'New York' );
        $output['weather_lat']            = sanitize_text_field( $input['weather_lat'] ?? '' );
        $output['weather_lon']            = sanitize_text_field( $input['weather_lon'] ?? '' );
        $output['weather_visitor_location'] = ! empty( $input['weather_visitor_location'] );
        $output['weather_timezone_guess']   = ! empty( $input['weather_timezone_guess'] );

        $output['auth_allow_registration'] = ! empty( $input['auth_allow_registration'] );
        $output['reg_custom_fields']       = isset( $input['reg_custom_fields'] ) ? sanitize_textarea_field( wp_unslash( $input['reg_custom_fields'] ) ) : ( $previous['reg_custom_fields'] ?? '' );
        $output['reg_fields'] = array();
        foreach ( neonews_get_builtin_registration_field_defs() as $field_key => $field_def ) {
            $is_email_or_pass = in_array( $field_key, array( 'email', 'password' ), true );
            if ( $is_email_or_pass ) {
                // Email & password: always enabled & required.
                $output['reg_fields'][ $field_key ] = array( 'enabled' => true, 'required' => true );
            } elseif ( 'username' === $field_key ) {
                // Username "enabled" checkbox controls whether users see the field.
                // auth_auto_username is the inverse: hidden field mirrors it via JS.
                $username_enabled = ! empty( $input['reg_fields'][ $field_key ]['enabled'] );
                $output['reg_fields'][ $field_key ] = array( 'enabled' => $username_enabled, 'required' => true );
                // Keep auth_auto_username in sync: shown username = auto OFF; hidden = auto ON.
                $output['auth_auto_username'] = ! $username_enabled;
            } else {
                $output['reg_fields'][ $field_key ] = array(
                    'enabled'  => ! empty( $input['reg_fields'][ $field_key ]['enabled'] ),
                    'required' => ! empty( $input['reg_fields'][ $field_key ]['required'] ),
                );
            }
        }
        // Fallback: if auth_auto_username wasn't set by username row (field missing from input), read directly.
        if ( ! isset( $output['auth_auto_username'] ) ) {
            $output['auth_auto_username'] = ! empty( $input['auth_auto_username'] );
        }
        update_option( 'users_can_register', $output['auth_allow_registration'] ? 1 : 0 );

        $output['captcha_enabled']       = ! empty( $input['captcha_enabled'] );
        $output['captcha_on_login']      = ! empty( $input['captcha_on_login'] );
        $output['captcha_on_register']   = ! empty( $input['captcha_on_register'] );
        $output['captcha_site_key']      = sanitize_text_field( $input['captcha_site_key'] ?? '' );
        if ( ! empty( $input['captcha_secret_key'] ) ) {
            $output['captcha_secret_key'] = sanitize_text_field( $input['captcha_secret_key'] );
        } else {
            $output['captcha_secret_key'] = $previous['captcha_secret_key'] ?? '';
        }
        $providers                       = array( 'turnstile', 'recaptcha_v2', 'recaptcha_v3', 'hcaptcha' );
        $output['captcha_provider']      = in_array( $input['captcha_provider'] ?? '', $providers, true ) ? $input['captcha_provider'] : 'turnstile';
        $output['captcha_v3_threshold']  = max( 0.1, min( 1.0, (float) ( $input['captcha_v3_threshold'] ?? $previous['captcha_v3_threshold'] ) ) );

        $output['perf_lightweight_mode']        = ! empty( $input['perf_lightweight_mode'] );
        $output['perf_system_fonts']            = ! empty( $input['perf_system_fonts'] );
        $output['perf_disable_emojis']          = ! empty( $input['perf_disable_emojis'] );
        $output['perf_disable_embeds']          = ! empty( $input['perf_disable_embeds'] );
        $output['perf_disable_dashicons']       = ! empty( $input['perf_disable_dashicons'] );
        $output['perf_disable_block_css']       = ! empty( $input['perf_disable_block_css'] );
        $output['perf_disable_heartbeat']       = ! empty( $input['perf_disable_heartbeat'] );
        $output['perf_lazy_captcha']            = ! empty( $input['perf_lazy_captcha'] );
        $output['perf_reduce_animations']       = ! empty( $input['perf_reduce_animations'] );
        $output['perf_conditional_core_assets'] = ! empty( $input['perf_conditional_core_assets'] );

        $output['media_limit_upload_size'] = ! empty( $input['media_limit_upload_size'] );
        $output['media_max_upload_mb']     = max( 1, min( 32, absint( $input['media_max_upload_mb'] ?? $previous['media_max_upload_mb'] ?? 4 ) ) );
        $output['media_force_webp']        = ! empty( $input['media_force_webp'] );
        $output['media_strip_extra_sizes'] = ! empty( $input['media_strip_extra_sizes'] );
        $output['media_big_image_max']     = max( 1200, min( 2560, absint( $input['media_big_image_max'] ?? $previous['media_big_image_max'] ?? 1920 ) ) );
    }

    if ( 'homepage' === $active ) {
        $output['show_home_hero']       = ! empty( $input['show_home_hero'] );
        $output['show_home_carousel']  = ! empty( $input['show_home_carousel'] );
        $output['show_home_categories'] = ! empty( $input['show_home_categories'] );
        $output['show_home_videos']    = ! empty( $input['show_home_videos'] );
        // Custom sections.
        $custom_sections = array();
        if ( ! empty( $input['home_custom_sections'] ) ) {
            $raw_custom = json_decode( wp_unslash( $input['home_custom_sections'] ), true );
            if ( is_array( $raw_custom ) ) {
                foreach ( $raw_custom as $cs ) {
                    if ( empty( $cs['id'] ) || empty( $cs['type'] ) ) {
                        continue;
                    }
                    $raw_type = (string) $cs['type'];
                    if ( 'tag' === $raw_type ) {
                        $raw_type = 'posts';
                    }
                    $allowed_types = array( 'template', 'posts', 'page', 'html', 'tag' );
                    $type          = in_array( $raw_type, $allowed_types, true ) ? $raw_type : 'template';
                    if ( 'tag' === $type ) {
                        $type = 'posts';
                    }

                    $entry = array(
                        'id'          => preg_replace( '/[^a-z0-9_]/', '', (string) $cs['id'] ),
                        'type'        => $type,
                        'title'       => sanitize_text_field( $cs['title'] ?? '' ),
                        'count'       => max( 1, min( 20, absint( $cs['count'] ?? 4 ) ) ),
                        'slug'        => sanitize_title( $cs['slug'] ?? '' ),
                        'source'      => in_array( $cs['source'] ?? '', array( 'tag', 'category' ), true ) ? $cs['source'] : 'category',
                        'page_id'     => absint( $cs['page_id'] ?? 0 ),
                        'html'        => wp_kses_post( $cs['html'] ?? '' ),
                        'show_title'  => ! empty( $cs['show_title'] ),
                        'see_all_url' => esc_url_raw( $cs['see_all_url'] ?? '' ),
                        'layout'      => ! empty( $cs['layout'] ) ? neonews_sanitize_home_layout( 'posts', $cs['layout'], '' ) : '',
                        'template'    => sanitize_key( $cs['template'] ?? '' ),
                        'config'      => array(),
                    );

                    if ( 'template' === $type ) {
                        $tid = $entry['template'];
                        if ( ! $tid || ! isset( neonews_home_custom_templates()[ $tid ] ) ) {
                            $tid                 = (string) array_key_first( neonews_home_custom_templates() );
                            $entry['template']   = $tid;
                        }
                        $entry['config'] = neonews_sanitize_custom_template_config( $entry['template'], is_array( $cs['config'] ?? null ) ? $cs['config'] : array() );
                    }

                    if ( $entry['id'] ) {
                        $custom_sections[] = $entry;
                    }
                }
            }
        }
        $output['home_custom_sections'] = $custom_sections;

        $allowed_sections = array( 'hero_text', 'carousel', 'ad_hero', 'categories', 'videos', 'tipline', 'latest', 'ad_footer' );
        foreach ( $custom_sections as $cs ) {
            $allowed_sections[] = 'custom_' . $cs['id'];
        }
        if ( ! empty( $input['home_section_order'] ) ) {
            $raw_order = array_filter( array_map( 'sanitize_key', explode( ',', $input['home_section_order'] ) ) );
            $clean     = array_values( array_intersect( array_unique( $raw_order ), $allowed_sections ) );
            $missing   = array_diff( $allowed_sections, $clean );
            $output['home_section_order'] = implode( ',', array_merge( $clean, $missing ) );
        }
        $output['show_home_tipline']   = ! empty( $input['show_home_tipline'] );
        foreach ( array( 'tipline_badge', 'tipline_title', 'tipline_text', 'tipline_form_title', 'tipline_form_desc', 'tipline_cta_open', 'tipline_cta_locked', 'tipline_locked_text' ) as $tip_key ) {
            $output[ $tip_key ] = sanitize_text_field( wp_unslash( $input[ $tip_key ] ?? $previous[ $tip_key ] ) );
        }
        $output['tipline_points'] = sanitize_textarea_field( wp_unslash( $input['tipline_points'] ?? $previous['tipline_points'] ) );
        $output['show_home_latest']    = ! empty( $input['show_home_latest'] );
        // Intentionally use array_key_exists so that an explicitly unchecked box saves false,
        // but a completely missing key (e.g. the field wasn't in this form submission) keeps previous.
        $output['show_home_newsletter'] = array_key_exists( 'show_home_newsletter', $input )
            ? ! empty( $input['show_home_newsletter'] )
            : ( $previous['show_home_newsletter'] ?? true );
        $output['home_hero_title']        = sanitize_text_field( wp_unslash( $input['home_hero_title'] ?? $previous['home_hero_title'] ) );
        $output['home_hero_title_accent'] = sanitize_text_field( wp_unslash( $input['home_hero_title_accent'] ?? $previous['home_hero_title_accent'] ) );
        $output['home_hero_subtitle']     = sanitize_text_field( wp_unslash( $input['home_hero_subtitle'] ?? $previous['home_hero_subtitle'] ) );
        $output['home_category_slugs']    = sanitize_text_field( wp_unslash( $input['home_category_slugs'] ?? $previous['home_category_slugs'] ) );

        $home_cat_blocks = array();
        if ( isset( $input['home_cat_blocks'] ) ) {
            $raw_blocks = json_decode( wp_unslash( $input['home_cat_blocks'] ), true );
            if ( is_array( $raw_blocks ) ) {
                foreach ( $raw_blocks as $blk ) {
                    if ( empty( $blk['slug'] ) ) {
                        continue;
                    }
                    $layout = ! empty( $blk['layout'] ) ? neonews_sanitize_home_layout( 'posts', $blk['layout'], '' ) : '';
                    $home_cat_blocks[] = array(
                        'slug'        => sanitize_title( $blk['slug'] ),
                        'label'       => sanitize_text_field( $blk['label'] ?? '' ),
                        'color'       => sanitize_hex_color( $blk['color'] ?? '' ) ?: '',
                        'count'       => max( 1, min( 20, absint( $blk['count'] ?? 3 ) ) ),
                        'see_all_url' => esc_url_raw( $blk['see_all_url'] ?? '' ),
                        'enabled'     => ! empty( $blk['enabled'] ),
                        'layout'      => $layout,
                    );
                }
            }
        }
        $output['home_cat_blocks'] = $home_cat_blocks;
        $output['home_video_category']    = sanitize_title( wp_unslash( $input['home_video_category'] ?? $previous['home_video_category'] ) );
        $output['home_video_title']       = sanitize_text_field( wp_unslash( $input['home_video_title'] ?? $previous['home_video_title'] ) );
        $output['home_video_subtitle']    = sanitize_text_field( wp_unslash( $input['home_video_subtitle'] ?? $previous['home_video_subtitle'] ) );
        $output['home_carousel_count']    = max( 1, min( 12, absint( $input['home_carousel_count'] ?? $previous['home_carousel_count'] ) ) );
        $output['home_category_posts']    = max( 1, min( 10, absint( $input['home_category_posts'] ?? $previous['home_category_posts'] ) ) );
        $output['home_mid_ad_after_cat']  = max( 0, min( 10, absint( $input['home_mid_ad_after_cat'] ?? $previous['home_mid_ad_after_cat'] ) ) );
        $output['home_video_count']       = max( 1, min( 12, absint( $input['home_video_count'] ?? $previous['home_video_count'] ) ) );
        $output['home_latest_count']      = max( 1, min( 24, absint( $input['home_latest_count'] ?? $previous['home_latest_count'] ) ) );
        $output['home_carousel_style']    = neonews_sanitize_home_layout( 'carousel', $input['home_carousel_style'] ?? '', 'overlay' );
        $output['home_category_layout']   = neonews_sanitize_home_layout( 'posts', $input['home_category_layout'] ?? '', 'featured-list' );
        $output['home_latest_layout']     = neonews_sanitize_home_layout( 'latest', $input['home_latest_layout'] ?? '', 'cards' );
        $output['home_video_layout']      = neonews_sanitize_home_layout( 'video', $input['home_video_layout'] ?? '', 'grid' );
        $output['home_hover_effect']      = neonews_sanitize_home_hover( $input['home_hover_effect'] ?? '' );
    }

    if ( 'header' === $active ) {
        $output['show_breaking_news']   = ! empty( $input['show_breaking_news'] );
        $output['show_header_search']   = ! empty( $input['show_header_search'] );
        $output['show_header_auth']     = ! empty( $input['show_header_auth'] );
        $output['show_theme_toggle']    = ! empty( $input['show_theme_toggle'] );
        $output['breaking_label_live']  = sanitize_text_field( wp_unslash( $input['breaking_label_live'] ?? $previous['breaking_label_live'] ) );
        $output['breaking_label_tag']   = sanitize_text_field( wp_unslash( $input['breaking_label_tag'] ?? $previous['breaking_label_tag'] ) );
        $output['logo_mark']            = sanitize_text_field( wp_unslash( $input['logo_mark'] ?? $previous['logo_mark'] ) );
        $output['logo_height']          = max( 30, min( 150, intval( $input['logo_height'] ?? $previous['logo_height'] ) ) );
        $output['logo_name_text']       = sanitize_text_field( wp_unslash( $input['logo_name_text'] ?? $previous['logo_name_text'] ) );
        $output['logo_name_size']       = max( 10, min( 80, intval( $input['logo_name_size'] ?? $previous['logo_name_size'] ) ) );
        $output['logo_name_font']       = sanitize_text_field( wp_unslash( $input['logo_name_font'] ?? $previous['logo_name_font'] ) );
        $output['logo_name_align']      = sanitize_text_field( wp_unslash( $input['logo_name_align'] ?? $previous['logo_name_align'] ) );
        $output['logo_name_bold']       = ! empty( $input['logo_name_bold'] ) ? 1 : 0;
        $output['logo_name_underline']  = ! empty( $input['logo_name_underline'] ) ? 1 : 0;
        $output['logo_name_color']      = sanitize_hex_color( $input['logo_name_color'] ?? $previous['logo_name_color'] ) ?: '';
        $output['logo_name_color_dark'] = sanitize_hex_color( $input['logo_name_color_dark'] ?? $previous['logo_name_color_dark'] ) ?: '';
        $output['logo_tagline_text']    = sanitize_text_field( wp_unslash( $input['logo_tagline_text'] ?? $previous['logo_tagline_text'] ) );
        $output['logo_tagline_size']    = max( 8, min( 40, intval( $input['logo_tagline_size'] ?? $previous['logo_tagline_size'] ) ) );
        $output['logo_tagline_font']    = sanitize_text_field( wp_unslash( $input['logo_tagline_font'] ?? $previous['logo_tagline_font'] ) );
        $output['logo_tagline_align']   = sanitize_text_field( wp_unslash( $input['logo_tagline_align'] ?? $previous['logo_tagline_align'] ) );
        $output['logo_tagline_bold']    = ! empty( $input['logo_tagline_bold'] ) ? 1 : 0;
        $output['logo_tagline_underline']= ! empty( $input['logo_tagline_underline'] ) ? 1 : 0;
        $output['logo_tagline_color']      = sanitize_hex_color( $input['logo_tagline_color'] ?? $previous['logo_tagline_color'] ) ?: '';
        $output['logo_tagline_color_dark'] = sanitize_hex_color( $input['logo_tagline_color_dark'] ?? $previous['logo_tagline_color_dark'] ) ?: '';
        $output['search_placeholder_desktop'] = sanitize_text_field( wp_unslash( $input['search_placeholder_desktop'] ?? $previous['search_placeholder_desktop'] ) );
        $output['search_placeholder_mobile']  = sanitize_text_field( wp_unslash( $input['search_placeholder_mobile'] ?? $previous['search_placeholder_mobile'] ) );
        $output['fallback_nav_categories']    = sanitize_text_field( wp_unslash( $input['fallback_nav_categories'] ?? $previous['fallback_nav_categories'] ) );
        $output['fallback_nav_pages']         = sanitize_text_field( wp_unslash( $input['fallback_nav_pages'] ?? $previous['fallback_nav_pages'] ) );
        $output['breaking_count']       = max( 1, min( 10, absint( $input['breaking_count'] ?? $previous['breaking_count'] ) ) );
    }

    if ( 'footer' === $active ) {
        $output['show_footer_social']     = ! empty( $input['show_footer_social'] );
        $output['show_header_social']     = ! empty( $input['show_header_social'] );
        $output['show_contact_social']    = ! empty( $input['show_contact_social'] );
        $output['show_footer_newsletter'] = ! empty( $input['show_footer_newsletter'] );
        $output['show_footer_sections']   = ! empty( $input['show_footer_sections'] );
        $output['show_footer_company_pages'] = ! empty( $input['show_footer_company_pages'] );
        $output['show_footer_legal']      = ! empty( $input['show_footer_legal'] );
        $output['footer_tagline']         = sanitize_text_field( wp_unslash( $input['footer_tagline'] ?? $previous['footer_tagline'] ) );
        $output['footer_copyright']       = isset( $input['footer_copyright'] ) ? wp_kses_post( wp_unslash( $input['footer_copyright'] ) ) : $previous['footer_copyright'];
        $output['footer_section_categories'] = sanitize_text_field( wp_unslash( $input['footer_section_categories'] ?? $previous['footer_section_categories'] ) );
        $output['footer_company_pages']   = sanitize_text_field( wp_unslash( $input['footer_company_pages'] ?? $previous['footer_company_pages'] ) );
        $output['footer_newsletter_title'] = sanitize_text_field( wp_unslash( $input['footer_newsletter_title'] ?? $previous['footer_newsletter_title'] ) );
        $output['footer_newsletter_text'] = sanitize_text_field( wp_unslash( $input['footer_newsletter_text'] ?? $previous['footer_newsletter_text'] ) );
        $output['social_x']         = esc_url_raw( $input['social_x'] ?? '' );
        $output['social_facebook']  = esc_url_raw( $input['social_facebook'] ?? '' );
        $output['social_linkedin']  = esc_url_raw( $input['social_linkedin'] ?? '' );
        $output['social_instagram'] = esc_url_raw( $input['social_instagram'] ?? '' );
        $output['newsletter_form_action'] = esc_url_raw( $input['newsletter_form_action'] ?? '' );
    }

    if ( 'whatsapp' === $active ) {
        $output['whatsapp_number']         = preg_replace( '/[^0-9]/', '', (string) ( $input['whatsapp_number'] ?? '' ) );
        $output['whatsapp_hours']          = sanitize_text_field( wp_unslash( $input['whatsapp_hours'] ?? '' ) );
        $output['show_post_whatsapp']      = ! empty( $input['show_post_whatsapp'] );
        $output['whatsapp_float_enabled']  = ! empty( $input['whatsapp_float_enabled'] );
        $output['whatsapp_float_mobile']   = ! empty( $input['whatsapp_float_mobile'] );
        $output['whatsapp_float_position'] = in_array( $input['whatsapp_float_position'] ?? '', array( 'left', 'right' ), true ) ? $input['whatsapp_float_position'] : 'right';
        $output['whatsapp_float_label']    = sanitize_text_field( wp_unslash( $input['whatsapp_float_label'] ?? $previous['whatsapp_float_label'] ) );

        foreach ( array( 'contact', 'advertise', 'careers' ) as $wa_page ) {
            $output[ 'show_' . $wa_page . '_whatsapp' ]   = ! empty( $input[ 'show_' . $wa_page . '_whatsapp' ] );
            $output[ 'whatsapp_' . $wa_page . '_number' ] = preg_replace( '/[^0-9]/', '', (string) ( $input[ 'whatsapp_' . $wa_page . '_number' ] ?? '' ) );
            foreach ( array( 'message', 'title', 'desc', 'button' ) as $wa_field ) {
                $wa_key            = 'whatsapp_' . $wa_page . '_' . $wa_field;
                $output[ $wa_key ] = sanitize_text_field( wp_unslash( $input[ $wa_key ] ?? $previous[ $wa_key ] ) );
            }
        }
    }

    if ( 'sidebar' === $active ) {
        $output['sidebar_weather']     = ! empty( $input['sidebar_weather'] );
        $output['sidebar_fresh_reads'] = ! empty( $input['sidebar_fresh_reads'] );
        $output['sidebar_topics']      = ! empty( $input['sidebar_topics'] );
        $output['sidebar_fresh_reads_title'] = sanitize_text_field( wp_unslash( $input['sidebar_fresh_reads_title'] ?? $previous['sidebar_fresh_reads_title'] ) );
        $output['sidebar_fresh_reads_count'] = max( 1, min( 10, absint( $input['sidebar_fresh_reads_count'] ?? $previous['sidebar_fresh_reads_count'] ) ) );
        $output['sidebar_topics_count']      = max( 1, min( 20, absint( $input['sidebar_topics_count'] ?? $previous['sidebar_topics_count'] ) ) );
    }

    if ( 'features' === $active ) {
        $output['show_engagement_bar'] = ! empty( $input['show_engagement_bar'] );
        $output['show_post_likes']       = ! empty( $input['show_post_likes'] );
        $output['show_post_favorites']   = ! empty( $input['show_post_favorites'] );
        $output['show_post_shares']   = ! empty( $input['show_post_shares'] );
        $output['show_post_views']    = ! empty( $input['show_post_views'] );
        $output['excerpt_length']     = max( 5, min( 80, absint( $input['excerpt_length'] ?? $previous['excerpt_length'] ) ) );
        $output['reading_wpm']        = max( 100, min( 400, absint( $input['reading_wpm'] ?? $previous['reading_wpm'] ) ) );
        $output['category_colors']    = isset( $input['category_colors'] ) ? sanitize_textarea_field( wp_unslash( $input['category_colors'] ) ) : $previous['category_colors'];
        $back_color                   = sanitize_hex_color( $input['article_back_color'] ?? '' );
        $output['article_back_color'] = $back_color ? $back_color : $defaults['article_back_color'];
        $output['article_back_opacity'] = max( 5, min( 100, absint( $input['article_back_opacity'] ?? $previous['article_back_opacity'] ) ) );
        $output['show_article_nav']     = ! empty( $input['show_article_nav'] );
    }

    return wp_parse_args( $output, $defaults );
}

/**
 * Render settings page.
 */
function neonews_render_settings_page() {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }

    if ( isset( $_POST['neonews_create_legal_pages'] ) && check_admin_referer( 'neonews_create_legal' ) ) {
        $created = neonews_ensure_legal_pages();
        echo '<div class="notice notice-success"><p>' . esc_html( sprintf( __( 'Updated %d legal pages.', 'neonews' ), $created ) ) . '</p></div>';
    }

    if ( isset( $_POST['neonews_create_about_page'] ) && check_admin_referer( 'neonews_create_about' ) ) {
        $ok = neonews_ensure_about_page();
        if ( $ok ) {
            echo '<div class="notice notice-success"><p>' . esc_html__( 'About Us page created or updated.', 'neonews' ) . '</p></div>';
        } else {
            echo '<div class="notice notice-error"><p>' . esc_html__( 'Could not create the About Us page. Check your permissions and try again.', 'neonews' ) . '</p></div>';
        }
    }

    $settings = neonews_get_settings();
    $tab      = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'platform';
    $tabs     = neonews_settings_tabs_meta();
    if ( ! isset( $tabs[ $tab ] ) ) {
        $tab = 'platform';
    }

    $zones = array(
        'ad-header'       => __( 'Header banner (728×90)', 'neonews' ),
        'ad-home-hero'    => __( 'Home — below hero carousel', 'neonews' ),
        'ad-home-mid'     => __( 'Home — between categories', 'neonews' ),
        'ad-home-videos'  => __( 'Home — before videos', 'neonews' ),
        'ad-content'      => __( 'Home — in-content', 'neonews' ),
        'ad-home-sidebar'        => __( 'Home — sidebar top (300×600)', 'neonews' ),
        'ad-home-sidebar-mid'    => __( 'Home — sidebar middle (300×250)', 'neonews' ),
        'ad-home-sidebar-bottom' => __( 'Home — sidebar bottom (300×250)', 'neonews' ),
        'ad-home-footer'         => __( 'Home — footer area', 'neonews' ),
        'ad-mobile'       => __( 'Mobile sticky bottom', 'neonews' ),
        'ad-single'       => __( 'Single post — after article', 'neonews' ),
        'ad-archive'      => __( 'Archive — below title', 'neonews' ),
        'ad-sidebar'      => __( 'Sidebar — all pages with sidebar', 'neonews' ),
    );
    ?>
    <div class="wrap nn-settings-dash-wrap" id="nn-settings-dashboard">
        <?php neonews_render_settings_dashboard_header( $tab ); ?>
        <?php neonews_render_settings_tab_nav( $tab ); ?>

        <form method="post" action="options.php" class="nn-settings-form">
            <?php settings_fields( 'neonews_settings_group' ); ?>
            <input type="hidden" name="neonews_platform_settings[_active_tab]" value="<?php echo esc_attr( $tab ); ?>" />

            <div class="nn-settings-panel">
            <?php if ( 'platform' === $tab ) : ?>
            <?php neonews_render_performance_panel(); ?>
            <h2><?php esc_html_e( 'Advertisements', 'neonews' ); ?></h2>
            <table class="form-table">
                <tr>
                    <th><?php esc_html_e( 'Enable all ads', 'neonews' ); ?></th>
                    <td>
                        <label><input type="checkbox" name="neonews_platform_settings[ads_master]" value="1" <?php checked( $settings['ads_master'] ); ?> />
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
                            <input type="text" name="neonews_platform_settings[mobile_ad_collapsed_text]" value="<?php echo esc_attr( $settings['mobile_ad_collapsed_text'] ); ?>" class="small-text" placeholder="Ad" /></label>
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
                $ads_txt  = function_exists( 'neonews_get_ads_txt_url' ) ? neonews_get_ads_txt_url() : '';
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
                        <label><input type="checkbox" name="neonews_platform_settings[adsense_enabled]" value="1" <?php checked( $settings['adsense_enabled'] ); ?> />
                        <?php esc_html_e( 'Use Google AdSense for ad zones', 'neonews' ); ?></label>
                    </td>
                </tr>
                <tr>
                    <th><label for="neonews-adsense-publisher"><?php esc_html_e( 'Publisher ID', 'neonews' ); ?></label></th>
                    <td>
                        <input type="text" id="neonews-adsense-publisher" name="neonews_platform_settings[adsense_publisher_id]" value="<?php echo esc_attr( $settings['adsense_publisher_id'] ); ?>" class="regular-text" placeholder="ca-pub-XXXXXXXXXXXXXXXX" />
                        <p class="description"><?php esc_html_e( 'From AdSense → Account → Account information.', 'neonews' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th><label for="neonews-adsense-default-slot"><?php esc_html_e( 'Default slot ID', 'neonews' ); ?></label></th>
                    <td>
                        <input type="text" id="neonews-adsense-default-slot" name="neonews_platform_settings[adsense_default_slot_id]" value="<?php echo esc_attr( $settings['adsense_default_slot_id'] ?? '' ); ?>" class="regular-text" placeholder="1234567890" />
                        <p class="description"><?php esc_html_e( 'One display ad unit can fill every zone — paste a single slot ID here. Zone-specific IDs below override this default.', 'neonews' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th><?php esc_html_e( 'Auto ads', 'neonews' ); ?></th>
                    <td>
                        <label><input type="checkbox" name="neonews_platform_settings[adsense_auto_ads]" value="1" <?php checked( $settings['adsense_auto_ads'] ); ?> />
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
                    <th><label for="neonews-adsense-slot-<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label></th>
                    <td>
                        <input type="text" id="neonews-adsense-slot-<?php echo esc_attr( $id ); ?>" name="neonews_platform_settings[adsense_slots][<?php echo esc_attr( $id ); ?>]" value="<?php echo esc_attr( $adsense_slots[ $id ] ?? '' ); ?>" class="regular-text" placeholder="1234567890" />
                    </td>
                </tr>
                <?php endforeach; ?>
            </table>

            <h2><?php esc_html_e( 'Homepage full-width banner', 'neonews' ); ?></h2>
            <table class="form-table">
                <tr>
                    <th><?php esc_html_e( 'Enable banner', 'neonews' ); ?></th>
                    <td><label><input type="checkbox" name="neonews_platform_settings[home_banner_enabled]" value="1" <?php checked( $settings['home_banner_enabled'] ); ?> /> <?php esc_html_e( 'Show full-width banner on homepage', 'neonews' ); ?></label></td>
                </tr>
                <tr>
                    <th><?php esc_html_e( 'Banner type', 'neonews' ); ?></th>
                    <td>
                        <select name="neonews_platform_settings[home_banner_type]">
                            <option value="image" <?php selected( $settings['home_banner_type'], 'image' ); ?>><?php esc_html_e( 'Image', 'neonews' ); ?></option>
                            <option value="video" <?php selected( $settings['home_banner_type'], 'video' ); ?>><?php esc_html_e( 'YouTube video', 'neonews' ); ?></option>
                        </select>
                    </td>
                </tr>
                <tr>
                    <th><?php esc_html_e( 'Banner style', 'neonews' ); ?></th>
                    <td>
                        <select name="neonews_platform_settings[home_banner_style]">
                            <?php foreach ( neonews_home_layout_choices( 'banner' ) as $key => $label ) : ?>
                                <option value="<?php echo esc_attr( $key ); ?>" <?php selected( $settings['home_banner_style'] ?? 'classic', $key ); ?>><?php echo esc_html( $label ); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <p class="description"><?php esc_html_e( 'Shape and effect of the homepage top banner.', 'neonews' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th><?php esc_html_e( 'Banner image ID', 'neonews' ); ?></th>
                    <td>
                        <input type="number" name="neonews_platform_settings[home_banner_image]" value="<?php echo esc_attr( $settings['home_banner_image'] ); ?>" class="small-text" />
                        <p class="description"><?php esc_html_e( 'Upload in Media Library and paste attachment ID here.', 'neonews' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th><?php esc_html_e( 'YouTube URL', 'neonews' ); ?></th>
                    <td><input type="url" name="neonews_platform_settings[home_banner_video]" value="<?php echo esc_attr( $settings['home_banner_video'] ); ?>" class="large-text" placeholder="https://www.youtube.com/watch?v=..." /></td>
                </tr>
                <tr>
                    <th><?php esc_html_e( 'Banner link (optional)', 'neonews' ); ?></th>
                    <td><input type="url" name="neonews_platform_settings[home_banner_link]" value="<?php echo esc_attr( $settings['home_banner_link'] ); ?>" class="large-text" /></td>
                </tr>
            </table>

            <h2><?php esc_html_e( 'Header bar', 'neonews' ); ?></h2>
            <table class="form-table">
                <tr>
                    <th><?php esc_html_e( 'Date & time bar', 'neonews' ); ?></th>
                    <td><label><input type="checkbox" name="neonews_platform_settings[show_header_datetime]" value="1" <?php checked( $settings['show_header_datetime'] ); ?> /> <?php esc_html_e( 'Show live date and time in header', 'neonews' ); ?></label></td>
                </tr>
            </table>

            <h2><?php esc_html_e( 'Cookie consent banner', 'neonews' ); ?></h2>
            <table class="form-table">
                <tr>
                    <th><?php esc_html_e( 'Enable banner', 'neonews' ); ?></th>
                    <td><label><input type="checkbox" name="neonews_platform_settings[cookie_banner_enabled]" value="1" <?php checked( ! empty( $settings['cookie_banner_enabled'] ) ); ?> /> <?php esc_html_e( 'Show bottom cookie consent bar', 'neonews' ); ?></label></td>
                </tr>
                <tr>
                    <th><?php esc_html_e( 'Gate ad zones', 'neonews' ); ?></th>
                    <td><label><input type="checkbox" name="neonews_platform_settings[cookie_gate_ads]" value="1" <?php checked( ! empty( $settings['cookie_gate_ads'] ) ); ?> /> <?php esc_html_e( 'Hide advertisements until user accepts all cookies', 'neonews' ); ?></label></td>
                </tr>
                <tr>
                    <th><?php esc_html_e( 'Gate statistics', 'neonews' ); ?></th>
                    <td><label><input type="checkbox" name="neonews_platform_settings[cookie_gate_statistics]" value="1" <?php checked( ! empty( $settings['cookie_gate_statistics'] ) ); ?> /> <?php esc_html_e( 'Pause view/share counting until user accepts all cookies', 'neonews' ); ?></label></td>
                </tr>
                <tr>
                    <th><?php esc_html_e( 'Google Analytics', 'neonews' ); ?></th>
                    <td><label><input type="checkbox" name="neonews_platform_settings[analytics_enabled]" value="1" <?php checked( ! empty( $settings['analytics_enabled'] ) ); ?> /> <?php esc_html_e( 'Load Google Analytics only after “Accept all cookies”', 'neonews' ); ?></label></td>
                </tr>
                <tr>
                    <th><?php esc_html_e( 'GA Measurement ID', 'neonews' ); ?></th>
                    <td>
                        <input type="text" name="neonews_platform_settings[google_analytics_id]" value="<?php echo esc_attr( $settings['google_analytics_id'] ?? '' ); ?>" class="regular-text" placeholder="G-XXXXXXXXXX" />
                        <p class="description"><?php esc_html_e( 'Your Google Analytics 4 ID (starts with G-). Leave empty to skip analytics.', 'neonews' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th><?php esc_html_e( 'Custom scripts (optional)', 'neonews' ); ?></th>
                    <td>
                        <textarea name="neonews_platform_settings[cookie_custom_script]" rows="4" class="large-text code"><?php echo esc_textarea( $settings['cookie_custom_script'] ?? '' ); ?></textarea>
                        <p class="description"><?php esc_html_e( 'Extra tracking snippets (e.g. Meta Pixel) injected only after full consent. Admin only.', 'neonews' ); ?></p>
                    </td>
                </tr>
            </table>

            <?php neonews_admin_render_registration_settings( $settings ); ?>

            <h2><?php esc_html_e( 'Login & signup CAPTCHA', 'neonews' ); ?></h2>
            <p class="description"><?php esc_html_e( 'Protect the sign-in modal, AJAX registration, and wp-login.php from bots. Get free keys from Cloudflare Turnstile, Google reCAPTCHA, or hCaptcha.', 'neonews' ); ?></p>
            <table class="form-table">
                <tr>
                    <th><?php esc_html_e( 'Enable CAPTCHA', 'neonews' ); ?></th>
                    <td><label><input type="checkbox" name="neonews_platform_settings[captcha_enabled]" value="1" <?php checked( ! empty( $settings['captcha_enabled'] ) ); ?> /> <?php esc_html_e( 'Require verification on login and/or registration', 'neonews' ); ?></label></td>
                </tr>
                <tr>
                    <th><?php esc_html_e( 'Provider', 'neonews' ); ?></th>
                    <td>
                        <select name="neonews_platform_settings[captcha_provider]">
                            <option value="turnstile" <?php selected( $settings['captcha_provider'], 'turnstile' ); ?>><?php esc_html_e( 'Cloudflare Turnstile (recommended)', 'neonews' ); ?></option>
                            <option value="recaptcha_v2" <?php selected( $settings['captcha_provider'], 'recaptcha_v2' ); ?>><?php esc_html_e( 'Google reCAPTCHA v2 (checkbox)', 'neonews' ); ?></option>
                            <option value="recaptcha_v3" <?php selected( $settings['captcha_provider'], 'recaptcha_v3' ); ?>><?php esc_html_e( 'Google reCAPTCHA v3 (invisible score)', 'neonews' ); ?></option>
                            <option value="hcaptcha" <?php selected( $settings['captcha_provider'], 'hcaptcha' ); ?>><?php esc_html_e( 'hCaptcha', 'neonews' ); ?></option>
                        </select>
                    </td>
                </tr>
                <tr>
                    <th><?php esc_html_e( 'Site key', 'neonews' ); ?></th>
                    <td><input type="text" name="neonews_platform_settings[captcha_site_key]" value="<?php echo esc_attr( $settings['captcha_site_key'] ); ?>" class="large-text" autocomplete="off" /></td>
                </tr>
                <tr>
                    <th><?php esc_html_e( 'Secret key', 'neonews' ); ?></th>
                    <td>
                        <input type="password" name="neonews_platform_settings[captcha_secret_key]" value="<?php echo esc_attr( $settings['captcha_secret_key'] ); ?>" class="large-text" autocomplete="new-password" />
                        <p class="description"><?php esc_html_e( 'Stored encrypted when NeoNews Security encryption is enabled.', 'neonews' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th><?php esc_html_e( 'Protect login', 'neonews' ); ?></th>
                    <td><label><input type="checkbox" name="neonews_platform_settings[captcha_on_login]" value="1" <?php checked( ! empty( $settings['captcha_on_login'] ) ); ?> /> <?php esc_html_e( 'Sign-in modal and wp-login.php', 'neonews' ); ?></label></td>
                </tr>
                <tr>
                    <th><?php esc_html_e( 'Protect registration', 'neonews' ); ?></th>
                    <td><label><input type="checkbox" name="neonews_platform_settings[captcha_on_register]" value="1" <?php checked( ! empty( $settings['captcha_on_register'] ) ); ?> /> <?php esc_html_e( 'Sign-up modal and wp-login.php register', 'neonews' ); ?></label></td>
                </tr>
                <tr>
                    <th><?php esc_html_e( 'reCAPTCHA v3 threshold', 'neonews' ); ?></th>
                    <td>
                        <input type="number" name="neonews_platform_settings[captcha_v3_threshold]" value="<?php echo esc_attr( $settings['captcha_v3_threshold'] ); ?>" min="0.1" max="1" step="0.1" class="small-text" />
                        <p class="description"><?php esc_html_e( 'Minimum score (0.1–1.0). Default 0.5. Only used for reCAPTCHA v3.', 'neonews' ); ?></p>
                    </td>
                </tr>
            </table>

            <h2><?php esc_html_e( 'Media uploads', 'neonews' ); ?></h2>
            <p class="description"><?php esc_html_e( 'Keeps the Media Library lighter on disk: cap file size, save photos as WebP when your server supports it, and skip extra thumbnail sizes WordPress does not need for this theme.', 'neonews' ); ?></p>
            <table class="form-table">
                <tr>
                    <th><?php esc_html_e( 'Enforce max file size', 'neonews' ); ?></th>
                    <td>
                        <label><input type="checkbox" name="neonews_platform_settings[media_limit_upload_size]" value="1" <?php checked( ! empty( $settings['media_limit_upload_size'] ) ); ?> /> <?php esc_html_e( 'Block uploads larger than the limit below (Media Library + theme uploads)', 'neonews' ); ?></label>
                    </td>
                </tr>
                <tr>
                    <th><?php esc_html_e( 'Max upload size (MB)', 'neonews' ); ?></th>
                    <td>
                        <input type="number" name="neonews_platform_settings[media_max_upload_mb]" value="<?php echo esc_attr( (int) ( $settings['media_max_upload_mb'] ?? 4 ) ); ?>" min="1" max="32" step="1" class="small-text" />
                        <p class="description"><?php esc_html_e( 'Also applies to profile photos and story featured images. Server PHP limit may still be lower.', 'neonews' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th><?php esc_html_e( 'Save as WebP', 'neonews' ); ?></th>
                    <td>
                        <label><input type="checkbox" name="neonews_platform_settings[media_force_webp]" value="1" <?php checked( ! empty( $settings['media_force_webp'] ) ); ?> <?php disabled( ! function_exists( 'neonews_media_webp_supported' ) || ! neonews_media_webp_supported() ); ?> /> <?php esc_html_e( 'Convert new JPEG/PNG uploads to WebP (smaller files)', 'neonews' ); ?></label>
                        <?php if ( function_exists( 'neonews_media_webp_supported' ) && ! neonews_media_webp_supported() ) : ?>
                            <p class="description" style="color:#b32d2e;"><?php esc_html_e( 'WebP is not supported by your PHP image library on this environment. Leave unchecked.', 'neonews' ); ?></p>
                        <?php else : ?>
                            <p class="description"><?php esc_html_e( 'Requires WordPress 6.1+. Existing files are not converted.', 'neonews' ); ?></p>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <th><?php esc_html_e( 'Fewer image sizes', 'neonews' ); ?></th>
                    <td>
                        <label><input type="checkbox" name="neonews_platform_settings[media_strip_extra_sizes]" value="1" <?php checked( ! empty( $settings['media_strip_extra_sizes'] ) ); ?> /> <?php esc_html_e( 'Only generate theme sizes (featured, card, thumb) + thumbnail/medium/large', 'neonews' ); ?></label>
                        <p class="description"><?php esc_html_e( 'Skips extra WordPress sizes (e.g. 1536×1536, medium_large) to save disk space.', 'neonews' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th><?php esc_html_e( 'Max scaled width (px)', 'neonews' ); ?></th>
                    <td>
                        <input type="number" name="neonews_platform_settings[media_big_image_max]" value="<?php echo esc_attr( (int) ( $settings['media_big_image_max'] ?? 1920 ) ); ?>" min="1200" max="2560" step="10" class="small-text" />
                        <p class="description"><?php esc_html_e( 'Huge originals are scaled down to this width on upload (WordPress “big image” handling).', 'neonews' ); ?></p>
                    </td>
                </tr>
            </table>

            <h2><?php esc_html_e( 'Performance (lightweight mode)', 'neonews' ); ?></h2>
            <p class="description"><?php esc_html_e( 'Enabled by default. Reduces scripts, CSS, and third-party requests for faster page loads.', 'neonews' ); ?></p>
            <table class="form-table">
                <tr>
                    <th><?php esc_html_e( 'Lightweight mode', 'neonews' ); ?></th>
                    <td>
                        <span id="nn-perf-setting-perf_lightweight_mode" class="nn-perf-setting-anchor"></span>
                        <label><input type="checkbox" name="neonews_platform_settings[perf_lightweight_mode]" value="1" <?php checked( ! empty( $settings['perf_lightweight_mode'] ) ); ?> /> <?php esc_html_e( 'Enable performance optimizations site-wide', 'neonews' ); ?></label>
                    </td>
                </tr>
                <tr>
                    <th><?php esc_html_e( 'System fonts', 'neonews' ); ?></th>
                    <td>
                        <span id="nn-perf-setting-perf_system_fonts" class="nn-perf-setting-anchor"></span>
                        <label><input type="checkbox" name="neonews_platform_settings[perf_system_fonts]" value="1" <?php checked( ! empty( $settings['perf_system_fonts'] ) ); ?> /> <?php esc_html_e( 'Skip Google Fonts (fastest first paint)', 'neonews' ); ?></label>
                    </td>
                </tr>
                <tr>
                    <th><?php esc_html_e( 'Trim WordPress bloat', 'neonews' ); ?></th>
                    <td>
                        <span id="nn-perf-setting-perf_disable_emojis" class="nn-perf-setting-anchor"></span>
                        <label><input type="checkbox" name="neonews_platform_settings[perf_disable_emojis]" value="1" <?php checked( ! empty( $settings['perf_disable_emojis'] ) ); ?> /> <?php esc_html_e( 'Disable emoji scripts', 'neonews' ); ?></label><br />
                        <span id="nn-perf-setting-perf_disable_embeds" class="nn-perf-setting-anchor"></span>
                        <label><input type="checkbox" name="neonews_platform_settings[perf_disable_embeds]" value="1" <?php checked( ! empty( $settings['perf_disable_embeds'] ) ); ?> /> <?php esc_html_e( 'Disable wp-embed.js', 'neonews' ); ?></label><br />
                        <span id="nn-perf-setting-perf_disable_dashicons" class="nn-perf-setting-anchor"></span>
                        <label><input type="checkbox" name="neonews_platform_settings[perf_disable_dashicons]" value="1" <?php checked( ! empty( $settings['perf_disable_dashicons'] ) ); ?> /> <?php esc_html_e( 'Disable dashicons for visitors', 'neonews' ); ?></label><br />
                        <span id="nn-perf-setting-perf_disable_block_css" class="nn-perf-setting-anchor"></span>
                        <label><input type="checkbox" name="neonews_platform_settings[perf_disable_block_css]" value="1" <?php checked( ! empty( $settings['perf_disable_block_css'] ) ); ?> /> <?php esc_html_e( 'Remove block editor CSS on frontend', 'neonews' ); ?></label><br />
                        <span id="nn-perf-setting-perf_disable_heartbeat" class="nn-perf-setting-anchor"></span>
                        <label><input type="checkbox" name="neonews_platform_settings[perf_disable_heartbeat]" value="1" <?php checked( ! empty( $settings['perf_disable_heartbeat'] ) ); ?> /> <?php esc_html_e( 'Disable Heartbeat on frontend', 'neonews' ); ?></label>
                    </td>
                </tr>
                <tr>
                    <th><?php esc_html_e( 'Smart asset loading', 'neonews' ); ?></th>
                    <td>
                        <span id="nn-perf-setting-perf_conditional_core_assets" class="nn-perf-setting-anchor"></span>
                        <label><input type="checkbox" name="neonews_platform_settings[perf_conditional_core_assets]" value="1" <?php checked( ! empty( $settings['perf_conditional_core_assets'] ) ); ?> /> <?php esc_html_e( 'Load core plugin JS/CSS only on posts and submission pages', 'neonews' ); ?></label><br />
                        <span id="nn-perf-setting-perf_lazy_captcha" class="nn-perf-setting-anchor"></span>
                        <label><input type="checkbox" name="neonews_platform_settings[perf_lazy_captcha]" value="1" <?php checked( ! empty( $settings['perf_lazy_captcha'] ) ); ?> /> <?php esc_html_e( 'Load CAPTCHA scripts only when sign-in modal opens', 'neonews' ); ?></label><br />
                        <span id="nn-perf-setting-perf_reduce_animations" class="nn-perf-setting-anchor"></span>
                        <label><input type="checkbox" name="neonews_platform_settings[perf_reduce_animations]" value="1" <?php checked( ! empty( $settings['perf_reduce_animations'] ) ); ?> /> <?php esc_html_e( 'Reduce scroll/motion animations', 'neonews' ); ?></label>
                    </td>
                </tr>
            </table>

            <h2><?php esc_html_e( 'Weather widget', 'neonews' ); ?></h2>
            <table class="form-table">
                <tr>
                    <th><?php esc_html_e( 'Enable weather', 'neonews' ); ?></th>
                    <td><label><input type="checkbox" name="neonews_platform_settings[weather_enabled]" value="1" <?php checked( ! empty( $settings['weather_enabled'] ) ); ?> /> <?php esc_html_e( 'Show weather in header bar and sidebar', 'neonews' ); ?></label></td>
                </tr>
                <tr>
                    <th><?php esc_html_e( 'Default city', 'neonews' ); ?></th>
                    <td><input type="text" name="neonews_platform_settings[weather_city]" value="<?php echo esc_attr( $settings['weather_city'] ); ?>" class="regular-text" placeholder="New York" /></td>
                </tr>
                <tr>
                    <th><?php esc_html_e( 'Latitude (optional)', 'neonews' ); ?></th>
                    <td><input type="text" name="neonews_platform_settings[weather_lat]" value="<?php echo esc_attr( $settings['weather_lat'] ); ?>" class="small-text" /></td>
                </tr>
                <tr>
                    <th><?php esc_html_e( 'Longitude (optional)', 'neonews' ); ?></th>
                    <td><input type="text" name="neonews_platform_settings[weather_lon]" value="<?php echo esc_attr( $settings['weather_lon'] ); ?>" class="small-text" /></td>
                </tr>
                <tr>
                    <th><?php esc_html_e( 'Per-visitor weather', 'neonews' ); ?></th>
                    <td>
                        <label><input type="checkbox" name="neonews_platform_settings[weather_visitor_location]" value="1" <?php checked( ! empty( $settings['weather_visitor_location'] ) ); ?> /> <?php esc_html_e( 'Let visitors pick their own city or use their device location', 'neonews' ); ?></label><br />
                        <label><input type="checkbox" name="neonews_platform_settings[weather_timezone_guess]" value="1" <?php checked( ! empty( $settings['weather_timezone_guess'] ) ); ?> /> <?php esc_html_e( 'For first-time visitors, guess the city from their device time zone (no permission prompt)', 'neonews' ); ?></label>
                        <p class="description"><?php esc_html_e( 'Privacy: the visitor’s choice is saved only in their own browser. Your server fetches the forecast using an approximate area (about 10 km) — no IP address, cookie or account details are passed to the weather service, and nothing is stored per visitor.', 'neonews' ); ?></p>
                    </td>
                </tr>
            </table>

            <?php elseif ( 'homepage' === $tab ) : ?>
                <?php neonews_admin_tab_homepage( $settings ); ?>
            <?php elseif ( 'header' === $tab ) : ?>
                <?php neonews_admin_tab_header( $settings ); ?>
            <?php elseif ( 'footer' === $tab ) : ?>
                <?php neonews_admin_tab_footer( $settings ); ?>
            <?php elseif ( 'whatsapp' === $tab ) : ?>
                <?php neonews_admin_tab_whatsapp( $settings ); ?>
            <?php elseif ( 'sidebar' === $tab ) : ?>
                <?php neonews_admin_tab_sidebar( $settings ); ?>
            <?php elseif ( 'features' === $tab ) : ?>
                <?php neonews_admin_tab_features( $settings ); ?>
            <?php endif; ?>

            <div class="nn-settings-save-bar">
                <p class="nn-settings-save-hint"><?php esc_html_e( 'Changes apply after you save this tab.', 'neonews' ); ?></p>
                <?php submit_button( __( 'Save settings', 'neonews' ), 'primary', 'submit', false ); ?>
            </div>
            </div>
        </form>

        <?php if ( 'platform' === $tab ) : ?>
        <div class="nn-settings-tools">
        <div class="nn-settings-tools-card">
        <h2><?php esc_html_e( 'Author photos', 'neonews' ); ?></h2>
        <p><?php esc_html_e( 'Upload a display photo for each author (e.g. Alex Rivera) from the WordPress user profile.', 'neonews' ); ?></p>
        <p><a href="<?php echo esc_url( admin_url( 'users.php' ) ); ?>" class="button button-secondary"><?php esc_html_e( 'Manage Users', 'neonews' ); ?></a></p>
        <ol style="margin-top:0.75rem;">
            <li><?php esc_html_e( 'Go to Users → All Users', 'neonews' ); ?></li>
            <li><?php esc_html_e( 'Click the author name to edit', 'neonews' ); ?></li>
            <li><?php esc_html_e( 'Scroll to “Author Photo” and upload or select an image', 'neonews' ); ?></li>
            <li><?php esc_html_e( 'Click Update User — the photo shows on all posts by that author', 'neonews' ); ?></li>
        </ol>
        </div>

        <div class="nn-settings-tools-card">
        <h2><?php esc_html_e( 'About Us page', 'neonews' ); ?></h2>
        <p><?php esc_html_e( 'Creates or updates the About Us page with the fancy layout template, default story content, and stats hero.', 'neonews' ); ?></p>
        <form method="post">
            <?php wp_nonce_field( 'neonews_create_about' ); ?>
            <button type="submit" name="neonews_create_about_page" class="button button-secondary"><?php esc_html_e( 'Create / Update About Us Page', 'neonews' ); ?></button>
        </form>
        <p style="margin-top:1rem;">
            <a href="<?php echo esc_url( neonews_get_about_page_url() ); ?>" target="_blank"><?php esc_html_e( 'View About Us page', 'neonews' ); ?></a>
            <?php
            $about_page = neonews_get_about_page();
            if ( $about_page ) :
                ?>
                &nbsp;|&nbsp;
                <a href="<?php echo esc_url( get_edit_post_link( $about_page->ID, 'raw' ) ); ?>"><?php esc_html_e( 'Edit page', 'neonews' ); ?></a>
            <?php endif; ?>
        </p>
        </div>

        <div class="nn-settings-tools-card">
        <h2><?php esc_html_e( 'Legal pages', 'neonews' ); ?></h2>
        <p><?php esc_html_e( 'Creates or updates dedicated pages for Privacy, Terms of Service, Cookies Policy, and Cache & Storage.', 'neonews' ); ?></p>
        <form method="post">
            <?php wp_nonce_field( 'neonews_create_legal' ); ?>
            <button type="submit" name="neonews_create_legal_pages" class="button button-secondary"><?php esc_html_e( 'Create / Update Legal Pages', 'neonews' ); ?></button>
        </form>
        <ul style="margin-top:1rem;">
            <?php foreach ( neonews_get_legal_links() as $slug => $label ) : ?>
                <li><a href="<?php echo esc_url( neonews_get_legal_page_url( $slug ) ); ?>" target="_blank"><?php echo esc_html( $label ); ?></a></li>
            <?php endforeach; ?>
        </ul>
        </div>
        </div>
        <?php endif; ?>
    </div>
    <?php
}

/**
 * Render homepage hero banner from settings.
 */
function neonews_render_home_banner() {
    $settings = neonews_get_settings();
    if ( empty( $settings['home_banner_enabled'] ) ) {
        return;
    }

    $link = ! empty( $settings['home_banner_link'] ) ? $settings['home_banner_link'] : '';
    $banner_class = 'nn-home-banner nn-container nn-reveal ' . neonews_get_home_banner_style_class();
    echo '<section class="' . esc_attr( $banner_class ) . '">';
    if ( $link ) {
        echo '<a href="' . esc_url( $link ) . '" class="nn-home-banner-link">';
    } else {
        echo '<div class="nn-home-banner-inner">';
    }

    if ( 'video' === $settings['home_banner_type'] && ! empty( $settings['home_banner_video'] ) ) {
        $id = neonews_parse_youtube_id( $settings['home_banner_video'] );
        if ( $id ) {
            echo '<div class="nn-home-banner-video"><iframe src="https://www.youtube.com/embed/' . esc_attr( $id ) . '?rel=0" title="' . esc_attr__( 'Featured video', 'neonews' ) . '" allowfullscreen loading="lazy"></iframe></div>';
        }
    } elseif ( ! empty( $settings['home_banner_image'] ) ) {
        echo wp_get_attachment_image( (int) $settings['home_banner_image'], 'full', false, array( 'class' => 'nn-home-banner-img' ) );
    } else {
        echo '<div class="nn-home-banner-placeholder"><span>' . esc_html__( 'Set banner in NewsPulse → Settings', 'neonews' ) . '</span></div>';
    }

    echo $link ? '</a>' : '</div>';
    echo '</section>';
}
