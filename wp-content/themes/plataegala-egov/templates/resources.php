<?php
/**
 * Template Name: Resources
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
$acte_nomative_legislatia = $page_fields['acte_nomative_legislatia'] ?: '';
$conventii_instrumente = $page_fields['conventii_instrumente'] ?: '';
$publicatii_informative = $page_fields['publicatii_informative'] ?: '';
?>

<div class="container">

	<?php if( !empty($acte_nomative_legislatia) && is_array( $acte_nomative_legislatia ) ) :
		$section_title = $page_fields['titlu_sectiune_legislatia'] ?? '';
		$section_icon = $page_fields['iconita_sectiune_legislatia'] ? wp_get_attachment_image_url( $page_fields['iconita_sectiune_legislatia'], 'medium') : '';
		$section_description = $page_fields['descriere_sectiune_legislatia'] ?? '';
		?>
		<div class="resources-section resources-section--legislation">
			<div class="section-intro d-flex align-items-md-center">
				<div class="section-intro__heading">
					<?php if( !empty($section_title) ) : ?>
						<h2 class="fw-bold"><?php echo esc_html( $section_title ); ?></h2>
					<?php endif; ?>
					<?php if( !empty($section_description) ) : ?>
						<?php echo wp_kses_post( $section_description ); ?>
					<?php endif; ?>
				</div>
				<?php if( !empty($section_icon) ) : ?>
					<div class="section-heading__icon flex-shrink-0">
						<img src="<?php echo esc_url( $section_icon ); ?>" alt="<?php echo esc_html($section_title); ?>" class="img-fluid w-100">
					</div>
				<?php endif; ?>
			</div>

			<div class="resources-section__list animate-on-scroll">
				<?php foreach( $acte_nomative_legislatia as $item ) : ?>
					<div class="resources-section__item border rounded-1 p-3 d-flex align-items-center justify-content-between gap-3">
						<h4 class="fw-bold mb-md-0"><?php echo esc_html( $item['titlu_act'] ); ?></h4>

						<?php if( !empty($item['link_act'] ) ) : ?>
							<a href="<?php echo esc_url( $item['link_act'] ) ?>" class="btn btn-lg btn-info rounded-5" target="_blank" rel="nofollow">
								<span><?php _e('Accesează', THEME_DOMAIN); ?></span>
							</a>
						<?php endif; ?>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
	<?php endif; ?>

	<?php if( !empty($conventii_instrumente) && is_array( $conventii_instrumente ) ) :
		$section_title = $page_fields['titlu_sectiune_conventii'] ?? '';
		$section_icon = $page_fields['iconita_sectiune_conventii'] ? wp_get_attachment_image_url( $page_fields['iconita_sectiune_conventii'], 'medium') : '';
		$section_description = $page_fields['descriere_sectiune_conventii'] ?? '';
		$section_info = $page_fields['info_adaugatoare_sectiune_conventii'] ?? '';
		?>
		<div class="resources-section resources-section--conventions">
			<div class="section-intro d-flex align-items-md-center">
				<div class="section-intro__heading">
					<?php if( !empty($section_title) ) : ?>
						<h2 class="fw-bold"><?php echo esc_html( $section_title ); ?></h2>
					<?php endif; ?>
					<?php if( !empty($section_description) ) : ?>
						<?php echo wp_kses_post( $section_description ); ?>
					<?php endif; ?>
				</div>
				<?php if( !empty($section_icon) ) : ?>
					<div class="section-heading__icon flex-shrink-0">
						<img src="<?php echo esc_url( $section_icon ); ?>" alt="<?php echo esc_html($section_title); ?>" class="img-fluid w-100">
					</div>
				<?php endif; ?>
			</div>

			<div class="resources-section__instruments animate-on-scroll border rounded-4 mb-4">
				<div class="instruments-list">
					<?php foreach ( $conventii_instrumente as $item ) :

						?>
						<div class="instruments-list__item d-flex flex-column flex-md-row justify-content-between align-items-sm-center gap-md-4">
							<div class="item-content">
								<div class="item-heading d-flex flex-wrap justify-content-start align-items-center">
									<h4 class="mb-2 mb-md-0"><?php echo esc_html( $item['denumire'] ); ?></h4>

									<?php echo plataegala_item_aderat( $item['aderat'], $item['data_aderarii'] ); ?>

								</div>

								<p><?php echo esc_html( $item['descriere'] ); ?></p>
							</div>

							<div class="item-action">
								<?php if( !empty( $item['link_act'] ) ) : ?>
									<a href="<?php echo esc_url( $item['link_act'] ); ?>" class="btn btn-lg btn-info rounded-5" target="_blank" rel="nofollow">
										<span><?php _e('Accesează', THEME_DOMAIN); ?></span>
									</a>
								<?php endif; ?>
							</div>
						</div>
					<?php endforeach; ?>
				</div>
			</div>

			<?php if( !empty($section_info) ) : ?>
				<div class="resources-section__info bg-info rounded-4">
					<?php echo wp_kses_post( $section_info ); ?>
				</div>
			<?php endif; ?>
		</div>
	<?php endif; ?>

	<?php if( !empty($publicatii_informative) && is_array( $publicatii_informative ) ) :
		$section_title = $page_fields['titlu_sectiune_publicatii'] ?? '';
		$section_icon = $page_fields['iconita_sectiune_publicatii'] ? wp_get_attachment_image_url( $page_fields['iconita_sectiune_publicatii'], 'medium') : '';
		$section_description = $page_fields['descriere_sectiune_publicatii'] ?? '';
		?>
		<div class="resources-section resources-section--publications mb-md-5">
			<div class="section-intro d-flex align-items-md-center">
				<div class="section-intro__heading">
					<?php if( !empty($section_title) ) : ?>
						<h2 class="fw-bold"><?php echo esc_html( $section_title ); ?></h2>
					<?php endif; ?>
					<?php if( !empty($section_description) ) : ?>
						<?php echo wp_kses_post( $section_description ); ?>
					<?php endif; ?>
				</div>
				<?php if( !empty($section_icon) ) : ?>
					<div class="section-heading__icon flex-shrink-0">
						<img src="<?php echo esc_url( $section_icon ); ?>" alt="<?php echo esc_html($section_title); ?>" class="img-fluid w-100">
					</div>
				<?php endif; ?>
			</div>

			<div class="resources-section__instruments animate-on-scroll border rounded-4 mb-4">

				<div class="instruments-list">
					<?php foreach( $publicatii_informative as $item ) :
						$item_files = $item['fisiere_publicatie'] ?? ''; ;
						?>
						<div class="instruments-list__item d-flex flex-column flex-sm-row justify-content-between align-items-center gap-md-4">
							<div class="item-name flex-grow-1">
								<h4 class="fw-bold mb-0"><?php echo esc_html( $item['denumirea'] ); ?></h4>
							</div>

							<?php if( !empty($item_files) ) {
								plataegala_generate_resource_downloads($item_files);
							} else {
								echo '<div class="alert bg-danger-subtle py-2">' . __('Nici un fisier adăugat pentru publicatie.', THEME_DOMAIN) . '</div>';
							} ?>
						</div>
					<?php endforeach; ?>
				</div>
			</div>
		</div>
	<?php endif; ?>

</div>

<?php
get_footer();
