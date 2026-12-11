<?php
/**
 * The core plugin class.
 */
class PLATAEGALA_PLUGIN {

    /**
     * The loader that's responsible for maintaining and registering all hooks.
     */
    protected $loader;

    /**
     * The unique identifier of this plugin.
     */
    protected $plugin_name;

    /**
     * The current version of the plugin.
     */
    protected $version;

    /**
     * Define the core functionality of the plugin.
     */
    public function __construct() {
        $this->version = PLATAEGALA_PLUGIN_VERSION;
        $this->plugin_name = 'plataegala-plugin';

        $this->load_dependencies();
        $this->define_admin_hooks();
        $this->define_public_hooks();
    }

    /**
     * Load the required dependencies for this plugin.
     */
    private function load_dependencies() {
        require_once PLATAEGALA_PLUGIN_PATH . 'includes/class-loader.php';
        require_once PLATAEGALA_PLUGIN_PATH . 'admin/class-admin.php';
        require_once PLATAEGALA_PLUGIN_PATH . 'public/class-public.php';
        require_once PLATAEGALA_PLUGIN_PATH . 'admin/options-page.php';
        require_once PLATAEGALA_PLUGIN_PATH . 'includes/file-importer-handlers.php';
        require_once PLATAEGALA_PLUGIN_PATH . 'includes/disable-comments.php';
        require_once PLATAEGALA_PLUGIN_PATH . 'includes/cf7-bot-protection.php';
        require_once PLATAEGALA_PLUGIN_PATH . 'includes/stats-tracker.php';
        require_once PLATAEGALA_PLUGIN_PATH . 'includes/cookie-banner.php';
        require_once PLATAEGALA_PLUGIN_PATH . 'includes/dashboard-widget.php';
        require_once PLATAEGALA_PLUGIN_PATH . 'includes/admin-branding.php';
        require_once PLATAEGALA_PLUGIN_PATH . 'includes/consent-log.php';
        require_once PLATAEGALA_PLUGIN_PATH . 'includes/gtm-consent-gate.php';

        $this->loader = new PLATAEGALA_PLUGIN_Loader();
    }

    /**
     * Register all of the hooks related to the admin area functionality.
     */
    private function define_admin_hooks() {
        $plugin_admin = new PLATAEGALA_PLUGIN_Admin($this->get_plugin_name(), $this->get_version());

        $this->loader->add_action('admin_enqueue_scripts', $plugin_admin, 'enqueue_styles');
        $this->loader->add_action('admin_enqueue_scripts', $plugin_admin, 'enqueue_scripts');
        $this->loader->add_action('admin_menu', $plugin_admin, 'register_settings_page'); // Register settings page
        $this->loader->add_action('admin_menu', $plugin_admin, 'cleanup_admin_menu', 999); // Strip auto-mirror submenu + neutralize parent link
        $this->loader->add_action('admin_head', $plugin_admin, 'admin_menu_no_click_js'); // Prevent click on parent label
        $this->loader->add_action('admin_init', $plugin_admin, 'create_plataegala_db_table'); // Create table
        $this->loader->add_action('admin_init', $plugin_admin, 'create_plataegala_db_table_ru'); // Create table for russian language
        $this->loader->add_action('admin_init', $plugin_admin, 'create_plataegala_db_table_en'); // Create table for english language
        $this->loader->add_action('init', $plugin_admin, 'register_cpt_activitati_economice'); // Register custom post type
    }

    /**
     * Register all of the hooks related to the public-facing functionality.
     */
    private function define_public_hooks() {
        $plugin_public = new PLATAEGALA_PLUGIN_Public($this->get_plugin_name(), $this->get_version());

        $this->loader->add_action('wp_enqueue_scripts', $plugin_public, 'enqueue_styles');
        $this->loader->add_action('wp_enqueue_scripts', $plugin_public, 'enqueue_scripts');
    }

    /**
     * Run the loader to execute all of the hooks with WordPress.
     */
    public function run() {
        $this->loader->run();
    }

    /**
     * The name of the plugin.
     */
    public function get_plugin_name() {
        return $this->plugin_name;
    }

    /**
     * The reference to the class that orchestrates the hooks.
     */
    public function get_loader() {
        return $this->loader;
    }

    /**
     * Retrieve the version number of the plugin.
     */
    public function get_version() {
        return $this->version;
    }
}