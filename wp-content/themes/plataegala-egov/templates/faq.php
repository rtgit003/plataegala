<?php
/**
 * Template Name: FAQ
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
$intrebari_angajatori = $page_fields['intrebari_angajatori'] ?: '';
$intrebari_angajati = $page_fields['intrebari_angajati'] ?: '';
$formular_intrebare = $page_fields['formular_intrebare'] ?: '';
?>

<div class="container">

	<?php if( !empty($intrebari_angajatori) && is_array( $intrebari_angajatori ) ) :
		$section_title = $page_fields['titlu_sectiune_angajatori'] ?: '';
		$section_description = $page_fields['descriere_sectiune_angajatori'] ?: '';
		$section_icon = isset( $page_fields['iconita_sectiune_angajatori'] ) ? wp_get_attachment_image_url( $page_fields['iconita_sectiune_angajatori'], 'medium') : '';
		?>
		<div class="employer-obligations">
			<div class="section-intro d-flex align-items-md-center">
				<div class="section-intro__heading">
					<?php if( !empty($section_title) ) : ?>
						<h2 class="fw-bold"><?php echo esc_html( $section_title ); ?></h2>
					<?php endif; ?>
					<?php if( !empty($section_description) ) : ?>
						<p class="mb-0"><?php echo esc_html( $section_description ); ?></p>
					<?php endif; ?>
				</div>
				<?php if( !empty($section_icon) ) : ?>
					<div class="section-heading__icon flex-shrink-0">
						<img src="<?php echo esc_url( $section_icon ); ?>" alt="<?php echo esc_html($section_title); ?>" class="img-fluid w-100">
					</div>
				<?php endif; ?>
			</div>

			<?php echo plataegala_generate_accordion( $intrebari_angajatori, 'Ascunde', 'Vezi răspunsul' ); ?>
		</div>
	<?php endif; ?>

	<?php if( !empty($intrebari_angajati) && is_array( $intrebari_angajati ) ) :
		$section_title = $page_fields['titlu_sectiune_angajati'] ?: '';
		$section_description = $page_fields['descriere_sectiune_angajati'] ?: '';
		$section_icon = isset( $page_fields['iconita_sectiune_angajati'] ) ? wp_get_attachment_image_url( $page_fields['iconita_sectiune_angajati'], 'medium') : '';
		?>
		<div class="employer-obligations mb-5">
			<div class="section-intro d-flex align-items-md-center">
				<div class="section-intro__heading">
					<?php if( !empty($section_title) ) : ?>
						<h2 class="fw-bold"><?php echo esc_html( $section_title ); ?></h2>
					<?php endif; ?>
					<?php if( !empty($section_description) ) : ?>
						<p class="mb-0"><?php echo esc_html( $section_description ); ?></p>
					<?php endif; ?>
				</div>
				<?php if( !empty($section_icon) ) : ?>
					<div class="section-heading__icon flex-shrink-0">
						<img src="<?php echo esc_url( $section_icon ); ?>" alt="<?php echo esc_html($section_title); ?>" class="img-fluid w-100">
					</div>
				<?php endif; ?>
			</div>

			<?php echo plataegala_generate_accordion( $intrebari_angajati, 'Ascunde', 'Vezi răspunsul' ); ?>
		</div>
	<?php endif; ?>


	<?php if( !empty($formular_intrebare) ) :
		$section_title = $page_fields['titlu_sectiune_diverse'] ?: '';
		$section_description = $page_fields['descriere_sectiune_diverse'] ?: '';
		$section_icon = isset( $page_fields['iconita_sectiune_diverse'] ) ? wp_get_attachment_image_url( $page_fields['iconita_sectiune_diverse'], 'medium') : '';
		$cookies_info = $page_fields['informatie_date_diverse'] ?: '';
		?>
		<div class="faq-contact-form">
			<div class="section-intro d-flex align-items-md-center">
				<div class="section-intro__heading">
					<?php if( !empty($section_title) ) : ?>
						<h2 class="fw-bold"><?php echo esc_html( $section_title ); ?></h2>
					<?php endif; ?>
					<?php if( !empty($section_description) ) : ?>
						<p class="mb-0"><?php echo esc_html( $section_description ); ?></p>
					<?php endif; ?>
				</div>
				<?php if( !empty($section_icon) ) : ?>
					<div class="section-heading__icon flex-shrink-0">
						<img src="<?php echo esc_url( $section_icon ); ?>" alt="<?php echo esc_html($section_title); ?>" class="img-fluid w-100">
					</div>
				<?php endif; ?>
			</div>

			<?php
				if ( $contact_form = WPCF7_ContactForm::get_instance( $formular_intrebare ) ) { // Replace 123 with your form's ID
					// Call the shortcode method on the instance to display the form
					echo apply_shortcodes( html_entity_decode( $contact_form->shortcode()) );
				}
			?>

			<?php if( !empty($cookies_info) ) : ?>
			<div class="alert alert-info mb-4 mb-md-5">
				<?php echo wp_kses_post($cookies_info); ?>
			</div>
			<?php endif; ?>
		</div>
	<?php endif; ?>
</div>

<?php
get_footer();
