<?php
/**
 * Runtime display filters (plugins list, themes, gettext).
 *
 * @package NeoNews_Rebrand
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Display filters.
 */
class NeoNews_Rebrand_Filters {

	/**
	 * Register hooks.
	 */
	public static function init() {
		add_filter( 'all_plugins', array( __CLASS__, 'filter_all_plugins' ), 999 );
		add_filter( 'wp_prepare_themes_for_js', array( __CLASS__, 'filter_themes_for_js' ), 999 );
		add_filter( 'gettext', array( __CLASS__, 'filter_gettext' ), 999, 3 );
		add_filter( 'gettext_with_context', array( __CLASS__, 'filter_gettext_with_context' ), 999, 4 );
	}

	/**
	 * Should apply string filters on this request?
	 *
	 * @return bool
	 */
	private static function should_filter_strings() {
		$s = NeoNews_Rebrand_Settings::get();
		if ( is_admin() && ! empty( $s['replace_in_admin_ui'] ) ) {
			return true;
		}
		if ( ! is_admin() && ! empty( $s['replace_on_frontend'] ) ) {
			return true;
		}
		return false;
	}

	/**
	 * Apply configured string swaps.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	private static function apply_string_swaps( $text ) {
		if ( ! is_string( $text ) || '' === $text ) {
			return $text;
		}
		foreach ( NeoNews_Rebrand_Settings::get_string_replacements() as $pair ) {
			$text = str_replace( $pair['from'], $pair['to'], $text );
		}
		return $text;
	}

	/**
	 * Override plugin headers in Plugins screen.
	 *
	 * @param array $plugins Plugins.
	 * @return array
	 */
	public static function filter_all_plugins( $plugins ) {
		if ( ! is_array( $plugins ) ) {
			return $plugins;
		}

		$s         = NeoNews_Rebrand_Settings::get();
		$author    = $s['author_name'] ?? '';
		$author_uri = $s['author_uri'] ?? '';
		$overrides = $s['plugin_overrides'] ?? [];

		foreach ( $plugins as $basename => &$data ) {
			if ( ! is_array( $data ) ) {
				continue;
			}

			if ( isset( $overrides[ $basename ] ) ) {
				if ( ! empty( $overrides[ $basename ]['name'] ) ) {
					$data['Name'] = $overrides[ $basename ]['name'];
				}
				if ( ! empty( $overrides[ $basename ]['description'] ) ) {
					$data['Description'] = $overrides[ $basename ]['description'];
				}
			}

			if ( $author ) {
				$data['Author'] = $author;
			}
			if ( $author_uri ) {
				$data['AuthorURI'] = $author_uri;
			}

			if ( ! empty( $data['Name'] ) ) {
				$data['Name'] = self::apply_string_swaps( $data['Name'] );
			}
			if ( ! empty( $data['Description'] ) ) {
				$data['Description'] = self::apply_string_swaps( $data['Description'] );
			}
		}
		unset( $data );

		return $plugins;
	}

	/**
	 * Override theme data in Appearance → Themes.
	 *
	 * @param array $themes Themes for JS.
	 * @return array
	 */
	public static function filter_themes_for_js( $themes ) {
		if ( ! is_array( $themes ) ) {
			return $themes;
		}

		$s = NeoNews_Rebrand_Settings::get();

		foreach ( $themes as $slug => &$theme ) {
			if ( ! is_array( $theme ) ) {
				continue;
			}

			$is_neo = ( false !== strpos( (string) $slug, 'neonews' ) );

			if ( $is_neo && ! empty( $s['theme_name'] ) ) {
				$theme['name'] = $s['theme_name'];
			} elseif ( ! empty( $theme['name'] ) ) {
				$theme['name'] = self::apply_string_swaps( $theme['name'] );
			}

			if ( $is_neo && ! empty( $s['theme_description'] ) ) {
				$theme['description'] = $s['theme_description'];
			} elseif ( ! empty( $theme['description'] ) ) {
				$theme['description'] = self::apply_string_swaps( $theme['description'] );
			}

			if ( ! empty( $s['author_name'] ) ) {
				$theme['author'] = $s['author_name'];
			} elseif ( ! empty( $theme['author'] ) ) {
				$theme['author'] = self::apply_string_swaps( $theme['author'] );
			}

			if ( ! empty( $s['author_uri'] ) ) {
				$theme['authorAndUri'] = sprintf(
					'<a href="%s">%s</a>',
					esc_url( $s['author_uri'] ),
					esc_html( ! empty( $s['author_name'] ) ? $s['author_name'] : $theme['author'] ?? '' )
				);
			}

			$shot_url = NeoNews_Rebrand_Theme_Screenshot::get_display_screenshot_url( $s );
			if ( $shot_url && in_array( $slug, array( get_stylesheet(), get_template() ), true ) ) {
				$theme['screenshot'] = array( $shot_url );
			}
		}
		unset( $theme );

		return $themes;
	}

	/**
	 * Gettext replacement for admin product/brand strings.
	 *
	 * @param string $translation Translation.
	 * @param string $text        Original.
	 * @param string $domain      Domain.
	 * @return string
	 */
	public static function filter_gettext( $translation, $text, $domain ) {
		unset( $domain );
		if ( ! self::should_filter_strings() ) {
			return $translation;
		}
		return self::apply_string_swaps( $translation );
	}

	/**
	 * Gettext with context.
	 *
	 * @param string $translation Translation.
	 * @param string $text        Text.
	 * @param string $context     Context.
	 * @param string $domain      Domain.
	 * @return string
	 */
	public static function filter_gettext_with_context( $translation, $text, $context, $domain ) {
		unset( $text, $context, $domain );
		if ( ! self::should_filter_strings() ) {
			return $translation;
		}
		return self::apply_string_swaps( $translation );
	}
}