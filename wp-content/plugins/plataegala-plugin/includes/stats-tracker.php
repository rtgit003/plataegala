<?php
/**
 * Lightweight stats tracker. All counters live in a single option
 * (plataegala_stats) bucketed per-day, retained for 60 days. No new DB
 * tables — keeps deploys frictionless and ops zero.
 *
 * Buckets used by the dashboard widget:
 *   - lang_views        per-language frontend page-view counter
 *   - spam_blocked      CF7 honeypot / fast-fill catches
 *   - funnel            calculator step entries (step_1..step_4 + completed)
 *   - consent           cookie banner outcomes (accepted_all, rejected_all,
 *                       partial) + categories breakdown
 *
 * Public API:
 *   plataegala_stats_inc(bucket, key, delta = 1)
 *   plataegala_stats_get(bucket, days = 30)  → flat key => total over window
 *   plataegala_stats_get_daily(bucket, days = 7) → [date => [key => count]]
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const PLATAEGALA_STATS_OPTION  = 'plataegala_stats';
const PLATAEGALA_STATS_RETAIN  = 60; // days

function plataegala_stats_today(): string {
	return wp_date( 'Y-m-d' );
}

function plataegala_stats_load(): array {
	$d = get_option( PLATAEGALA_STATS_OPTION );
	return is_array( $d ) ? $d : array();
}

function plataegala_stats_save( array $data ): void {
	update_option( PLATAEGALA_STATS_OPTION, $data, false );
}

/**
 * Increment a counter for today. `bucket` is the analytics group, `key` is
 * the dimension (e.g. bucket=lang_views, key=ro).
 */
function plataegala_stats_inc( string $bucket, string $key, int $delta = 1 ): void {
	$data  = plataegala_stats_load();
	$today = plataegala_stats_today();

	if ( ! isset( $data[ $today ] ) ) {
		$data[ $today ] = array();
	}
	if ( ! isset( $data[ $today ][ $bucket ] ) ) {
		$data[ $today ][ $bucket ] = array();
	}
	$data[ $today ][ $bucket ][ $key ] = ( $data[ $today ][ $bucket ][ $key ] ?? 0 ) + $delta;

	// Prune anything older than retention window.
	$cutoff = wp_date( 'Y-m-d', strtotime( '-' . PLATAEGALA_STATS_RETAIN . ' days' ) );
	foreach ( array_keys( $data ) as $d ) {
		if ( $d < $cutoff ) {
			unset( $data[ $d ] );
		}
	}

	plataegala_stats_save( $data );
}

/**
 * Sum counters across the last N days. Returns [key => total].
 */
function plataegala_stats_get( string $bucket, int $days = 30 ): array {
	$data  = plataegala_stats_load();
	$out   = array();
	$from  = wp_date( 'Y-m-d', strtotime( '-' . ( max( 1, $days ) - 1 ) . ' days' ) );

	foreach ( $data as $date => $day_data ) {
		if ( $date < $from ) {
			continue;
		}
		if ( empty( $day_data[ $bucket ] ) || ! is_array( $day_data[ $bucket ] ) ) {
			continue;
		}
		foreach ( $day_data[ $bucket ] as $k => $v ) {
			$out[ $k ] = ( $out[ $k ] ?? 0 ) + (int) $v;
		}
	}

	return $out;
}

/**
 * Day-by-day breakdown for sparklines / small charts.
 */
function plataegala_stats_get_daily( string $bucket, int $days = 7 ): array {
	$data = plataegala_stats_load();
	$out  = array();
	for ( $i = $days - 1; $i >= 0; $i-- ) {
		$date = wp_date( 'Y-m-d', strtotime( "-$i days" ) );
		$out[ $date ] = ( ! empty( $data[ $date ][ $bucket ] ) && is_array( $data[ $date ][ $bucket ] ) )
			? $data[ $date ][ $bucket ]
			: array();
	}
	return $out;
}

/**
 * Front-end language counter — counts unique-ish sessions, not every refresh.
 *
 * Excluded:
 *   - admin requests / AJAX / cron / REST / robots / feeds
 *   - logged-in users (admins testing won't pollute stats)
 *   - same visitor within the dedupe window (cookie-based, default 30 min)
 *   - obvious bots by User-Agent
 *
 * The dedupe is best-effort: visitors who clear cookies still re-count, and
 * the cookie is per-language so a switch between RO/EN/RU still records.
 */
const PLATAEGALA_LANG_VIEW_TTL = 30 * MINUTE_IN_SECONDS;

add_action( 'template_redirect', 'plataegala_stats_track_lang_view' );
function plataegala_stats_track_lang_view(): void {
	if ( is_admin() || wp_doing_ajax() || wp_doing_cron() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return;
	}
	if ( is_robots() || is_feed() || is_trackback() || is_preview() ) {
		return;
	}
	if ( is_user_logged_in() ) {
		return;
	}

	// Skip well-known bots (cheap UA sniff — not a full anti-bot system).
	$ua = isset( $_SERVER['HTTP_USER_AGENT'] ) ? (string) $_SERVER['HTTP_USER_AGENT'] : '';
	if ( $ua === '' || preg_match( '~bot|crawler|spider|crawling|preview|facebookexternalhit|slurp|curl|wget|python-requests|headlesschrome~i', $ua ) ) {
		return;
	}

	$lang        = ( apply_filters( 'wpml_current_language', null ) ) ?: 'ro';
	$cookie_name = 'plataegala_lv_' . $lang;

	if ( ! empty( $_COOKIE[ $cookie_name ] ) ) {
		return; // already counted this visitor in the dedupe window
	}

	plataegala_stats_inc( 'lang_views', $lang );

	// Best-effort dedupe cookie. setcookie() only works if no output has been
	// sent yet; on a real front-end request template_redirect runs before any
	// rendering, so this is fine.
	if ( ! headers_sent() ) {
		setcookie(
			$cookie_name,
			'1',
			array(
				'expires'  => time() + PLATAEGALA_LANG_VIEW_TTL,
				'path'     => '/',
				'samesite' => 'Lax',
				'secure'   => is_ssl(),
				'httponly' => true,
			)
		);
	}
}

/**
 * AJAX endpoint — calculator funnel & consent log. Called from JS.
 */
add_action( 'wp_ajax_plataegala_stats_event',        'plataegala_stats_ajax_event' );
add_action( 'wp_ajax_nopriv_plataegala_stats_event', 'plataegala_stats_ajax_event' );
function plataegala_stats_ajax_event(): void {
	check_ajax_referer( 'plataegala_stats', 'nonce' );

	$bucket = isset( $_POST['bucket'] ) ? sanitize_key( wp_unslash( $_POST['bucket'] ) ) : '';
	$key    = isset( $_POST['key'] ) ? sanitize_key( wp_unslash( $_POST['key'] ) ) : '';

	// Whitelist accepted buckets/keys to keep this endpoint safe to expose.
	$allowed = array(
		'funnel'  => array( 'step_1', 'step_2', 'step_3', 'step_4', 'completed' ),
		'consent' => array( 'accepted_all', 'rejected_all', 'partial', 'cat_functional', 'cat_statistics' ),
	);
	if ( ! isset( $allowed[ $bucket ] ) || ! in_array( $key, $allowed[ $bucket ], true ) ) {
		wp_send_json_error( array( 'msg' => 'invalid' ), 400 );
	}

	plataegala_stats_inc( $bucket, $key );

	// Also track language alongside consent decisions, for the dashboard split.
	if ( $bucket === 'consent' && in_array( $key, array( 'accepted_all', 'rejected_all', 'partial' ), true ) ) {
		$lang = ( apply_filters( 'wpml_current_language', null ) ) ?: 'ro';
		plataegala_stats_inc( 'consent_by_lang', $lang );
	}

	wp_send_json_success();
}

/**
 * Inject a small JS bridge so other scripts (calculator, cookie banner) can
 * record events without re-implementing fetch + nonce.
 */
add_action( 'wp_enqueue_scripts', 'plataegala_stats_enqueue_bridge', 5 );
function plataegala_stats_enqueue_bridge(): void {
	if ( is_admin() ) {
		return;
	}
	wp_register_script( 'plataegala-stats', '', array(), null, true );
	wp_enqueue_script( 'plataegala-stats' );
	wp_add_inline_script(
		'plataegala-stats',
		'window.plataegalaStats=window.plataegalaStats||{
			url: ' . wp_json_encode( admin_url( 'admin-ajax.php' ) ) . ',
			nonce: ' . wp_json_encode( wp_create_nonce( 'plataegala_stats' ) ) . ',
			send: function(bucket, key){
				try {
					var b = new FormData();
					b.append("action","plataegala_stats_event");
					b.append("nonce", this.nonce);
					b.append("bucket", bucket);
					b.append("key", key);
					return fetch(this.url, {method:"POST", credentials:"same-origin", body:b, keepalive:true});
				} catch (e) {}
			}
		};'
	);
}
