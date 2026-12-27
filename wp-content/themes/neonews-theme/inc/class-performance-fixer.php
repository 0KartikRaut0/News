<?php
/**
 * AI-powered performance optimizer for theme code.
 *
 * @package NeoNews
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Performance fixer engine.
 */
class NeoNews_Performance_Fixer {

    /**
     * Optimize theme scripts and styles loading.
     *
     * @return bool
     */
    public static function optimize_theme_code() {
        $perf_file = NEONEWS_THEME_DIR . '/inc/performance.php';
        if ( ! file_exists( $perf_file ) || ! is_writable( $perf_file ) ) {
            return false;
        }

        $content = file_get_contents( $perf_file );
        $original = $content;

        // Optimization 1: Add more scripts to defer list in performance.php
        if ( strpos( $content, "'neonews-main'," ) !== false && strpos( $content, "'neonews-navigation'," ) === false ) {
            $content = str_replace( "'neonews-main',", "'neonews-main',\n        'neonews-navigation',", $content );
        }

        if ( $content !== $original ) {
            file_put_contents( $perf_file, $content, LOCK_EX );
        }

        // Optimization 2: Move some scripts to footer in functions.php
        $functions_file = NEONEWS_THEME_DIR . '/functions.php';
        if ( file_exists( $functions_file ) && is_writable( $functions_file ) ) {
            $f_content = file_get_contents( $functions_file );
            $f_original = $f_content;
            
            $f_content = str_replace( "wp_enqueue_script( 'comment-reply' );", "wp_enqueue_script( 'comment-reply', '', array(), false, true );", $f_content );
            
            if ( $f_content !== $f_original ) {
                file_put_contents( $functions_file, $f_content, LOCK_EX );
            }
        }

        return true;
    }
}
