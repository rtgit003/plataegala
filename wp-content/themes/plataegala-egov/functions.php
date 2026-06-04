<?php
/**
 * PlataEgala functions and definitions
 *
 * @link https://developer.wordpress.org/themes/basics/theme-functions/
 *
 * @package PlataEgala
 */

// Load the theme setup file (adds support for features, menus, etc.)
require get_template_directory() . '/inc/setup.php';

// Load the enqueue file (loads Vite-built CSS/JS)
require get_template_directory() . '/inc/enqueue.php';

// Load the customizer file (adds customizer options)
require get_template_directory() . '/inc/customizer.php';

// Load the snippets for making WordPress clean
require get_template_directory() . '/inc/clean-wordpress.php';

// Load the main functionalities
require get_template_directory() . '/inc/template-functions.php';

// Load the template small functionalities
require get_template_directory() . '/inc/template-tags.php';

// Load the Bootstrap 5 nav walker menu
require get_template_directory() . '/inc/bs5navwalker.php';

// Load the Bootstrap 5 pagination
require get_template_directory() . '/inc/bs5pagination.php';

require get_template_directory() . '/inc/salary-calculator-shortcode.php';

// SEO helpers (hreflang alternates, etc.)
require get_template_directory() . '/inc/seo.php';
