<?php
/**
 * Write theme/plugin headers to disk with backups.
 *
 * @package NeoNews_Rebrand
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Header file writer.
 */
class NeoNews_Rebrand_File_Writer {

	/**
	 * Discover writable header targets.
	 *
	 * @return array<int, array{type:string,id:string,path:string,label:string}>
	 */
	public static function discover_targets() {
		$targets = array();

		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		foreach ( array_keys( get_plugins() ) as $basename ) {
			if ( false !== strpos( $basename, 'neonews-rebrand/' ) ) {
				continue;
			}
			$path = WP_PLUGIN_DIR . '/' . $basename;
			if ( ! file_exists( $path ) || ! is_readable( $path ) ) {
				continue;
			}
			$targets[] = array(
				'type'  => 'plugin',
				'id'    => $basename,
				'path'  => $path,
				'label' => $basename,
			);
		}

		$theme_roots = array_unique(
			array(
				get_stylesheet_directory(),
				get_template_directory(),
			)
		);
		foreach ( $theme_roots as $dir ) {
			$style = trailingslashit( $dir ) . 'style.css';
			if ( file_exists( $style ) && is_readable( $style ) ) {
				$slug = basename( $dir );
				$targets[] = array(
					'type'  => 'theme',
					'id'    => $slug,
					'path'  => $style,
					'label' => 'theme:' . $slug . '/style.css',
				);
				break;
			}
		}

		$parent = get_template_directory() . '/style.css';
		if ( file_exists( $parent ) && get_stylesheet_directory() !== get_template_directory() ) {
			$found = false;
			foreach ( $targets as $t ) {
				if ( $t['path'] === $parent ) {
					$found = true;
					break;
				}
			}
			if ( ! $found ) {
				$targets[] = array(
					'type'  => 'theme',
					'id'    => basename( get_template_directory() ),
					'path'  => $parent,
					'label' => 'theme:' . basename( get_template_directory() ) . '/style.css',
				);
			}
		}

		return $targets;
	}

	/**
	 * Apply headers from settings to disk.
	 *
	 * @param array|null $only_basename Plugin basename or theme slug limit; null = all neonews* + active theme.
	 * @return array{updated:int,skipped:int,errors:array}
	 */
	public static function apply_headers( $only_basename = null ) {
		$result = array(
			'updated' => 0,
			'skipped' => 0,
			'errors'  => array(),
		);

		$settings = NeoNews_Rebrand_Settings::get();
		$targets  = self::discover_targets();

		foreach ( $targets as $target ) {
			if ( $only_basename && $target['id'] !== $only_basename ) {
				continue;
			}

			$overrides = $settings['plugin_overrides'] ?? array();
			$is_target = ( 'theme' === $target['type'] )
				|| ( false !== stripos( $target['id'], 'neonews' ) )
				|| ( false !== stripos( $target['id'], 'demo-importer' ) )
				|| isset( $overrides[ $target['id'] ] );
			if ( ! $is_target ) {
				$result['skipped']++;
				continue;
			}

			if ( ! is_writable( $target['path'] ) ) {
				$result['errors'][] = sprintf(
					/* translators: %s: file path */
					__( 'Not writable: %s', 'neonews-rebrand' ),
					$target['path']
				);
				continue;
			}

			$content = file_get_contents( $target['path'] ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			if ( false === $content ) {
				$result['errors'][] = $target['path'];
				continue;
			}

			$new_content = self::patch_header_block( $content, $target, $settings );
			if ( $new_content === $content ) {
				$result['skipped']++;
				continue;
			}

			if ( ! self::store_backup( $target['path'], $content ) ) {
				$result['errors'][] = sprintf(
					/* translators: %s: file path */
					__( 'Backup failed: %s', 'neonews-rebrand' ),
					$target['path']
				);
				continue;
			}

			$written = file_put_contents( $target['path'], $new_content, LOCK_EX ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
			if ( false === $written ) {
				$result['errors'][] = $target['path'];
				continue;
			}

			$result['updated']++;
		}

		return $result;
	}

	/**
	 * Patch header comment block.
	 *
	 * @param string $content  File content.
	 * @param array  $target   Target meta.
	 * @param array  $settings Settings.
	 * @return string
	 */
	private static function patch_header_block( $content, $target, $settings ) {
		$overrides = $settings['plugin_overrides'] ?? array();
		$is_theme  = ( 'theme' === $target['type'] );

		if ( $is_theme ) {
			if ( ! empty( $settings['theme_name'] ) ) {
				$content = self::replace_header_line( $content, 'Theme Name', $settings['theme_name'] );
			}
			if ( ! empty( $settings['theme_description'] ) ) {
				$content = self::replace_header_line( $content, 'Description', $settings['theme_description'] );
			}
		} else {
			$basename = $target['id'];
			if ( isset( $overrides[ $basename ]['name'] ) && '' !== $overrides[ $basename ]['name'] ) {
				$content = self::replace_header_line( $content, 'Plugin Name', $overrides[ $basename ]['name'] );
			} elseif ( self::effective_brand_to_static( $settings ) ) {
				$content = self::replace_header_value_swaps( $content, 'Plugin Name', $settings );
			}
			if ( isset( $overrides[ $basename ]['description'] ) && '' !== $overrides[ $basename ]['description'] ) {
				$content = self::replace_header_line( $content, 'Description', $overrides[ $basename ]['description'] );
			} elseif ( self::effective_brand_to_static( $settings ) ) {
				$content = self::replace_header_value_swaps( $content, 'Description', $settings );
			}
		}

		if ( ! empty( $settings['author_name'] ) ) {
			$key = $is_theme ? 'Author' : 'Author';
			$content = self::replace_header_line( $content, $key, $settings['author_name'] );
		}
		if ( ! empty( $settings['author_uri'] ) ) {
			$content = self::replace_header_line( $content, 'Author URI', $settings['author_uri'] );
		}

		return $content;
	}

	/**
	 * @param array $settings Settings.
	 * @return string
	 */
	private static function effective_brand_to_static( $settings ) {
		return NeoNews_Rebrand_Settings::effective_brand_to( $settings );
	}

	/**
	 * Replace one header line in a PHP/CSS block comment.
	 *
	 * @param string $content File content.
	 * @param string $key     Header key.
	 * @param string $value   New value.
	 * @return string
	 */
	private static function replace_header_line( $content, $key, $value ) {
		$escaped_key = preg_quote( $key, '/' );
		$pattern     = '/^(\s*\*?\s*' . $escaped_key . '\s*:\s*)(.+)$/m';
		if ( preg_match( $pattern, $content ) ) {
			return preg_replace(
				$pattern,
				'$1' . self::sanitize_header_value( $value ),
				$content,
				1
			);
		}

		if ( preg_match( '/^(\/\*\*.*?)(\n\s*\*\/)/ms', $content, $m ) ) {
			$insert = $m[1] . "\n * " . $key . ': ' . self::sanitize_header_value( $value ) . $m[2];
			return preg_replace( '/^\/\*\*.*?\n\s*\*\//ms', $insert, $content, 1 );
		}

		return $content;
	}

	/**
	 * Swap brand tokens in an existing header line value.
	 *
	 * @param string $content  Content.
	 * @param string $key      Header key.
	 * @param array  $settings Settings.
	 * @return string
	 */
	private static function replace_header_value_swaps( $content, $key, $settings ) {
		$escaped_key = preg_quote( $key, '/' );
		$pattern     = '/^(\s*\*?\s*' . $escaped_key . '\s*:\s*)(.+)$/m';
		if ( ! preg_match( $pattern, $content, $m ) ) {
			return $content;
		}
		$val = $m[2];
		foreach ( NeoNews_Rebrand_Settings::get_string_replacements() as $pair ) {
			$val = str_replace( $pair['from'], $pair['to'], $val );
		}
		return preg_replace( $pattern, '$1' . trim( $val ), $content, 1 );
	}

	/**
	 * @param string $value Value.
	 * @return string
	 */
	private static function sanitize_header_value( $value ) {
		$value = str_replace( array( "\r", "\n" ), ' ', (string) $value );
		return trim( $value );
	}

	/**
	 * Store file backup before write.
	 *
	 * @param string $path    Absolute path.
	 * @param string $content Original content.
	 * @return bool
	 */
	public static function store_backup( $path, $content ) {
		$backups = get_option( NEONEWS_REBRAND_BACKUP_OPTION, array() );
		if ( ! is_array( $backups ) ) {
			$backups = array();
		}
		$key = md5( $path );
		$backups[ $key ] = array(
			'path'    => $path,
			'content' => $content,
			'time'    => time(),
		);
		$backups = array_slice( $backups, -40, null, true );
		return update_option( NEONEWS_REBRAND_BACKUP_OPTION, $backups, false );
	}

	/**
	 * Restore all stored backups.
	 *
	 * @return array{restored:int,errors:array}
	 */
	public static function restore_all_backups() {
		$out = array(
			'restored' => 0,
			'errors'   => array(),
		);
		$backups = get_option( NEONEWS_REBRAND_BACKUP_OPTION, array() );
		if ( ! is_array( $backups ) || empty( $backups ) ) {
			return $out;
		}

		foreach ( $backups as $row ) {
			$path = $row['path'] ?? '';
			if ( ! $path || ! file_exists( dirname( $path ) ) ) {
				continue;
			}
			if ( ! is_writable( $path ) && file_exists( $path ) ) {
				$out['errors'][] = $path;
				continue;
			}
			$ok = file_put_contents( $path, $row['content'], LOCK_EX ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
			if ( false === $ok ) {
				$out['errors'][] = $path;
				continue;
			}
			$out['restored']++;
		}

		delete_option( NEONEWS_REBRAND_BACKUP_OPTION );
		return $out;
	}

	/**
	 * List backup entries for admin UI.
	 *
	 * @return array
	 */
	public static function list_backups() {
		$backups = get_option( NEONEWS_REBRAND_BACKUP_OPTION, array() );
		return is_array( $backups ) ? $backups : array();
	}
}