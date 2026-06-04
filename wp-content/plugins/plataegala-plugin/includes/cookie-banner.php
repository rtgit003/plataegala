<?php
/**
 * Cookie consent banner — egov design system style. Integrates with Google
 * Site Kit's Consent Mode v2 setup (already present on production) by
 * emitting `gtag('consent', 'update', ...)` calls when the user picks a
 * preference. Until then everything defaults to `denied`.
 *
 * Storage: the user's choice is kept in a cookie `plataegala_cookie_consent`
 * (JSON, 12-month expiry), so both PHP (server-side gating) and JS can read
 * it. No new DB tables — consent counts go into the stats tracker.
 *
 * Translation: all visible strings flow through __( …, 'plataegala' ) so they
 * appear in WPML String Translation under the "plataegala" context and are
 * served via the gettext override the plugin already installs.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const PLATAEGALA_CONSENT_COOKIE = 'plataegala_cookie_consent';
const PLATAEGALA_CONSENT_TTL    = YEAR_IN_SECONDS;

/**
 * Decode the consent cookie. Shape:
 *   {
 *     "v": 1,
 *     "categories": ["necessary","functional","statistics"]
 *   }
 */
function plataegala_get_consent(): array {
	if ( empty( $_COOKIE[ PLATAEGALA_CONSENT_COOKIE ] ) ) {
		return array( 'set' => false, 'categories' => array( 'necessary' ) );
	}
	$raw = wp_unslash( $_COOKIE[ PLATAEGALA_CONSENT_COOKIE ] );
	$d   = json_decode( $raw, true );
	if ( ! is_array( $d ) || empty( $d['categories'] ) ) {
		return array( 'set' => false, 'categories' => array( 'necessary' ) );
	}
	$d['set']        = true;
	$d['categories'] = array_values( array_unique( array_merge( array( 'necessary' ), (array) $d['categories'] ) ) );
	return $d;
}

/**
 * Server-side gating helper:
 *   if ( plataegala_is_consent_given( 'statistics' ) ) { wp_enqueue_script( 'ga4', ... ); }
 */
function plataegala_is_consent_given( string $category ): bool {
	$consent = plataegala_get_consent();
	return in_array( $category, $consent['categories'], true );
}

/**
 * Return the public permalink for the WPML translation of the given page
 * (stored as a plugin option pointing to the RO page ID). Falls back to '#'
 * if the page is not configured.
 */
/**
 * Resolve a public page URL for the current WPML language. Tries, in order:
 *   1. The stored option (if set).
 *   2. A page lookup by the RO slug fallback (so live needs zero config).
 */
function plataegala_lang_aware_page_url( string $option_key, string $slug_fallback = '' ): string {
	$base_id = (int) get_option( $option_key );

	if ( ! $base_id && $slug_fallback !== '' ) {
		$page = get_page_by_path( $slug_fallback, OBJECT, 'page' );
		if ( $page ) {
			$base_id = (int) $page->ID;
		}
	}

	if ( ! $base_id ) {
		return '#';
	}

	$lang = ( apply_filters( 'wpml_current_language', null ) ) ?: 'ro';
	$id   = (int) apply_filters( 'wpml_object_id', $base_id, 'page', true, $lang );
	$url  = $id ? get_permalink( $id ) : '';
	return $url ?: '#';
}

function plataegala_privacy_page_url(): string {
	return plataegala_lang_aware_page_url( 'plataegala_privacy_page_id', 'politica-de-confidentialitate' );
}

function plataegala_terms_page_url(): string {
	return plataegala_lang_aware_page_url( 'plataegala_terms_page_id', 'termeni-si-conditii' );
}

/**
 * Render the banner markup once on the front-end (kept hidden by CSS until
 * JS detects no stored consent or the user reopens it via the footer link).
 */
add_action( 'wp_footer', 'plataegala_cookie_banner_render', 5 );
function plataegala_cookie_banner_render(): void {
	if ( is_admin() ) {
		return;
	}
	$consent = plataegala_get_consent();
	$visible = $consent['set'] ? '' : ' is-visible';

	$categories = array(
		'necessary'  => array(
			'label' => __( 'Cookie-uri necesare', 'plataegala' ),
			'desc'  => __( 'Aceste cookie-uri sunt esențiale pentru funcționarea de bază a site-ului, cum ar fi navigarea. Site-ul nu poate funcționa corect fără aceste cookie-uri și ele nu pot fi dezactivate.', 'plataegala' ),
			'lock'  => true,
		),
		'functional' => array(
			'label' => __( 'Cookie-uri funcționale', 'plataegala' ),
			'desc'  => __( 'Permit site-ului să memoreze preferințele utilizatorului (limbă, regiune, alte setări) pentru o experiență consistentă la fiecare vizită.', 'plataegala' ),
		),
		'statistics' => array(
			'label' => __( 'Cookie-uri statistice', 'plataegala' ),
			'desc'  => __( 'Cookie-urile statistice colectează informații despre modul în care vizitatorii folosesc site-ul. Datele ne ajută să îmbunătățim performanța site-ului și să creăm conținut mai bun.', 'plataegala' ),
		),
	);
	?>
	<div id="plataegala-cookie-overlay" class="plataegala-cookie-overlay<?php echo esc_attr( $visible ); ?>" aria-hidden="<?php echo $consent['set'] ? 'true' : 'false'; ?>">
		<div id="plataegala-cookie-banner" class="plataegala-cookie-banner" role="dialog" aria-modal="true" aria-labelledby="pe-cookie-title">

			<!-- View 1: main message + 3 actions -->
			<div class="plataegala-cookie-banner__main">
				<h2 id="pe-cookie-title" class="plataegala-cookie-banner__title"><?php esc_html_e( 'Informații despre cookie-uri', 'plataegala' ); ?></h2>
				<?php
				$privacy_url_main = plataegala_privacy_page_url();
				$privacy_link_main = ( $privacy_url_main && $privacy_url_main !== '#' )
					? '<a class="plataegala-cookie-banner__link" href="' . esc_url( $privacy_url_main ) . '">' . esc_html__( 'Politica de confidențialitate', 'plataegala' ) . '</a>'
					: esc_html__( 'Politica de confidențialitate', 'plataegala' );
				?>
				<p class="plataegala-cookie-banner__desc">
					<?php
					printf(
						/* translators: %s — link or label towards the Privacy Policy page */
						esc_html__( 'Folosim cookie-uri esențiale pentru funcționarea site-ului și, cu acordul dumneavoastră, cookie-uri de analiză (Google Analytics) pentru a-l îmbunătăți. Puteți accepta sau refuza cookie-urile de analiză. Detalii în %s.', 'plataegala' ),
						$privacy_link_main // already escaped
					);
					?>
				</p>
				<div class="plataegala-cookie-banner__actions">
					<button type="button" class="plataegala-cookie-banner__btn plataegala-cookie-banner__btn--manage" data-action="prefs"><?php esc_html_e( 'Gestionează cookie-urile', 'plataegala' ); ?></button>
					<span class="pe-spacer" aria-hidden="true"></span>
					<button type="button" class="plataegala-cookie-banner__btn plataegala-cookie-banner__btn--necessary" data-action="reject"><?php esc_html_e( 'Doar cele necesare', 'plataegala' ); ?></button>
					<button type="button" class="plataegala-cookie-banner__btn plataegala-cookie-banner__btn--accept" data-action="accept"><?php esc_html_e( 'Permite tot', 'plataegala' ); ?></button>
				</div>
			</div>

			<!-- View 2: granular preferences -->
			<div class="plataegala-cookie-banner__prefs">
				<div class="plataegala-cookie-banner__prefs-header">
					<h2 class="plataegala-cookie-banner__title" style="margin-bottom:4px;"><?php esc_html_e( 'Alege ce cookie-uri accepți', 'plataegala' ); ?></h2>
					<button type="button" class="plataegala-cookie-banner__collapse" data-action="collapse" aria-label="<?php esc_attr_e( 'Înapoi', 'plataegala' ); ?>">
						<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
							<polyline points="6 15 12 9 18 15"></polyline>
						</svg>
					</button>
				</div>
				<?php
				$privacy_url_prefs = plataegala_privacy_page_url();
				$privacy_link_prefs = ( $privacy_url_prefs && $privacy_url_prefs !== '#' )
					? '<a class="plataegala-cookie-banner__link" href="' . esc_url( $privacy_url_prefs ) . '">' . esc_html__( 'Politica de confidențialitate', 'plataegala' ) . '</a>'
					: esc_html__( 'Politica de confidențialitate', 'plataegala' );
				?>
				<p class="plataegala-cookie-banner__prefs-desc">
					<?php
					printf(
						/* translators: %s — link or label towards the Privacy Policy page */
						esc_html__( 'Ținem la confidențialitatea dumneavoastră. Folosim cookie-uri esențiale pentru funcționarea site-ului și, doar cu acordul dumneavoastră, cookie-uri de analiză (Google Analytics) pentru a-l îmbunătăți. Nu folosim publicitate sau profilare. Puteți accepta sau refuza oricând — detalii în %s.', 'plataegala' ),
						$privacy_link_prefs // already escaped
					);
					?>
				</p>

				<div class="plataegala-cookie-banner__categories">
					<?php foreach ( $categories as $key => $cat ) :
						$id     = 'pe-cookie-cat-' . $key;
						$locked = ! empty( $cat['lock'] );
						?>
						<div class="plataegala-cookie-cat">
							<div>
								<div class="plataegala-cookie-cat__head">
									<span class="plataegala-cookie-cat__title"><?php echo esc_html( $cat['label'] ); ?></span>
									<?php if ( $locked ) : ?>
										<span class="plataegala-cookie-cat__badge"><?php esc_html_e( 'Obligatoriu', 'plataegala' ); ?></span>
									<?php endif; ?>
								</div>
								<div class="plataegala-cookie-cat__desc"><?php echo esc_html( $cat['desc'] ); ?></div>
							</div>
							<?php if ( $locked ) : ?>
								<span class="plataegala-cookie-cat__locked-icon" aria-label="<?php esc_attr_e( 'Activat permanent', 'plataegala' ); ?>">
									<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
										<polyline points="20 6 9 17 4 12"></polyline>
									</svg>
								</span>
							<?php else : ?>
								<label class="plataegala-cookie-toggle" for="<?php echo esc_attr( $id ); ?>">
									<input type="checkbox" id="<?php echo esc_attr( $id ); ?>" data-category="<?php echo esc_attr( $key ); ?>" checked>
									<span class="plataegala-cookie-toggle__slider"></span>
								</label>
							<?php endif; ?>
						</div>
					<?php endforeach; ?>
				</div>

				<div class="plataegala-cookie-banner__prefs-actions">
					<button type="button" class="plataegala-cookie-banner__btn plataegala-cookie-banner__btn--save" data-action="save"><?php esc_html_e( 'Confirmă selecția', 'plataegala' ); ?></button>
				</div>
			</div>

		</div>
	</div>

	<!-- Floating reopen button — visible once consent has been recorded -->
	<button type="button"
			id="plataegala-cookie-fab"
			class="plataegala-cookie-fab<?php echo $consent['set'] ? ' is-visible' : ''; ?>"
			aria-label="<?php esc_attr_e( 'Setări cookie-uri', 'plataegala' ); ?>"
			title="<?php esc_attr_e( 'Setări cookie-uri', 'plataegala' ); ?>">
		<svg viewBox="0 0 32 32" fill="none" aria-hidden="true" focusable="false">
			<path d="M16 4c.83 0 1.64.08 2.43.24a4 4 0 0 0 4.49 4.85 4 4 0 0 0 3.45 3.84A12 12 0 1 1 16 4z"
				  fill="#ffffff"/>
			<circle cx="11" cy="14" r="1.4" fill="#0058d2"/>
			<circle cx="17" cy="11" r="1.1" fill="#0058d2"/>
			<circle cx="20" cy="18" r="1.4" fill="#0058d2"/>
			<circle cx="13" cy="20" r="1.1" fill="#0058d2"/>
			<circle cx="17" cy="22" r="1.4" fill="#0058d2"/>
		</svg>
	</button>
	<?php
}

/**
 * Enqueue banner CSS + JS on the front-end. JS reads PE_COOKIE config to know
 * the saved consent and the Site Kit category map (so we route categories →
 * gtag consent signals correctly).
 */
add_action( 'wp_enqueue_scripts', 'plataegala_cookie_banner_assets' );
function plataegala_cookie_banner_assets(): void {
	if ( is_admin() ) {
		return;
	}
	$base = plugin_dir_url( PLATAEGALA_PLUGIN_PATH . 'plataegala-plugin.php' );
	wp_enqueue_style(
		'plataegala-cookie-banner',
		$base . 'public/css/cookie-banner.css',
		array(),
		PLATAEGALA_PLUGIN_VERSION
	);
	wp_enqueue_script(
		'plataegala-cookie-banner',
		$base . 'public/js/cookie-banner.js',
		array( 'plataegala-stats' ),
		PLATAEGALA_PLUGIN_VERSION,
		true
	);

	$consent = plataegala_get_consent();
	wp_add_inline_script(
		'plataegala-cookie-banner',
		'window.PE_COOKIE=' . wp_json_encode( array(
			'cookieName' => PLATAEGALA_CONSENT_COOKIE,
			'ttlDays'    => (int) ( PLATAEGALA_CONSENT_TTL / DAY_IN_SECONDS ),
			'set'        => (bool) $consent['set'],
			'categories' => $consent['categories'],
		) ) . ';',
		'before'
	);
}
