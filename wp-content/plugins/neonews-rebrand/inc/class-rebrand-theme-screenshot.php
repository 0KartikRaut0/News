<?php
/**
 * Theme screenshot upload and apply to theme directory.
 *
 * @package NeoNews_Rebrand
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Theme screenshot helper.
 */
class NeoNews_Rebrand_Theme_Screenshot {

	/**
	 * Allowed screenshot extensions WordPress recognizes.
	 *
	 * @return array
	 */
	public static function allowed_extensions() {
		return array( 'png', 'jpg', 'jpeg', 'gif', 'webp' );
	}

	/**
	 * Active theme directory (parent if child theme).
	 *
	 * @return string
	 */
	public static function theme_dir() {
		return get_template_directory();
	}

	/**
	 * Theme stylesheet slug for matching in themes list.
	 *
	 * @return string
	 */
	public static function theme_stylesheet() {
		return get_stylesheet();
	}

	/**
	 * URL for attachment to use as screenshot preview.
	 *
	 * @param int $attachment_id Attachment ID.
	 * @return string
	 */
	public static function get_attachment_preview_url( $attachment_id ) {
		$attachment_id = absint( $attachment_id );
		if ( ! $attachment_id ) {
			return '';
		}
		$url = wp_get_attachment_image_url( $attachment_id, 'large' );
		if ( $url ) {
			return $url;
		}
		return wp_get_attachment_url( $attachment_id ) ?: '';
	}

	/**
	 * Find existing screenshot file in theme root.
	 *
	 * @return string Empty or absolute path.
	 */
	public static function find_theme_screenshot_path() {
		$dir = self::theme_dir();
		foreach ( self::allowed_extensions() as $ext ) {
			$path = $dir . '/screenshot.' . $ext;
			if ( file_exists( $path ) ) {
				return $path;
			}
		}
		return '';
	}

	/**
	 * Public URL for theme's on-disk screenshot if present.
	 *
	 * @return string
	 */
	public static function get_theme_screenshot_url() {
		$path = self::find_theme_screenshot_path();
		if ( ! $path ) {
			return '';
		}
		$relative = str_replace( WP_CONTENT_DIR, '', $path );
		return content_url( $relative );
	}

	/**
	 * Copy media attachment to theme screenshot file.
	 *
	 * @param int $attachment_id Attachment ID.
	 * @return array{success:bool,message:string}
	 */
	public static function apply_to_theme( $attachment_id ) {
		$attachment_id = absint( $attachment_id );
		if ( ! $attachment_id ) {
			return array(
				'success' => false,
				'message' => __( 'No image selected.', 'neonews-rebrand' ),
			);
		}

		$src = get_attached_file( $attachment_id );
		if ( ! $src || ! file_exists( $src ) ) {
			return array(
				'success' => false,
				'message' => __( 'Could not read the uploaded image.', 'neonews-rebrand' ),
			);
		}

		$dir = self::theme_dir();
		if ( ! is_writable( $dir ) ) {
			return array(
				'success' => false,
				'message' => __( 'Theme folder is not writable.', 'neonews-rebrand' ),
			);
		}

		self::backup_existing_screenshots();

		$ext = strtolower( pathinfo( $src, PATHINFO_EXTENSION ) );
		if ( ! in_array( $ext, self::allowed_extensions(), true ) ) {
			$ext = 'png';
		}

		$dest = $dir . '/screenshot.' . $ext;

		foreach ( self::allowed_extensions() as $old_ext ) {
			$old = $dir . '/screenshot.' . $old_ext;
			if ( file_exists( $old ) && $old !== $dest ) {
				wp_delete_file( $old );
			}
		}

		if ( ! copy( $src, $dest ) ) {
			return array(
				'success' => false,
				'message' => __( 'Could not copy image into the theme folder.', 'neonews-rebrand' ),
			);
		}

		return array(
			'success' => true,
			'message' => sprintf(
				/* translators: %s: filename */
				__( 'Theme thumbnail saved as %s', 'neonews-rebrand' ),
				'screenshot.' . $ext
			),
		);
	}

	/**
	 * Backup any existing screenshot.* files.
	 */
	private static function backup_existing_screenshots() {
		foreach ( self::allowed_extensions() as $ext ) {
			$path = self::theme_dir() . '/screenshot.' . $ext;
			if ( file_exists( $path ) && is_readable( $path ) ) {
				$content = file_get_contents( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
				if ( false !== $content ) {
					NeoNews_Rebrand_File_Writer::store_backup( $path, $content );
				}
			}
		}
	}

	/**
	 * Screenshot URL for themes admin (attachment overrides disk).
	 *
	 * @param array|null $settings Settings.
	 * @return string
	 */
	public static function get_display_screenshot_url( $settings = null ) {
		$settings = $settings ?? NeoNews_Rebrand_Settings::get();
		$id       = absint( $settings['theme_screenshot_id'] ?? 0 );
		if ( $id ) {
			$url = self::get_attachment_preview_url( $id );
			if ( $url ) {
				return $url;
			}
		}
		return self::get_theme_screenshot_url();
	}
}