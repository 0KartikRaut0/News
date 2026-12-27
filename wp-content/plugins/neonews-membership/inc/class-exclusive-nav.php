<?php
/**
 * Exclusive News navigation integration — moved from theme inc/nav-menus.php.
 *
 * Registers the Exclusive nav item in primary menus, filters it at render time
 * based on the show_exclusive_nav_link setting, and provides the HTML label helper.
 *
 * @package NeoNews_Membership
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// -------------------------------------------------------------------------
// Label helper
// -------------------------------------------------------------------------

if ( ! function_exists( 'neonews_get_exclusive_nav_label' ) ) {
    /**
     * Exclusive page menu label with star icon markup.
     *
     * @return string
     */
    function neonews_get_exclusive_nav_label() {
        return '<span class="nn-nav-premium-label"><span class="nn-nav-star" aria-hidden="true">★</span> ' . esc_html__( 'Exclusive', 'neonews-membership' ) . '</span>';
    }
}

// -------------------------------------------------------------------------
// Sync helpers (called on activation / upgrade / settings save)
// -------------------------------------------------------------------------

if ( ! function_exists( 'neonews_sync_exclusive_nav_item' ) ) {
    /**
     * Add or update (or remove) the Exclusive menu item in a nav menu.
     *
     * @param int $menu_id Menu term ID.
     */
    function neonews_sync_exclusive_nav_item( $menu_id ) {
        // If the nav link has been disabled from Master Control, remove it and bail.
        $show = true;
        if ( class_exists( 'NeoNews_Membership' ) ) {
            $show = (bool) NeoNews_Membership::get_settings( 'show_exclusive_nav_link' );
        }

        if ( ! $show ) {
            $page_id = function_exists( 'neonews_membership_get_exclusive_page_id' ) ? neonews_membership_get_exclusive_page_id() : 0;
            if ( $page_id ) {
                $existing_id = function_exists( 'neonews_find_nav_item_by_page' ) ? neonews_find_nav_item_by_page( $menu_id, $page_id ) : 0;
                if ( $existing_id ) {
                    wp_delete_post( $existing_id, true );
                }
            }
            return;
        }

        $page_id = 0;
        if ( function_exists( 'neonews_membership_get_exclusive_page_id' ) ) {
            $page_id = neonews_membership_get_exclusive_page_id();
        }
        if ( ! $page_id && function_exists( 'neonews_membership_ensure_exclusive_page' ) ) {
            $page_id = neonews_membership_ensure_exclusive_page();
        }
        if ( ! $page_id ) {
            return;
        }

        $existing_id = function_exists( 'neonews_find_nav_item_by_page' ) ? neonews_find_nav_item_by_page( $menu_id, $page_id ) : 0;
        $position    = function_exists( 'neonews_get_nav_insert_position_after_home' ) ? neonews_get_nav_insert_position_after_home( $menu_id ) : 2;

        $args = array(
            'menu-item-title'     => neonews_get_exclusive_nav_label(),
            'menu-item-object'    => 'page',
            'menu-item-object-id' => $page_id,
            'menu-item-type'      => 'post_type',
            'menu-item-status'    => 'publish',
            'menu-item-position'  => $position,
            'menu-item-classes'   => 'nn-nav-exclusive nn-nav-premium-item',
        );

        wp_update_nav_menu_item( $menu_id, $existing_id ? $existing_id : 0, $args );
    }
}

// -------------------------------------------------------------------------
// Runtime filters (always active while plugin is loaded)
// -------------------------------------------------------------------------

/**
 * Hide exclusive nav item at render time when the setting is off.
 * This takes effect immediately without needing to re-save the menu.
 *
 * @param array $items Nav menu items.
 * @return array
 */
function neonews_membership_filter_exclusive_nav_items( $items ) {
    if ( ! class_exists( 'NeoNews_Membership' ) ) {
        return $items;
    }
    if ( NeoNews_Membership::get_settings( 'show_exclusive_nav_link' ) ) {
        return $items; // visible — no change.
    }
    foreach ( $items as $key => $item ) {
        if ( ! empty( $item->classes ) && in_array( 'nn-nav-exclusive', (array) $item->classes, true ) ) {
            unset( $items[ $key ] );
        }
    }
    return array_values( $items );
}
add_filter( 'wp_nav_menu_objects', 'neonews_membership_filter_exclusive_nav_items' );

/**
 * Allow HTML in exclusive nav menu title (renders the star + label HTML correctly).
 *
 * @param string $title Menu item title.
 * @param object $item  Menu item.
 * @return string
 */
function neonews_membership_nav_menu_allow_exclusive_html( $title, $item ) {
    if ( ! empty( $item->classes ) && in_array( 'nn-nav-exclusive', (array) $item->classes, true ) ) {
        return neonews_get_exclusive_nav_label();
    }
    return $title;
}
add_filter( 'nav_menu_item_title', 'neonews_membership_nav_menu_allow_exclusive_html', 10, 2 );
