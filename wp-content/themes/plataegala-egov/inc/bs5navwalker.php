<?php
// bootstrap 5 wp_nav_menu walker
class bootstrap_5_wp_nav_menu_walker extends Walker_Nav_menu {
    private $current_item;
    private $dropdown_menu_alignment_values = [
        'dropdown-menu-start',
        'dropdown-menu-end',
        'dropdown-menu-sm-start',
        'dropdown-menu-sm-end',
        'dropdown-menu-md-start',
        'dropdown-menu-md-end',
        'dropdown-menu-lg-start',
        'dropdown-menu-lg-end',
        'dropdown-menu-xl-start',
        'dropdown-menu-xl-end',
        'dropdown-menu-xxl-start',
        'dropdown-menu-xxl-end'
    ];

    function start_lvl(&$output, $depth = 0, $args = null) {
        $dropdown_menu_class = [];
        foreach ( (array) $this->current_item->classes as $class ) {
            if (in_array($class, $this->dropdown_menu_alignment_values)) {
                $dropdown_menu_class[] = $class;
            }
        }
        $indent  = str_repeat("\t", $depth);
        $submenu = ($depth > 0) ? ' sub-menu' : '';
        $output .= "\n$indent<ul class=\"dropdown-menu$submenu " . esc_attr(implode(' ', $dropdown_menu_class)) . " depth_$depth\">\n";
    }

    function start_el(&$output, $item, $depth = 0, $args = null, $id = 0) {
        $this->current_item = $item;

        $indent        = ($depth) ? str_repeat("\t", $depth) : '';
        $li_attributes = '';
        $class_names   = $value = '';

        // Classes from WP + filters
        $classes = empty($item->classes) ? [] : (array) $item->classes;

        /*
         * --- NEW: force-remove "current_*" from blog menu item
         *          when we are NOT on any blog context
         */
        $on_blog_context = is_home() || is_singular('post') || is_post_type_archive('post');

        if ( ! $on_blog_context ) {
            $posts_page_id = (int) get_option( 'page_for_posts' );

            // This item is the "News" (blog posts page) menu item
            if ( $posts_page_id
                && $item->object === 'page'
                && (int) $item->object_id === $posts_page_id ) {

                // strip all "current_*" style classes
                $classes = array_diff(
                    $classes,
                    [
                        'current_page_parent',
                        'current_page_item',
                        'current-menu-item',
                        'current_page_ancestor',
                        'current-menu-ancestor',
                        'current-post-ancestor',
                    ]
                );
            }
        }
        /* --- END NEW BLOCK --- */

        $classes[] = ($args->walker->has_children) ? 'dropdown' : '';
        $classes[] = 'nav-item';
        $classes[] = 'nav-item-' . $item->ID;

        if ($depth && $args->walker->has_children) {
            $classes[] = 'dropdown-menu dropdown-menu-end';
        }

        $class_names = join(' ', apply_filters('nav_menu_css_class', array_filter($classes), $item, $args));
        $class_names = ' class="' . esc_attr($class_names) . '"';

        $id = apply_filters('nav_menu_item_id', 'menu-item-' . $item->ID, $item, $args);
        $id = strlen($id) ? ' id="' . esc_attr($id) . '"' : '';

        $output .= $indent . '<li ' . $id . $value . $class_names . $li_attributes . '>';

        $attributes  = !empty($item->attr_title) ? ' title="' . esc_attr($item->attr_title) . '"' : '';
        $attributes .= !empty($item->target)     ? ' target="' . esc_attr($item->target) . '"' : '';
        $attributes .= !empty($item->xfn)        ? ' rel="' . esc_attr($item->xfn) . '"' : '';
        $attributes .= !empty($item->url)        ? ' href="' . esc_attr($item->url) . '"' : '';

        // `active` comes ONLY from the final classes
        $active_class = (
            in_array('current-menu-item', $classes, true) ||
            in_array('current_page_item', $classes, true) ||
            in_array('current_page_parent', $classes, true) ||
            in_array('current-post-ancestor', $classes, true) ||
            in_array('current-menu-ancestor', $classes, true) ||
            in_array('current_page_ancestor', $classes, true)
        ) ? 'active' : '';

        $nav_link_class = ($depth > 0) ? 'dropdown-item ' : 'nav-link ';
        $attributes .= ($args->walker->has_children)
            ? ' class="' . $nav_link_class . $active_class . ' dropdown-toggle" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false"'
            : ' class="' . $nav_link_class . $active_class . '"';

        $item_output  = $args->before;
        $item_output .= '<a' . $attributes . '>';
        $item_output .= $args->link_before . apply_filters('the_title', $item->title, $item->ID) . $args->link_after;
        $item_output .= '</a>';
        $item_output .= $args->after;

        $output .= apply_filters('walker_nav_menu_start_el', $item_output, $item, $depth, $args);
    }

}


/**
 * Remove wrong current_page_parent (blog) on CPT archive/single.
 */
function theme_remove_nav_classes( $classes, $item ) {
    // If we are on ANY CPT archive or single that is not 'post'
    if ( ( is_post_type_archive() || is_singular() ) && ! is_post_type_archive( 'post' ) && ! is_singular( 'post' ) ) {
        // remove blog parent class from this item
        $classes = array_diff( $classes, [ 'current_page_parent' ] );
    }
    return $classes;
}
add_filter( 'nav_menu_css_class', 'theme_remove_nav_classes', 10, 2 );

/**
 * Add 'current_page_parent' to the CPT archive page item in navbar.
 */
function theme_add_cpt_parent_class_to_nav( $classes, $item, $args ) {

    // Only care on CPT single/archive, not pages, not blog index, not front
    if ( is_singular() && ! is_page() && ! is_home() && ! is_front_page() ) {
        $post_type = get_post_type();

        if ( $post_type && $post_type !== 'post' ) {
            $archive_link = get_post_type_archive_link( $post_type );

            if ( $archive_link && $item->url === $archive_link ) {
                $classes[] = 'current_page_parent';
            }
        }
    }

    // Also mark the CPT archive itself as parent when you are ON the archive
    if ( is_post_type_archive() ) {
        $post_type   = get_queried_object()->name ?? '';
        if ( $post_type && $post_type !== 'post' ) {
            $archive_link = get_post_type_archive_link( $post_type );
            if ( $archive_link && $item->url === $archive_link ) {
                $classes[] = 'current_page_parent';
            }
        }
    }

    return $classes;
}
add_filter( 'nav_menu_css_class', 'theme_add_cpt_parent_class_to_nav', 11, 3 );
