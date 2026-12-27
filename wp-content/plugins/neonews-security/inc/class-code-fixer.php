<?php
/**
 * AI-powered code fixer for security vulnerabilities.
 *
 * @package NeoNews_Security
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Code fixer engine.
 */
class NeoNews_Code_Fixer {

    /**
     * Fix XSS in theme and plugin files.
     *
     * @return bool
     */
    public static function fix_xss_findings() {
        $files = array(
            WP_CONTENT_DIR . '/themes/neonews-theme/inc/newspulse-features.php',
            WP_CONTENT_DIR . '/themes/neonews-theme/single.php',
            WP_CONTENT_DIR . '/plugins/neonews-core/admin/class-analytics-dashboard.php',
            WP_CONTENT_DIR . '/plugins/neonews-newsletter/inc/class-ajax.php',
            WP_CONTENT_DIR . '/plugins/neonews-membership/inc/class-membership-display.php',
        );

        $any_success = false;

        foreach ( $files as $file ) {
            if ( ! file_exists( $file ) || ! is_writable( $file ) ) {
                continue;
            }

            $content = file_get_contents( $file );
            $original = $content;
            
            // Pattern 1: Same line comment
            $pattern1 = '/echo\s+(\$[a-zA-Z_][a-zA-Z0-9_]*);\s*\/\/\s*phpcs:ignore\s+WordPress\.Security\.EscapeOutput\.OutputNotEscaped/i';
            $content = preg_replace( $pattern1, 'echo wp_kses_post( $1 );', $content );

            // Pattern 2: Previous line comment
            $pattern2 = '/\/\/\s*phpcs:ignore\s+WordPress\.Security\.EscapeOutput\.OutputNotEscaped[^\n]*\n\s*echo\s+(\$[a-zA-Z_][a-zA-Z0-9_]*);/i';
            $content = preg_replace( $pattern2, 'echo wp_kses_post( $1 );', $content );

            // Pattern 3: Wrapped in PHP tags on same line
            $pattern3 = '/<\?php\s+echo\s+(\$[a-zA-Z_][a-zA-Z0-9_]*);\s*\/\/\s*phpcs:ignore\s+WordPress\.Security\.EscapeOutput\.OutputNotEscaped\s+\?>/i';
            $content = preg_replace( $pattern3, '<?php echo wp_kses_post( $1 ); ?>', $content );

            if ( $content !== $original ) {
                if ( file_put_contents( $file, $content, LOCK_EX ) ) {
                    $any_success = true;
                }
            }
        }

        return $any_success;
    }
}
