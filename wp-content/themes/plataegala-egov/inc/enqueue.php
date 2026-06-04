<?php
/**
 * Enqueue CSS and JS files for the WordPress theme.
 * Detects DEV mode (Vite server) vs PROD mode (minified files in /dist/).
 *
 * @package PlataEgala
 */


/**
 * Enqueue scripts and styles.
 */
function plataegala_scripts() {
	wp_enqueue_style( 'plataegala-style', ASSETS_PATH . 'css/main.min.css', '', THEME_VERSION );

	wp_enqueue_script( 'plataegala-bs', ASSETS_PATH . 'js/bootstrap.bundle.min.js', array(), '5.3.8', true );
	wp_enqueue_script( 'plataegala-js', ASSETS_PATH . 'js/main.js', array(), THEME_VERSION, true );

	if( is_page_template('templates/statistics.php') ) {
		wp_enqueue_script('plataegala-chart', ASSETS_PATH . 'js/chart.umd.min.js', array(), '4.4.0', true);
		wp_enqueue_script( 'plataegala-activity-chart', ASSETS_PATH.'js/activity-chart.js', array(), THEME_VERSION, true );
		wp_enqueue_script( 'plataegala-activity-data-table', ASSETS_PATH.'js/activity-data-table.js', array(), THEME_VERSION, true );
		wp_localize_script( 'plataegala-activity-chart', 'plataegala_activity_chart', array(
			'chart_data' => plataegala_get_activities_chart_data(),
			'table_title' => __('Domeniiile economice conform CAEM', THEME_DOMAIN),
			'tooltip_women_lower' => __('În domeniul %domain% <strong>femeile câștigă mai puțin</strong> decât bărbații cu %s%', THEME_DOMAIN),
			'tooltip_men_lower' => __('În domeniul %domain% <strong>bărbații câștigă mai puțin</strong> decât femeile cu %s%', THEME_DOMAIN),
		) );
	}
}
add_action( 'wp_enqueue_scripts', 'plataegala_scripts' );


/**
 * Allow SVG file uploads in WordPress Media Library
 *
 * @param array $mimes Array of allowed mime types.
 * @return array Modified array of mime types.
 */
function plataegala_allow_svg_upload( $mimes ): array
{
    $mimes['svg'] = 'image/svg+xml';
    $mimes['svgz'] = 'image/svg+xml';
    return $mimes;
}
add_filter( 'upload_mimes', 'plataegala_allow_svg_upload' );

/**
 * Sanitize SVG uploads to prevent XSS attacks
 *
 * @param array $file File upload data.
 * @return array Modified file data or wp_error on failure.
 */
function plataegala_sanitize_svg_upload( $file ): array
{
    // Check if file is SVG
    if ( $file['type'] !== 'image/svg+xml' ) {
        return $file;
    }

    // Read file contents
    $svg_content = file_get_contents( $file['tmp_name'] );

    // Remove dangerous tags and attributes
    $dangerous_tags = array(
        'script',
        'embed',
        'object',
        'iframe',
        'link',
        'style',
    );

    $dangerous_attrs = array(
        'onload',
        'onerror',
        'onclick',
        'onmouseover',
        'onmouseout',
        'onmousemove',
        'onmouseenter',
        'onmouseleave',
        'onmousedown',
        'onmouseup',
    );

    // Remove dangerous tags
    foreach ( $dangerous_tags as $tag ) {
        $svg_content = preg_replace( '/<' . $tag . '[^>]*>.*?<\/' . $tag . '>/is', '', $svg_content );
        $svg_content = preg_replace( '/<' . $tag . '[^>]*\/>/is', '', $svg_content );
    }

    // Remove dangerous attributes
    foreach ( $dangerous_attrs as $attr ) {
        $svg_content = preg_replace( '/' . $attr . '="[^"]*"/is', '', $svg_content );
        $svg_content = preg_replace( '/' . $attr . "='[^']*'/is", '', $svg_content );
    }

    // Validate that it's still valid XML
    $use_errors = libxml_use_internal_errors( true );
    $dom = simplexml_load_string( $svg_content );
    libxml_use_internal_errors( $use_errors );

    if ( $dom === false ) {
        return array(
            'error' => __( 'SVG file validation failed. File may be corrupted or contain invalid XML.', THEME_DOMAIN )
        );
    }

    // Write sanitized content back
    file_put_contents( $file['tmp_name'], $svg_content );

    return $file;
}
add_filter( 'wp_handle_upload_prefilter', 'plataegala_sanitize_svg_upload' );

/**
 * Fix SVG display in WordPress Media Library (preview thumbnail).
 *
 * Adds inline CSS to ensure SVG files display correctly in the media library.
 *
 * @since 1.0.0
 * @return void
 */
function plataegala_fix_svg_display(): void
{
    echo '<style>
        .attachment-266x266, .thumbnail img {
            width: 100% !important;
            height: auto !important;
        }
    </style>';
}
add_action( 'admin_head', 'plataegala_fix_svg_display' );

/**
 * Enable SVG preview in Media Library
 */
function plataegala_svg_media_thumbnails( $response, $attachment, $meta ) {
    if ( $response['mime'] === 'image/svg+xml' && empty( $response['sizes'] ) ) {
        $response['sizes'] = array(
            'full' => array(
                'url' => $response['url'],
            ),
        );
    }
    return $response;
}
add_filter( 'wp_prepare_attachment_for_js', 'plataegala_svg_media_thumbnails', 10, 3 );


// add styles to the login page
function plataegala_login_css(): void
{ ?>
    <style>
        .login {
            background-color: #F1F1F1;
			background-image: url(<?php echo ASSETS_PATH; ?>img/egov-logo.svg);
			background-size: 290px;
			background-position: center 60px;
			background-repeat: no-repeat;
        }
        #loginform,
        #lostpasswordform {
            border: 0;
            border-radius: 24px;
        }
        .wp-core-ui .button-primary {
            background-color: #5EDEED !important;
            border-color: #5EDEED !important;
        }
		.login h1 a {
			background-image: url(<?php echo ASSETS_PATH; ?>img/logo.svg) !important;
			background-size: contain !important;
			width: 100% !important;
		}
    </style>
<?php
}
add_action( 'login_enqueue_scripts', 'plataegala_login_css' );
