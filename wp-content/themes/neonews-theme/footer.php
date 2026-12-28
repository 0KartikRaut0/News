<?php
/**
 * The footer template — NewsPulse layout
 *
 * @package NeoNews
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$settings = neonews_get_settings();
$copyright = get_theme_mod( 'neonews_footer_text', '' );
if ( empty( $copyright ) && ! empty( $settings['footer_copyright'] ) ) {
    $copyright = $settings['footer_copyright'];
}
?>
</main>

<footer id="colophon" class="nn-footer nn-footer-pulse" role="contentinfo">
    <div class="nn-footer-main">
        <div class="nn-container">
            <div class="nn-footer-grid nn-footer-pulse-grid">
                <div class="nn-footer-brand">
                    <?php
                    // Footer logo — mirrors the header logo logic, uses footer_logo_* settings keys.
                    $nn_fl_height          = (int)    neonews_get_setting( 'footer_logo_height',          50 );
                    $nn_fl_name_text       = (string) neonews_get_setting( 'footer_logo_name_text',       '' );
                    $nn_fl_name_size       = (int)    neonews_get_setting( 'footer_logo_name_size',       20 );
                    $nn_fl_name_font       = (string) neonews_get_setting( 'footer_logo_name_font',       'inherit' );
                    $nn_fl_name_align      = (string) neonews_get_setting( 'footer_logo_name_align',      'left' );
                    $nn_fl_name_bold       = (bool)   neonews_get_setting( 'footer_logo_name_bold',       0 );
                    $nn_fl_name_underline  = (bool)   neonews_get_setting( 'footer_logo_name_underline',  0 );
                    $nn_fl_name_color      = (string) neonews_get_setting( 'footer_logo_name_color',      '' );
                    $nn_fl_name_color_dark = (string) neonews_get_setting( 'footer_logo_name_color_dark', '' );
                    $nn_fl_tag_text        = (string) neonews_get_setting( 'footer_logo_tagline_text',    '' );
                    $nn_fl_tag_size        = (int)    neonews_get_setting( 'footer_logo_tagline_size',    11 );
                    $nn_fl_tag_font        = (string) neonews_get_setting( 'footer_logo_tagline_font',    'inherit' );
                    $nn_fl_tag_align       = (string) neonews_get_setting( 'footer_logo_tagline_align',   'left' );
                    $nn_fl_tag_bold        = (bool)   neonews_get_setting( 'footer_logo_tagline_bold',    0 );
                    $nn_fl_tag_underline   = (bool)   neonews_get_setting( 'footer_logo_tagline_underline', 0 );
                    $nn_fl_tag_color       = (string) neonews_get_setting( 'footer_logo_tagline_color',   '' );
                    $nn_fl_tag_color_dark  = (string) neonews_get_setting( 'footer_logo_tagline_color_dark', '' );

                    $nn_fl_name_style = implode( ';', array_filter( array(
                        'font-size:'   . $nn_fl_name_size . 'px',
                        'font-family:' . $nn_fl_name_font,
                        'text-align:'  . $nn_fl_name_align,
                        $nn_fl_name_bold      ? 'font-weight:700'           : 'font-weight:400',
                        $nn_fl_name_underline ? 'text-decoration:underline' : '',
                    ) ) );
                    $nn_fl_tag_style = implode( ';', array_filter( array(
                        'font-size:'   . $nn_fl_tag_size . 'px',
                        'font-family:' . $nn_fl_tag_font,
                        'text-align:'  . $nn_fl_tag_align,
                        $nn_fl_tag_bold      ? 'font-weight:700'           : 'font-weight:400',
                        $nn_fl_tag_underline ? 'text-decoration:underline' : '',
                    ) ) );

                    // CSS custom properties for light/dark color (footer-scoped to avoid clashing with header).
                    if ( $nn_fl_name_color || $nn_fl_name_color_dark || $nn_fl_tag_color || $nn_fl_tag_color_dark ) :
                        $nn_fl_lc  = $nn_fl_name_color      ?: 'var(--nn-heading-color,#fff)';
                        $nn_fl_lcd = $nn_fl_name_color_dark  ?: 'var(--nn-heading-color,#fff)';
                        $nn_fl_tc  = $nn_fl_tag_color        ?: 'var(--nn-text-secondary,#aaa)';
                        $nn_fl_tcd = $nn_fl_tag_color_dark   ?: 'var(--nn-text-secondary,#888)';
                        echo '<style id="nn-footer-logo-colors">'
                            . '.nn-footer-brand .nn-logo-name{color:' . esc_attr( $nn_fl_lc ) . '}'
                            . '.nn-footer-brand .nn-logo-tagline{color:' . esc_attr( $nn_fl_tc ) . '}'
                            . ( ( $nn_fl_name_color_dark || $nn_fl_tag_color_dark )
                                ? '@media(prefers-color-scheme:dark){'
                                  . '.nn-footer-brand .nn-logo-name{color:' . esc_attr( $nn_fl_lcd ) . '}'
                                  . '.nn-footer-brand .nn-logo-tagline{color:' . esc_attr( $nn_fl_tcd ) . '}'
                                  . '}'
                                  . '.dark-mode .nn-footer-brand .nn-logo-name,.nn-dark-mode .nn-footer-brand .nn-logo-name,[data-theme="dark"] .nn-footer-brand .nn-logo-name{color:' . esc_attr( $nn_fl_lcd ) . '}'
                                  . '.dark-mode .nn-footer-brand .nn-logo-tagline,.nn-dark-mode .nn-footer-brand .nn-logo-tagline,[data-theme="dark"] .nn-footer-brand .nn-logo-tagline{color:' . esc_attr( $nn_fl_tcd ) . '}'
                                : '' )
                            . '</style>'; // phpcs:ignore
                    endif;

                    $nn_fl_has_text = ! empty( $nn_fl_name_text ) || ! empty( $nn_fl_tag_text );
                    ?>
                    <a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="nn-footer-logo nn-logo-img-wrap" rel="home">
                        <?php
                        // Per-language footer logo — reads googtrans cookie same as header.
                        $nn_fl_lang        = 'en';
                        if ( ! empty( $_COOKIE['googtrans'] ) ) {
                            $nn_fl_parts = explode( '/', trim( $_COOKIE['googtrans'], '/' ) );
                            if ( ! empty( $nn_fl_parts[1] ) ) {
                                $nn_fl_lang = sanitize_key( $nn_fl_parts[1] );
                            }
                        }
                        $nn_fl_lang_logo_id  = (int) get_option( 'nn_lang_footer_logo_' . $nn_fl_lang, 0 );
                        // Fall back to default WP custom logo if no language-specific one is set.
                        if ( ! $nn_fl_lang_logo_id ) {
                            $nn_fl_lang_logo_id = (int) get_theme_mod( 'custom_logo', 0 );
                        }
                        if ( $nn_fl_lang_logo_id ) :
                            echo wp_get_attachment_image( $nn_fl_lang_logo_id, 'full', false, array( // phpcs:ignore
                                'style'   => 'height:' . $nn_fl_height . 'px;width:auto;display:block;',
                                'loading' => 'lazy',
                                'alt'     => get_bloginfo( 'name' ),
                            ) );
                        else : ?>
                            <span class="nn-logo-mark" aria-hidden="true"><?php echo esc_html( neonews_get_setting( 'logo_mark', '✦' ) ); ?></span>
                        <?php endif; ?>

                        <?php if ( $nn_fl_has_text ) : ?>
                        <span class="nn-logo-text-wrap">
                            <?php if ( ! empty( $nn_fl_name_text ) ) : ?>
                            <span class="nn-logo-name" style="<?php echo esc_attr( $nn_fl_name_style ); ?>"><?php echo esc_html( $nn_fl_name_text ); ?></span>
                            <?php endif; ?>
                            <?php if ( ! empty( $nn_fl_tag_text ) ) : ?>
                            <span class="nn-logo-tagline" style="<?php echo esc_attr( $nn_fl_tag_style ); ?>"><?php echo esc_html( $nn_fl_tag_text ); ?></span>
                            <?php endif; ?>
                        </span>
                        <?php elseif ( ! $nn_fl_lang_logo_id ) : ?>
                        <span class="nn-logo-text"><?php bloginfo( 'name' ); ?></span>
                        <?php endif; ?>
                    </a>
                    <?php if ( ! empty( $settings['footer_tagline'] ) ) : ?>
                        <p><?php echo esc_html( $settings['footer_tagline'] ); ?></p>
                    <?php endif; ?>
                    <?php if ( neonews_is_feature_enabled( 'show_footer_social' ) && neonews_has_social_profile_links() ) : ?>
                    <div class="nn-footer-social">
                        <?php neonews_render_social_icons( 'footer' ); ?>
                    </div>
                    <?php endif; ?>
                </div>

                <?php if ( neonews_is_feature_enabled( 'show_footer_sections' ) ) : ?>
                <div class="nn-footer-col">
                    <h4 class="nn-footer-label"><?php esc_html_e( 'Sections', 'neonews' ); ?></h4>
                    <ul class="nn-footer-menu">
                        <?php
                        foreach ( neonews_get_footer_categories() as $slug ) {
                            $cat = get_category_by_slug( $slug );
                            if ( $cat ) {
                                echo '<li><a href="' . esc_url( get_category_link( $cat->term_id ) ) . '">' . esc_html( $cat->name ) . '</a></li>';
                            }
                        }
                        ?>
                    </ul>
                </div>
                <?php endif; ?>

                <?php if ( neonews_is_feature_enabled( 'show_footer_company_pages' ) ) : ?>
                <div class="nn-footer-col">
                    <h4 class="nn-footer-label"><?php esc_html_e( 'Company', 'neonews' ); ?></h4>
                    <ul class="nn-footer-menu">
                        <?php
                        foreach ( neonews_get_footer_company_slugs() as $slug ) {
                            $page = get_page_by_path( $slug );
                            if ( $page ) {
                                echo '<li><a href="' . esc_url( get_permalink( $page ) ) . '">' . esc_html( get_the_title( $page ) ) . '</a></li>';
                            }
                        }
                        ?>
                    </ul>
                </div>
                <?php endif; ?>

                <?php if ( neonews_is_feature_enabled( 'show_footer_newsletter' ) ) : ?>
                <div class="nn-footer-col nn-footer-newsletter">
                    <h4 class="nn-footer-label"><?php echo esc_html( $settings['footer_newsletter_title'] ); ?></h4>
                    <?php if ( ! empty( $settings['footer_newsletter_text'] ) ) : ?>
                        <p><?php echo esc_html( $settings['footer_newsletter_text'] ); ?></p>
                    <?php endif; ?>
                    <form class="nn-newsletter-form nn-footer-newsletter-form nn-sub-form" data-nn-subscribe="1" action="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" method="post">
                        <?php if ( class_exists( 'NeoNews_Newsletter_Ajax' ) ) : ?>
                            <input type="hidden" name="action" value="nn_subscribe">
                            <input type="hidden" name="nonce" value=""><!-- filled by JS -->
                        <?php endif; ?>
                        <input type="email" name="email" placeholder="<?php esc_attr_e( 'Your email address', 'neonews' ); ?>" aria-label="<?php esc_attr_e( 'Email', 'neonews' ); ?>" required autocomplete="email" />
                        <button type="submit" class="nn-btn nn-btn-join"><?php esc_html_e( 'Join', 'neonews' ); ?></button>
                    </form>
                    <p class="nn-sub-feedback" aria-live="polite" style="display:none;margin-top:8px;font-size:13px;color:#ccc;"></p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="nn-footer-bottom">
        <div class="nn-container nn-footer-bottom-inner">
            <p class="nn-footer-copy">
                <?php
                if ( $copyright ) {
                    echo wp_kses_post( $copyright );
                } else {
                    printf(
                        esc_html__( '© %1$s %2$s. All rights reserved.', 'neonews' ),
                        esc_html( date_i18n( 'Y' ) ),
                        esc_html( get_bloginfo( 'name' ) )
                    );
                }
                ?>
            </p>
            <?php if ( neonews_is_feature_enabled( 'show_footer_legal' ) || neonews_cookie_banner_enabled() ) : ?>
            <nav class="nn-footer-legal" aria-label="<?php esc_attr_e( 'Legal', 'neonews' ); ?>">
                <?php if ( neonews_is_feature_enabled( 'show_footer_legal' ) ) : ?>
                <?php
                foreach ( neonews_get_legal_links() as $slug => $label ) {
                    $url = neonews_get_legal_page_url( $slug );
                    echo '<a href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a>';
                }
                ?>
                <?php endif; ?>
                <?php if ( neonews_cookie_banner_enabled() ) : ?>
                ?>
                <button type="button" class="nn-cookie-reopen nn-footer-cookie-btn" aria-label="<?php esc_attr_e( 'Manage cookie preferences', 'neonews' ); ?>"><?php esc_html_e( 'Cookie Preferences', 'neonews' ); ?></button>
                <?php endif; ?>
            </nav>
            <?php endif; ?>
        </div>
    </div>
</footer>

<div id="nn-page-transition" class="nn-page-transition" aria-hidden="true"></div>

<?php wp_footer(); ?>

<?php if ( ! is_admin() && ( ! class_exists( 'NeoNews_Lang_Settings' ) || NeoNews_Lang_Settings::google_translate_enabled() ) ) : ?>
<!-- ═══════════════════════════════════════════════════
     Google Translate — hidden widget
     Buttons in the topbar call nnSwitchLang(code, gtCode)
     ═══════════════════════════════════════════════════ -->
<div id="google_translate_element" style="display:none;visibility:hidden;position:absolute;left:-9999px;"></div>
<script>
/* 1. Init Google Translate widget (hidden) */
function googleTranslateElementInit() {
	new google.translate.TranslateElement({
		pageLanguage: 'en',
		includedLanguages: 'hi,mr',
		autoDisplay: false
	}, 'google_translate_element');
}

/* 2. Switch language — set googtrans cookie then hard-reload so server
      can swap the logo and Google Translate auto-applies on the fresh page */
function nnSwitchLang(langCode, gtCode) {
	// Save choice so the active button is highlighted after reload
	try { localStorage.setItem('nn_gt_lang', langCode); localStorage.setItem('nn_gt_code', gtCode); } catch(e) {}

	// Clear existing googtrans cookie on all path/domain variants first
	['/', ''].forEach(function(path) {
		['', location.hostname, '.' + location.hostname].forEach(function(domain) {
			var d = 'googtrans=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/;';
			if (domain) d += ' domain=' + domain + ';';
			document.cookie = d;
		});
	});

	if (gtCode) {
		// Set new googtrans cookie: Google Translate reads /en/<code> on page load
		document.cookie = 'googtrans=/en/' + gtCode + '; path=/;';
		document.cookie = 'googtrans=/en/' + gtCode + '; path=/; domain=' + location.hostname + ';';
		document.cookie = 'googtrans=/en/' + gtCode + '; path=/; domain=.' + location.hostname + ';';
	}

	// Hard reload — server now reads the cookie to swap logo, GT auto-translates
	window.location.reload();
}

/* 3. On every page load — highlight the saved active language button */
document.addEventListener('DOMContentLoaded', function() {
	var langCode = 'en';
	try { langCode = localStorage.getItem('nn_gt_lang') || 'en'; } catch(e) {}

	document.querySelectorAll('.nn-lang-btn').forEach(function(b) {
		b.classList.toggle('nn-lang-active', b.getAttribute('data-lang') === langCode);
	});
});
</script>
<script src="//translate.google.com/translate_a/element.js?cb=googleTranslateElementInit" async defer></script>
<?php endif; ?>

</body>
</html>
