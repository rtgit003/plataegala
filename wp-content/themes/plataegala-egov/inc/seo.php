<?php
/**
 * SEO helpers: hreflang alternates, structured data hooks.
 *
 * @package PlataEgala
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Output <link rel="alternate" hreflang="..."> tags for WPML languages.
 *
 * Runs only if WPML is active. Can be disabled via the
 * `plataegala_output_hreflang` filter if Yoast SEO's WPML integration is
 * already outputting hreflang tags and duplicates appear.
 */
if ( ! function_exists( 'plataegala_output_hreflang_alternates' ) ) {
	function plataegala_output_hreflang_alternates(): void {
		if ( ! apply_filters( 'plataegala_output_hreflang', true ) ) {
			return;
		}
		if ( ! function_exists( 'icl_get_languages' ) ) {
			return;
		}

		$languages = icl_get_languages( 'skip_missing=0' );
		if ( empty( $languages ) || ! is_array( $languages ) ) {
			return;
		}

		$printed = array();
		foreach ( $languages as $lang ) {
			if ( empty( $lang['url'] ) || empty( $lang['language_code'] ) ) {
				continue;
			}
			$code = $lang['language_code'];
			if ( isset( $printed[ $code ] ) ) {
				continue;
			}
			$printed[ $code ] = true;
			echo '<link rel="alternate" hreflang="' . esc_attr( $code ) . '" href="' . esc_url( $lang['url'] ) . '" />' . "\n";
		}

		// x-default pointing to the current default language
		if ( function_exists( 'wpml_get_default_language' ) ) {
			$default = wpml_get_default_language();
			if ( ! empty( $languages[ $default ]['url'] ) ) {
				echo '<link rel="alternate" hreflang="x-default" href="' . esc_url( $languages[ $default ]['url'] ) . '" />' . "\n";
			}
		}
	}
	add_action( 'wp_head', 'plataegala_output_hreflang_alternates', 1 );
}

/**
 * Output BreadcrumbList JSON-LD on singular pages (not home, not 404, not search).
 *
 * Disable with: add_filter( 'plataegala_output_breadcrumb_jsonld', '__return_false' );
 * Useful if Yoast SEO is already emitting breadcrumb schema.
 */
if ( ! function_exists( 'plataegala_output_breadcrumb_jsonld' ) ) {
	function plataegala_output_breadcrumb_jsonld(): void {
		if ( ! apply_filters( 'plataegala_output_breadcrumb_jsonld', true ) ) {
			return;
		}
		if ( is_front_page() || is_home() || is_404() || is_search() ) {
			return;
		}
		if ( ! is_singular() && ! is_page() ) {
			return;
		}

		$items = array(
			array(
				'@type'    => 'ListItem',
				'position' => 1,
				'name'     => get_bloginfo( 'name' ),
				'item'     => home_url( '/' ),
			),
		);

		$position = 2;

		// Parent page chain (if any)
		$post_id = get_queried_object_id();
		if ( $post_id && is_page() ) {
			$ancestors = array_reverse( get_post_ancestors( $post_id ) );
			foreach ( $ancestors as $ancestor_id ) {
				$items[] = array(
					'@type'    => 'ListItem',
					'position' => $position++,
					'name'     => get_the_title( $ancestor_id ),
					'item'     => get_permalink( $ancestor_id ),
				);
			}
		}

		// Current page
		$items[] = array(
			'@type'    => 'ListItem',
			'position' => $position,
			'name'     => get_the_title( $post_id ),
			'item'     => get_permalink( $post_id ),
		);

		$schema = array(
			'@context'        => 'https://schema.org',
			'@type'           => 'BreadcrumbList',
			'itemListElement' => $items,
		);

		echo '<script type="application/ld+json">' . wp_json_encode( $schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>' . "\n";
	}
	add_action( 'wp_head', 'plataegala_output_breadcrumb_jsonld', 20 );
}

/**
 * Output FAQPage JSON-LD on pages using the FAQ template.
 *
 * Reads ACF repeaters `intrebari_angajatori` and `intrebari_angajati`
 * (each item has `intrebare`/`titlu` + `raspuns`/`descriere`).
 *
 * Disable with: add_filter( 'plataegala_output_faq_jsonld', '__return_false' );
 */
if ( ! function_exists( 'plataegala_output_faq_jsonld' ) ) {
	function plataegala_output_faq_jsonld(): void {
		if ( ! apply_filters( 'plataegala_output_faq_jsonld', true ) ) {
			return;
		}
		if ( ! is_page() ) {
			return;
		}
		$page_id  = get_queried_object_id();
		$template = $page_id ? get_page_template_slug( $page_id ) : '';
		if ( 'templates/faq.php' !== $template ) {
			return;
		}
		if ( ! function_exists( 'plataegala_get_cached_acf_fields' ) ) {
			return;
		}

		$fields  = plataegala_get_cached_acf_fields( $page_id );
		$sources = array();
		if ( ! empty( $fields['intrebari_angajatori'] ) && is_array( $fields['intrebari_angajatori'] ) ) {
			$sources = array_merge( $sources, $fields['intrebari_angajatori'] );
		}
		if ( ! empty( $fields['intrebari_angajati'] ) && is_array( $fields['intrebari_angajati'] ) ) {
			$sources = array_merge( $sources, $fields['intrebari_angajati'] );
		}
		if ( empty( $sources ) ) {
			return;
		}

		$main_entity = array();
		foreach ( $sources as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$question = $row['intrebare'] ?? ( $row['titlu'] ?? '' );
			$answer   = $row['raspuns']   ?? ( $row['descriere'] ?? '' );
			$question = wp_strip_all_tags( (string) $question );
			$answer   = wp_strip_all_tags( (string) $answer, true );
			if ( '' === $question || '' === $answer ) {
				continue;
			}
			$main_entity[] = array(
				'@type'          => 'Question',
				'name'           => $question,
				'acceptedAnswer' => array(
					'@type' => 'Answer',
					'text'  => $answer,
				),
			);
		}

		if ( empty( $main_entity ) ) {
			return;
		}

		$schema = array(
			'@context'   => 'https://schema.org',
			'@type'      => 'FAQPage',
			'mainEntity' => $main_entity,
		);

		echo '<script type="application/ld+json">' . wp_json_encode( $schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>' . "\n";
	}
	add_action( 'wp_head', 'plataegala_output_faq_jsonld', 21 );
}
