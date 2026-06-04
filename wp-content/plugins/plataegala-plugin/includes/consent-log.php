<?php
/**
 * GDPR consent log — proof of consent.
 *
 * For every cookie-banner decision we store a row with:
 *   - timestamp (UTC)
 *   - decision (accepted_all / rejected_all / partial)
 *   - categories accepted (CSV)
 *   - language at time of consent
 *   - IP hash (SHA256 — not the raw IP, GDPR-friendly)
 *   - UA hash (SHA256, truncated)
 *   - URL where the banner was shown
 *
 * Rows are kept for 13 months (GDPR audit window) and then auto-pruned.
 * Admin page exposes the log with filters and CSV export.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const PLATAEGALA_CONSENT_LOG_TABLE   = 'plataegala_consent_log';
const PLATAEGALA_CONSENT_LOG_RETAIN  = 400; // days (~13 months)

/* ------------------------------------------------------------------------
 * Table install on plugin load (idempotent).
 * ------------------------------------------------------------------------ */

add_action( 'admin_init', 'plataegala_consent_log_install_table' );
function plataegala_consent_log_install_table(): void {
	global $wpdb;
	$table   = $wpdb->prefix . PLATAEGALA_CONSENT_LOG_TABLE;
	$charset = $wpdb->get_charset_collate();

	$sql = "CREATE TABLE IF NOT EXISTS $table (
		id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
		ts          DATETIME        NOT NULL,
		decision    VARCHAR(20)     NOT NULL,
		categories  VARCHAR(100)    NOT NULL,
		lang        VARCHAR(8)      NOT NULL,
		ip_hash     CHAR(64)        NOT NULL,
		ua_hash     CHAR(32)        NOT NULL,
		url         VARCHAR(255)    NOT NULL,
		PRIMARY KEY (id),
		KEY ts (ts),
		KEY decision (decision),
		KEY lang (lang),
		KEY ip_hash (ip_hash)
	) $charset;";

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta( $sql );
}

/* ------------------------------------------------------------------------
 * AJAX endpoint to record a consent decision (called from cookie-banner.js
 * via the existing stats bridge — separate hook so payload can be larger).
 * ------------------------------------------------------------------------ */

add_action( 'wp_ajax_plataegala_consent_log',        'plataegala_consent_log_record' );
add_action( 'wp_ajax_nopriv_plataegala_consent_log', 'plataegala_consent_log_record' );
function plataegala_consent_log_record(): void {
	check_ajax_referer( 'plataegala_stats', 'nonce' );

	$decision   = isset( $_POST['decision'] ) ? sanitize_key( wp_unslash( $_POST['decision'] ) ) : '';
	$categories = isset( $_POST['categories'] ) ? sanitize_text_field( wp_unslash( $_POST['categories'] ) ) : '';
	$url        = isset( $_POST['url'] ) ? esc_url_raw( wp_unslash( $_POST['url'] ) ) : '';

	if ( ! in_array( $decision, array( 'accepted_all', 'rejected_all', 'partial' ), true ) ) {
		wp_send_json_error( array( 'msg' => 'invalid' ), 400 );
	}

	$lang = ( apply_filters( 'wpml_current_language', null ) ) ?: 'ro';
	$ip   = isset( $_SERVER['REMOTE_ADDR'] ) ? (string) $_SERVER['REMOTE_ADDR'] : '';
	$ua   = isset( $_SERVER['HTTP_USER_AGENT'] ) ? (string) $_SERVER['HTTP_USER_AGENT'] : '';

	$salt       = wp_salt( 'nonce' );
	$ip_hash    = hash( 'sha256', $salt . '|' . $ip );
	$ua_hash    = substr( hash( 'sha256', $salt . '|' . $ua ), 0, 32 );
	$categories = mb_substr( $categories, 0, 100 );

	global $wpdb;
	$table = $wpdb->prefix . PLATAEGALA_CONSENT_LOG_TABLE;

	// Dedup: skip insert when the SAME visitor (ip_hash) sent the SAME
	// decision + categories in the last 24 hours. Different decisions or
	// different categories within 24h are always logged — they represent
	// a real consent change.
	$dedup_window  = (int) apply_filters( 'plataegala_consent_log_dedup_seconds', 24 * HOUR_IN_SECONDS );
	$existing_id   = $wpdb->get_var( $wpdb->prepare(
		"SELECT id FROM $table
		 WHERE ip_hash = %s AND decision = %s AND categories = %s AND ts > %s
		 ORDER BY ts DESC LIMIT 1",
		$ip_hash,
		$decision,
		$categories,
		gmdate( 'Y-m-d H:i:s', time() - $dedup_window )
	) );

	if ( $existing_id ) {
		wp_send_json_success( array( 'deduped' => true ) );
	}

	$wpdb->insert(
		$table,
		array(
			'ts'         => gmdate( 'Y-m-d H:i:s' ),
			'decision'   => $decision,
			'categories' => $categories,
			'lang'       => mb_substr( $lang, 0, 8 ),
			'ip_hash'    => $ip_hash,
			'ua_hash'    => $ua_hash,
			'url'        => mb_substr( $url, 0, 255 ),
		),
		array( '%s', '%s', '%s', '%s', '%s', '%s', '%s' )
	);

	// Cheap rolling prune — one in 50 inserts triggers a delete of old rows.
	if ( wp_rand( 0, 49 ) === 0 ) {
		$wpdb->query( $wpdb->prepare(
			"DELETE FROM {$wpdb->prefix}" . PLATAEGALA_CONSENT_LOG_TABLE
			. ' WHERE ts < %s',
			gmdate( 'Y-m-d H:i:s', time() - ( PLATAEGALA_CONSENT_LOG_RETAIN * DAY_IN_SECONDS ) )
		) );
	}

	wp_send_json_success();
}

/* ------------------------------------------------------------------------
 * Admin page — submenu under "Calculator salarial" parent.
 * ------------------------------------------------------------------------ */

add_action( 'admin_menu', 'plataegala_consent_log_menu' );
function plataegala_consent_log_menu(): void {
	add_management_page(
		__( 'Registru consimțământ cookie', 'plataegala' ),
		__( 'Registru cookie', 'plataegala' ),
		'manage_options',
		'plataegala-consent-log',
		'plataegala_consent_log_render'
	);
}

/**
 * Handle manual purge submissions before the page renders.
 * Two actions: purge_older (older than N days) and purge_all.
 */
add_action( 'admin_init', 'plataegala_consent_log_handle_purge' );
function plataegala_consent_log_handle_purge(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	if ( ! isset( $_POST['plataegala_consent_action'] ) ) {
		return;
	}
	if ( ! isset( $_POST['plataegala_consent_nonce'] ) || ! wp_verify_nonce( $_POST['plataegala_consent_nonce'], 'plataegala_consent_purge' ) ) {
		return;
	}

	global $wpdb;
	$table   = $wpdb->prefix . PLATAEGALA_CONSENT_LOG_TABLE;
	$action  = sanitize_key( wp_unslash( $_POST['plataegala_consent_action'] ) );
	$deleted = 0;

	if ( $action === 'purge_older' ) {
		$days = isset( $_POST['plataegala_consent_days'] ) ? (int) $_POST['plataegala_consent_days'] : 0;
		if ( in_array( $days, array( 30, 90, 180, 365 ), true ) ) {
			$deleted = (int) $wpdb->query( $wpdb->prepare(
				"DELETE FROM $table WHERE ts < %s",
				gmdate( 'Y-m-d H:i:s', time() - ( $days * DAY_IN_SECONDS ) )
			) );
		}
	} elseif ( $action === 'purge_all' ) {
		$deleted = (int) $wpdb->query( "DELETE FROM $table" );
		$wpdb->query( "OPTIMIZE TABLE $table" );

		// Reset and consent counter bucket inside the dashboard widget so
		// the two views stay in sync — when the audit log is wiped, the
		// per-day consent stats are also cleared.
		$stats = function_exists( 'plataegala_stats_load' ) ? plataegala_stats_load() : array();
		foreach ( $stats as $date => $day_data ) {
			if ( isset( $day_data['consent'] ) ) {
				unset( $stats[ $date ]['consent'] );
			}
		}
		if ( function_exists( 'plataegala_stats_save' ) ) {
			plataegala_stats_save( $stats );
		}
	}

	wp_safe_redirect( add_query_arg( array(
		'page'              => 'plataegala-consent-log',
		'plataegala_purged' => $deleted,
	), admin_url( 'tools.php' ) ) );
	exit;
}

/**
 * Pretty-print a byte count as B / KB / MB.
 */
function plataegala_format_bytes( $bytes ): string {
	$bytes = max( 0, (int) $bytes );
	if ( $bytes < 1024 ) {
		return $bytes . ' B';
	}
	if ( $bytes < 1024 * 1024 ) {
		return number_format_i18n( $bytes / 1024, 1 ) . ' KB';
	}
	return number_format_i18n( $bytes / 1024 / 1024, 2 ) . ' MB';
}

function plataegala_consent_log_render(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Acces interzis.', 'plataegala' ) );
	}

	global $wpdb;
	$table = $wpdb->prefix . PLATAEGALA_CONSENT_LOG_TABLE;

	$filter_dec  = isset( $_GET['decision'] ) ? sanitize_key( wp_unslash( $_GET['decision'] ) ) : '';
	$filter_lang = isset( $_GET['lang'] ) ? sanitize_key( wp_unslash( $_GET['lang'] ) ) : '';
	$page_num    = max( 1, isset( $_GET['paged'] ) ? (int) $_GET['paged'] : 1 );
	$per_page    = 50;
	$offset      = ( $page_num - 1 ) * $per_page;

	$where  = array( '1=1' );
	$params = array();
	if ( in_array( $filter_dec, array( 'accepted_all', 'rejected_all', 'partial' ), true ) ) {
		$where[]  = 'decision = %s';
		$params[] = $filter_dec;
	}
	if ( in_array( $filter_lang, array( 'ro', 'en', 'ru' ), true ) ) {
		$where[]  = 'lang = %s';
		$params[] = $filter_lang;
	}
	$where_sql = implode( ' AND ', $where );

	$total = (int) $wpdb->get_var( $params
		? $wpdb->prepare( "SELECT COUNT(*) FROM $table WHERE $where_sql", $params )
		: "SELECT COUNT(*) FROM $table WHERE $where_sql"
	);

	$sql_params = array_merge( $params, array( $per_page, $offset ) );
	$rows = $wpdb->get_results( $wpdb->prepare(
		"SELECT id, ts, decision, categories, lang, LEFT(url, 80) AS url
		 FROM $table WHERE $where_sql ORDER BY ts DESC LIMIT %d OFFSET %d",
		$sql_params
	) );

	$total_pages = max( 1, (int) ceil( $total / $per_page ) );

	$decision_labels = array(
		'accepted_all' => __( 'Acceptat tot', 'plataegala' ),
		'rejected_all' => __( 'Doar necesare', 'plataegala' ),
		'partial'      => __( 'Parțial', 'plataegala' ),
	);

	// Storage stats — total table size + rows-to-delete preview per threshold.
	$total_rows = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $table" );
	$table_size = (int) $wpdb->get_var( $wpdb->prepare(
		"SELECT (data_length + index_length) FROM information_schema.tables
		 WHERE table_schema = DATABASE() AND table_name = %s",
		$table
	) );
	$avg_row_bytes = $total_rows > 0 ? ( $table_size / $total_rows ) : 0;

	$thresholds = array( 30, 90, 180, 365 );
	$threshold_counts = array();
	foreach ( $thresholds as $d ) {
		$threshold_counts[ $d ] = (int) $wpdb->get_var( $wpdb->prepare(
			"SELECT COUNT(*) FROM $table WHERE ts < %s",
			gmdate( 'Y-m-d H:i:s', time() - ( $d * DAY_IN_SECONDS ) )
		) );
	}
	?>
	<div class="wrap pe-consent-log">
		<h1 class="wp-heading-inline"><?php esc_html_e( 'Registru consimțământ cookie', 'plataegala' ); ?></h1>
		<a href="<?php echo esc_url( add_query_arg( array( 'plataegala_export' => '1' ) + $_GET, admin_url( 'tools.php?page=plataegala-consent-log' ) ) ); ?>"
		   class="page-title-action"><?php esc_html_e( 'Export CSV', 'plataegala' ); ?></a>

		<p class="description">
			<?php
			printf(
				/* translators: 1 — total records, 2 — storage size, 3 — retention days */
				esc_html__( 'Total: %1$s înregistrări · %2$s pe disc · păstrate automat %3$d zile pentru audit GDPR.', 'plataegala' ),
				'<strong>' . number_format_i18n( $total_rows ) . '</strong>',
				'<strong>' . esc_html( plataegala_format_bytes( $table_size ) ) . '</strong>',
				(int) PLATAEGALA_CONSENT_LOG_RETAIN
			);
			?>
		</p>

		<?php if ( isset( $_GET['plataegala_purged'] ) ) : ?>
			<div class="notice notice-success is-dismissible">
				<p>
					<?php
					printf(
						/* translators: %d — number of deleted rows */
						esc_html__( 'Au fost șterse %d înregistrări.', 'plataegala' ),
						(int) $_GET['plataegala_purged']
					);
					?>
				</p>
			</div>
		<?php endif; ?>

		<div class="pe-consent-log__purge" role="region" aria-labelledby="pe-purge-title">
			<div class="pe-consent-log__purge-head">
				<h2 id="pe-purge-title">🧹 <?php esc_html_e( 'Curățare manuală registru', 'plataegala' ); ?></h2>
				<p><?php esc_html_e( 'Ștergerea automată rulează după 400 zile. Folosește controalele de mai jos pentru cleanup punctual.', 'plataegala' ); ?></p>
			</div>

			<div class="pe-consent-log__purge-actions">

				<form method="post" class="pe-consent-log__purge-form">
					<?php wp_nonce_field( 'plataegala_consent_purge', 'plataegala_consent_nonce' ); ?>
					<input type="hidden" name="plataegala_consent_action" value="purge_older" />
					<div class="pe-consent-log__purge-field">
						<label for="pe-purge-days"><?php esc_html_e( 'Șterge înregistrările mai vechi de:', 'plataegala' ); ?></label>
						<select id="pe-purge-days" name="plataegala_consent_days" data-avg-bytes="<?php echo esc_attr( (string) $avg_row_bytes ); ?>">
							<?php
							$threshold_labels = array(
								30  => __( '30 zile', 'plataegala' ),
								90  => __( '90 zile', 'plataegala' ),
								180 => __( '180 zile', 'plataegala' ),
								365 => __( '365 zile (1 an)', 'plataegala' ),
							);
							foreach ( $threshold_labels as $d => $lbl ) :
								$n  = (int) $threshold_counts[ $d ];
								$sz = (int) round( $n * $avg_row_bytes );
								?>
								<option value="<?php echo (int) $d; ?>" data-rows="<?php echo $n; ?>" data-bytes="<?php echo $sz; ?>" <?php selected( $d, 90 ); ?>>
									<?php
									echo esc_html( $lbl );
									if ( $n > 0 ) {
										/* translators: 1 — row count, 2 — formatted size */
										printf( ' — ' . esc_html__( 'se vor șterge %1$s (~%2$s)', 'plataegala' ),
											esc_html( number_format_i18n( $n ) ),
											esc_html( plataegala_format_bytes( $sz ) )
										);
									} else {
										echo ' — ' . esc_html__( 'nimic de șters', 'plataegala' );
									}
									?>
								</option>
							<?php endforeach; ?>
						</select>
						<small class="pe-consent-log__purge-hint">
							<?php esc_html_e( 'Înregistrările mai recente decât pragul ales NU vor fi afectate.', 'plataegala' ); ?>
						</small>
					</div>
					<button type="submit" class="button button-primary"
						onclick="return confirm('<?php echo esc_js( __( 'Sigur ștergi înregistrările selectate? Acțiunea nu poate fi anulată.', 'plataegala' ) ); ?>');">
						<?php esc_html_e( 'Șterge selectivul', 'plataegala' ); ?>
					</button>
				</form>

				<div class="pe-consent-log__purge-divider" aria-hidden="true"></div>

				<form method="post" class="pe-consent-log__purge-form pe-consent-log__purge-form--danger">
					<?php wp_nonce_field( 'plataegala_consent_purge', 'plataegala_consent_nonce' ); ?>
					<input type="hidden" name="plataegala_consent_action" value="purge_all" />
					<div class="pe-consent-log__purge-danger-text">
						<strong><?php esc_html_e( 'Zonă periculoasă', 'plataegala' ); ?></strong>
						<span>
							<?php
							printf(
								/* translators: 1 — total rows, 2 — formatted size */
								esc_html__( 'Șterge TOATE înregistrările (%1$s · %2$s).', 'plataegala' ),
								esc_html( number_format_i18n( $total_rows ) ),
								esc_html( plataegala_format_bytes( $table_size ) )
							);
							?>
						</span>
					</div>
					<button type="submit" class="button pe-btn-danger"
						onclick="return confirm('<?php echo esc_js( __( 'ATENȚIE — vei șterge TOATE înregistrările din registru. Continui?', 'plataegala' ) ); ?>');">
						<?php esc_html_e( 'Șterge tot', 'plataegala' ); ?>
					</button>
				</form>

			</div>
		</div>

		<form method="get" class="pe-consent-log__filters">
			<input type="hidden" name="page" value="plataegala-consent-log" />
			<select name="decision">
				<option value=""><?php esc_html_e( '— Toate deciziile —', 'plataegala' ); ?></option>
				<?php foreach ( $decision_labels as $k => $l ) : ?>
					<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $filter_dec, $k ); ?>><?php echo esc_html( $l ); ?></option>
				<?php endforeach; ?>
			</select>
			<select name="lang">
				<option value=""><?php esc_html_e( '— Toate limbile —', 'plataegala' ); ?></option>
				<option value="ro" <?php selected( $filter_lang, 'ro' ); ?>>🇷🇴 Română</option>
				<option value="en" <?php selected( $filter_lang, 'en' ); ?>>🇬🇧 English</option>
				<option value="ru" <?php selected( $filter_lang, 'ru' ); ?>>🇷🇺 Русский</option>
			</select>
			<button type="submit" class="button"><?php esc_html_e( 'Filtrează', 'plataegala' ); ?></button>
			<?php if ( $filter_dec || $filter_lang ) : ?>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=plataegala-consent-log' ) ); ?>" class="button-link"><?php esc_html_e( 'Resetează', 'plataegala' ); ?></a>
			<?php endif; ?>
		</form>

		<table class="wp-list-table widefat fixed striped pe-consent-log__table">
			<thead>
				<tr>
					<th style="width:160px;"><?php esc_html_e( 'Data / Ora (UTC)', 'plataegala' ); ?></th>
					<th style="width:120px;"><?php esc_html_e( 'Decizie', 'plataegala' ); ?></th>
					<th><?php esc_html_e( 'Categorii', 'plataegala' ); ?></th>
					<th style="width:80px;"><?php esc_html_e( 'Limbă', 'plataegala' ); ?></th>
					<th><?php esc_html_e( 'URL', 'plataegala' ); ?></th>
					<th style="width:140px;"><?php esc_html_e( 'IP (hash)', 'plataegala' ); ?></th>
				</tr>
			</thead>
			<tbody>
			<?php if ( empty( $rows ) ) : ?>
				<tr><td colspan="6" style="text-align:center;padding:20px;color:#646970;"><?php esc_html_e( 'Niciun consimțământ înregistrat încă.', 'plataegala' ); ?></td></tr>
			<?php else : foreach ( $rows as $r ) :
				$dec_class = $r->decision === 'accepted_all' ? 'is-accepted' : ( $r->decision === 'rejected_all' ? 'is-rejected' : 'is-partial' );
				$row = (object) array_merge( (array) $r, array( 'ip_hash' => '' ) );
				// fetch the hash separately to keep the main query light
				$row->ip_hash = $wpdb->get_var( $wpdb->prepare( "SELECT ip_hash FROM $table WHERE id = %d", $r->id ) );
				?>
				<tr>
					<td><?php echo esc_html( $r->ts ); ?></td>
					<td>
						<span class="pe-consent-tag <?php echo esc_attr( $dec_class ); ?>">
							<?php echo esc_html( $decision_labels[ $r->decision ] ?? $r->decision ); ?>
						</span>
					</td>
					<td><code style="font-size:12px;"><?php echo esc_html( $r->categories ); ?></code></td>
					<td><?php echo esc_html( strtoupper( $r->lang ) ); ?></td>
					<td><a href="<?php echo esc_url( $r->url ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $r->url ); ?></a></td>
					<td><code style="font-size:11px;color:#646970;"><?php echo esc_html( substr( $row->ip_hash, 0, 12 ) . '…' ); ?></code></td>
				</tr>
			<?php endforeach; endif; ?>
			</tbody>
		</table>

		<?php if ( $total_pages > 1 ) : ?>
			<div class="tablenav bottom"><div class="tablenav-pages">
				<?php
				echo paginate_links( array(
					'base'      => add_query_arg( 'paged', '%#%' ),
					'format'    => '',
					'total'     => $total_pages,
					'current'   => $page_num,
					'prev_text' => '‹',
					'next_text' => '›',
				) );
				?>
			</div></div>
		<?php endif; ?>
	</div>
	<?php
}

/* ------------------------------------------------------------------------
 * CSV export — same filters as the on-screen table.
 * ------------------------------------------------------------------------ */

add_action( 'admin_init', 'plataegala_consent_log_export' );
function plataegala_consent_log_export(): void {
	if ( empty( $_GET['plataegala_export'] ) || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	if ( ! isset( $_GET['page'] ) || $_GET['page'] !== 'plataegala-consent-log' ) {
		return;
	}

	global $wpdb;
	$table = $wpdb->prefix . PLATAEGALA_CONSENT_LOG_TABLE;

	$where  = array( '1=1' );
	$params = array();
	$dec    = isset( $_GET['decision'] ) ? sanitize_key( wp_unslash( $_GET['decision'] ) ) : '';
	$lang   = isset( $_GET['lang'] ) ? sanitize_key( wp_unslash( $_GET['lang'] ) ) : '';
	if ( in_array( $dec, array( 'accepted_all', 'rejected_all', 'partial' ), true ) ) {
		$where[]  = 'decision = %s';
		$params[] = $dec;
	}
	if ( in_array( $lang, array( 'ro', 'en', 'ru' ), true ) ) {
		$where[]  = 'lang = %s';
		$params[] = $lang;
	}
	$where_sql = implode( ' AND ', $where );

	$rows = $params
		? $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $table WHERE $where_sql ORDER BY ts DESC", $params ) )
		: $wpdb->get_results( "SELECT * FROM $table WHERE $where_sql ORDER BY ts DESC" );

	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="consent-log-' . gmdate( 'Ymd-Hi' ) . '.csv"' );

	$out = fopen( 'php://output', 'w' );
	fputs( $out, "\xEF\xBB\xBF" ); // BOM so Excel reads UTF-8 correctly
	fputcsv( $out, array( 'ID', 'Timestamp (UTC)', 'Decision', 'Categories', 'Language', 'IP hash (SHA256)', 'UA hash', 'URL' ) );
	foreach ( $rows as $r ) {
		fputcsv( $out, array( $r->id, $r->ts, $r->decision, $r->categories, $r->lang, $r->ip_hash, $r->ua_hash, $r->url ) );
	}
	fclose( $out );
	exit;
}

/* ------------------------------------------------------------------------
 * Light styling for the page (uses egov tokens already defined globally).
 * ------------------------------------------------------------------------ */

add_action( 'admin_head', 'plataegala_consent_log_styles' );
function plataegala_consent_log_styles(): void {
	$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
	if ( $page !== 'plataegala-consent-log' ) {
		return;
	}
	?>
	<style>
		.pe-consent-log__filters { display:flex; gap:8px; margin: 14px 0 18px; align-items:center; }
		.pe-consent-tag { display:inline-block; padding:3px 10px; border-radius:999px; font-size:12px; font-weight:600; }
		.pe-consent-tag.is-accepted { background:#ecfdf3; color:#027a48; border:1px solid #abefc6; }
		.pe-consent-tag.is-rejected { background:#fef3f2; color:#b42318; border:1px solid #fecdca; }
		.pe-consent-tag.is-partial  { background:#fffaeb; color:#b54708; border:1px solid #fee7c2; }
		.pe-consent-log__table th { font-weight:600; }

		.pe-consent-log__purge {
			margin: 22px 0 28px;
			padding: 20px 24px;
			background: #ffffff;
			border: 1px solid #e4e7ec;
			border-radius: 10px;
			box-shadow: 0 1px 2px rgba(16, 24, 40, 0.04);
		}
		.pe-consent-log__purge-head {
			margin-bottom: 16px;
			padding-bottom: 14px;
			border-bottom: 1px solid #e4e7ec;
		}
		.pe-consent-log__purge-head h2 {
			margin: 0 0 4px;
			font-size: 15px;
			font-weight: 600;
			color: #001b35;
		}
		.pe-consent-log__purge-head p {
			margin: 0;
			color: #475467;
			font-size: 13px;
		}
		.pe-consent-log__purge-actions {
			display: flex;
			flex-wrap: wrap;
			align-items: center;
			gap: 20px;
		}
		.pe-consent-log__purge-form {
			display: flex;
			align-items: flex-start;
			gap: 12px;
			flex: 1 1 auto;
			min-width: 0;
		}
		.pe-consent-log__purge-field {
			display: flex;
			flex-direction: column;
			gap: 4px;
			min-width: 0;
		}
		.pe-consent-log__purge-field label {
			font-size: 12px;
			font-weight: 500;
			color: #475467;
			text-transform: none;
		}
		.pe-consent-log__purge-hint {
			display: block;
			margin-top: 4px;
			font-size: 11px;
			color: #98a2b3;
			font-style: italic;
		}
		.pe-consent-log__purge select {
			border-radius: 6px;
			border: 1px solid #d0d5dd;
			padding: 6px 32px 6px 12px;
			font-size: 14px;
			min-width: 180px;
			background-color: #ffffff;
		}
		.pe-consent-log__purge .button-primary {
			margin-top: 22px; /* aligns with select top (label height + gap) */
			border-radius: 6px;
			padding: 6px 16px;
		}
		.pe-consent-log__purge-divider {
			width: 1px;
			align-self: stretch;
			background: #e4e7ec;
		}
		.pe-consent-log__purge-form--danger {
			flex: 0 0 auto;
			gap: 16px;
		}
		.pe-consent-log__purge-danger-text {
			display: flex;
			flex-direction: column;
			gap: 2px;
			line-height: 1.3;
		}
		.pe-consent-log__purge-danger-text strong {
			color: #b42318;
			font-size: 12px;
			text-transform: uppercase;
			letter-spacing: 0.04em;
		}
		.pe-consent-log__purge-danger-text span {
			color: #475467;
			font-size: 12px;
		}
		.pe-btn-danger {
			background: #ffffff !important;
			border: 1px solid #b42318 !important;
			color: #b42318 !important;
			border-radius: 6px !important;
			padding: 6px 16px !important;
			font-weight: 600 !important;
			box-shadow: none !important;
		}
		.pe-btn-danger:hover {
			background: #b42318 !important;
			color: #ffffff !important;
		}
		@media (max-width: 782px) {
			.pe-consent-log__purge-divider { display: none; }
			.pe-consent-log__purge-form--danger { margin-top: 12px; padding-top: 12px; border-top: 1px solid #e4e7ec; width: 100%; }
		}
	</style>
	<?php
}
