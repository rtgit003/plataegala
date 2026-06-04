<?php
/**
 * Fired during plugin deactivation.
 */
class PLATAEGALA_PLUGIN_Deactivator {

    /**
     * Code to run during plugin deactivation.
     */
    public static function deactivate() {
        // Add deactivation code here

        // Only flush rewrite rules on deactivation
        flush_rewrite_rules();

        // Clear any scheduled cron events if you have any
        // wp_clear_scheduled_hook('your_cron_hook_name');

        error_log('PLATAEGALA Plugin deactivated.');
    }
}