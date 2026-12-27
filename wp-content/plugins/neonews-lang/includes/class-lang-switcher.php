<?php
/**
 * Language Switcher — detects current language from cookie, handles switching,
 * injects the switcher UI into the top datetime bar, and filters site strings.
 *
 * Cookie: nn_lang  value: en | hi | mr
 * Default: en
 *
 * @package NeoNews_Lang
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class NeoNews_Lang_Switcher {

	const COOKIE  = 'nn_lang';
	const DEFAULT = 'en';

	/** Supported languages: code => label in that language */
	public static function languages() {
		return array(
			'en' => array(
				'label'    => 'English',
				'short'    => 'EN',
				'locale'   => 'en_US',
				'dir'      => 'ltr',
				'wp_lang'  => '',
			),
			'hi' => array(
				'label'    => 'हिन्दी',
				'short'    => 'HI',
				'locale'   => 'hi_IN',
				'dir'      => 'ltr',
				'wp_lang'  => 'hi_IN',
			),
			'mr' => array(
				'label'    => 'मराठी',
				'short'    => 'MR',
				'locale'   => 'mr',
				'dir'      => 'ltr',
				'wp_lang'  => 'mr',
			),
		);
	}

	public static function init() {
		// Handle switch request as early as possible.
		add_action( 'init', array( __CLASS__, 'handle_switch' ), 1 );

		// Inject switcher into top bar (after social icons).
		add_action( 'wp_head', array( __CLASS__, 'inject_styles' ) );
		add_filter( 'neonews_topbar_after', array( __CLASS__, 'render_switcher_html' ) );

		// If the theme doesn't have the filter, hook into wp_footer as a fallback
		// and use a small JS snippet to move the switcher into the topbar.
		add_action( 'wp_footer', array( __CLASS__, 'maybe_inject_via_js' ) );

		// Switch WP locale for the current request.
		add_filter( 'locale', array( __CLASS__, 'filter_locale' ) );

		// Add lang attribute to <html>.
		add_filter( 'language_attributes', array( __CLASS__, 'filter_lang_attr' ) );

		// Add Devanagari font hint in <head> for Hindi/Marathi.
		add_action( 'wp_head', array( __CLASS__, 'inject_font_hint' ), 2 );
	}

	/* ------------------------------------------------------------------ */
	/*  Current language                                                   */
	/* ------------------------------------------------------------------ */

	/**
	 * Get the current language code.
	 *
	 * @return string en|hi|mr
	 */
	public static function current() {
		$langs = self::languages();

		// 1. Query string ?lang=hi (used for switching before cookie is set).
		if ( ! empty( $_GET['nn_switch_lang'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$req = sanitize_key( $_GET['nn_switch_lang'] ); // phpcs:ignore
			if ( isset( $langs[ $req ] ) ) {
				return $req;
			}
		}

		// 2. Cookie.
		if ( ! empty( $_COOKIE[ self::COOKIE ] ) ) {
			$cookie = sanitize_key( $_COOKIE[ self::COOKIE ] );
			if ( isset( $langs[ $cookie ] ) ) {
				return $cookie;
			}
		}

		return self::DEFAULT;
	}

	/* ------------------------------------------------------------------ */
	/*  Handle switch request                                              */
	/* ------------------------------------------------------------------ */

	public static function handle_switch() {
		if ( empty( $_GET['nn_switch_lang'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}

		$langs   = self::languages();
		$request = sanitize_key( $_GET['nn_switch_lang'] ); // phpcs:ignore
		if ( ! isset( $langs[ $request ] ) ) {
			return;
		}

		// Set cookie for 1 year. Use '/' path so it works on any subdirectory install.
		setcookie(
			self::COOKIE,
			$request,
			time() + YEAR_IN_SECONDS,
			'/',
			'',
			is_ssl(),
			false
		);
		// Also update $_COOKIE immediately so current() reads it on this same request.
		$_COOKIE[ self::COOKIE ] = $request;

		// Redirect back to the same page without the query string.
		$redirect = remove_query_arg( 'nn_switch_lang' );
		wp_safe_redirect( $redirect );
		exit;
	}

	/* ------------------------------------------------------------------ */
	/*  WP locale filter                                                   */
	/* ------------------------------------------------------------------ */

	public static function filter_locale( $locale ) {
		$langs = self::languages();
		$code  = self::current();
		if ( ! empty( $langs[ $code ]['wp_lang'] ) ) {
			return $langs[ $code ]['wp_lang'];
		}
		return $locale;
	}

	/* ------------------------------------------------------------------ */
	/*  HTML lang attribute                                                */
	/* ------------------------------------------------------------------ */

	public static function filter_lang_attr( $output ) {
		$langs = self::languages();
		$code  = self::current();
		$locale = $langs[ $code ]['locale'] ?? 'en-US';
		// Replace existing lang= attribute.
		$output = preg_replace( '/lang="[^"]*"/', 'lang="' . esc_attr( str_replace( '_', '-', $locale ) ) . '"', $output );
		return $output;
	}

	/* ------------------------------------------------------------------ */
	/*  Switcher UI                                                        */
	/* ------------------------------------------------------------------ */

	/**
	 * Returns the switcher HTML.
	 *
	 * @param string $content Existing content (for filter use).
	 * @return string
	 */
	public static function render_switcher_html( $content = '' ) {
		$langs   = self::languages();
		$current = self::current();
		$html    = '<div class="nn-lang-switcher" role="navigation" aria-label="' . esc_attr__( 'Language switcher', 'neonews-lang' ) . '">';
		foreach ( $langs as $code => $lang ) {
			$url     = add_query_arg( 'nn_switch_lang', $code, get_pagenum_link( 1, false ) );
			$active  = ( $code === $current ) ? ' nn-lang-active' : '';
			$html   .= '<a href="' . esc_url( $url ) . '" class="nn-lang-btn' . $active . '" lang="' . esc_attr( str_replace( '_', '-', $lang['locale'] ) ) . '" aria-current="' . ( $code === $current ? 'true' : 'false' ) . '">'
				. esc_html( $lang['short'] )
				. '</a>';
		}
		$html .= '</div>';
		return $content . $html;
	}

	/**
	 * If the theme filter wasn't used, inject the switcher via JS into the topbar.
	 */
	public static function maybe_inject_via_js() {
		if ( is_admin() ) {
			return;
		}
		$html = self::render_switcher_html();
		?>
		<div id="nn-lang-switcher-portal" style="display:none;"><?php echo $html; // phpcs:ignore ?></div>
		<script>
		(function() {
			var portal   = document.getElementById('nn-lang-switcher-portal');
			var switcher = portal ? portal.firstElementChild : null;
			if ( ! switcher ) { return; }
			// Try inserting into the topbar end section.
			var target = document.querySelector('.nn-datetime-end') || document.querySelector('.nn-datetime-bar .nn-container');
			if ( target ) {
				target.appendChild( switcher );
			} else {
				// Fallback: append after header.
				var header = document.getElementById('masthead');
				if ( header ) { header.parentNode.insertBefore( switcher, header.nextSibling ); }
			}
			portal.parentNode.removeChild( portal );
		})();
		</script>
		<?php
	}

	/* ------------------------------------------------------------------ */
	/*  Devanagari font hint                                              */
	/* ------------------------------------------------------------------ */

	public static function inject_font_hint() {
		$lang = self::current();
		if ( ! in_array( $lang, array( 'hi', 'mr' ), true ) ) {
			return;
		}
		// Load Noto Sans Devanagari from Google Fonts for proper Hindi/Marathi rendering.
		echo '<link rel="preconnect" href="https://fonts.googleapis.com">' . "\n";
		echo '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>' . "\n";
		echo '<link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Devanagari:wght@400;500;600;700&display=swap" rel="stylesheet">' . "\n";
		echo '<style>body,h1,h2,h3,h4,h5,h6,p,a,span,button,input,select,textarea{font-family:"Noto Sans Devanagari",sans-serif!important;}</style>' . "\n";
	}

	/* ------------------------------------------------------------------ */
	/*  Styles                                                             */
	/* ------------------------------------------------------------------ */

	public static function inject_styles() {
		if ( is_admin() ) {
			return;
		}
		?>
		<style id="nn-lang-styles">
		.nn-lang-switcher {
			display: inline-flex;
			align-items: center;
			gap: 2px;
			margin-left: 10px;
		}
		.nn-lang-btn {
			display: inline-block;
			padding: 2px 7px;
			font-size: 11px;
			font-weight: 600;
			line-height: 1.6;
			border-radius: 3px;
			color: var(--nn-text-secondary, #888);
			text-decoration: none;
			border: 1px solid transparent;
			transition: color .15s, border-color .15s;
			letter-spacing: .03em;
		}
		.nn-lang-btn:hover {
			color: var(--nn-primary, #1a73e8);
			border-color: currentColor;
		}
		.nn-lang-btn.nn-lang-active {
			color: var(--nn-primary, #1a73e8);
			border-color: var(--nn-primary, #1a73e8);
			background: rgba(26,115,232,.06);
		}
		</style>
		<?php
	}
}
