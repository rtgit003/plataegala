<?php
/**
 * Admin branding — Phase 1 of the egov design-system adoption.
 *
 *   1. Custom "PlataEgala" admin color scheme + force-default for all users.
 *   2. Branded login screen (logo, primary colour, focus ring).
 *   3. Replace the WP "W" admin-bar mark with our logo.
 *   4. Custom admin footer text.
 *   5. Clean dashboard — hide WP's marketing / news widgets.
 *   6. "Howdy" → "Bun venit".
 *
 * Scope: cosmetic only. No structural changes to WP screens, no overrides
 * to core form/table styles. Safe to ship.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ------------------------------------------------------------------------
 * Helpers
 * ------------------------------------------------------------------------ */

function plataegala_brand_logo_url(): string {
	// Reuse the existing theme logo (works on both local "plataegala-egov"
	// and the live "plataegala" theme since get_template_directory_uri
	// resolves the active theme).
	return get_template_directory_uri() . '/assets/img/logo.svg';
}

/* ------------------------------------------------------------------------
 * 1. Custom admin color scheme — egov primary blue
 * ------------------------------------------------------------------------ */

add_action( 'admin_init', 'plataegala_register_admin_color_scheme' );
function plataegala_register_admin_color_scheme(): void {
	wp_admin_css_color(
		'plataegala',
		__( 'PlataEgala', 'plataegala' ),
		plugin_dir_url( PLATAEGALA_PLUGIN_PATH . 'plataegala-plugin.php' ) . 'admin/css/admin-color-scheme.css',
		array( '#001b35', '#003e96', '#0058d2', '#eaf2ff' ),
		array(
			'base'    => '#ffffff',
			'focus'   => '#eaf2ff',
			'current' => '#ffffff',
		)
	);
}

// Force the PlataEgala scheme as the default for everyone unless a user
// explicitly picked something else.
add_filter( 'get_user_option_admin_color', 'plataegala_default_admin_color' );
function plataegala_default_admin_color( $color ) {
	if ( empty( $color ) || $color === 'fresh' ) {
		return 'plataegala';
	}
	return $color;
}

/* ------------------------------------------------------------------------
 * 2. Login screen branding
 * ------------------------------------------------------------------------ */

add_action( 'login_enqueue_scripts', 'plataegala_login_styles' );
function plataegala_login_styles(): void {
	$logo = esc_url( plataegala_brand_logo_url() );
	?>
	<style>
		body.login {
			background: #f4f6f8;
			font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen, Ubuntu, sans-serif;
			color: #001b35;
		}
		body.login #login {
			padding-top: 6vh;
			width: 360px;
			max-width: 92vw;
		}

		/* Logo */
		.login h1 a {
			background-image: url('<?php echo $logo; ?>');
			background-size: contain;
			background-position: center;
			background-repeat: no-repeat;
			width: 240px;
			height: 80px;
			margin: 0 auto 28px;
			text-indent: -9999px;
		}

		/* Card */
		.login form {
			background: #ffffff;
			border-radius: 12px;
			border: 1px solid #e4e7ec;
			box-shadow: 0 12px 32px rgba(0, 27, 53, 0.08);
			padding: 32px 28px 24px;
			margin-top: 8px;
		}

		.login form .input,
		.login input[type="text"],
		.login input[type="password"],
		.login input[type="email"] {
			border-radius: 8px;
			border: 1px solid #d0d5dd;
			padding: 10px 14px;
			font-size: 15px;
			height: 44px;
			line-height: 1.4;
			margin-top: 4px;
			box-shadow: none;
		}
		.login input[type="text"]:focus,
		.login input[type="password"]:focus,
		.login input[type="email"]:focus {
			border-color: #0058d2;
			box-shadow: 0 0 0 3px rgba(0, 88, 210, 0.18);
			outline: 0;
		}

		.login label {
			font-size: 14px;
			color: #001b35;
			font-weight: 500;
		}

		.login .forgetmenot label {
			font-weight: 400;
			color: #475467;
		}

		/* Submit row */
		.login p.submit {
			margin-top: 16px;
		}
		.wp-core-ui .button-primary,
		.login .button-primary {
			background: #0058d2;
			border-color: #0058d2;
			border-radius: 8px;
			padding: 10px 20px;
			font-size: 15px;
			font-weight: 600;
			text-shadow: none;
			box-shadow: none;
			height: 44px;
			line-height: 1.2;
			float: none !important;
			width: 100%;
			text-align: center;
		}
		.wp-core-ui .button-primary:hover,
		.wp-core-ui .button-primary:focus,
		.login .button-primary:hover,
		.login .button-primary:focus {
			background: #003e96;
			border-color: #003e96;
			box-shadow: 0 0 0 3px rgba(0, 88, 210, 0.20);
		}

		/* Nav links (Lost password? + Register) */
		.login #nav {
			text-align: center;
			padding: 18px 0 8px;
			font-size: 14px;
		}
		.login #nav a {
			color: #0058d2;
			text-decoration: none;
			font-weight: 500;
		}
		.login #nav a:hover {
			color: #003e96;
			text-decoration: underline;
		}

		/* Back to site — make it a visible button-like link */
		.login #backtoblog {
			text-align: center;
			padding: 12px 0 24px;
			font-size: 14px;
		}
		.login #backtoblog a {
			display: inline-flex;
			align-items: center;
			gap: 6px;
			color: #475467;
			text-decoration: none;
			padding: 8px 16px;
			border-radius: 8px;
			border: 1px solid #d0d5dd;
			background: #ffffff;
			font-weight: 500;
			transition: border-color 150ms ease, color 150ms ease, background-color 150ms ease;
		}
		.login #backtoblog a::before {
			content: "←";
			font-size: 16px;
			line-height: 1;
		}
		.login #backtoblog a:hover {
			color: #0058d2;
			border-color: #0058d2;
			background: #eaf2ff;
		}

		/* Messages */
		.login #login_error,
		.login .message,
		.login .success,
		.login .notice {
			border-radius: 8px;
			border-left-width: 4px;
			padding: 12px 16px;
			box-shadow: 0 1px 2px rgba(16, 24, 40, 0.06);
		}

		/* Language switcher (WPML / WP language chooser) — keep tidy */
		.login .language-switcher {
			text-align: center;
			margin-bottom: 12px;
		}

		/* Hide the legacy "Remember Me" text style noise */
		.login .forgetmenot {
			margin-bottom: 8px;
		}
	</style>
	<?php
}

// Link the login logo to the front-end home instead of wordpress.org.
add_filter( 'login_headerurl',  'home_url' );
add_filter( 'login_headertext', function () { return get_bloginfo( 'name' ); } );

/* ------------------------------------------------------------------------
 * 3. Admin bar — drop the WordPress "W" mark entirely.
 * ------------------------------------------------------------------------ */

add_action( 'admin_bar_menu', 'plataegala_remove_wp_logo', 999 );
function plataegala_remove_wp_logo( $wp_admin_bar ): void {
	$wp_admin_bar->remove_node( 'wp-logo' );
}

/* ------------------------------------------------------------------------
 * 4. Admin footer text
 * ------------------------------------------------------------------------ */

add_filter( 'admin_footer_text', 'plataegala_admin_footer_text' );
function plataegala_admin_footer_text( $text ) {
	return sprintf(
		/* translators: %s — site title */
		__( '%s · dezvoltat de RT Design Studio', 'plataegala' ),
		'<strong>' . esc_html( get_bloginfo( 'name' ) ) . '</strong>'
	);
}

// Drop the WP version note in the lower-right of admin.
add_filter( 'update_footer', '__return_empty_string', 11 );

/* ------------------------------------------------------------------------
 * 5. Clean dashboard — hide WP marketing / news widgets
 * ------------------------------------------------------------------------ */

add_action( 'wp_dashboard_setup', 'plataegala_clean_dashboard', 999 );
function plataegala_clean_dashboard(): void {
	remove_meta_box( 'dashboard_primary',     'dashboard', 'side' );   // WP Events and News
	remove_meta_box( 'dashboard_quick_press', 'dashboard', 'side' );   // Quick Draft
	remove_action( 'welcome_panel', 'wp_welcome_panel' );              // "Welcome to WordPress" panel
	// Site Health rămâne — solicitat de client.
}

/* ------------------------------------------------------------------------
 * 6.5. Phase 2 — egov-style reskin for the plugin's own admin pages.
 *      Loaded ONLY where it applies, so other plugins keep their UI.
 * ------------------------------------------------------------------------ */

function plataegala_is_own_admin_page( $hook = '' ): bool {
	$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
	return $hook === 'index.php' // dashboard widget
		|| in_array( $page, array( 'plataegala-options', 'calculator-salarial', 'pe-calculator-salarial' ), true );
}

add_action( 'admin_enqueue_scripts', 'plataegala_enqueue_admin_pages_css' );
function plataegala_enqueue_admin_pages_css( $hook ): void {
	$base = plugin_dir_url( PLATAEGALA_PLUGIN_PATH . 'plataegala-plugin.php' );
	$dir  = PLATAEGALA_PLUGIN_PATH . 'admin/css/';

	// filemtime() = automatic cache-busting on every CSS edit.
	$ver_global = file_exists( $dir . 'admin-global.css' ) ? (string) filemtime( $dir . 'admin-global.css' ) : PLATAEGALA_PLUGIN_VERSION;
	$ver_pages  = file_exists( $dir . 'admin-pages.css' )  ? (string) filemtime( $dir . 'admin-pages.css' )  : PLATAEGALA_PLUGIN_VERSION;

	// Phase 3 — subtle global theming on every admin screen.
	wp_enqueue_style(
		'plataegala-admin-global',
		$base . 'admin/css/admin-global.css',
		array(),
		$ver_global
	);

	// Phase 2 — heavier reskin on our own admin pages only.
	if ( plataegala_is_own_admin_page( $hook ) ) {
		wp_enqueue_style(
			'plataegala-admin-pages',
			$base . 'admin/css/admin-pages.css',
			array( 'plataegala-admin-global' ),
			$ver_pages
		);
	}
}

// Add a stable body class on our admin pages so the CSS selectors don't
// depend on WP's generated screen-id naming (which differs between top-level
// and submenu pages).
add_filter( 'admin_body_class', 'plataegala_admin_body_class' );
function plataegala_admin_body_class( $classes ) {
	global $hook_suffix;
	if ( ! plataegala_is_own_admin_page( (string) $hook_suffix ) ) {
		return $classes;
	}
	$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
	$classes .= ' pe-admin'; // generic
	if ( $page === 'plataegala-options' ) {
		$classes .= ' pe-admin-options';
	} elseif ( $page === 'calculator-salarial' ) {
		$classes .= ' pe-admin-calc';
	} elseif ( $hook_suffix === 'index.php' ) {
		$classes .= ' pe-admin-dashboard';
	}
	return $classes;
}

/* ------------------------------------------------------------------------
 * 6.6. Hide the Yoast SEO menu for non-admin roles (Editors, Authors, etc.).
 *      Admins (manage_options) keep full access.
 * ------------------------------------------------------------------------ */

add_action( 'admin_menu', 'plataegala_hide_yoast_for_editors', 999 );
function plataegala_hide_yoast_for_editors(): void {
	if ( current_user_can( 'manage_options' ) ) {
		return;
	}

	global $menu, $submenu;

	// Top-level Yoast menu entries (slug starts with "wpseo").
	if ( is_array( $menu ) ) {
		foreach ( $menu as $k => $item ) {
			if ( isset( $item[2] ) && strpos( (string) $item[2], 'wpseo' ) === 0 ) {
				unset( $menu[ $k ] );
			}
		}
	}

	// Defensive: remove any submenu that may have been grafted under another
	// parent (e.g. Premium / addons).
	if ( is_array( $submenu ) ) {
		foreach ( $submenu as $parent => $items ) {
			foreach ( $items as $k => $item ) {
				if ( isset( $item[2] ) && strpos( (string) $item[2], 'wpseo' ) === 0 ) {
					unset( $submenu[ $parent ][ $k ] );
				}
			}
		}
	}
}

// Also strip the Yoast admin bar node for non-admins.
add_action( 'admin_bar_menu', 'plataegala_hide_yoast_admin_bar_for_editors', 999 );
function plataegala_hide_yoast_admin_bar_for_editors( $wp_admin_bar ): void {
	if ( current_user_can( 'manage_options' ) ) {
		return;
	}
	$wp_admin_bar->remove_node( 'wpseo-menu' );
}

/* ------------------------------------------------------------------------
 * 7. Howdy → Bun venit
 * ------------------------------------------------------------------------ */

add_filter( 'admin_bar_menu', 'plataegala_replace_howdy', 25 );
function plataegala_replace_howdy( $wp_admin_bar ) {
	$my_account = $wp_admin_bar->get_node( 'my-account' );
	if ( ! $my_account ) {
		return $wp_admin_bar;
	}
	$newtitle = str_replace( 'Howdy,', __( 'Bun venit,', 'plataegala' ), $my_account->title );
	$wp_admin_bar->add_node( array(
		'id'    => 'my-account',
		'title' => $newtitle,
	) );
	return $wp_admin_bar;
}
