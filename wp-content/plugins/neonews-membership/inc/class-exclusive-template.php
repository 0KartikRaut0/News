<?php
/**
 * Register the Exclusive News page template from the plugin so it works
 * independently of the theme.
 *
 * Template key: neonews-membership/templates/exclusive.php
 *
 * @package NeoNews_Membership
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * The template key stored in _wp_page_template post-meta.
 */
define( 'NEONEWS_EXCLUSIVE_TEMPLATE_KEY', 'neonews-membership/templates/exclusive.php' );

/**
 * Legacy template key (from the old theme-side registration).
 * Used for backward-compat migration.
 */
define( 'NEONEWS_EXCLUSIVE_TEMPLATE_KEY_LEGACY', 'templates/template-exclusive.php' );

// 1. Register the template in the page template chooser dropdown.
add_filter( 'theme_page_templates', function ( $templates ) {
    $templates[ NEONEWS_EXCLUSIVE_TEMPLATE_KEY ] = __( 'Exclusive News', 'neonews-membership' );
    return $templates;
} );

// 2. Load the plugin template file when a page uses our key.
add_filter( 'template_include', function ( $template ) {
    if ( ! is_page() ) {
        return $template;
    }

    $page_template = get_post_meta( get_the_ID(), '_wp_page_template', true );

    if ( NEONEWS_EXCLUSIVE_TEMPLATE_KEY === $page_template ) {
        $plugin_tpl = NEONEWS_MEMBERSHIP_DIR . 'templates/exclusive.php';
        if ( file_exists( $plugin_tpl ) ) {
            return $plugin_tpl;
        }
    }

    return $template;
} );
