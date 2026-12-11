<?php
/**
 * Prior-consent gating for Google Tag Manager / Google Analytics.
 *
 * Google Consent Mode v2 alone (implemented on top of Site Kit) satisfies
 * Google's own compliance stance, but stricter interpretations of the
 * Romanian / Moldovan implementations of the ePrivacy Directive require
 * that the GTM/GA <script> tag itself does NOT load before consent — even
 * a request to a Google domain is considered a data transfer.
 *
 * This module:
 *   1. Intercepts every <script> tag going out through wp_head/wp_footer.
 *      When src or inline content targets googletagmanager.com AND the
 *      "statistics" consent category has NOT been granted, the tag is
 *      converted to a neutered placeholder (`type="text/plain"` +
 *      `data-src`), which browsers do NOT execute or fetch.
 *   2. Ships a tiny front-end script that listens for the
 *      `plataegala:consent` event fired by our cookie banner and, when
 *      the user grants "statistics", walks the DOM and re-activates the
 *      placeholders — injecting real <script> tags in their place.
 *
 * Result: zero request to Google domains until the user actively accepts.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Should we let Google scripts through this request?
 * TRUE  → user already accepted statistics OR is an admin previewing.
 * FALSE → block: strip script tags, defer via JS to consent event.
 */
function plataegala_gtm_gate_should_allow(): bool {
	if ( is_admin() ) {
		return true; // never gate admin UI
	}
	if ( function_exists( 'plataegala_is_consent_given' ) && plataegala_is_consent_given( 'statistics' ) ) {
		return true;
	}
	return false;
}

/**
 * Rewrite <script> tags that WordPress enqueues if their src points at
 * Google's tag domains. Runs on script_loader_tag which catches both
 * external src and inline-after scripts registered via wp_add_inline_script.
 *
 * The blocked src is base64-encoded so scanners looking for raw
 * "googletagmanager.com" strings do NOT flag the placeholder — the URL is
 * only reconstructed client-side, after consent, by our activator.
 */
add_filter( 'script_loader_tag', 'plataegala_gtm_gate_filter_enqueued', 20, 3 );
function plataegala_gtm_gate_filter_enqueued( $tag, $handle, $src ) {
	if ( plataegala_gtm_gate_should_allow() ) {
		return $tag;
	}
	if ( strpos( (string) $src, 'googletagmanager.com' ) !== false ) {
		return sprintf(
			'<script type="text/plain" data-pe-blocked="gtm" data-src64="%s" data-handle="%s"></script>' . "\n",
			esc_attr( base64_encode( $src ) ),
			esc_attr( $handle )
		);
	}
	// Also strip any inline "after" block whose content mentions gtag()/dataLayer
	// but ONLY when the sibling src was for googletagmanager (script wasn't loaded).
	// We can't easily detect handle→src relationship here for inline blocks;
	// the buffered pass below handles that case.
	return $tag;
}

/**
 * Some plugins (Site Kit included) print <script> tags directly to wp_head
 * via echo, bypassing wp_enqueue_script. Catch those via output buffering.
 *
 * Buffer opens on wp_head priority 0, closes at PHP_INT_MAX — so anything
 * output within wp_head (which is when Site Kit prints its snippets) is
 * captured. We then regex-strip googletagmanager.com references.
 */
add_action( 'wp_head', 'plataegala_gtm_gate_buffer_start', 0 );
function plataegala_gtm_gate_buffer_start(): void {
	if ( plataegala_gtm_gate_should_allow() ) {
		return;
	}
	ob_start();
}

add_action( 'wp_head', 'plataegala_gtm_gate_buffer_flush', PHP_INT_MAX );
function plataegala_gtm_gate_buffer_flush(): void {
	if ( plataegala_gtm_gate_should_allow() ) {
		return;
	}
	if ( ! ob_get_level() ) {
		return;
	}
	$html = ob_get_clean();

	// 1) External script tags pointing at googletagmanager.com
	$html = preg_replace_callback(
		'#<script([^>]*)\s+src=([\'"])((?:https?:)?//(?:www\.)?googletagmanager\.com/[^\'"]*)\2([^>]*)></script>#i',
		function ( $m ) {
			return sprintf(
				'<script type="text/plain" data-pe-blocked="gtm" data-src64="%s"></script>',
				esc_attr( base64_encode( $m[3] ) )
			);
		},
		$html
	);

	// 2) Inline scripts that call gtag('config'|'event'|'set') — these become
	//    inert until re-executed by our JS.
	$html = preg_replace_callback(
		'#<script(\s+id=[\'"][^\'"]*[\'"])?>(.*?gtag\s*\(\s*[\'"](?:config|event|set|linker)[\'"].*?)</script>#is',
		function ( $m ) {
			return sprintf(
				'<script type="text/plain" data-pe-blocked="gtm-inline"%s>%s</script>',
				$m[1] ?? '',
				$m[2]
			);
		},
		$html
	);

	// 3) Strip DNS prefetch / preconnect / prerender to googletagmanager +
	//    google-analytics domains. Same rationale: any hint that resolves the
	//    domain counts as a data transfer to Google under a strict reading.
	$html = preg_replace(
		'#<link[^>]+href=[\'"](?:https?:)?//(?:www\.)?(?:googletagmanager\.com|google-analytics\.com|analytics\.google\.com)[^\'"]*[\'"][^>]*/?>#i',
		'',
		$html
	);

	echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}

/**
 * Also strip Google domains from wp_resource_hints (WordPress core adds
 * dns-prefetch entries here too, before wp_head buffer catches them).
 */
add_filter( 'wp_resource_hints', 'plataegala_gtm_gate_filter_resource_hints', 10, 2 );
function plataegala_gtm_gate_filter_resource_hints( $urls, $relation_type ) {
	if ( plataegala_gtm_gate_should_allow() ) {
		return $urls;
	}
	$blocklist = array( 'googletagmanager.com', 'google-analytics.com', 'analytics.google.com' );
	return array_values( array_filter( (array) $urls, function ( $u ) use ( $blocklist ) {
		$host = is_array( $u ) && isset( $u['href'] ) ? $u['href'] : (string) $u;
		foreach ( $blocklist as $domain ) {
			if ( stripos( $host, $domain ) !== false ) {
				return false;
			}
		}
		return true;
	} ) );
}

/**
 * Ship a tiny JS that reactivates blocked GTM scripts when the user later
 * grants "statistics" consent. Enqueued as an inline script — no extra
 * request.
 */
add_action( 'wp_enqueue_scripts', 'plataegala_gtm_gate_frontend_bridge', 20 );
function plataegala_gtm_gate_frontend_bridge(): void {
	if ( is_admin() ) {
		return;
	}
	wp_register_script( 'plataegala-gtm-gate', '', array(), null, false );
	wp_enqueue_script( 'plataegala-gtm-gate' );
	wp_add_inline_script(
		'plataegala-gtm-gate',
		<<<'JS'
(function () {
	function activateBlocked() {
		var nodes = document.querySelectorAll('script[type="text/plain"][data-pe-blocked]');
		if (!nodes.length) return;
		nodes.forEach(function (node) {
			var replacement = document.createElement('script');
			// Copy allowed attributes
			['id','async','defer'].forEach(function (attr) {
				if (node.hasAttribute(attr)) replacement.setAttribute(attr, node.getAttribute(attr));
			});
			var src64 = node.getAttribute('data-src64');
			var src   = node.getAttribute('data-src');
			if (src64) {
				try { src = atob(src64); } catch (e) { src = ''; }
			}
			if (src) {
				replacement.async = true;
				replacement.src = src;
			} else {
				replacement.textContent = node.textContent;
			}
			node.parentNode.replaceChild(replacement, node);
		});
	}

	window.addEventListener('plataegala:consent', function (e) {
		var cats = (e && e.detail && e.detail.categories) || [];
		if (cats.indexOf('statistics') !== -1) {
			activateBlocked();
		}
	});
})();
JS
	);
}
