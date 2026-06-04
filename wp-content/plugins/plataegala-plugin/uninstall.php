<?php

/**
 * Fired when the plugin is uninstalled.
 */

// If uninstall not called from WordPress, exit
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

global $wpdb;

// Delete the custom database table
$table_name = $wpdb->prefix . 'plataegala_public_functions';
$wpdb->query("DROP TABLE IF EXISTS $table_name");

// Delete plugin options
delete_option('plataegala_options'); // Replace with your actual option name

// For multisite installations
delete_site_option('plataegala_options');

// Delete any transients
delete_transient('plataegala_transient_name'); // If you use any

// Clear any scheduled cron events
//wp_clear_scheduled_hook('plataegala_cron_hook'); // If you have any

// Log uninstallation
error_log('PLATAEGALA Plugin uninstalled and all data removed.');