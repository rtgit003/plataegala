<?php
/**
 * Template Name: Angajati
 * Template Post Type: page
 *
 * @package PlataEgala
 */

get_header();
$page_id = get_the_ID();
$heading_type = get_field('tip_intro_pagina', $page_id);
if( $heading_type == 'media' ) {
	get_template_part('template-parts/content', 'page-heading-media', array('page_id' => $page_id));
} else {
	get_template_part('template-parts/content', 'page-heading-simple', array('page_id' => $page_id));
}
$page_fields = plataegala_get_cached_acf_fields($page_id);
$drepturi_angajati = $page_fields['drepturi_angajati'] ?: '';
$responsabilitati_angajati = $page_fields['responsabilitati_angajati'] ?: '';
$pasi_implementare = $page_fields['pasi_implementare'] ?: '';
$recomandari_finale = $page_fields['recomandari_finale'] ?: '';
?>

	<div class="container">
		<?php if( !empty($drepturi_angajati) && is_array( $drepturi_angajati ) ) :
			$titlu_sectiune_drepturi = $page_fields['titlu_sectiune_drepturi'] ?: '';
			$subtitlu_sectiune_drepturi = $page_fields['subtitlu_sectiune_drepturi'] ?: '';
			$iconita_sectiune_drepturi = isset( $page_fields['iconita_sectiune_drepturi'] ) ? wp_get_attachment_image_url( $page_fields['iconita_sectiune_drepturi'], 'medium') : '';
			?>
			<div class="employer-obligations mb-4 mb-md-5">
				<div class="section-intro d-flex align-items-md-center">
					<div class="section-intro__heading">
						<?php if( !empty($titlu_sectiune_drepturi) ) : ?>
							<h2 class="fw-bold"><?php echo esc_html( $titlu_sectiune_drepturi ); ?></h2>
						<?php endif; ?>
						<?php if( !empty($subtitlu_sectiune_drepturi) ) : ?>
							<h3><?php echo esc_html( $subtitlu_sectiune_drepturi ); ?></h3>
						<?php endif; ?>
					</div>
					<?php if( !empty($iconita_sectiune_drepturi) ) : ?>
						<div class="section-heading__icon flex-shrink-0">
							<img src="<?php echo esc_url( $iconita_sectiune_drepturi ); ?>" alt="<?php echo esc_html($titlu_sectiune_drepturi); ?>" class="img-fluid w-100">
						</div>
					<?php endif; ?>
				</div>

				<?php echo plataegala_generate_accordion( $drepturi_angajati ); ?>
			</div>
		<?php endif; ?>
	</div>

	<?php if( !empty($responsabilitati_angajati) && is_array( $responsabilitati_angajati ) ) :
		$titlu_sectiune_responsabilitati = $page_fields['titlu_sectiune_responsabilitati'] ?: '';
		$subtitlu_sectiune_responsabilitati = $page_fields['subtitlu_sectiune_responsabilitati'] ?: '';
		$iconita_sectiune_responsabilitati = isset( $page_fields['iconita_sectiune_responsabilitati'] ) ? wp_get_attachment_image_url( $page_fields['iconita_sectiune_responsabilitati'], 'medium') : '';
		?>
		<section class="employer-steps bg-info position-relative pt-4 pb-4 pt-sm-5 pb-sm-5">
			<div class="container">
				<div class="section-intro d-flex align-items-md-center justify-content-between">
					<div class="section-intro__heading">
						<?php if( !empty($titlu_sectiune_responsabilitati) ) : ?>
							<h2 class="fw-bold"><?php echo esc_html( $titlu_sectiune_responsabilitati ); ?></h2>
						<?php endif; ?>
						<?php if( !empty($subtitlu_sectiune_responsabilitati) ) : ?>
							<h3><?php echo esc_html( $subtitlu_sectiune_responsabilitati ); ?></h3>
						<?php endif; ?>
					</div>
					<?php if( !empty($iconita_sectiune_responsabilitati) ) : ?>
						<div class="section-heading__icon flex-shrink-0">
							<img src="<?php echo esc_url( $iconita_sectiune_responsabilitati ); ?>" alt="<?php echo esc_html($titlu_sectiune_responsabilitati); ?>" class="img-fluid w-100">
						</div>
					<?php endif; ?>
				</div>

				<?php echo plataegala_generate_accordion( $responsabilitati_angajati, 'Ascunde', 'Vezi explicația' ); ?>
			</div>
		</section>
	<?php endif; ?>

	<?php if( !empty($pasi_implementare) && is_array( $pasi_implementare ) ) :
		$titlu_sectiune_pasii = $page_fields['titlu_sectiune_pasii'] ?: '';
		$subtitlu_sectiune_pasii = $page_fields['subtitlu_sectiune_pasii'] ?: '';
		$iconita_sectiune_pasii = isset( $page_fields['iconita_sectiune_pasii'] ) ? wp_get_attachment_image_url( $page_fields['iconita_sectiune_pasii'], 'medium') : '';
		?>
		<section class="employer-steps position-relative pt-3 pb-4 pt-md-5 pb-md-5">
			<div class="container">
				<div class="section-intro d-flex align-items-md-center justify-content-between">
					<div class="section-intro__heading">
						<?php if( !empty($titlu_sectiune_pasii) ) : ?>
							<h2 class="fw-bold"><?php echo esc_html( $titlu_sectiune_pasii ); ?></h2>
						<?php endif; ?>
						<?php if( !empty($subtitlu_sectiune_pasii) ) : ?>
							<h3><?php echo esc_html( $subtitlu_sectiune_pasii ); ?></h3>
						<?php endif; ?>
					</div>
					<?php if( !empty($iconita_sectiune_pasii) ) : ?>
						<div class="section-heading__icon flex-shrink-0">
							<img src="<?php echo esc_url( $iconita_sectiune_pasii ); ?>" alt="<?php echo esc_html($titlu_sectiune_pasii); ?>" class="img-fluid w-100">
						</div>
					<?php endif; ?>
				</div>

				<?php echo plataegala_generate_steps_content( $pasi_implementare ); ?>
			</div>
		</section>
	<?php endif; ?>

	<?php if( !empty($recomandari_finale) ) :
		$iconita_sectiune = isset( $recomandari_finale['iconita_sectiune'] ) ? wp_get_attachment_image_url( $recomandari_finale['iconita_sectiune'], 'medium') : '';
		?>
		<div class="container">
			<div class="section-intro section-intro--has-background bg-info border rounded-4 d-flex align-items-md-center justify-content-between mb-md-5">
				<div class="section-intro__heading">
					<?php echo wp_kses_post($recomandari_finale['descriere']); ?>
				</div>
				<?php if( !empty($iconita_sectiune) ) : ?>
					<div class="section-heading__icon flex-shrink-0">
						<img src="<?php echo esc_url( $iconita_sectiune ); ?>" alt="Recomandari finale" class="img-fluid w-100">
					</div>
				<?php endif; ?>
			</div>
		</div>
	<?php endif; ?>

<?php
get_footer();
