<?php
/**
 * The public-facing functionality of the plugin.
 */
class PLATAEGALA_PLUGIN_Public {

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
     * Register the stylesheets for the public-facing side of the site.
     */
    public function enqueue_styles() {
        wp_enqueue_style($this->plugin_name, PLATAEGALA_PLUGIN_URL . 'public/css/public.css', array(), $this->version, 'all');
    }

    /**
     * Register the JavaScript for the public-facing side of the site.
     */
    public function enqueue_scripts() {
        wp_enqueue_script($this->plugin_name, PLATAEGALA_PLUGIN_URL . 'public/js/public.js', array('jquery'), $this->version, false);
    }
}

/**
 * Get the language-specific functions table name based on WPML current language.
 * Falls back to the RO (default) table.
 */
if( !function_exists('plataegala_get_functions_table') ) {
    function plataegala_get_functions_table(): string
    {
        global $wpdb;
        $lang = defined('ICL_LANGUAGE_CODE') ? ICL_LANGUAGE_CODE : ( apply_filters('wpml_current_language', null) ?: 'ro' );
        $suffix = '';
        if ( $lang === 'ru' ) {
            $suffix = '_ru';
        } elseif ( $lang === 'en' ) {
            $suffix = '_en';
        }
        return $wpdb->prefix . 'plataegala_public_functions' . $suffix;
    }
}

/**
 * Get all functions from database
 *
 * @return void
 */
if( !function_exists('plataegala_get_public_functions') ) {
    function plataegala_get_public_functions(): void
    {
        global $wpdb;
        $table_name = plataegala_get_functions_table();

        // Get all functions from database
        $functions = $wpdb->get_results("SELECT id, name FROM $table_name ORDER BY name ASC");
        if( $functions ) :
        echo '<select name="function_group[]" class="function-group form-select" required>';
        echo '<option value=""></option>';
            foreach ($functions as $function) {
                echo '<option value="' . esc_html($function->id . ' - ' . $function->name) . '">';
                echo esc_html($function->id . ' - ' . $function->name);
                echo '</option>';
            }
        echo '</select>';
        endif;
    }
}

/**
 * AJAX handler for Select2 search
 */
function plataegala_search_functions() {
    global $wpdb;

    // Check nonce for security
    check_ajax_referer('salary_calc_nonce', 'nonce');

    $table_name = plataegala_get_functions_table();

    // Get search term
    $search = isset($_GET['q']) ? sanitize_text_field($_GET['q']) : '';

    // Get page number for pagination
    $page = isset($_GET['page']) ? intval($_GET['page']) : 1;
    if ($page < 1) {
        $page = 1;
    }
    $per_page = 30; // Results per page
    $offset = ($page - 1) * $per_page;

    // Cache key (includes search + page + language so each language has its own cache)
    $lang_for_cache = defined('ICL_LANGUAGE_CODE') ? ICL_LANGUAGE_CODE : ( apply_filters('wpml_current_language', null) ?: 'ro' );
    $cache_key = 'plataegala_fn_search_' . md5($search . '|' . $page . '|' . $lang_for_cache);
    $cached = get_transient($cache_key);
    if ($cached !== false) {
        wp_send_json($cached);
    }

    // Build query
    if (!empty($search)) {
        $sql = $wpdb->prepare(
            "SELECT id, name FROM $table_name
            WHERE id LIKE %s OR name LIKE %s
            ORDER BY name ASC
            LIMIT %d OFFSET %d",
            '%' . $wpdb->esc_like($search) . '%',
            '%' . $wpdb->esc_like($search) . '%',
            $per_page,
            $offset
        );
    } else {
        $sql = $wpdb->prepare(
            "SELECT id, name FROM $table_name
            ORDER BY name ASC
            LIMIT %d OFFSET %d",
            $per_page,
            $offset
        );
    }

    $functions = $wpdb->get_results($sql);

    // Count total results for pagination
    if (!empty($search)) {
        $count_sql = $wpdb->prepare(
            "SELECT COUNT(*) FROM $table_name
            WHERE id LIKE %s OR name LIKE %s",
            '%' . $wpdb->esc_like($search) . '%',
            '%' . $wpdb->esc_like($search) . '%'
        );
    } else {
        $count_sql = "SELECT COUNT(*) FROM $table_name";
    }

    $total = (int) $wpdb->get_var($count_sql);

    // Format results for Select2
    $results = array();
    if ($functions) {
        foreach ($functions as $function) {
            $results[] = array(
                'id' => $function->id . ' - ' . $function->name,
                'text' => $function->id . ' - ' . $function->name
            );
        }
    }

    $response = array(
        'results' => $results,
        'pagination' => array(
            'more' => ($offset + $per_page) < $total
        )
    );

    // Cache for 1 hour — invalidated on import (see plataegala_clear_functions_cache)
    set_transient($cache_key, $response, HOUR_IN_SECONDS);

    // Return JSON response
    wp_send_json($response);
}

/**
 * Clear all cached search results. Call after importing/modifying the functions table.
 */
if( !function_exists('plataegala_clear_functions_cache') ) {
    function plataegala_clear_functions_cache(): void {
        global $wpdb;
        $wpdb->query(
            "DELETE FROM {$wpdb->options} WHERE option_name LIKE '\\_transient\\_plataegala\\_fn\\_search\\_%' OR option_name LIKE '\\_transient\\_timeout\\_plataegala\\_fn\\_search\\_%'"
        );
    }
}

// Register AJAX handlers for both logged in and non-logged in users
add_action('wp_ajax_plataegala_search_functions', 'plataegala_search_functions');
add_action('wp_ajax_nopriv_plataegala_search_functions', 'plataegala_search_functions');

/**
 * Authoritative gettext override for the 'plataegala' theme text domain.
 *
 * Reads translations LIVE from the WPML String Translation tables so that
 * anything the client edits under WPML → String Translation (context
 * "plataegala") shows up immediately — no dependency on regenerating .mo
 * files. All completed translations for the current language are loaded once
 * per request into a static map.
 *
 * Runs at priority 20 — after WPML's own gettext filter (priority 10) — so it
 * has the final say for our domain.
 */
if ( ! function_exists( 'plataegala_gettext_override' ) ) {
	function plataegala_get_st_map( $lang ) {
		static $maps = array(); // lang => [ source => translation ]
		if ( isset( $maps[ $lang ] ) ) {
			return $maps[ $lang ];
		}

		// Per-request object cache to avoid repeating the query.
		$cache_key = 'plataegala_st_map_' . $lang;
		$cached    = wp_cache_get( $cache_key, 'plataegala' );
		if ( is_array( $cached ) ) {
			$maps[ $lang ] = $cached;
			return $cached;
		}

		global $wpdb;
		$map  = array();
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT s.value AS src, t.value AS tr
				 FROM {$wpdb->prefix}icl_strings s
				 JOIN {$wpdb->prefix}icl_string_translations t ON t.string_id = s.id
				 WHERE s.context = %s AND t.language = %s AND t.status = 10 AND t.value <> ''",
				'plataegala', $lang
			)
		);
		if ( $rows ) {
			foreach ( $rows as $r ) {
				$map[ $r->src ] = $r->tr;
			}
		}

		wp_cache_set( $cache_key, $map, 'plataegala', 12 * HOUR_IN_SECONDS );
		$maps[ $lang ] = $map;
		return $map;
	}

	function plataegala_gettext_override( $translation, $text, $domain ) {
		if ( $domain !== 'plataegala' ) {
			return $translation;
		}

		$lang = ( apply_filters( 'wpml_current_language', null ) )
			?: ( defined( 'ICL_LANGUAGE_CODE' ) ? ICL_LANGUAGE_CODE : 'ro' );

		// Romanian is the source language — nothing to override.
		if ( ! $lang || strpos( $lang, 'ro' ) === 0 ) {
			return $translation;
		}

		$map = plataegala_get_st_map( $lang );
		if ( isset( $map[ $text ] ) && $map[ $text ] !== '' ) {
			return $map[ $text ];
		}

		return $translation;
	}
	add_filter( 'gettext', 'plataegala_gettext_override', 20, 3 );
}


