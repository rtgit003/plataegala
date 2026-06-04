<?php
/**
 * Template Name: Angajatori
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

$obligatii_angajatori = $page_fields['obligatii_angajatori'] ?: '';
$pasi_implementare = $page_fields['pasi_implementare'] ?: '';
$masuri_complementare = $page_fields['masuri_complementare'] ?: '';
?>

<div class="container">
	<?php if( !empty($obligatii_angajatori) && is_array( $obligatii_angajatori ) ) :
		$titlu_sectiune_obligatii = $page_fields['titlu_sectiune_obligatii'] ?: '';
		$subtitlu_sectiune_obligatii = $page_fields['subtitlu_sectiune_obligatii'] ?: '';
		$iconita_sectiune_obligatii = isset( $page_fields['iconita_sectiune_obligatii'] ) ? wp_get_attachment_image_url( $page_fields['iconita_sectiune_obligatii'], 'medium') : '';
		?>
		<div class="employer-obligations mb-4 mb-md-5">
			<div class="section-intro d-flex align-items-md-center">
				<div class="section-intro__heading">
					<?php if( !empty($titlu_sectiune_obligatii) ) : ?>
						<h2 class="fw-bold"><?php echo esc_html( $titlu_sectiune_obligatii ); ?></h2>
					<?php endif; ?>
					<?php if( !empty($subtitlu_sectiune_obligatii) ) : ?>
						<h3><?php echo esc_html( $subtitlu_sectiune_obligatii ); ?></h3>
					<?php endif; ?>
				</div>
				<?php if( !empty($iconita_sectiune_obligatii) ) : ?>
					<div class="section-heading__icon flex-shrink-0">
						<img src="<?php echo esc_url( $iconita_sectiune_obligatii ); ?>" alt="<?php echo esc_html($titlu_sectiune_obligatii); ?>" class="img-fluid w-100">
					</div>
				<?php endif; ?>
			</div>

			<?php echo plataegala_generate_accordion( $obligatii_angajatori ); ?>
		</div>
	<?php endif; ?>
</div>

<?php if( !empty($pasi_implementare) && is_array( $pasi_implementare ) ) :
	$titlu_sectiune_pasii = $page_fields['titlu_sectiune_pasii'] ?: '';
	$subtitlu_sectiune_pasii = $page_fields['subtitlu_sectiune_pasii'] ?: '';
	$iconita_sectiune_pasii = isset( $page_fields['iconita_sectiune_pasii'] ) ? wp_get_attachment_image_url( $page_fields['iconita_sectiune_pasii'], 'medium') : '';
	?>
	<section class="employer-steps bg-info position-relative pt-4 pb-4 pt-sm-5 pb-sm-5">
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

<?php if( !empty($masuri_complementare) && is_array( $masuri_complementare ) ) :
	$titlu_sectiune_masuri = $page_fields['titlu_sectiune_masuri'] ?: '';
	$subtitlu_sectiune_masuri = $page_fields['subtitlu_sectiune_masuri'] ?: '';
	$iconita_sectiune_masuri = isset( $page_fields['iconita_sectiune_masuri'] ) ? wp_get_attachment_image_url( $page_fields['iconita_sectiune_masuri'], 'medium') : '';
	$total_items = count($masuri_complementare);
	?>
	<div class="container pt-4 pt-md-5">
		<div class="employer-complementary-measures">
			<div class="section-intro d-flex align-items-md-center justify-content-between">
				<div class="section-intro__heading">
					<?php if( !empty($titlu_sectiune_masuri) ) : ?>
						<h2 class="fw-bold"><?php echo esc_html( $titlu_sectiune_masuri ); ?></h2>
					<?php endif; ?>
					<?php if( !empty($subtitlu_sectiune_masuri) ) : ?>
						<h3><?php echo esc_html( $subtitlu_sectiune_masuri ); ?></h3>
					<?php endif; ?>
				</div>
				<?php if( !empty($iconita_sectiune_masuri) ) : ?>
					<div class="section-heading__icon flex-shrink-0">
						<img src="<?php echo esc_url( $iconita_sectiune_masuri ); ?>" alt="<?php echo esc_html($titlu_sectiune_masuri); ?>" class="img-fluid w-100">
					</div>
				<?php endif; ?>
			</div>

			<div class="employer-complementary-measures__grid row">
				<?php foreach ( $masuri_complementare as $key => $item ) :
					// Check if it's the last item and total count is odd
					$is_last = ($key === $total_items - 1);
					$is_odd_count = ($total_items % 2 !== 0);

					if( $is_last && $is_odd_count ) {
						$col_class = 'col-12';
					} else {
						$col_class = 'col-md-6';
					}

					$title = $item['titlu'];
					$description = $item['descriere'];
					?>
					<div class="<?php echo esc_attr( $col_class ); ?>">
						<div class="employer-complementary-measures__item border rounded-4 h-100">
							<h2 class="fw-bold"><?php echo esc_html( $title ); ?></h2>
							<?php echo wp_kses_post( $description ); ?>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
	</div>
<?php endif; ?>

<?php
get_footer();
