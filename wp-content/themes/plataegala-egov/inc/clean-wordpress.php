<?php
/**
 * Clean up WordPress default settings
 *
 * @package VinDeAutor
 */

if ( ! function_exists( 'pataegala_start_cleanup' ) ) :
    /**
     * Start cleanup
     */
    function pataegala_start_cleanup() {
        add_action( 'init', 'pataegala_cleanup_head' );
        // Remove WP version from RSS.
        add_filter( 'the_generator', 'pataegala_remove_rss_version' );
        // Clean up comment styles in the head.
        add_action( 'wp_head', 'pataegala_remove_recent_comments_style', 1 );

        remove_action( 'wp_body_open', 'wp_global_styles_render_svg_filters' ); // Remove SVG Duotone Filters

    }

    add_action( 'after_setup_theme', 'pataegala_start_cleanup' );
endif;



// Cleanup head.
if ( ! function_exists( 'pataegala_cleanup_head' ) ) :
    /**
     * Head cleanup
     */
    function pataegala_cleanup_head() {
        // EditURI link.
        remove_action( 'wp_head', 'rsd_link' );
        // Category feed links.
        remove_action( 'wp_head', 'feed_links_extra', 3 );
        // Post and comment feed links.
        remove_action( 'wp_head', 'feed_links', 2 );
        // Windows Live Writer.
        remove_action( 'wp_head', 'wlwmanifest_link' );
        // Index link.
        remove_action( 'wp_head', 'index_rel_link' );
        // Previous link.
        remove_action( 'wp_head', 'parent_post_rel_link', 10, 0 );
        // Start link.
        remove_action( 'wp_head', 'start_post_rel_link', 10, 0 );
        // Canonical.
        remove_action( 'wp_head', 'rel_canonical', 10, 0 );
        // Shortlink.
        remove_action( 'wp_head', 'wp_shortlink_wp_head', 10, 0 );
        // Links for adjacent posts.
        remove_action( 'wp_head', 'adjacent_posts_rel_link_wp_head', 10, 0 );
        // WP version.
        remove_action( 'wp_head', 'wp_generator' );

        // Disable embeds
        remove_action('wp_head', 'wp_oembed_add_discovery_links');
        remove_action('wp_head', 'wp_oembed_add_host_js');

        // Disable REST API links in head
        remove_action('wp_head', 'rest_output_link_wp_head');
    }
endif;

// Remove WP Emoji
remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'wp_print_styles', 'print_emoji_styles' );

remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
remove_action( 'admin_print_styles', 'print_emoji_styles' );
// Also, remove emoji conversions in feeds and emails for completeness.
remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );


// Remove WP version from RSS.
if ( ! function_exists( 'pataegala_remove_rss_version' ) ) :
    /**
     * Remove rss
     */
    function pataegala_remove_rss_version() {
        return '';
    }
endif;

// Remove injected CSS from recent comments widget.
if ( ! function_exists( 'pataegala_remove_recent_comments_style' ) ) :
    /**
     * Remove recent comments style
     */
    function pataegala_remove_recent_comments_style() {
        global $wp_widget_factory;
        if ( isset( $wp_widget_factory->widgets['WP_Widget_Recent_Comments'] ) ) {
            remove_action( 'wp_head', array( $wp_widget_factory->widgets['WP_Widget_Recent_Comments'], 'recent_comments_style' ) );
        }
    }
endif;

// Remove inline width and height attributes for post thumbnails
/**
 * Remove inline width and height attributes for post thumbnails
 *
 * @param string $html - markup
 * @return string $html - markup
 */
function pataegala_remove_thumbnail_dimensions( $html ) {
    $html = preg_replace( '/(width|height)=\"\d*\"\s/', '', $html );
    return $html;
}

add_filter( 'post_thumbnail_html', 'pataegala_remove_thumbnail_dimensions', 10, 3 );


// ... existing code ...

/**
 * Prevent update notification for selected plugins
 */
function disable_plugin_updates( $value ) {
    if ( isset($value) && is_object($value) ) {
        if ( isset( $value->response['advanced-custom-fields-pro/acf.php'] ) ) {
            unset( $value->response['advanced-custom-fields-pro/acf.php'] );
        }
    }
    return $value;
}
add_filter( 'site_transient_update_plugins', 'disable_plugin_updates' );

function pataegala_get_cached_posts($key, $args, $expiration = HOUR_IN_SECONDS) {
    $cache = get_transient($key);
    if ($cache !== false) {
        return $cache;
    }

    $query = new WP_Query($args);
    set_transient($key, $query->posts, $expiration);
    return $query->posts;
}
