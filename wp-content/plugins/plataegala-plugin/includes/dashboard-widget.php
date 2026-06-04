<?php
/**
 * PlataEgala admin dashboard widget.
 *
 * Surface 4 quick KPIs:
 *   • Cookie consent (acceptance breakdown for the chosen window)
 *   • Calculator funnel (step-1 → completed conversion)
 *   • Spam blocked by the CF7 honeypot / fast-fill traps
 *   • Front-end traffic split by language
 *
 * Each card has a 7-day sparkline (inline SVG) computed from the daily stats
 * tracker buckets. The widget header has a 7/30/90-day period selector — the
 * choice is saved per-user in user-meta so it sticks across logins.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'wp_dashboard_setup', 'plataegala_register_dashboard_widget' );
function plataegala_register_dashboard_widget(): void {
	// Editors (edit_others_posts) and admins (manage_options) — visibility only.
	// Destructive operations remain gated to manage_options elsewhere.
	if ( ! current_user_can( 'edit_others_posts' ) ) {
		return;
	}
	wp_add_dashboard_widget(
		'plataegala_stats_widget',
		__( 'PlataEgala — Analiză', 'plataegala' ),
		'plataegala_render_dashboard_widget'
	);
}

/**
 * Build a tiny inline SVG sparkline from a list of daily values.
 */
function plataegala_sparkline_svg( array $values, string $color = '#0058d2' ): string {
	$w = 90;
	$h = 28;
	$n = count( $values );
	if ( $n < 2 ) {
		$values = $n === 1 ? array( $values[0], $values[0] ) : array( 0, 0 );
		$n      = 2;
	}
	$max = max( $values );
	$min = min( $values );
	if ( $max === $min ) {
		$max = $min + 1; // flatten line
	}
	$step   = $w / ( $n - 1 );
	$points = array();
	foreach ( $values as $i => $v ) {
		$x = number_format( $i * $step, 1, '.', '' );
		$y = number_format( $h - ( ( $v - $min ) / ( $max - $min ) ) * ( $h - 4 ) - 2, 1, '.', '' );
		$points[] = "$x,$y";
	}
	$path = implode( ' ', $points );

	// also build a filled area below the line
	$area_path = $path . ' ' . number_format( ( $n - 1 ) * $step, 1, '.', '' ) . ",$h 0,$h";

	return sprintf(
		'<svg viewBox="0 0 %1$d %2$d" width="%1$d" height="%2$d" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" class="pe-stats__spark">'
		. '<polyline points="%3$s" fill="%4$s" fill-opacity="0.1" stroke="none"/>'
		. '<polyline points="%5$s" fill="none" stroke="%4$s" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>'
		. '</svg>',
		$w, $h, esc_attr( $area_path ), esc_attr( $color ), esc_attr( $path )
	);
}

/**
 * Sum a sub-set of keys across the daily breakdown — used for the funnel
 * and consent sparklines where we want a single trend line.
 */
function plataegala_daily_totals( string $bucket, int $days, array $only_keys = array() ): array {
	$daily = plataegala_stats_get_daily( $bucket, $days );
	$out   = array();
	foreach ( $daily as $date => $entries ) {
		$sum = 0;
		foreach ( $entries as $k => $v ) {
			if ( $only_keys && ! in_array( $k, $only_keys, true ) ) {
				continue;
			}
			$sum += (int) $v;
		}
		$out[] = $sum;
	}
	return $out;
}

/**
 * AJAX endpoint: persist the chosen period (7 / 30 / 90 days) in user-meta.
 */
add_action( 'wp_ajax_plataegala_set_dashboard_period', 'plataegala_set_dashboard_period' );
function plataegala_set_dashboard_period(): void {
	if ( ! current_user_can( 'edit_others_posts' ) ) {
		wp_send_json_error( array( 'msg' => 'forbidden' ), 403 );
	}
	check_ajax_referer( 'plataegala_dashboard', 'nonce' );
	$days = isset( $_POST['days'] ) ? (int) $_POST['days'] : 30;
	if ( ! in_array( $days, array( 7, 30, 90 ), true ) ) {
		$days = 30;
	}
	update_user_meta( get_current_user_id(), 'plataegala_dashboard_days', $days );
	wp_send_json_success( array( 'days' => $days ) );
}

function plataegala_render_dashboard_widget(): void {
	if ( ! function_exists( 'plataegala_stats_get' ) ) {
		echo '<p>' . esc_html__( 'Stats tracker indisponibil.', 'plataegala' ) . '</p>';
		return;
	}

	$days = (int) get_user_meta( get_current_user_id(), 'plataegala_dashboard_days', true );
	if ( ! in_array( $days, array( 7, 30, 90 ), true ) ) {
		$days = 30;
	}

	$consent = plataegala_stats_get( 'consent', $days );
	$funnel  = plataegala_stats_get( 'funnel',  $days );
	$spam    = plataegala_stats_get( 'spam_blocked', $days );
	$lang    = plataegala_stats_get( 'lang_views', $days );

	$accepted = (int) ( $consent['accepted_all'] ?? 0 );
	$rejected = (int) ( $consent['rejected_all'] ?? 0 );
	$partial  = (int) ( $consent['partial']      ?? 0 );
	$consent_total = $accepted + $rejected + $partial;

	$pct = fn( $part, $whole ) => $whole > 0 ? round( ( $part / $whole ) * 100 ) : 0;

	// Sparklines — last 7 days regardless of selected window, so the trend
	// arrow stays meaningful even when the headline window is wide.
	$sl_days = 7;
	$sl_consent = plataegala_daily_totals( 'consent', $sl_days, array( 'accepted_all', 'rejected_all', 'partial' ) );
	$sl_funnel  = plataegala_daily_totals( 'funnel',  $sl_days, array( 'completed' ) );
	$sl_spam    = plataegala_daily_totals( 'spam_blocked', $sl_days );
	$sl_lang    = plataegala_daily_totals( 'lang_views', $sl_days );

	$ajax_url    = admin_url( 'admin-ajax.php' );
	$ajax_nonce  = wp_create_nonce( 'plataegala_dashboard' );
	?>
	<div class="pe-stats" data-days="<?php echo (int) $days; ?>">

		<div class="pe-stats__toolbar">
			<span class="pe-stats__period-label"><?php esc_html_e( 'Perioadă:', 'plataegala' ); ?></span>
			<div class="pe-stats__period" role="tablist">
				<?php foreach ( array( 7, 30, 90 ) as $d ) : ?>
					<button type="button"
						class="pe-stats__period-btn <?php echo $d === $days ? 'is-active' : ''; ?>"
						data-days="<?php echo (int) $d; ?>">
						<?php
						printf(
							/* translators: %d — number of days */
							esc_html__( '%d zile', 'plataegala' ),
							(int) $d
						);
						?>
					</button>
				<?php endforeach; ?>
			</div>
		</div>

		<div class="pe-stats__grid">

			<div class="pe-stats__card">
				<div class="pe-stats__card-head">
					<h3><?php esc_html_e( 'Consimțământ cookie', 'plataegala' ); ?></h3>
					<?php echo plataegala_sparkline_svg( $sl_consent, '#0058d2' ); /* phpcs:ignore */ ?>
				</div>
				<div class="pe-stats__big"><?php echo (int) $consent_total; ?></div>
				<div class="pe-stats__hint"><?php esc_html_e( 'decizii înregistrate', 'plataegala' ); ?></div>
				<div class="pe-stats__row">
					<span><?php esc_html_e( 'Acceptat tot', 'plataegala' ); ?></span>
					<b><?php echo (int) $accepted; ?> (<?php echo (int) $pct( $accepted, $consent_total ); ?>%)</b>
				</div>
				<div class="pe-stats__bar pe-stats__bar--green"><span style="width:<?php echo (int) $pct( $accepted, $consent_total ); ?>%"></span></div>
				<div class="pe-stats__row">
					<span><?php esc_html_e( 'Doar necesare', 'plataegala' ); ?></span>
					<b><?php echo (int) $rejected; ?> (<?php echo (int) $pct( $rejected, $consent_total ); ?>%)</b>
				</div>
				<div class="pe-stats__bar pe-stats__bar--orange"><span style="width:<?php echo (int) $pct( $rejected, $consent_total ); ?>%"></span></div>
				<div class="pe-stats__row">
					<span><?php esc_html_e( 'Parțial', 'plataegala' ); ?></span>
					<b><?php echo (int) $partial; ?> (<?php echo (int) $pct( $partial, $consent_total ); ?>%)</b>
				</div>
				<div class="pe-stats__bar"><span style="width:<?php echo (int) $pct( $partial, $consent_total ); ?>%"></span></div>
			</div>

			<div class="pe-stats__card">
				<div class="pe-stats__card-head">
					<h3><?php esc_html_e( 'Funnel calculator salarial', 'plataegala' ); ?></h3>
					<?php echo plataegala_sparkline_svg( $sl_funnel, '#027a48' ); /* phpcs:ignore */ ?>
				</div>
				<?php
				$s1 = (int) ( $funnel['step_1'] ?? 0 );
				$s2 = (int) ( $funnel['step_2'] ?? 0 );
				$s3 = (int) ( $funnel['step_3'] ?? 0 );
				$s4 = (int) ( $funnel['step_4'] ?? 0 );
				$cc = (int) ( $funnel['completed'] ?? 0 );
				$rows = array(
					array( __( 'Pas 1 — Funcții', 'plataegala' ),    $s1 ),
					array( __( 'Pas 2 — Mod comparare', 'plataegala' ), $s2 ),
					array( __( 'Pas 3 — Date salariale', 'plataegala' ), $s3 ),
					array( __( 'Pas 4 — Raport', 'plataegala' ),       $s4 ),
					array( __( 'Rapoarte generate', 'plataegala' ),     $cc ),
				);
				foreach ( $rows as $r ) :
					$w = $s1 > 0 ? (int) round( ( $r[1] / $s1 ) * 100 ) : 0;
					?>
					<div class="pe-stats__row">
						<span><?php echo esc_html( $r[0] ); ?></span>
						<b><?php echo (int) $r[1]; ?></b>
					</div>
					<div class="pe-stats__bar"><span style="width:<?php echo $w; ?>%"></span></div>
				<?php endforeach; ?>
				<?php if ( $s1 > 0 ) : ?>
					<div class="pe-stats__hint" style="margin-top:6px;">
						<?php
						/* translators: %s — conversion percentage from step 1 to completion */
						printf( esc_html__( 'Rata de finalizare: %s%%', 'plataegala' ), (int) round( ( $cc / $s1 ) * 100 ) );
						?>
					</div>
				<?php endif; ?>
			</div>

			<div class="pe-stats__card">
				<div class="pe-stats__card-head">
					<h3><?php esc_html_e( 'Spam blocat (CF7)', 'plataegala' ); ?></h3>
					<?php echo plataegala_sparkline_svg( $sl_spam, '#b42318' ); /* phpcs:ignore */ ?>
				</div>
				<div class="pe-stats__big"><?php echo (int) array_sum( $spam ); ?></div>
				<div class="pe-stats__hint">
					<?php
					printf(
						/* translators: %d — period in days */
						esc_html__( 'ultimele %d zile', 'plataegala' ),
						(int) $days
					);
					?>
				</div>
				<div class="pe-stats__row">
					<span><?php esc_html_e( 'Honeypot', 'plataegala' ); ?></span>
					<b><?php echo (int) ( $spam['honeypot'] ?? 0 ); ?></b>
				</div>
				<div class="pe-stats__row">
					<span><?php esc_html_e( 'Umplere prea rapidă', 'plataegala' ); ?></span>
					<b><?php echo (int) ( $spam['fast_fill'] ?? 0 ); ?></b>
				</div>
				<?php if ( ! empty( $spam['rate_limit'] ) ) : ?>
					<div class="pe-stats__row">
						<span><?php esc_html_e( 'Rate limit', 'plataegala' ); ?></span>
						<b><?php echo (int) $spam['rate_limit']; ?></b>
					</div>
				<?php endif; ?>
			</div>

			<div class="pe-stats__card">
				<div class="pe-stats__card-head">
					<h3><?php esc_html_e( 'Trafic frontend pe limbi', 'plataegala' ); ?></h3>
					<?php echo plataegala_sparkline_svg( $sl_lang, '#0058d2' ); /* phpcs:ignore */ ?>
				</div>
				<?php
				$total_lang = array_sum( $lang );
				$lang_labels = array( 'ro' => '🇷🇴 Română', 'en' => '🇬🇧 English', 'ru' => '🇷🇺 Русский' );
				foreach ( $lang_labels as $code => $label ) :
					$n = (int) ( $lang[ $code ] ?? 0 );
					$w = (int) $pct( $n, $total_lang );
					?>
					<div class="pe-stats__row">
						<span><?php echo esc_html( $label ); ?></span>
						<b><?php echo $n; ?> (<?php echo $w; ?>%)</b>
					</div>
					<div class="pe-stats__bar"><span style="width:<?php echo $w; ?>%"></span></div>
				<?php endforeach; ?>
				<?php if ( $total_lang === 0 ) : ?>
					<div class="pe-stats__hint" style="margin-top:6px;"><?php esc_html_e( 'Date insuficiente — afișarea apare după primele vizite.', 'plataegala' ); ?></div>
				<?php endif; ?>
			</div>

		</div>
	</div>

	<script>
	(function(){
		var w = document.querySelector('#plataegala_stats_widget [data-days]');
		if (!w) return;
		var btns = w.querySelectorAll('.pe-stats__period-btn');
		btns.forEach(function(btn){
			btn.addEventListener('click', function(){
				var days = parseInt(btn.dataset.days, 10);
				var b = new FormData();
				b.append('action', 'plataegala_set_dashboard_period');
				b.append('nonce',  <?php echo wp_json_encode( $ajax_nonce ); ?>);
				b.append('days', days);
				fetch(<?php echo wp_json_encode( $ajax_url ); ?>, {
					method:'POST', credentials:'same-origin', body:b
				}).then(function(){ location.reload(); });
			});
		});
	})();
	</script>
	<?php
}
