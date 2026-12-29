<?php
/**
 * Uninstall Metronet Tag Manager.
 *
 * @package Metronet_Tag_Manager
 */

if ( ! defined( 'ABSPATH' ) && ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit();
}

global $wpdb;

delete_site_option( 'metronet_tag_manager' );
delete_option( 'metronet_tag_manager' );
delete_site_option( 'metronet_tag_manager_ai_key' );
delete_option( 'metronet_tag_manager_ai_key' );
delete_site_transient( 'metronet_tag_manager_admin_notice' );
delete_transient( 'metronet_tag_manager_admin_notice' );

$wpdb->query( $wpdb->prepare( "DELETE FROM $wpdb->postmeta WHERE meta_key = %s", '_gtm_vars' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
$wpdb->query( $wpdb->prepare( "DELETE FROM $wpdb->postmeta WHERE meta_key = %s", '_mtm_disable_gtm' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
$wpdb->query( $wpdb->prepare( "DELETE FROM $wpdb->usermeta WHERE meta_key = %s", 'gtm_body_notice' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
