<?php
/**
 * Functions which enhance the theme by hooking into WordPress
 *
 * @package PlataEgala
 */

/**
 * Adds custom classes to the array of body classes.
 *
 * @param array $classes Classes for the body element.
 * @return array
 */
function plataegala_body_classes( $classes ) {
	// keep default WordPress classes
	$classes = array();

	// main class
	$classes[] = 'plataegala-theme';

	// Add current language class
	$current_lang = '';

	if ( defined( 'ICL_LANGUAGE_CODE' ) ) {
		// WPML active
		$current_lang = ICL_LANGUAGE_CODE;
	} elseif ( function_exists( 'get_locale' ) ) {
		// Fallback to site locale (e.g. en_US)
		$locale = get_locale();
		$current_lang = substr( $locale, 0, 2 ); // Get first 2 letters only
	}

	if ( $current_lang ) {
		$classes[] = 'plataegala-theme--lang-' . sanitize_html_class( strtolower( $current_lang ) );
	}

	// front page
	if ( is_front_page() ) {
		$classes[] = 'front-page';
	}

	// single page
	if ( is_page() && ! is_front_page() ) {
		$classes[] = 'page';

		$slug = '';

		// Check if WPML is active
		if ( defined( 'ICL_SITEPRESS_VERSION' ) && function_exists( 'apply_filters' ) ) {
			$default_lang = apply_filters( 'wpml_default_language', null );
			$original_id = apply_filters( 'wpml_object_id', get_the_ID(), get_post_type(), false, $default_lang );

			if ( $original_id ) {
				$slug = get_post_field( 'post_name', $original_id );
			}
		}

		// Fallback if WPML is not active or lookup failed
		if ( ! $slug ) {
			$slug = get_post_field( 'post_name', get_the_ID() );
		}

		if ( $slug && $slug !== 'pagina-principala' ) {
			$classes[] = 'page-' . sanitize_title( $slug );
		}
	}


	// archive
	if ( is_archive() || is_post_type_archive() ) {
		$classes[] = 'archive-page';
		if ( $post_type = get_post_type() ) {
			$classes[] = 'archive-page-' . $post_type;
		}
		if ( $taxonomy = get_query_var( 'taxonomy' ) ) {
			$classes[] = 'archive-page-' . $taxonomy;
		}
		if ( $term = get_query_var( 'term' ) ) {
			$classes[] = 'archive-page-' . $term;
		}
	}

	// page templates
	$template_classes = [
		'templates/about.php' 	 => 'page--about-us',
		'templates/employer.php' => 'page--employer',
		'templates/contacts.php' => 'page--contacts',
	];
	$page_template = get_page_template_slug();
	if ( isset( $template_classes[ $page_template ] ) ) {
		$classes[] = $template_classes[ $page_template ];
	}

	if( str_contains( get_the_content( get_the_ID() ), '[plata_egala_salary_calculator]') ) {
		$classes[] = 'page-salary-calculator';
	}

	// 404 page
	if ( is_404() ) {
		$classes[] = 'plataegala-404';
	}

	return array_unique( $classes );

}
add_filter( 'body_class', 'plataegala_body_classes' );

// Custom logo bootstrap class
add_filter('get_custom_logo','plataegala_logo_class');
function plataegala_logo_class($html): array|string
{
	return str_replace('custom-logo-link', 'navbar-brand', $html);
}


/**
 * Hide Gutenberg editor for specific pages
 *
 * @param bool $use_block_editor Whether to use the block editor for the post.
 * @param WP_Post $post The post object.
 * @return bool Whether to use the block editor for the post.
 */
add_filter( 'use_block_editor_for_post', 'plataegala_hide_editor', 10, 2 );
function plataegala_hide_editor( $use_block_editor, $post ) {
	// Array of page template names without the 'templates/' prefix
	$template_names = array('about.php', 'employer.php', 'employee.php', 'statistics.php', 'contacts.php', 'resources.php', 'faq.php');

	// Prefix to be added to all template names
	$template_prefix = 'templates/';

	// Check if the current post is the front page
	if ( (int) get_option( 'page_on_front' ) == $post->ID ) {
		remove_post_type_support( 'page', 'editor' ); // Disable standard editor
		return false; // Disable Gutenberg
	}

	// Get the current template
	$current_template = get_page_template_slug( $post->ID );

	// Check if the post is using any of the templates in the array
	if ( in_array( str_replace( $template_prefix, '', $current_template ), $template_names ) ) {
		remove_post_type_support( 'page', 'editor' ); // Disable standard editor
		return false; // Disable Gutenberg
	}

	// Keep Gutenberg for other pages/posts
	return $use_block_editor;
}


/**
 * Add ACF Options Page
 */
if ( function_exists( 'acf_add_options_page' ) ) {
	acf_add_options_page( array(
		'page_title' => __( 'Setări adiționale Plata Egală', THEME_DOMAIN ),
		'menu_title' => __( 'Setări temă', THEME_DOMAIN ),
		'menu_slug' => 'theme-settings',
		'capability' => 'edit_posts',
		'redirect' => false,
		'position' => 61, // Position after the "Media" menu item.
		'icon_url' => 'dashicons-shield' // Icon for the menu.
	) );

	// Add ACF suboptoins page "Setari Calculator Salarial"
	acf_add_options_sub_page( array(
		'page_title'  => __('Descrierea pașilor calculatorului salarial', THEME_DOMAIN),
		'menu_title'  => __('Descrierea pașilor', THEME_DOMAIN),
		'menu_slug'   => 'calculator-salarial',
		'parent_slug' => 'pe-calculator-salarial',
	) );
}


/**
 * Get cached ACF fields for a post with persistent transient cache
 *
 * @param string $post_id Post ID or 'option' for options page
 * @param int $expiration Cache expiration in seconds (default: 12 hours)
 * @return array|false|mixed
 */
function plataegala_get_cached_acf_fields($post_id, $expiration = 43200): mixed
{
	// Static cache for current request
	static $cached_fields = [];

	// Include current WPML language so each language has its own cache entry
	$lang = defined('ICL_LANGUAGE_CODE') ? ICL_LANGUAGE_CODE : ( apply_filters('wpml_current_language', null) ?: 'ro' );
	$cache_id = $post_id . '|' . $lang;

	if (isset($cached_fields[$cache_id])) {
		return $cached_fields[$cache_id];
	}

	// Transient cache key — include language to avoid cross-language leak
	$transient_key = 'plataegala_acf_' . md5($cache_id);

	// Try to get from transient cache
	$fields = get_transient($transient_key);

	if ($fields === false) {
		// Cache miss - fetch from database
		$fields = get_fields($post_id);

		// Store in transient cache
		set_transient($transient_key, $fields, $expiration);
	}

	// Store in static cache for current request
	$cached_fields[$cache_id] = $fields;

	return $fields;
}

/**
 * Clear ACF fields cache for a specific post
 *
 * @param string $post_id Post ID or 'option' for options page
 * @return bool
 */
function plataegala_clear_acf_cache($post_id = 'option'): bool
{
	$ok = true;
	// Clear cache for every active language (cache key includes language code)
	$languages = apply_filters('wpml_active_languages', null, []);
	if (!empty($languages) && is_array($languages)) {
		foreach (array_keys($languages) as $lang_code) {
			$ok = delete_transient('plataegala_acf_' . md5($post_id . '|' . $lang_code)) && $ok;
		}
	} else {
		$ok = delete_transient('plataegala_acf_' . md5($post_id . '|ro'));
	}
	return $ok;
}

/**
 * Auto-clear cache when ACF options are updated
 */
add_action('acf/save_post', function($post_id) {
	// Clear cache when options page is saved
	if ($post_id === 'options' || $post_id === 'option') {
		plataegala_clear_acf_cache('option');
	}
	// Clear cache for specific post
	else {
		plataegala_clear_acf_cache($post_id);
	}
}, 20);

/**
 * Generate accordion from array of objects
 *
 * @param array $object_arr
 * @return string
 */
if( !function_exists( 'plataegala_generate_accordion' ) ) {
	function plataegala_generate_accordion($object_arr, $btn_active_txt = 'Ascunde', $btn_inactive_txt = 'Vezi detalii') {

		if( !is_array($object_arr) ) return;

		$unique_id = uniqid();
		$accordion_html = '<div class="accordion animate-on-scroll" id="accordion-'.$unique_id.'">';
		foreach( $object_arr as $key => $value ) {

			$title = $value['titlu'] ?? $value['intrebare'];
			$content = $value['descriere'] ?? $value['raspuns'];
			$type = '';
			// for step 3 in calculator
			if( isset($value['tip_salariu']) ) {
				if( $value['tip_salariu'] == 'mediu' ) {
					$type = 'help-text__avg-info';
				} elseif ( $value['tip_salariu'] == 'median' ) {
					$type = 'help-text__median-info';
				}
			}

			if( $key == 0 ) {
				$aria_expanded = 'false'; // change to 'true' to expand the first item by default
				$show_class = ''; // change to 'show' to show the first item by default
				$btn_txt = __($btn_active_txt, THEME_DOMAIN);
			} else {
				$aria_expanded = 'false';
				$show_class = '';
				$btn_txt = __($btn_inactive_txt, THEME_DOMAIN);
			}

			$accordion_html .= '<div class="accordion-item '.$type.'">';
			$accordion_html .= '<div class="accordion-header d-flex justify-content-between align-items-center">';
			$accordion_html .= '<h4 class="accordion-title fw-bold">'.($key+1) . '. ' .$title.'</h4>';
			$accordion_html .= '<button class="btn btn--icon btn--accordion-toggle' . ($key == 0 ? '' : ' collapsed') . '" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_'.$unique_id.'_'.$key.'" aria-expanded="'.$aria_expanded.'" aria-controls="collapse_'.$unique_id.'_'.$key.'" aria-label="' . ($key == 0 ? esc_attr($btn_active_txt) : esc_attr($btn_inactive_txt)) . '">';
			// Icon + (vizibil cand collapsed)
			$accordion_html .= '<svg class="accordion-icon accordion-icon--plus" width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M12 5v14M5 12h14" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
			// Icon x (vizibil cand expanded)
			$accordion_html .= '<svg class="accordion-icon accordion-icon--close" width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M18 6L6 18M6 6l12 12" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
			$accordion_html .= '</button>';
			$accordion_html .= '</div>';
			$accordion_html .= '<div id="collapse_'.$unique_id.'_'.$key.'" class="accordion-collapse collapse'.$show_class.'" data-bs-parent="#accordion-'.$unique_id.'">';
			$accordion_html .= '<div class="accordion-body">';
			$accordion_html .= $content;
			$accordion_html .= '</div>';
			$accordion_html .= '</div>';
			$accordion_html .= '</div>';

		}

		$accordion_html .= '</div>';

		return $accordion_html;
	}
}


if ( !function_exists( 'plataegala_generate_steps_content' ) ) {
	function plataegala_generate_steps_content($object_arr)
	{
		if (!is_array($object_arr)) return;

		$total_items = count($object_arr);
		$is_odd_count = ($total_items % 2 !== 0);

		$steps_html = '<div class="steps-content row">';
		foreach ($object_arr as $key => $value) {
			$is_last = ($key === $total_items - 1);
			if( $is_last && $is_odd_count ) {
				$col_class = 'col-12';
			} else {
				$col_class = 'col-md-6';
			}

			$step_title = $value['titlu'];
			$step_content = $value['descriere'];
			$step_icon = isset($value['iconita']) ? wp_get_attachment_image_url($value['iconita'], 'medium') : '';

			$steps_html .= '<div class="'.$col_class.'">';
			$steps_html .= '<div class="steps-content__item bg-white rounded-4 border d-flex justify-content-between h-100">';
			$steps_html .= '<div class="content">';
			$steps_html .= '<h2 class="fw-bold"><span>' . ($key+1) . '.</span> ' . $step_title . '</h2>';
			$steps_html .= $step_content;
			$steps_html .= '</div>';
			if( !empty( $step_icon ) ) {
				$steps_html .= '<img src="' . $step_icon . '" alt="' . $step_title . '" class="icon flex-shrink-1 img-fluid">';
			}
			$steps_html .= '</div>';
			$steps_html .= '</div>';
		}
		$steps_html .= '</div>';

		return $steps_html;
	}
}


if( !function_exists( 'plataegala_get_posts' ) ) {
	function plataegala_get_posts($post_type = 'post', $posts_per_page = 3) {
		$defaults = [
			'posts_per_page' => $posts_per_page,
			'post_type' => $post_type,
			'orderby' => 'date',
			'order' => 'DESC',
			'post_status' => 'publish',
			'ignore_sticky_posts' => true,
			'no_found_rows' => true,
			'fields' => 'ids', // Fixed: was 'return'
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false, // Add this too
		];

		return new WP_Query($defaults);
	}
}


function plataegala_get_activities_total_data()
{
	// Try to get from cache first (24 hours) — key includes language
	$pe_lang = ( apply_filters('wpml_current_language', null) ) ?: ( defined('ICL_LANGUAGE_CODE') ? ICL_LANGUAGE_CODE : 'ro' );
	$cache_key = 'plataegala_activities_total_data_' . $pe_lang;
	$year_sums = get_transient($cache_key);

	if ($year_sums !== false) {
		return $year_sums;
	}

	// Cache miss - build data
	$year_sums = array();

	$activities = plataegala_get_posts('activitati_economice', -1);
	if( $activities->have_posts() ) {
		while( $activities->have_posts() ) {
			$activities->the_post();
			$post_id = get_the_ID();
			$activity_data = get_field('date_grafic', $post_id);

			if( !empty($activity_data) && is_array($activity_data) ) {
				foreach( $activity_data as $date ) {
					$year = $date['an'];
					$value = floatval($date['valoare']);

					// Initialize year if not exists
					if( !isset($year_sums[$year]) ) {
						$year_sums[$year] = 0;
					}

					// Add to year sum
					$year_sums[$year] += $value;
				}
			}
		}
		wp_reset_postdata();
	}

	// Sort by year
	ksort($year_sums);

	// Round to 1 decimal place
	foreach( $year_sums as $year => $sum ) {
		$year_sums[$year] = number_format($sum, 1, '.', '');
	}

	// Cache for 24 hours
	set_transient($cache_key, $year_sums, DAY_IN_SECONDS);

	return $year_sums;
}

// Update your main function to include total
function plataegala_get_activities_chart_data() {

	// Try to get from cache first (24 hours) — key includes language
	$pe_lang = ( apply_filters('wpml_current_language', null) ) ?: ( defined('ICL_LANGUAGE_CODE') ? ICL_LANGUAGE_CODE : 'ro' );
	$cache_key = 'plataegala_activities_chart_data_' . $pe_lang;
	$activities_data = get_transient($cache_key);

	if ($activities_data !== false) {
		return $activities_data;
	}

	// Cache miss - build data
	$activities_data = array();

	$activities = plataegala_get_posts('activitati_economice', -1);
	if( $activities->have_posts() ) {
		while( $activities->have_posts() ) {
			$activities->the_post();
			$post_id = get_the_ID();
			$activity_data = get_field('date_grafic', $post_id);
			$activity_data_year = isset( $activity_data[0] ) ? $activity_data[0]['an'] : '';
			$activity_icon = get_field('iconita_reprezentativa', $post_id) ? wp_get_attachment_image_url( get_field('iconita_reprezentativa', $post_id), 'full' ) : '';
			$activity_indicator = get_field('indicator_activitate', $post_id);
			$single_activity_data = array();

			if( !empty($activity_data) && is_array($activity_data) && !empty($activity_data_year) ) {
				$single_activity_data['id'] = $activity_indicator;
				$single_activity_data['label'] = get_the_title($post_id);
				$single_activity_data['icon'] = $activity_icon;
				foreach( $activity_data as $date ) {
					$single_activity_data['data'][$date['an']] = $date['valoare'];
				}

				$activities_data[] = $single_activity_data;
			}

		}
		wp_reset_postdata();
	}

	// Cache for 24 hours
	set_transient($cache_key, $activities_data, DAY_IN_SECONDS);

	return $activities_data;
}

/**
 * Clear activities chart cache when posts are updated
 */
add_action('save_post_activitati_economice', function($post_id) {
	$langs = array();
	if ( function_exists('icl_get_languages') ) {
		$active = apply_filters('wpml_active_languages', null);
		if ( is_array($active) ) {
			$langs = array_keys($active);
		}
	}
	if ( empty($langs) ) {
		$langs = array('ro', 'ru', 'en');
	}
	foreach ( $langs as $lang ) {
		delete_transient('plataegala_activities_chart_data_' . $lang);
		delete_transient('plataegala_activities_total_data_' . $lang);
	}
}, 10, 1);


/**
 * Function to generate item data for the resource list.
 *
 * @param $item_data
 * @return string|void
 */
function plataegala_item_aderat( $accepted, $date ) {
	if( !isset( $accepted ) ) return;


	if( $accepted === 'da' ) {
		$item_data_html = '<div class="chip text-bg-success">';
		$item_data_html .= '<span class=chip__"icon"><svg width="18" height="18" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg"><path fill-rule="evenodd" clip-rule="evenodd" d="M18.002 2.64733C18.3808 2.92452 18.4632 3.45636 18.1861 3.83523L8.43116 17.1686C8.2946 17.3552 8.08787 17.4782 7.85865 17.5091C7.62944 17.5399 7.39754 17.4761 7.21644 17.3322L1.97135 13.1656C1.60377 12.8736 1.5425 12.3389 1.8345 11.9713C2.1265 11.6037 2.66119 11.5424 3.02877 11.8344L7.58137 15.451L16.8141 2.83144C17.0912 2.45257 17.6231 2.37014 18.002 2.64733Z" fill="#039855"/></svg></span>';
		$item_data_html .= '<span class="chio__label">'.__('Ratificat', THEME_DOMAIN).'</span>';
		if( $date ) {
			$item_data_html .= '<span class="chip__date">'. sprintf( __(' la %s', THEME_DOMAIN), $date ) .'</span>';
		}
		$item_data_html .= '</div>';
	} else {
		$item_data_html  = '<div class="chip bg-danger-subtle">';
		$item_data_html .= '<span class="chip__icon"><svg width="14" height="14" viewBox="0 0 15 15" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M13.545 0.000174446C13.38 0.0040724 13.2231 0.0731164 13.1088 0.192232L7.09238 6.20867L1.07594 0.192232C1.01769 0.132237 0.947983 0.0845432 0.870961 0.0519731C0.793939 0.0194029 0.711164 0.00261919 0.627539 0.00261585C0.503155 0.0026462 0.381608 0.0397859 0.27845 0.109283C0.175292 0.17878 0.0952145 0.277474 0.0484625 0.392737C0.00171048 0.508 -0.00958946 0.634591 0.0160081 0.756313C0.0416057 0.878035 0.102937 0.989351 0.192155 1.07602L6.20859 7.09246L0.192155 13.1089C0.132172 13.1665 0.0842844 13.2355 0.0512949 13.3118C0.0183054 13.3881 0.000877718 13.4703 3.2308e-05 13.5534C-0.000813102 13.6366 0.0149409 13.7191 0.0463715 13.796C0.0778022 13.873 0.124278 13.943 0.183077 14.0018C0.241875 14.0606 0.311815 14.107 0.3888 14.1385C0.465785 14.1699 0.548268 14.1857 0.631417 14.1848C0.714567 14.184 0.796712 14.1665 0.873042 14.1335C0.949372 14.1006 1.01835 14.0527 1.07594 13.9927L7.09238 7.97625L13.1088 13.9927C13.1664 14.0527 13.2354 14.1006 13.3117 14.1335C13.3881 14.1665 13.4702 14.184 13.5533 14.1848C13.6365 14.1857 13.719 14.1699 13.796 14.1385C13.8729 14.107 13.9429 14.0606 14.0017 14.0018C14.0605 13.943 14.107 13.873 14.1384 13.796C14.1698 13.7191 14.1856 13.6366 14.1847 13.5534C14.1839 13.4703 14.1665 13.3881 14.1335 13.3118C14.1005 13.2355 14.0526 13.1665 13.9926 13.1089L7.97617 7.09246L13.9926 1.07602C14.0835 0.988788 14.1459 0.876128 14.1717 0.752811C14.1974 0.629494 14.1853 0.501276 14.1369 0.384964C14.0885 0.268652 14.0061 0.169676 13.9005 0.101012C13.7949 0.0323475 13.671 -0.00280103 13.545 0.000174446Z" fill="#E11A27"/></svg></span>';
		$item_data_html .= '<span class="chio__label">'.__('Neratificat', THEME_DOMAIN).'</span>';
		$item_data_html .= '</div>';
	}



	return $item_data_html;
}


function plataegala_get_youtube_video_id($url) {
	// Handle various YouTube URL formats
	$pattern = '/(?:youtube\.com\/(?:[^\/\n\s]+\/\S+\/|(?:v|e(?:mbed)?)\/|\S*?[?&]v=)|youtu\.be\/)([a-zA-Z0-9_-]{11})/';

	if (preg_match($pattern, $url, $matches)) {
		return $matches[1];
	}

	// Fallback to original method for standard query string format
	$query = parse_url($url, PHP_URL_QUERY);
	if ($query) {
		parse_str($query, $params);
		return $params['v'] ?? '';
	}

	return '';
}

function plataegala_generate_top_logo($group_data) {

	if( !isset( $group_data['logo'] ) ) return;

	$top_logo_html = '<div class="top-logo d-flex align-items-center">';
	$logo_img = wp_get_attachment_image_url( $group_data['logo'], 'full' );
	$logo_url = $group_data['link_minister'];
	$logo_name = $group_data['denumire_minister'];

	if( !empty($logo_url) ) {
		$top_logo_html .= '<a href="'.$logo_url.'" target="_blank" class="d-flex align-items-center" rel="nofollow" title="'.$logo_name.'"><img src="'.$logo_img.'" alt="'.$logo_name.'"><span>'. esc_html($logo_name) .'</span></a>';
	} else {
		$top_logo_html .= '<img src="'.$logo_img.'" alt="'.$logo_name.'">';
		$top_logo_html .= '<span>'. esc_html($logo_name) .'</span>';
	}

	$top_logo_html .= '</div>';

	return $top_logo_html;
}


function plataegala_generate_resource_downloads($group_data): void
{
	if( !isset( $group_data ) ) return;

	$html = '<div class="resource-downloads d-flex align-items-center justify-content-end gap-2 gap-md-3">';
	foreach ( $group_data as $key => $resource ) {
		if( !empty( $resource['fisier_publicatie'] ) ) {
			$html .= '<a href="' . esc_url( $resource['fisier_publicatie'] ) . '" class="btn btn-lg btn-info rounded-5" target="_blank" rel="nofollow">';
			$html .= '<span>' . esc_html( $resource['anul_publicarii'] ) . '</span>';
			$html .= '</a>';
		}
	}
	$html .= '</div>';
	echo $html;
}
