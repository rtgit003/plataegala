<?php
/**
 * Template Name: Contacts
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
$contacts_obj = $page_fields['grup_contacte'] ?: '';
?>

<?php if( !empty($contacts_obj) && is_array( $contacts_obj ) ) : ?>
	<div class="container mb-md-4">
		<div class="row">
			<?php foreach ( $contacts_obj as $contact_item ) :
				$logo_institutie = $contact_item['logo_institutie'] ? wp_get_attachment_image_url( $contact_item['logo_institutie'], 'medium') : '';
				$activitate_institutie = $contact_item['activitate_institutie'] ?? '';
				$adresa_institutie = $contact_item['adresa_institutie'] ?? '';
				$email_institutie = $contact_item['email_institutie'] ?? '';
				$telefon_institutie = $contact_item['telefon_institutie'] ?? '';
				$linia_verde = $contact_item['linia_verde'] ?? '';
				$actiune_buton = $contact_item['actiune_buton'] ?? '';
				if( empty($adresa_institutie) && empty($telefon_institutie) ) {
					$full_width_class = 'item-full-width';
				} else {
					$full_width_class = '';
				}
				?>
				<div class="col-md-6">
					<div class="contacts-group border rounded-4">
						<div class="contacts-group__heading d-flex justify-content-between align-items-center gap-4">
							<h3 class="fw-bold"><?php echo wp_kses_post($contact_item['nume_institutie']); ?></h3>

							<?php if( !empty($logo_institutie) ) : ?>
								<img src="<?php echo esc_url($logo_institutie); ?>" alt="<?php echo esc_html($contact_item['nume_institutie']); ?>" class="img-fluid contact-logo">
							<?php endif; ?>
						</div>

						<?php if( !empty( $activitate_institutie ) ) : ?>
							<div class="contacts-group__activity border rounded-2">
								<?php echo wp_kses_post($activitate_institutie); ?>
							</div>
						<?php endif; ?>

						<div class="contacts-group__data d-flex flex-wrap gap-4 mb-md-4">
							<?php if( !empty($adresa_institutie) ) : ?>
								<div class="contacts-group__data-item d-flex flex-column align-items-start">
									<span><?php _e('Adresă', THEME_DOMAIN); ?>:</span>
									<strong><?php echo esc_html($adresa_institutie); ?></strong>
								</div>
							<?php endif; ?>
							<?php if( !empty($telefon_institutie) ) : ?>
								<div class="contacts-group__data-item d-flex flex-column align-items-start">
									<span><?php _e('Telefon', THEME_DOMAIN); ?>:</span>
									<strong><?php echo wp_kses_post($telefon_institutie); ?></strong>
								</div>
							<?php endif; ?>
							<?php if( !empty($email_institutie) ) : ?>
								<div class="contacts-group__data-item d-flex flex-column align-items-start">
									<span><?php _e('Email', THEME_DOMAIN); ?>:</span>
									<a href="mailto:<?php echo sanitize_email( $email_institutie ); ?>" class="fw-bold"><?php echo sanitize_email( $email_institutie ); ?></a>
								</div>
							<?php endif; ?>
							<?php if( !empty($linia_verde) ) : ?>
								<div class="contacts-group__data-item d-flex flex-column align-items-start">
									<span><?php _e('Linie verde', THEME_DOMAIN); ?>:</span>
									<strong><?php echo esc_html($linia_verde); ?></strong>
								</div>
							<?php endif; ?>
							<?php if( !empty($actiune_buton) ) : ?>
								<div class="contacts-group__data-item item-action d-flex flex-column align-items-start <?php echo esc_attr($full_width_class); ?>">
									<a href="<?php echo esc_url( $actiune_buton['url'] ); ?>" class="btn btn-lg btn-info rounded-5" target="<?php echo esc_attr( $actiune_buton['target'] ); ?>">
										<span><?php echo esc_html( $actiune_buton['title'] ); ?></span>
									</a>
								</div>
							<?php endif; ?>
						</div>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
	</div>
<?php endif; ?>

<?php
get_footer();
