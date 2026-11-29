<?php
/**
 * Uninstall routine for Cross-posting Cards
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

/**
 * Delete plugin options for a single site.
 */
function cpc_delete_options_for_site() {
    // Opzioni nuove
    delete_option( 'cpc_options' );

    // (Non usate, ma nel caso fossero state salvate separatamente)
    delete_option( 'cpc_acf_selectors' );

    // Legacy cleanup
    delete_option( 'ypb_acf_keys' );
    delete_option( 'ypb_options' );
}

if ( function_exists( 'is_multisite' ) && is_multisite() ) {
    global $wpdb;

    $blog_ids = $wpdb->get_col( "SELECT blog_id FROM {$wpdb->blogs}" );
    if ( $blog_ids && is_array( $blog_ids ) ) {
        $current_blog_id = get_current_blog_id();
        foreach ( $blog_ids as $blog_id ) {
            switch_to_blog( (int) $blog_id );
            cpc_delete_options_for_site();
        }
        switch_to_blog( (int) $current_blog_id );
    }
} else {
    cpc_delete_options_for_site();
}
