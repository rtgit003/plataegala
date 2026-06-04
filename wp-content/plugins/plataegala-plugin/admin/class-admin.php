<?php
/**
 * The admin-specific functionality of the plugin.
 */
class PLATAEGALA_PLUGIN_Admin {

    /**
     * The ID of this plugin.
     */
    private $plugin_name;

    /**
     * The version of this plugin.
     */
    private $version;

    /**
     * Initialize the class and set its properties.
     */
    public function __construct($plugin_name, $version) {
        $this->plugin_name = $plugin_name;
        $this->version = $version;
    }

    /**
     * Register the stylesheets for the admin area.
     */
    public function enqueue_styles() {
        wp_enqueue_style($this->plugin_name, PLATAEGALA_PLUGIN_URL . 'admin/css/admin.css', array(), $this->version, 'all');
    }

    /**
     * Register the JavaScript for the admin area.
     */
    public function enqueue_scripts() {
        wp_enqueue_script($this->plugin_name, PLATAEGALA_PLUGIN_URL . 'admin/js/admin.js', array('jquery'), $this->version, false);
    }

    /**
     * Register the settings page.
     */
    /**
     * Register the parent "Calculator salarial" menu and its first child
     * "Lista profesiilor". The parent is a non-clickable wrapper; the actual
     * options page is the child. ACF Options sub-page "Setări calculator
     * salarial" hooks under the same parent (see inc/template-functions.php).
     */
    public function register_settings_page(): void
    {
        // Parent wrapper — empty callback, becomes non-clickable via cleanup_admin_menu().
        add_menu_page(
                'Calculator salarial',
                'Calculator salarial',
                'manage_options',
                'pe-calculator-salarial',
                '__return_null',
                'dashicons-calculator',
                20
        );

        // Actual options page, kept under the new parent.
        add_submenu_page(
                'pe-calculator-salarial',
                'Lista profesiilor conform clasificatorului CORM',
                'Lista profesiilor',
                'manage_options',
                'plataegala-options',
                'plataegala_options_page'
        );
    }

    /**
     * Drop the auto-mirror submenu WP adds (the duplicate that points back to
     * the parent slug). The parent slug itself must stay intact — WP uses it
     * to match the submenu group when rendering. Click prevention happens via
     * admin_menu_no_click_js().
     */
    public function cleanup_admin_menu(): void
    {
        global $submenu;

        if ( isset( $submenu['pe-calculator-salarial'] ) ) {
            foreach ( $submenu['pe-calculator-salarial'] as $k => $item ) {
                if ( isset( $item[2] ) && $item[2] === 'pe-calculator-salarial' ) {
                    unset( $submenu['pe-calculator-salarial'][ $k ] );
                }
            }
        }
    }

    /**
     * Prevent the parent label from triggering navigation on click.
     */
    public function admin_menu_no_click_js(): void
    {
        ?>
        <style>
            #toplevel_page_pe-calculator-salarial > a.menu-top { cursor: default; }
        </style>
        <script>
        document.addEventListener('DOMContentLoaded', function () {
            var link = document.querySelector('#toplevel_page_pe-calculator-salarial > a.menu-top');
            if (link) {
                link.addEventListener('click', function (e) { e.preventDefault(); });
            }
        });
        </script>
        <?php
    }

    /**
     * Register the custom post type.
     */
    public function register_cpt_activitati_economice(): void
    {
        $labels = array(
                'name' => _x('Statistici', 'Post Type General Name', THEME_DOMAIN),
                'singular_name' => _x('Activitate Economică', 'Post Type Singular Name', THEME_DOMAIN),
                'menu_name' => __('Statistici', THEME_DOMAIN),
                'name_admin_bar' => __('Activitate Economică', THEME_DOMAIN),
                'archives' => __('Arhive Activități', THEME_DOMAIN),
                'attributes' => __('Atribute Activitate', THEME_DOMAIN),
                'parent_item_colon' => __('Activitate Părinte:', THEME_DOMAIN),
                'all_items' => __('Toate Activitățile', THEME_DOMAIN),
                'add_new_item' => __('Adaugă Activitate', THEME_DOMAIN),
                'add_new' => __('Adaugă Nouă', THEME_DOMAIN),
                'new_item' => __('Activitate Nouă', THEME_DOMAIN),
                'edit_item' => __('Editează Activitatea', THEME_DOMAIN),
                'update_item' => __('Actualizează Activitatea', THEME_DOMAIN),
                'view_item' => __('Vezi Activitatea', THEME_DOMAIN),
                'view_items' => __('Vezi Activitățile', THEME_DOMAIN),
                'search_items' => __('Caută Activitate', THEME_DOMAIN),
                'not_found' => __('Nu s-au găsit activități', THEME_DOMAIN),
                'not_found_in_trash' => __('Nu s-au găsit activități în coș', THEME_DOMAIN),
                'featured_image' => __('Imagine Reprezentativă', THEME_DOMAIN),
                'set_featured_image' => __('Setează imaginea reprezentativă', THEME_DOMAIN),
                'remove_featured_image' => __('Elimină imaginea reprezentativă', THEME_DOMAIN),
                'use_featured_image' => __('Folosește ca imagine reprezentativă', THEME_DOMAIN),
                'insert_into_item' => __('Inserează în activitate', THEME_DOMAIN),
                'uploaded_to_this_item' => __('Încărcat pentru această activitate', THEME_DOMAIN),
                'items_list' => __('Lista activități', THEME_DOMAIN),
                'items_list_navigation' => __('Navigare listă activități', THEME_DOMAIN),
                'filter_items_list' => __('Filtrează lista activități', THEME_DOMAIN),
        );

        $args = array(
                'label' 		=> __('Activitate Economică', THEME_DOMAIN),
                'description' 	=> __('Activități economice ale companiei', THEME_DOMAIN),
                'labels' 		=> $labels,
                'supports' 		=> array('title'),
                'hierarchical'  => false,
                'public' 		=> false,
                'show_ui' 		=> true,
                'show_in_menu'  => true,
                'menu_position' => 20,
                'menu_icon'     => 'data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMzIiIGhlaWdodD0iMzIiIHZpZXdCb3g9IjAgMCAzMiAzMiIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48cGF0aCBkPSJNNS42NjY1IDIuNjY2NjNDNC4wMjE1IDIuNjY2NjMgMi42NjY1IDQuMDIxNjMgMi42NjY1IDUuNjY2NjNWMjNDMi42NjY1IDI0LjY0NSA0LjAyMTUgMjYgNS42NjY1IDI2SDIyLjk5OThDMjQuNjQ0OCAyNiAyNS45OTk4IDI0LjY0NSAyNS45OTk4IDIzVjUuNjY2NjNDMjUuOTk5OCA0LjAyMTYzIDI0LjY0NDggMi42NjY2MyAyMi45OTk4IDIuNjY2NjNINS42NjY1Wk01LjY2NjUgNC42NjY2M0gyMi45OTk4QzIzLjU2NDIgNC42NjY2MyAyMy45OTk4IDUuMTAyMjkgMjMuOTk5OCA1LjY2NjYzVjIzQzIzLjk5OTggMjMuNTY0MyAyMy41NjQyIDI0IDIyLjk5OTggMjRINS42NjY1QzUuMTAyMTcgMjQgNC42NjY1IDIzLjU2NDMgNC42NjY1IDIzVjUuNjY2NjNDNC42NjY1IDUuMTAyMjkgNS4xMDIxNyA0LjY2NjYzIDUuNjY2NSA0LjY2NjYzWk0yNy4zMzMyIDYuMTgzNTVWMjMuNjY2NkMyNy4zMzMyIDI1LjY4OCAyNS42ODg1IDI3LjMzMzMgMjMuNjY2NSAyNy4zMzMzSDYuMTgzNDNDNi41OTc0MyAyOC40OTQ2IDcuNjk3ODQgMjkuMzMzMyA4Ljk5OTg0IDI5LjMzMzNIMjMuNjY2NUMyNi43OTEyIDI5LjMzMzMgMjkuMzMzMiAyNi43OTEzIDI5LjMzMzIgMjMuNjY2NlY4Ljk5OTk2QzI5LjMzMzIgNy42OTc5NiAyOC40OTQ1IDYuNTk4MjIgMjcuMzMzMiA2LjE4MzU1Wk0xOC45ODAzIDkuOTkwODRDMTguNzIwNiA5Ljk5ODQxIDE4LjQ3NCAxMC4xMDY4IDE4LjI5MjggMTAuMjkyOUwxMi45OTk4IDE1LjU4NTlMMTEuMDQwMiAxMy42MjYzQzEwLjk0ODEgMTMuNTMwMyAxMC44Mzc3IDEzLjQ1MzcgMTAuNzE1NiAxMy40MDA5QzEwLjU5MzQgMTMuMzQ4MSAxMC40NjIgMTMuMzIwMiAxMC4zMjkgMTMuMzE4OUMxMC4xOTU5IDEzLjMxNzUgMTAuMDYzOSAxMy4zNDI3IDkuOTQwNzcgMTMuMzkzQzkuODE3NiAxMy40NDMzIDkuNzA1NjkgMTMuNTE3NyA5LjYxMTYyIDEzLjYxMTdDOS41MTc1NCAxMy43MDU4IDkuNDQzMTggMTMuODE3NyA5LjM5Mjg5IDEzLjk0MDlDOS4zNDI2IDE0LjA2NDEgOS4zMTczOSAxNC4xOTYgOS4zMTg3NSAxNC4zMjkxQzkuMzIwMSAxNC40NjIxIDkuMzQ3OTggMTQuNTkzNiA5LjQwMDc2IDE0LjcxNTdDOS40NTM1NSAxNC44Mzc4IDkuNTMwMTcgMTQuOTQ4MiA5LjYyNjE0IDE1LjA0MDNMMTIuMjkyOCAxNy43MDdDMTIuNDgwMyAxNy44OTQ1IDEyLjczNDcgMTcuOTk5OCAxMi45OTk4IDE3Ljk5OThDMTMuMjY1IDE3Ljk5OTggMTMuNTE5MyAxNy44OTQ1IDEzLjcwNjkgMTcuNzA3TDE5LjcwNjkgMTEuNzA3QzE5Ljg1MTEgMTEuNTY2NSAxOS45NDk2IDExLjM4NTcgMTkuOTg5NCAxMS4xODgzQzIwLjAyOTMgMTAuOTkwOSAyMC4wMDg2IDEwLjc4NjEgMTkuOTMwMSAxMC42MDA2QzE5Ljg1MTUgMTAuNDE1MiAxOS43MTg5IDEwLjI1NzggMTkuNTQ5NCAxMC4xNDlDMTkuMzggMTAuMDQwMiAxOS4xODE2IDkuOTg1MDUgMTguOTgwMyA5Ljk5MDg0WiIgZmlsbD0iYmxhY2siLz48L3N2Zz4=',
                'show_in_admin_bar' => true,
                'show_in_nav_menus' => false,
                'can_export'  => true,
                'has_archive' => false,
                'exclude_from_search' => true,
                'publicly_queryable'  => false,
                'capability_type' 	  => 'post',
                'show_in_rest' 		  => false,
        );

        register_post_type('activitati_economice', $args);
    }

    /**
     * Create the table for storing public functions in 3 languages.
     */
    public function create_plataegala_db_table() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'plataegala_public_functions';
        $charset_collate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE IF NOT EXISTS $table_name (
        id bigint(20) NOT NULL,
        name varchar(255) NOT NULL,
        PRIMARY KEY (id)
        ) $charset_collate;";

        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }

    public function create_plataegala_db_table_ru() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'plataegala_public_functions_ru';
        $charset_collate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE IF NOT EXISTS $table_name (
        id bigint(20) NOT NULL,
        name varchar(255) NOT NULL,
        PRIMARY KEY (id)
        ) $charset_collate;";

        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }

    public function create_plataegala_db_table_en() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'plataegala_public_functions_en';
        $charset_collate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE IF NOT EXISTS $table_name (
        id bigint(20) NOT NULL,
        name varchar(255) NOT NULL,
        PRIMARY KEY (id)
        ) $charset_collate;";

        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }
}


// Display the options page with TABS
function plataegala_options_page() {
    // Get current tab
    $current_tab = isset($_GET['tab']) ? sanitize_text_field($_GET['tab']) : 'ro';

    ?>
    <div class="wrap">
        <h1><?php echo esc_html(get_admin_page_title()); ?></h1>

        <!-- Tab Navigation -->
        <h2 class="nav-tab-wrapper">
            <a href="?page=plataegala-options&tab=ro" class="nav-tab <?php echo $current_tab === 'ro' ? 'nav-tab-active' : ''; ?>">
                🇷🇴 Română
            </a>
            <a href="?page=plataegala-options&tab=en" class="nav-tab <?php echo $current_tab === 'en' ? 'nav-tab-active' : ''; ?>">
                🇬🇧 English
            </a>
            <a href="?page=plataegala-options&tab=ru" class="nav-tab <?php echo $current_tab === 'ru' ? 'nav-tab-active' : ''; ?>">
                🇷🇺 Русский
            </a>
        </h2>

        <!-- Tab Content -->
        <form method="post" action="options.php" enctype="multipart/form-data">
            <?php
            settings_fields('plataegala_options_group');

            // Display content based on active tab
            if ($current_tab === 'ro') {
                do_settings_sections('plataegala-options-ro');
            } elseif ($current_tab === 'en') {
                do_settings_sections('plataegala-options-en');
            } elseif ($current_tab === 'ru') {
                do_settings_sections('plataegala-options-ru');
            }

            wp_nonce_field('plataegala_import', 'plataegala_import_nonce');
            submit_button();
            ?>
        </form>
    </div>

    <style>
        .nav-tab-wrapper {
            margin-bottom: 20px;
        }
        .form-table th {
            width: 300px;
        }
        .form-table td {
            padding: 20px 10px;
        }
        h2.nav-tab-wrapper {
            border-bottom: 1px solid #c3c4c7;
            padding-bottom: 0;
            line-height: inherit;
        }
        .nav-tab {
            font-size: 15px;
            padding: 8px 15px;
        }
    </style>
    <?php
}


/**
 * Adaugă meta tag noindex pentru activitățile economice
 */
function noindex_activitati_economice()
{
    if (is_singular('activitati_economice')) {
        echo '<meta name="robots" content="noindex, nofollow">' . "\n";
    }
}

add_action('wp_head', 'noindex_activitati_economice', 1);