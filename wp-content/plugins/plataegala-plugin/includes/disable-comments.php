<?php
/**
 * Disable comments site-wide + clean comment-related UI from wp-admin and the
 * admin bar. Existing comments stay in the DB (nothing is deleted) but become
 * unreachable from the front-end.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// 1. Close comments + pings on every post and prevent submission entirely.
add_filter( 'comments_open', '__return_false', 20, 2 );
add_filter( 'pings_open',    '__return_false', 20, 2 );
add_filter( 'comments_array', '__return_empty_array', 10, 2 );

add_action( 'pre_comment_on_post', function () {
	wp_die(
		esc_html__( 'Comentariile sunt dezactivate pe acest site.', 'plataegala' ),
		'',
		array( 'response' => 403 )
	);
} );

// 2. Drop comments + trackbacks support from every post type so the editor
//    metaboxes and the comments column in list tables go away.
add_action( 'init', function () {
	foreach ( get_post_types() as $post_type ) {
		if ( post_type_supports( $post_type, 'comments' ) ) {
			remove_post_type_support( $post_type, 'comments' );
		}
		if ( post_type_supports( $post_type, 'trackbacks' ) ) {
			remove_post_type_support( $post_type, 'trackbacks' );
		}
	}
}, 100 );

// 3. Remove "Comments" + "Discussion" pages from the admin sidebar and
//    redirect any direct access back to the dashboard.
add_action( 'admin_menu', function () {
	remove_menu_page( 'edit-comments.php' );
	remove_submenu_page( 'options-general.php', 'options-discussion.php' );
}, 999 );

add_action( 'admin_init', function () {
	global $pagenow;
	if ( in_array( $pagenow, array( 'edit-comments.php', 'options-discussion.php' ), true ) ) {
		wp_safe_redirect( admin_url() );
		exit;
	}
} );

// 4. Remove the "Comments" bubble from the admin bar (both admin and front-end
//    when logged in).
add_action( 'wp_before_admin_bar_render', function () {
	global $wp_admin_bar;
	if ( $wp_admin_bar ) {
		$wp_admin_bar->remove_menu( 'comments' );
	}
} );

// 5. Drop the "Recent Comments" widget from the admin dashboard.
add_action( 'wp_dashboard_setup', function () {
	remove_meta_box( 'dashboard_recent_comments', 'dashboard', 'normal' );
} );

// 6. Hide the comments column on the posts/pages list tables (belt + braces;
//    removing the comments post type support already does most of the work).
add_filter( 'manage_edit-post_columns', function ( $columns ) {
	unset( $columns['comments'] );
	return $columns;
}, 20 );

add_filter( 'manage_edit-page_columns', function ( $columns ) {
	unset( $columns['comments'] );
	return $columns;
}, 20 );
