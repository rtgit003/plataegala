<?php
/**
 * Lightweight bot/spam protection for Contact Form 7.
 *
 *   - Hidden honeypot field (invisible to humans, addressed to dumb bots).
 *   - Minimum-fill-time check: forms submitted in under 3 seconds are flagged
 *     as spam.
 *
 * Both checks raise the standard CF7 "spam" flag — CF7 then handles the
 * response with its own error message, no separate UX needed. Akismet, if
 * installed later, layers on top without conflict.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Only run if Contact Form 7 is active.
if ( ! defined( 'WPCF7_VERSION' ) && ! function_exists( 'wpcf7_contact_form' ) ) {
	// CF7 may load after this file is included. Gate the hooks but still
	// register them — they will simply not be invoked if CF7 is missing.
}

/**
 * Inject the honeypot input and a submission timestamp into every CF7 form.
 */
add_filter( 'wpcf7_form_elements', 'plataegala_cf7_inject_bot_traps' );
function plataegala_cf7_inject_bot_traps( $content ) {
	$honeypot = '<div class="plataegala-hp" aria-hidden="true" '
		. 'style="position:absolute;left:-9999px;top:-9999px;height:0;width:0;overflow:hidden;">'
		. '<label for="plataegala_hp">' . esc_html__( 'Lasă acest câmp gol', 'plataegala' ) . '</label>'
		. '<input id="plataegala_hp" type="text" name="plataegala_hp" value="" autocomplete="off" tabindex="-1">'
		. '</div>';

	$timestamp = '<input type="hidden" name="plataegala_ts" value="' . esc_attr( (string) time() ) . '">';

	return $content . $honeypot . $timestamp;
}

/**
 * Flag any submission that filled the honeypot OR was sent faster than a
 * human could reasonably manage (< 3 seconds).
 */
/**
 * Per-IP rate-limit: max N submissions in a rolling window. Default = 5
 * submissions per hour, generous for humans, tight for floods. Configurable
 * via filters `plataegala_cf7_rate_limit_max` and `..._window`.
 */
const PLATAEGALA_CF7_RATE_LIMIT_MAX    = 5;
const PLATAEGALA_CF7_RATE_LIMIT_WINDOW = HOUR_IN_SECONDS;

add_filter( 'wpcf7_spam', 'plataegala_cf7_check_bot_traps', 10, 2 );
function plataegala_cf7_check_bot_traps( $is_spam, $submission = null ) {
	if ( $is_spam ) {
		return $is_spam;
	}

	if ( ! empty( $_POST['plataegala_hp'] ) ) {
		if ( function_exists( 'plataegala_stats_inc' ) ) {
			plataegala_stats_inc( 'spam_blocked', 'honeypot' );
		}
		return true;
	}

	$ts = isset( $_POST['plataegala_ts'] ) ? (int) $_POST['plataegala_ts'] : 0;
	if ( $ts > 0 && ( time() - $ts ) < 3 ) {
		if ( function_exists( 'plataegala_stats_inc' ) ) {
			plataegala_stats_inc( 'spam_blocked', 'fast_fill' );
		}
		return true;
	}

	// Rate limit per IP (sliding window via transient counter).
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? (string) $_SERVER['REMOTE_ADDR'] : '';
	if ( $ip !== '' ) {
		$salt    = wp_salt( 'nonce' );
		$key     = 'pe_cf7_rate_' . substr( hash( 'sha256', $salt . '|' . $ip ), 0, 16 );
		$max     = (int) apply_filters( 'plataegala_cf7_rate_limit_max',    PLATAEGALA_CF7_RATE_LIMIT_MAX );
		$window  = (int) apply_filters( 'plataegala_cf7_rate_limit_window', PLATAEGALA_CF7_RATE_LIMIT_WINDOW );
		$current = (int) get_transient( $key );

		if ( $current >= $max ) {
			if ( function_exists( 'plataegala_stats_inc' ) ) {
				plataegala_stats_inc( 'spam_blocked', 'rate_limit' );
			}
			return true;
		}

		set_transient( $key, $current + 1, $window );
	}

	return false;
}
