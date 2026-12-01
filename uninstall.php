<?php
/**
 * WP Charity uninstall routine.
 *
 * Runs only when the plugin is deleted from the Plugins screen (not on deactivation).
 * Removes plugin settings, caches, locks, queued notification jobs, the Volunteer role
 * and the campaign capabilities granted to Administrators and Editors.
 *
 * Kept on purpose: campaign posts, their images, and the campaign IDs stored on
 * WooCommerce order lines. These are donation records; delete campaigns from
 * WP Charity → Campaigns first if they should go too.
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

function cm_uninstall_site() {
    global $wpdb;

    $options = [
        'fxm_members_account_page_id',
        'fxm_accent_background',
        'fxm_accent_text',
        'fxm_cta_background',
        'fxm_cta_text',
        'fxm_notifications_emails',
        'fxm_volunteer_campaign_status',
        'fxm_webhook_ghl',
        'fxm_approval_webhook_ghl',
        'cm_settings',
    ];
    foreach ( $options as $option ) {
        delete_option( $option );
    }

    // Notification locks, and the cached campaign totals (transients and their timeouts).
    $patterns = [
        'cm\_author\_mail\_lock\_%',
        '\_transient\_cm\_summary\_v2\_%',
        '\_transient\_timeout\_cm\_summary\_v2\_%',
        '\_transient\_cm\_campaign\_stats\_%',
        '\_transient\_timeout\_cm\_campaign\_stats\_%',
    ];
    foreach ( $patterns as $pattern ) {
        $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s", $pattern ) );
    }

    // Queued or retrying campaign author emails (WooCommerce Action Scheduler).
    if ( function_exists( 'as_unschedule_all_actions' ) ) {
        as_unschedule_all_actions( 'cm_send_author_donation_notifications', [], 'wp-charity' );
    }

    remove_role( 'volunteer' );

    $caps = [
        'edit_campaign',
        'read_campaign',
        'delete_campaign',
        'edit_campaigns',
        'edit_others_campaigns',
        'edit_private_campaigns',
        'edit_published_campaigns',
        'publish_campaigns',
        'read_private_campaigns',
        'delete_campaigns',
        'delete_private_campaigns',
        'delete_published_campaigns',
        'delete_others_campaigns',
    ];
    foreach ( [ 'administrator', 'editor' ] as $role_name ) {
        $role = get_role( $role_name );
        if ( ! $role ) {
            continue;
        }
        foreach ( $caps as $cap ) {
            $role->remove_cap( $cap );
        }
    }

    wp_cache_flush();
}

if ( is_multisite() ) {
    foreach ( get_sites( [ 'fields' => 'ids', 'number' => 0 ] ) as $site_id ) {
        switch_to_blog( $site_id );
        cm_uninstall_site();
        restore_current_blog();
    }
} else {
    cm_uninstall_site();
}
