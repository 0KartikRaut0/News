<?php
/**
 * Language Switcher — renders EN / HI / MR buttons that trigger Google Translate.
 * No server-side translation. No cookies. Everything handled client-side.
 *
 * @package NeoNews_Lang
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class NeoNews_Lang_Switcher {

	/** Supported languages */
	public static function languages() {
		return array(
			'en' => array( 'label' => 'English',  'short' => 'English',  'gt_code' => '' ),
			'hi' => array( 'label' => 'हिन्दी',   'short' => 'हिन्दी',   'gt_code' => 'hi' ),
			'mr' => array( 'label' => 'मराठी',    'short' => 'मराठी',    'gt_code' => 'mr' ),
		);
	}

	public static function init() {
		add_action( 'wp_head',   array( __CLASS__, 'inject_styles' ) );
		add_filter( 'neonews_topbar_after', array( __CLASS__, 'render_switcher_html' ) );
		add_action( 'wp_footer', array( __CLASS__, 'maybe_inject_via_js' ) );
	}

	/* ------------------------------------------------------------------ */
	/*  Switcher HTML + JS                                                 */
	/* ------------------------------------------------------------------ */

	public static function render_switcher_html( $content = '' ) {
		$langs = self::languages();
		$html  = '<div class="nn-lang-switcher" role="navigation" aria-label="Language switcher">';
		foreach ( $langs as $code => $lang ) {
			$html .= '<button type="button"'
				. ' class="nn-lang-btn"'
				. ' data-lang="' . esc_attr( $code ) . '"'
				. ' data-gt="' . esc_attr( $lang['gt_code'] ) . '"'
				. ' onclick="nnSwitchLang(\'' . esc_js( $code ) . '\',\'' . esc_js( $lang['gt_code'] ) . '\')"'
				. '>' . esc_html( $lang['short'] ) . '</button>';
		}
		$html .= '</div>';
		return $content . $html;
	}

	public static function maybe_inject_via_js() {
		if ( is_admin() ) {
			return;
		}
		$html = self::render_switcher_html();
		?>
		<div id="nn-lang-switcher-portal" style="display:none;"><?php echo $html; // phpcs:ignore ?></div>
		<script>
		(function(){
			var portal   = document.getElementById('nn-lang-switcher-portal');
			var switcher = portal ? portal.firstElementChild : null;
			if (!switcher) { return; }
			var target = document.querySelector('.nn-datetime-end') || document.querySelector('.nn-datetime-bar .nn-container');
			if (target) {
				target.appendChild(switcher);
			} else {
				var header = document.getElementById('masthead');
				if (header) { header.parentNode.insertBefore(switcher, header.nextSibling); }
			}
			portal.parentNode.removeChild(portal);
		})();
		</script>
		<?php
	}

	/* ------------------------------------------------------------------ */
	/*  Styles                                                             */
	/* ------------------------------------------------------------------ */

	public static function inject_styles() {
		if ( is_admin() ) { return; }
		// Hide everything if Google Translate is disabled.
		if ( class_exists( 'NeoNews_Lang_Settings' ) && ! NeoNews_Lang_Settings::google_translate_enabled() ) {
			echo '<style>.nn-lang-switcher,.nn-mobile-lang-wrap{display:none!important;}</style>';
			return;
		}
		?>
		<style id="nn-lang-styles">
		/* Hide Google Translate banner */
		.goog-te-banner-frame,.goog-te-balloon-frame,#goog-gt-tt,.goog-tooltip,.goog-logo-link,.goog-te-gadget-icon,.skiptranslate{display:none!important;}
		body{top:0!important;}
		/* Switcher buttons — topbar (desktop only) */
		.nn-datetime-end .nn-lang-switcher{display:inline-flex;align-items:center;gap:2px;margin-left:10px;}
		.nn-lang-btn{display:inline-block;padding:2px 7px;font-size:11px;font-weight:600;line-height:1.6;border-radius:3px;color:var(--nn-text-secondary,#888);background:none;border:1px solid transparent;cursor:pointer;transition:color .15s,border-color .15s;letter-spacing:.03em;}
		.nn-lang-btn:hover{color:var(--nn-primary,#e8600a);border-color:currentColor;}
		.nn-lang-btn.nn-lang-active{color:var(--nn-primary,#e8600a);border-color:var(--nn-primary,#e8600a);background:rgba(232,96,10,.07);}
		/* Hide topbar switcher on mobile — it lives inside the hamburger menu instead */
		@media (max-width: 768px) {
			.nn-datetime-end .nn-lang-switcher { display:none !important; }
		}
		/* Mobile menu lang row */
		.nn-mobile-lang-wrap{padding:10px 16px 8px;border-bottom:1px solid var(--nn-border,#eee);}
		.nn-mobile-lang-wrap .nn-lang-switcher{margin-left:0;gap:6px;display:flex;}
		.nn-mobile-lang-wrap .nn-lang-btn{font-size:13px;padding:5px 14px;border-radius:20px;border:1px solid var(--nn-border,#ddd);}
		.nn-mobile-lang-wrap .nn-lang-btn.nn-lang-active{color:var(--nn-primary,#e8600a);border-color:var(--nn-primary,#e8600a);background:rgba(232,96,10,.07);}
		/* Hide mobile menu switcher on desktop — it lives in the topbar instead */
		@media (min-width: 769px) {
			.nn-mobile-lang-wrap { display:none !important; }
		}
		</style>
		<?php
	}
}
