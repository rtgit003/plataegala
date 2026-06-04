<?php
/**
 * Plugin Name: PlataEGALA
 * Description: Add more functionalities for the theme plataegala.
 *
 * Version: 1.0.0
 * Author: Pascaru Sergiu
 * Author URI: https://github.com/pascarel
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: plataegala
 */

// If this file is called directly, abort.
if (!defined('WPINC')) {
    die;
}

// Define plugin constants
define('PLATAEGALA_PLUGIN_VERSION', '1.0.0');
define('PLATAEGALA_PLUGIN_PATH', plugin_dir_path(__FILE__));
define('PLATAEGALA_PLUGIN_URL', plugin_dir_url(__FILE__));

/**
 * The code that runs during plugin activation.
 */
function activate_plataegala_plugin()
{
    require_once PLATAEGALA_PLUGIN_PATH . 'includes/class-activator.php';
    PLATAEGALA_PLUGIN_Activator::activate();
}

/**
 * The code that runs during plugin deactivation.
 */
function deactivate_plataegala_plugin()
{
    require_once PLATAEGALA_PLUGIN_PATH . 'includes/class-deactivator.php';
    PLATAEGALA_PLUGIN_Deactivator::deactivate();
}

register_activation_hook(__FILE__, 'activate_plataegala_plugin');
register_deactivation_hook(__FILE__, 'deactivate_plataegala_plugin');

/**
 * The core plugin class.
 */
require PLATAEGALA_PLUGIN_PATH . 'includes/class-plataegala-plugin.php';

/**
 * Begins execution of the plugin.
 */
function run_plataegala_plugin()
{
    $plugin = new PLATAEGALA_PLUGIN();
    $plugin->run();
}

run_plataegala_plugin();