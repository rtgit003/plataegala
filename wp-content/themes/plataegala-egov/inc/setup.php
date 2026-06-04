<?php
/**
 * Basic theme setup.
 * Enables native WordPress features, registers menus, and other supports.
 *
 * @package PlataEgala
 */


if( !defined( 'THEME_DOMAIN') ) {
	define( 'THEME_DOMAIN', 'plataegala' );
}

if ( ! defined( 'THEME_VERSION' ) ) {
	/**
	 * Theme version for cache busting.
	 */
	define( 'THEME_VERSION', '1.0.0' );
}

if ( ! defined( 'ASSETS_PATH' ) ) {
	/**
	 * Source path URI for development assets.
	 */
	define( 'ASSETS_PATH', get_template_directory_uri() . '/assets/' );
}


/**
 * Setup theme support and features.
 *
 * Registers theme support for various WordPress features including:
 * - Automatic feed links
 * - Document title tag
 * - Post thumbnails
 * - HTML5 markup
 * - Navigation menus
 * - Custom logo
 *
 * @since 1.0.0
 * @return void
 */
function plataegala_theme_setup(): void
{

	// ✅ Add default posts and comments RSS feed links to head.
	add_theme_support( 'automatic-feed-links' );

	// ✅ Let WordPress manage the page <title> tag automatically
	add_theme_support('title-tag');

	// ✅ Enable featured images
	add_theme_support('post-thumbnails');

	// ✅ Enable HTML5 markup support for forms, galleries, captions, etc.
	add_theme_support('html5', [
		'search-form',
		'gallery',
		'caption',
	]);

	// ✅ Register the main navigation menu
	register_nav_menus([
		'main-menu' => __('Primary Menu', THEME_DOMAIN),
		'footer-menu' => __('Secondary Menu', THEME_DOMAIN),
	]);

	/**
	 * ✅ Add support for core custom logo.
	 *
	 * @link https://codex.wordpress.org/Theme_Logo
	 */
	add_theme_support(
		'custom-logo',
		array(
			'height'      => 40,
			'width'       => 163,
			'flex-width'  => true,
			'flex-height' => true,
		)
	);

}
// Hook setup function after the theme is initialized
add_action('after_setup_theme', 'plataegala_theme_setup');
